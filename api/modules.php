<?php
/**
 * api/modules.php — CRUD des modules (promoteur) + gestion module_cours
 * Actions : create | update | delete | get | list | add_cours | remove_cours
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
    // CRÉER UN MODULE (promoteur)
    // ─────────────────────────────────────────
    case 'create':
        if ($role !== 'promoteur') jsonResponse(false, null, 'Action réservée aux promoteurs.');

        $titre       = sanitize($_POST['titre'] ?? '');
        $description = sanitize($_POST['description'] ?? '');

        if (empty($titre)) jsonResponse(false, null, 'Le titre est obligatoire.');

        $stmt = $db->prepare("
            INSERT INTO modules (promoteur_id, titre, description, actif, created_at)
            VALUES (?, ?, ?, 1, NOW())
        ");
        $stmt->execute([$userId, $titre, $description]);

        jsonResponse(true, ['id' => $db->lastInsertId()], 'Module créé avec succès.');
        break;

    // ─────────────────────────────────────────
    // METTRE À JOUR UN MODULE
    // ─────────────────────────────────────────
    case 'update':
        if ($role !== 'promoteur') jsonResponse(false, null, 'Action réservée aux promoteurs.');

        $id          = (int)($_POST['id'] ?? 0);
        $titre       = sanitize($_POST['titre'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $actif       = isset($_POST['actif']) ? (int)$_POST['actif'] : 1;

        $stmt = $db->prepare("SELECT id FROM modules WHERE id = ? AND promoteur_id = ?");
        $stmt->execute([$id, $userId]);
        if (!$stmt->fetch()) jsonResponse(false, null, 'Module introuvable ou accès refusé.');

        if (empty($titre)) jsonResponse(false, null, 'Le titre est obligatoire.');

        $stmt = $db->prepare("UPDATE modules SET titre = ?, description = ?, actif = ? WHERE id = ?");
        $stmt->execute([$titre, $description, $actif, $id]);

        jsonResponse(true, null, 'Module mis à jour.');
        break;

    // ─────────────────────────────────────────
    // SUPPRIMER UN MODULE
    // ─────────────────────────────────────────
    case 'delete':
        if ($role !== 'promoteur') jsonResponse(false, null, 'Action réservée aux promoteurs.');

        $id = (int)($_POST['id'] ?? 0);

        $stmt = $db->prepare("SELECT id FROM modules WHERE id = ? AND promoteur_id = ?");
        $stmt->execute([$id, $userId]);
        if (!$stmt->fetch()) jsonResponse(false, null, 'Module introuvable ou accès refusé.');

        $stmt = $db->prepare("DELETE FROM modules WHERE id = ?");
        $stmt->execute([$id]);

        jsonResponse(true, null, 'Module supprimé.');
        break;

    // ─────────────────────────────────────────
    // RÉCUPÉRER UN MODULE + SES COURS
    // ─────────────────────────────────────────
    case 'get':
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

        $stmt = $db->prepare("SELECT * FROM modules WHERE id = ?");
        $stmt->execute([$id]);
        $module = $stmt->fetch();

        if (!$module) jsonResponse(false, null, 'Module introuvable.');

        if ($role === 'promoteur' && $module['promoteur_id'] != $userId) {
            jsonResponse(false, null, 'Accès refusé.');
        }

        // Cours associés
        $stmt = $db->prepare("
            SELECT c.*, mc.ordre, u.nom AS ens_nom, u.prenom AS ens_prenom,
                (SELECT COUNT(*) FROM lecons WHERE cours_id = c.id AND actif = 1) AS nb_lecons
            FROM module_cours mc
            JOIN cours c ON c.id = mc.cours_id
            JOIN users u ON u.id = c.enseignant_id
            WHERE mc.module_id = ?
            ORDER BY mc.ordre ASC
        ");
        $stmt->execute([$id]);
        $module['cours'] = $stmt->fetchAll();

        // Si étudiant : sa progression sur chaque cours du module
        if ($role === 'etudiant') {
            foreach ($module['cours'] as &$c) {
                $c['progression'] = calculerProgression($userId, $c['id']);
            }
            unset($c);

            // Statut d'inscription au module
            $stmt = $db->prepare("SELECT statut FROM inscriptions_modules WHERE etudiant_id = ? AND module_id = ?");
            $stmt->execute([$userId, $id]);
            $insc = $stmt->fetch();
            $module['statut_inscription'] = $insc['statut'] ?? null;

            // Moyenne du module
            if (!empty($module['cours'])) {
                $total = 0;
                foreach ($module['cours'] as $c) { $total += $c['progression']; }
                $module['progression_moyenne'] = round($total / count($module['cours']));
            } else {
                $module['progression_moyenne'] = 0;
            }
        }

        jsonResponse(true, $module);
        break;

    // ─────────────────────────────────────────
    // LISTER LES MODULES
    // ─────────────────────────────────────────
    case 'list':
        if ($role === 'promoteur') {
            $stmt = $db->prepare("
                SELECT m.*,
                    (SELECT COUNT(*) FROM module_cours WHERE module_id = m.id) AS nb_cours,
                    (SELECT COUNT(*) FROM inscriptions_modules WHERE module_id = m.id) AS nb_etudiants
                FROM modules m
                WHERE m.promoteur_id = ?
                ORDER BY m.created_at DESC
            ");
            $stmt->execute([$userId]);
        } else {
            // Modules actifs pour étudiants / autres
            $stmt = $db->prepare("
                SELECT m.*,
                    (SELECT COUNT(*) FROM module_cours WHERE module_id = m.id) AS nb_cours
                FROM modules m
                WHERE m.actif = 1
                ORDER BY m.created_at DESC
            ");
            $stmt->execute();
        }

        jsonResponse(true, $stmt->fetchAll());
        break;

    // ─────────────────────────────────────────
    // AJOUTER UN COURS AU MODULE
    // ─────────────────────────────────────────
    case 'add_cours':
        if ($role !== 'promoteur') jsonResponse(false, null, 'Action réservée aux promoteurs.');

        $moduleId = (int)($_POST['module_id'] ?? 0);
        $coursId  = (int)($_POST['cours_id'] ?? 0);

        $stmt = $db->prepare("SELECT id FROM modules WHERE id = ? AND promoteur_id = ?");
        $stmt->execute([$moduleId, $userId]);
        if (!$stmt->fetch()) jsonResponse(false, null, 'Module introuvable ou accès refusé.');

        // Vérifier que le cours est publié
        $stmt = $db->prepare("SELECT id FROM cours WHERE id = ? AND statut = 'publie'");
        $stmt->execute([$coursId]);
        if (!$stmt->fetch()) jsonResponse(false, null, 'Cours introuvable ou non publié.');

        // Vérifier qu'il n'est pas déjà ajouté
        $stmt = $db->prepare("SELECT id FROM module_cours WHERE module_id = ? AND cours_id = ?");
        $stmt->execute([$moduleId, $coursId]);
        if ($stmt->fetch()) jsonResponse(false, null, 'Ce cours est déjà dans le module.');

        $stmt = $db->prepare("SELECT COALESCE(MAX(ordre), 0) + 1 FROM module_cours WHERE module_id = ?");
        $stmt->execute([$moduleId]);
        $ordre = $stmt->fetchColumn();

        $stmt = $db->prepare("INSERT INTO module_cours (module_id, cours_id, ordre) VALUES (?, ?, ?)");
        $stmt->execute([$moduleId, $coursId, $ordre]);

        jsonResponse(true, null, 'Cours ajouté au module.');
        break;

    // ─────────────────────────────────────────
    // RETIRER UN COURS DU MODULE
    // ─────────────────────────────────────────
    case 'remove_cours':
        if ($role !== 'promoteur') jsonResponse(false, null, 'Action réservée aux promoteurs.');

        $moduleId = (int)($_POST['module_id'] ?? 0);
        $coursId  = (int)($_POST['cours_id'] ?? 0);

        $stmt = $db->prepare("SELECT id FROM modules WHERE id = ? AND promoteur_id = ?");
        $stmt->execute([$moduleId, $userId]);
        if (!$stmt->fetch()) jsonResponse(false, null, 'Module introuvable ou accès refusé.');

        $stmt = $db->prepare("DELETE FROM module_cours WHERE module_id = ? AND cours_id = ?");
        $stmt->execute([$moduleId, $coursId]);

        jsonResponse(true, null, 'Cours retiré du module.');
        break;

    default:
        jsonResponse(false, null, 'Action inconnue.');
}