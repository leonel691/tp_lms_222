<?php
/**
 * api/certificats.php — Gestion des certificats
 *
 * Actions :
 *  - eligibles      : (promoteur) liste des étudiants éligibles à un certificat pour un module
 *  - generer        : (promoteur) émet un certificat pour un étudiant validé sur un module
 *  - liste_module   : (promoteur) liste des certificats déjà émis pour un module
 *  - mes_certificats: (étudiant) liste des certificats de l'étudiant connecté
 *  - verifier        : (public) vérifie l'authenticité d'un certificat via son code unique
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAjax() && ($_GET['action'] ?? '') !== 'verifier') {
    jsonResponse(false, null, 'Requête invalide.');
}

$db     = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    /* =========================================================
       VERIFIER — accès public, vérifie un code certificat
       ========================================================= */
    case 'verifier': {
        $code = sanitize($_GET['code'] ?? '');
        if ($code === '') {
            jsonResponse(false, null, 'Code manquant.');
        }

        $stmt = $db->prepare("
            SELECT c.code_unique, c.note_finale, c.date_emission,
                   u.nom, u.prenom,
                   m.titre AS module_titre,
                   p.nom AS promoteur_nom, p.prenom AS promoteur_prenom
            FROM certificats c
            JOIN users u  ON u.id = c.etudiant_id
            JOIN modules m ON m.id = c.module_id
            JOIN users p  ON p.id = c.promoteur_id
            WHERE c.code_unique = ?
        ");
        $stmt->execute([$code]);
        $cert = $stmt->fetch();

        if (!$cert) {
            jsonResponse(false, null, 'Certificat introuvable ou invalide.');
        }

        jsonResponse(true, $cert);
        break;
    }

    /* =========================================================
       ELIGIBLES — étudiants ayant validé un module (promoteur)
       ========================================================= */
    case 'eligibles': {
        requireAuth('promoteur');

        $moduleId = (int)($_GET['module_id'] ?? 0);
        if ($moduleId === 0) {
            jsonResponse(false, null, 'Module invalide.');
        }

        // Vérifier que le module appartient bien au promoteur
        $stmt = $db->prepare("SELECT id, titre FROM modules WHERE id = ? AND promoteur_id = ?");
        $stmt->execute([$moduleId, $_SESSION['user_id']]);
        $module = $stmt->fetch();
        if (!$module) {
            jsonResponse(false, null, 'Module introuvable.');
        }

        // Nombre de cours dans le module
        $stmt = $db->prepare("SELECT COUNT(*) FROM module_cours WHERE module_id = ?");
        $stmt->execute([$moduleId]);
        $totalCours = (int) $stmt->fetchColumn();

        if ($totalCours === 0) {
            jsonResponse(true, ['module' => $module, 'etudiants' => []]);
        }

        // Pour chaque étudiant inscrit au module, calculer sa progression moyenne
        // sur tous les cours du module, et vérifier s'il a déjà un certificat
        $stmt = $db->prepare("
            SELECT
                u.id AS etudiant_id,
                u.nom, u.prenom, u.email,
                im.statut AS statut_module,
                c.code_unique AS certificat_code,
                c.date_emission AS certificat_date
            FROM inscriptions_modules im
            JOIN users u ON u.id = im.etudiant_id
            LEFT JOIN certificats c ON c.etudiant_id = im.etudiant_id AND c.module_id = im.module_id
            WHERE im.module_id = ?
            ORDER BY u.nom, u.prenom
        ");
        $stmt->execute([$moduleId]);
        $inscrits = $stmt->fetchAll();

        // Récupérer la liste des cours du module
        $stmt = $db->prepare("SELECT cours_id FROM module_cours WHERE module_id = ?");
        $stmt->execute([$moduleId]);
        $coursIds = array_column($stmt->fetchAll(), 'cours_id');

        $etudiants = [];
        foreach ($inscrits as $row) {
            // Moyenne de progression sur tous les cours du module
            $totalProgression = 0.0;
            foreach ($coursIds as $coursId) {
                $totalProgression += calculerProgression((int)$row['etudiant_id'], (int)$coursId);
            }
            $progressionMoyenne = round($totalProgression / $totalCours, 1);

            // Note moyenne sur les évaluations réussies du module
            $stmt2 = $db->prepare("
                SELECT AVG((t.note_obtenue / t.note_max) * 100) AS moyenne
                FROM tentatives t
                JOIN evaluations e ON e.id = t.evaluation_id
                JOIN lecons l ON l.id = e.lecon_id
                WHERE t.etudiant_id = ?
                  AND l.cours_id IN (" . implode(',', array_fill(0, count($coursIds), '?')) . ")
                  AND t.est_reussie = 1
            ");
            $params = array_merge([$row['etudiant_id']], $coursIds);
            $stmt2->execute($params);
            $noteMoyenne = $stmt2->fetchColumn();

            $etudiants[] = [
                'etudiant_id'        => (int)$row['etudiant_id'],
                'nom'                => $row['nom'],
                'prenom'             => $row['prenom'],
                'email'              => $row['email'],
                'progression'        => $progressionMoyenne,
                'note_moyenne'       => $noteMoyenne !== null ? round((float)$noteMoyenne, 1) : null,
                'eligible'           => $progressionMoyenne >= 100,
                'certificat_emis'    => $row['certificat_code'] !== null,
                'certificat_code'    => $row['certificat_code'],
                'certificat_date'    => $row['certificat_date'],
            ];
        }

        jsonResponse(true, ['module' => $module, 'etudiants' => $etudiants]);
        break;
    }

    /* =========================================================
       GENERER — émettre un certificat (promoteur)
       ========================================================= */
    case 'generer': {
        requireAuth('promoteur');

        $input      = json_decode(file_get_contents('php://input'), true);
        $moduleId   = (int)($input['module_id'] ?? 0);
        $etudiantId = (int)($input['etudiant_id'] ?? 0);

        if ($moduleId === 0 || $etudiantId === 0) {
            jsonResponse(false, null, 'Paramètres invalides.');
        }

        // Vérifier la propriété du module
        $stmt = $db->prepare("SELECT id, titre FROM modules WHERE id = ? AND promoteur_id = ?");
        $stmt->execute([$moduleId, $_SESSION['user_id']]);
        $module = $stmt->fetch();
        if (!$module) {
            jsonResponse(false, null, 'Module introuvable.');
        }

        // Vérifier l'inscription de l'étudiant au module
        $stmt = $db->prepare("SELECT * FROM inscriptions_modules WHERE etudiant_id = ? AND module_id = ?");
        $stmt->execute([$etudiantId, $moduleId]);
        if (!$stmt->fetch()) {
            jsonResponse(false, null, 'Cet étudiant n\'est pas inscrit à ce module.');
        }

        // Empêcher les doublons
        $stmt = $db->prepare("SELECT id FROM certificats WHERE etudiant_id = ? AND module_id = ?");
        $stmt->execute([$etudiantId, $moduleId]);
        if ($stmt->fetch()) {
            jsonResponse(false, null, 'Un certificat a déjà été émis pour cet étudiant.');
        }

        // Récupérer les cours du module
        $stmt = $db->prepare("SELECT cours_id FROM module_cours WHERE module_id = ?");
        $stmt->execute([$moduleId]);
        $coursIds = array_column($stmt->fetchAll(), 'cours_id');

        if (empty($coursIds)) {
            jsonResponse(false, null, 'Ce module ne contient aucun cours.');
        }

        // Vérifier l'éligibilité : progression = 100% sur tous les cours
        $totalProgression = 0.0;
        foreach ($coursIds as $coursId) {
            $totalProgression += calculerProgression($etudiantId, (int)$coursId);
        }
        $progressionMoyenne = round($totalProgression / count($coursIds), 1);

        if ($progressionMoyenne < 100) {
            jsonResponse(false, null, 'L\'étudiant n\'a pas encore validé tous les cours du module (' . $progressionMoyenne . '%).');
        }

        // Calculer la note finale (moyenne des évaluations réussies du module)
        $placeholders = implode(',', array_fill(0, count($coursIds), '?'));
        $stmt = $db->prepare("
            SELECT AVG((t.note_obtenue / t.note_max) * 100) AS moyenne
            FROM tentatives t
            JOIN evaluations e ON e.id = t.evaluation_id
            JOIN lecons l ON l.id = e.lecon_id
            WHERE t.etudiant_id = ?
              AND l.cours_id IN ($placeholders)
              AND t.est_reussie = 1
        ");
        $stmt->execute(array_merge([$etudiantId], $coursIds));
        $noteFinale = $stmt->fetchColumn();
        $noteFinale = $noteFinale !== null ? round((float)$noteFinale, 2) : null;

        // Générer un code unique (UUID v4 simplifié)
        $codeUnique = generateCertificateCode();

        // Insérer le certificat
        $stmt = $db->prepare("
            INSERT INTO certificats (etudiant_id, module_id, promoteur_id, code_unique, note_finale)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$etudiantId, $moduleId, $_SESSION['user_id'], $codeUnique, $noteFinale]);

        $certId = (int) $db->lastInsertId();

        // Mettre à jour le statut d'inscription au module
        $stmt = $db->prepare("UPDATE inscriptions_modules SET statut = 'valide' WHERE etudiant_id = ? AND module_id = ?");
        $stmt->execute([$etudiantId, $moduleId]);

        jsonResponse(true, [
            'certificat_id' => $certId,
            'code_unique'   => $codeUnique,
            'note_finale'   => $noteFinale,
        ], 'Certificat émis avec succès.');
        break;
    }

    /* =========================================================
       LISTE_MODULE — certificats émis pour un module (promoteur)
       ========================================================= */
    case 'liste_module': {
        requireAuth('promoteur');

        $moduleId = (int)($_GET['module_id'] ?? 0);

        $stmt = $db->prepare("
            SELECT c.id, c.code_unique, c.note_finale, c.date_emission,
                   u.nom, u.prenom, u.email
            FROM certificats c
            JOIN users u ON u.id = c.etudiant_id
            JOIN modules m ON m.id = c.module_id
            WHERE c.module_id = ? AND m.promoteur_id = ?
            ORDER BY c.date_emission DESC
        ");
        $stmt->execute([$moduleId, $_SESSION['user_id']]);
        jsonResponse(true, $stmt->fetchAll());
        break;
    }

    /* =========================================================
       MES_CERTIFICATS — liste des certificats de l'étudiant connecté
       ========================================================= */
    case 'mes_certificats': {
        requireAuth('etudiant');

        $stmt = $db->prepare("
            SELECT c.id, c.code_unique, c.note_finale, c.date_emission,
                   m.titre AS module_titre, m.description AS module_description,
                   p.nom AS promoteur_nom, p.prenom AS promoteur_prenom
            FROM certificats c
            JOIN modules m ON m.id = c.module_id
            JOIN users p ON p.id = c.promoteur_id
            WHERE c.etudiant_id = ?
            ORDER BY c.date_emission DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        jsonResponse(true, $stmt->fetchAll());
        break;
    }

    default:
        jsonResponse(false, null, 'Action inconnue.');
}

/**
 * Génère un code de certificat unique, lisible et difficile à deviner.
 * Format : XXXX-XXXX-XXXX-XXXX (hexadécimal majuscule)
 */
function generateCertificateCode(): string {
    $parts = [];
    for ($i = 0; $i < 4; $i++) {
        $parts[] = strtoupper(bin2hex(random_bytes(2)));
    }
    return implode('-', $parts);
}