<?php
/**
 * api/inscriptions.php — Inscriptions aux cours et modules
 * Actions : inscrire_cours | inscrire_module | mes_inscriptions | etudiants_module
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAjax()) { http_response_code(403); jsonResponse(false, null, 'Accès direct interdit.'); }
if (!isset($_SESSION['user_id'])) { jsonResponse(false, null, 'Non authentifié.'); }

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db     = getDB();
$userId = $_SESSION['user_id'];
$role   = $_SESSION['role'];

switch ($action) {

    // ─────────────────────────────────────────
    // S'INSCRIRE À UN COURS (étudiant)
    // ─────────────────────────────────────────
    case 'inscrire_cours':
        requireAuth('etudiant');

        $coursId = (int)($_POST['cours_id'] ?? 0);

        $stmt = $db->prepare("SELECT id, statut FROM cours WHERE id = ?");
        $stmt->execute([$coursId]);
        $cours = $stmt->fetch();

        if (!$cours || $cours['statut'] !== 'publie') {
            jsonResponse(false, null, 'Ce cours n\'est pas disponible.');
        }

        $stmt = $db->prepare("SELECT id FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
        $stmt->execute([$userId, $coursId]);
        if ($stmt->fetch()) jsonResponse(false, null, 'Vous êtes déjà inscrit à ce cours.');

        $stmt = $db->prepare("
            INSERT INTO inscriptions (etudiant_id, cours_id, date_inscription, statut)
            VALUES (?, ?, NOW(), 'en_cours')
        ");
        $stmt->execute([$userId, $coursId]);

        jsonResponse(true, null, 'Inscription réussie !');
        break;

    // ─────────────────────────────────────────
    // S'INSCRIRE À UN MODULE (étudiant)
    // Inscrit aussi automatiquement à tous les cours du module
    // ─────────────────────────────────────────
    case 'inscrire_module':
        requireAuth('etudiant');

        $moduleId = (int)($_POST['module_id'] ?? 0);

        $stmt = $db->prepare("SELECT id FROM modules WHERE id = ? AND actif = 1");
        $stmt->execute([$moduleId]);
        if (!$stmt->fetch()) jsonResponse(false, null, 'Module introuvable.');

        $stmt = $db->prepare("SELECT id FROM inscriptions_modules WHERE etudiant_id = ? AND module_id = ?");
        $stmt->execute([$userId, $moduleId]);
        if ($stmt->fetch()) jsonResponse(false, null, 'Vous êtes déjà inscrit à ce module.');

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO inscriptions_modules (etudiant_id, module_id, date_inscription, statut)
                VALUES (?, ?, NOW(), 'en_cours')
            ");
            $stmt->execute([$userId, $moduleId]);

            // Inscrire automatiquement aux cours du module
            $stmt = $db->prepare("SELECT cours_id FROM module_cours WHERE module_id = ?");
            $stmt->execute([$moduleId]);
            $coursIds = array_column($stmt->fetchAll(), 'cours_id');

            $stmtInsc = $db->prepare("
                INSERT IGNORE INTO inscriptions (etudiant_id, cours_id, date_inscription, statut)
                VALUES (?, ?, NOW(), 'en_cours')
            ");
            foreach ($coursIds as $cid) {
                $stmtInsc->execute([$userId, $cid]);
            }

            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            jsonResponse(false, null, 'Erreur lors de l\'inscription.');
        }

        jsonResponse(true, null, 'Inscription au module réussie !');
        break;

    // ─────────────────────────────────────────
    // MES INSCRIPTIONS (étudiant)
    // ─────────────────────────────────────────
    case 'mes_inscriptions':
        requireAuth('etudiant');

        $stmt = $db->prepare("
            SELECT i.*, c.titre, c.description, c.image_couverture, c.statut AS cours_statut
            FROM inscriptions i
            JOIN cours c ON c.id = i.cours_id
            WHERE i.etudiant_id = ?
            ORDER BY i.date_inscription DESC
        ");
        $stmt->execute([$userId]);
        $inscriptions = $stmt->fetchAll();

        foreach ($inscriptions as &$insc) {
            $insc['progression'] = calculerProgression($userId, $insc['cours_id']);
        }
        unset($insc);

        jsonResponse(true, $inscriptions);
        break;

    // ─────────────────────────────────────────
    // ÉTUDIANTS D'UN MODULE (promoteur) — pour le suivi
    // ─────────────────────────────────────────
    case 'etudiants_module':
        requireAuth('promoteur');

        $moduleId = (int)($_GET['module_id'] ?? 0);

        $stmt = $db->prepare("SELECT id FROM modules WHERE id = ? AND promoteur_id = ?");
        $stmt->execute([$moduleId, $userId]);
        if (!$stmt->fetch()) jsonResponse(false, null, 'Module introuvable ou accès refusé.');

        $stmt = $db->prepare("
            SELECT u.id, u.nom, u.prenom, u.email, im.date_inscription, im.statut
            FROM inscriptions_modules im
            JOIN users u ON u.id = im.etudiant_id
            WHERE im.module_id = ?
            ORDER BY im.date_inscription DESC
        ");
        $stmt->execute([$moduleId]);
        $etudiants = $stmt->fetchAll();

        // Pour chaque étudiant, calculer la progression moyenne sur les cours du module
        $stmt = $db->prepare("SELECT cours_id FROM module_cours WHERE module_id = ?");
        $stmt->execute([$moduleId]);
        $coursIds = array_column($stmt->fetchAll(), 'cours_id');

        foreach ($etudiants as &$e) {
            if (empty($coursIds)) {
                $e['progression_moyenne'] = 0;
                continue;
            }
            $total = 0;
            foreach ($coursIds as $cid) {
                $total += calculerProgression($e['id'], $cid);
            }
            $e['progression_moyenne'] = round($total / count($coursIds));
        }
        unset($e);

        jsonResponse(true, $etudiants);
        break;

    // ─────────────────────────────────────────
    // METTRE À JOUR LE STATUT D'INSCRIPTION MODULE (promoteur)
    // ─────────────────────────────────────────
    case 'update_statut_module':
        requireAuth('promoteur');

        $moduleId   = (int)($_POST['module_id'] ?? 0);
        $etudiantId = (int)($_POST['etudiant_id'] ?? 0);
        $statut     = $_POST['statut'] ?? '';

        if (!in_array($statut, ['en_cours', 'valide', 'echoue'], true)) {
            jsonResponse(false, null, 'Statut invalide.');
        }

        $stmt = $db->prepare("SELECT id FROM modules WHERE id = ? AND promoteur_id = ?");
        $stmt->execute([$moduleId, $userId]);
        if (!$stmt->fetch()) jsonResponse(false, null, 'Module introuvable ou accès refusé.');

        $stmt = $db->prepare("
            UPDATE inscriptions_modules SET statut = ?
            WHERE module_id = ? AND etudiant_id = ?
        ");
        $stmt->execute([$statut, $moduleId, $etudiantId]);

        jsonResponse(true, null, 'Statut mis à jour.');
        break;

    default:
        jsonResponse(false, null, 'Action inconnue.');
}