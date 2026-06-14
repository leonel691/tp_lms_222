<?php
/**
 * api/cours.php — CRUD des cours
 * Actions : create | update | delete | get | list | publish
 * Réservé aux enseignants (sauf 'get'/'list' utilisés aussi par étudiants/promoteurs)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/constants.php';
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
    // CRÉER UN COURS (enseignant)
    // ─────────────────────────────────────────
    case 'create':
        if ($role !== 'enseignant') jsonResponse(false, null, 'Action réservée aux enseignants.');

        $titre       = sanitize($_POST['titre'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $statut      = in_array($_POST['statut'] ?? '', ['brouillon', 'publie'], true) ? $_POST['statut'] : 'brouillon';

        if (empty($titre)) jsonResponse(false, null, 'Le titre est obligatoire.');
        if (mb_strlen($titre) > 255) jsonResponse(false, null, 'Le titre est trop long.');

        $stmt = $db->prepare("
            INSERT INTO cours (enseignant_id, titre, description, statut, created_at, updated_at)
            VALUES (?, ?, ?, ?, NOW(), NOW())
        ");
        $stmt->execute([$userId, $titre, $description, $statut]);

        jsonResponse(true, ['id' => $db->lastInsertId()], 'Cours créé avec succès.');
        break;

    // ─────────────────────────────────────────
    // METTRE À JOUR UN COURS (enseignant propriétaire)
    // ─────────────────────────────────────────
    case 'update':
        if ($role !== 'enseignant') jsonResponse(false, null, 'Action réservée aux enseignants.');

        $id          = (int)($_POST['id'] ?? 0);
        $titre       = sanitize($_POST['titre'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $statut      = in_array($_POST['statut'] ?? '', ['brouillon', 'publie', 'archive'], true) ? $_POST['statut'] : 'brouillon';

        if ($id <= 0)        jsonResponse(false, null, 'Cours invalide.');
        if (empty($titre))   jsonResponse(false, null, 'Le titre est obligatoire.');

        // Vérifier la propriété
        $stmt = $db->prepare("SELECT id FROM cours WHERE id = ? AND enseignant_id = ?");
        $stmt->execute([$id, $userId]);
        if (!$stmt->fetch()) jsonResponse(false, null, 'Cours introuvable ou accès refusé.');

        $stmt = $db->prepare("
            UPDATE cours SET titre = ?, description = ?, statut = ?, updated_at = NOW()
            WHERE id = ? AND enseignant_id = ?
        ");
        $stmt->execute([$titre, $description, $statut, $id, $userId]);

        jsonResponse(true, null, 'Cours mis à jour.');
        break;

    // ─────────────────────────────────────────
    // SUPPRIMER UN COURS (cascade : leçons, évaluations…)
    // ─────────────────────────────────────────
    case 'delete':
        if ($role !== 'enseignant') jsonResponse(false, null, 'Action réservée aux enseignants.');

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) jsonResponse(false, null, 'Cours invalide.');

        $stmt = $db->prepare("SELECT id FROM cours WHERE id = ? AND enseignant_id = ?");
        $stmt->execute([$id, $userId]);
        if (!$stmt->fetch()) jsonResponse(false, null, 'Cours introuvable ou accès refusé.');

        // Récupérer les fichiers à supprimer du disque avant cascade BDD
        $stmt = $db->prepare("SELECT fichier_url, type_media FROM lecons WHERE cours_id = ?");
        $stmt->execute([$id]);
        $lecons = $stmt->fetchAll();

        $stmt = $db->prepare("DELETE FROM cours WHERE id = ? AND enseignant_id = ?");
        $stmt->execute([$id, $userId]);

        // Nettoyage des fichiers uploadés
        foreach ($lecons as $l) {
            $dir  = $l['type_media'] === 'pdf' ? PDF_PATH : VIDEO_PATH;
            $path = $dir . $l['fichier_url'];
            if (file_exists($path)) @unlink($path);
        }

        jsonResponse(true, null, 'Cours supprimé.');
        break;

    // ─────────────────────────────────────────
    // RÉCUPÉRER UN COURS + SES LEÇONS
    // ─────────────────────────────────────────
    case 'get':
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($id <= 0) jsonResponse(false, null, 'Cours invalide.');

        $stmt = $db->prepare("
            SELECT c.*, u.nom AS ens_nom, u.prenom AS ens_prenom
            FROM cours c
            JOIN users u ON u.id = c.enseignant_id
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        $cours = $stmt->fetch();

        if (!$cours) jsonResponse(false, null, 'Cours introuvable.');

        // Contrôle d'accès :
        // - L'enseignant ne voit que ses propres cours (même brouillon)
        // - L'étudiant/promoteur ne voit que les cours publiés
        if ($role === 'enseignant' && $cours['enseignant_id'] != $userId) {
            jsonResponse(false, null, 'Accès refusé.');
        }
        if ($role !== 'enseignant' && $cours['statut'] !== 'publie') {
            jsonResponse(false, null, 'Ce cours n\'est pas disponible.');
        }

        // Leçons du cours, avec info évaluation
        $stmt = $db->prepare("
            SELECT l.*,
                e.id AS evaluation_id, e.titre AS eval_titre, e.note_passage,
                (SELECT COUNT(*) FROM questions WHERE evaluation_id = e.id) AS nb_questions
            FROM lecons l
            LEFT JOIN evaluations e ON e.lecon_id = l.id
            WHERE l.cours_id = ? AND l.actif = 1
            ORDER BY l.ordre ASC, l.id ASC
        ");
        $stmt->execute([$id]);
        $cours['lecons'] = $stmt->fetchAll();

        // Si étudiant : ajouter la progression de chaque leçon
        if ($role === 'etudiant') {
            foreach ($cours['lecons'] as &$lecon) {
                $stmt = $db->prepare("SELECT statut FROM progression_lecons WHERE etudiant_id = ? AND lecon_id = ?");
                $stmt->execute([$userId, $lecon['id']]);
                $prog = $stmt->fetch();
                $lecon['progression_statut'] = $prog['statut'] ?? 'non_commence';

                if ($lecon['evaluation_id']) {
                    $stmt = $db->prepare("
                        SELECT est_reussie, note_obtenue, note_max, numero_tentative
                        FROM tentatives WHERE etudiant_id = ? AND evaluation_id = ?
                        ORDER BY numero_tentative DESC LIMIT 1
                    ");
                    $stmt->execute([$userId, $lecon['evaluation_id']]);
                    $lecon['derniere_tentative'] = $stmt->fetch() ?: null;
                }
            }
            unset($lecon);

            $cours['progression'] = calculerProgression($userId, $id);

            // Vérifier inscription
            $stmt = $db->prepare("SELECT id FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
            $stmt->execute([$userId, $id]);
            $cours['est_inscrit'] = (bool) $stmt->fetch();
        }

        jsonResponse(true, $cours);
        break;

    // ─────────────────────────────────────────
    // LISTER LES COURS
    // ─────────────────────────────────────────
    case 'list':
        if ($role === 'enseignant') {
            // Tous les cours de l'enseignant
            $stmt = $db->prepare("
                SELECT c.*,
                    (SELECT COUNT(*) FROM lecons WHERE cours_id = c.id AND actif = 1) AS nb_lecons,
                    (SELECT COUNT(DISTINCT etudiant_id) FROM inscriptions WHERE cours_id = c.id) AS nb_etudiants
                FROM cours c
                WHERE c.enseignant_id = ?
                ORDER BY c.updated_at DESC
            ");
            $stmt->execute([$userId]);
        } else {
            // Catalogue public : cours publiés uniquement
            $stmt = $db->prepare("
                SELECT c.*, u.nom AS ens_nom, u.prenom AS ens_prenom,
                    (SELECT COUNT(*) FROM lecons WHERE cours_id = c.id AND actif = 1) AS nb_lecons,
                    (SELECT COUNT(DISTINCT etudiant_id) FROM inscriptions WHERE cours_id = c.id) AS nb_etudiants
                FROM cours c
                JOIN users u ON u.id = c.enseignant_id
                WHERE c.statut = 'publie'
                ORDER BY c.created_at DESC
            ");
            $stmt->execute();
        }

        $cours = $stmt->fetchAll();

        // Pour un étudiant : ajouter la progression et statut d'inscription
        if ($role === 'etudiant') {
            foreach ($cours as &$c) {
                $stmt = $db->prepare("SELECT id FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
                $stmt->execute([$userId, $c['id']]);
                $c['est_inscrit'] = (bool) $stmt->fetch();
                $c['progression'] = $c['est_inscrit'] ? calculerProgression($userId, $c['id']) : 0;
            }
            unset($c);
        }

        jsonResponse(true, $cours);
        break;

    default:
        jsonResponse(false, null, 'Action inconnue.');
}