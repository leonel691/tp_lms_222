<?php
/**
 * api/progression.php — Suivi de la progression des leçons
 * Actions : marquer_vue | get_progression
 * Réservé aux étudiants
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAjax()) { http_response_code(403); jsonResponse(false, null, 'Accès direct interdit.'); }
requireAuth('etudiant');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db     = getDB();
$userId = $_SESSION['user_id'];

switch ($action) {

    // ─────────────────────────────────────────
    // MARQUER UNE LEÇON COMME "EN COURS" OU "VUE"
    // (Si la leçon n'a pas d'évaluation, "vue" = "complete")
    // ─────────────────────────────────────────
    case 'marquer_vue':
        $leconId = (int)($_POST['lecon_id'] ?? 0);
        if ($leconId <= 0) jsonResponse(false, null, 'Leçon invalide.');

        // Vérifier que la leçon existe et que le cours est publié
        $stmt = $db->prepare("
            SELECT l.*, c.statut AS cours_statut, c.id AS cours_id,
                (SELECT id FROM evaluations WHERE lecon_id = l.id) AS evaluation_id
            FROM lecons l
            JOIN cours c ON c.id = l.cours_id
            WHERE l.id = ?
        ");
        $stmt->execute([$leconId]);
        $lecon = $stmt->fetch();

        if (!$lecon || $lecon['cours_statut'] !== 'publie') {
            jsonResponse(false, null, 'Leçon introuvable.');
        }

        // Vérifier l'inscription au cours (auto-inscription si nécessaire)
        $stmt = $db->prepare("SELECT id FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
        $stmt->execute([$userId, $lecon['cours_id']]);
        if (!$stmt->fetch()) {
            $stmt = $db->prepare("
                INSERT INTO inscriptions (etudiant_id, cours_id, date_inscription, statut)
                VALUES (?, ?, NOW(), 'en_cours')
            ");
            $stmt->execute([$userId, $lecon['cours_id']]);
        }

        // Si la leçon n'a pas d'évaluation, on la marque directement "complete"
        // Sinon, on la marque "en_cours" (elle ne sera "complete" qu'après réussite du QCM)
        $statut = $lecon['evaluation_id'] ? 'en_cours' : 'complete';

        $stmt = $db->prepare("
            INSERT INTO progression_lecons (etudiant_id, lecon_id, statut, date_debut, date_completion)
            VALUES (?, ?, ?, NOW(), ?)
            ON DUPLICATE KEY UPDATE
                statut = IF(statut = 'complete', statut, ?),
                date_completion = IF(statut = 'complete', date_completion, ?)
        ");
        $dateCompletion = $statut === 'complete' ? date('Y-m-d H:i:s') : null;
        $stmt->execute([$userId, $leconId, $statut, $dateCompletion, $statut, $dateCompletion]);

        $progression = calculerProgression($userId, $lecon['cours_id']);

        jsonResponse(true, [
            'statut'      => $statut,
            'progression' => $progression,
        ], 'Progression mise à jour.');
        break;

    // ─────────────────────────────────────────
    // RÉCUPÉRER LA PROGRESSION D'UN COURS
    // ─────────────────────────────────────────
    case 'get_progression':
        $coursId = (int)($_GET['cours_id'] ?? 0);
        if ($coursId <= 0) jsonResponse(false, null, 'Cours invalide.');

        $progression = calculerProgression($userId, $coursId);

        // Détail par leçon
        $stmt = $db->prepare("
            SELECT l.id, l.titre,
                COALESCE(pl.statut, 'non_commence') AS statut,
                e.id AS evaluation_id,
                (SELECT MAX(est_reussie) FROM tentatives WHERE etudiant_id = ? AND evaluation_id = e.id) AS evaluation_reussie
            FROM lecons l
            LEFT JOIN progression_lecons pl ON pl.lecon_id = l.id AND pl.etudiant_id = ?
            LEFT JOIN evaluations e ON e.lecon_id = l.id
            WHERE l.cours_id = ? AND l.actif = 1
            ORDER BY l.ordre ASC
        ");
        $stmt->execute([$userId, $userId, $coursId]);
        $details = $stmt->fetchAll();

        jsonResponse(true, [
            'progression_globale' => $progression,
            'lecons' => $details,
        ]);
        break;

    default:
        jsonResponse(false, null, 'Action inconnue.');
}