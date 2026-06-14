<?php
/**
 * api/evaluations.php — CRUD des évaluations (QCM) + questions + réponses
 * Actions : create | get | update | delete
 * Réservé aux enseignants propriétaires de la leçon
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

/** Vérifie que la leçon appartient à l'enseignant connecté */
function leconAppartientA(PDO $db, int $leconId, int $userId): bool {
    $stmt = $db->prepare("
        SELECT l.id FROM lecons l
        JOIN cours c ON c.id = l.cours_id
        WHERE l.id = ? AND c.enseignant_id = ?
    ");
    $stmt->execute([$leconId, $userId]);
    return (bool) $stmt->fetch();
}

switch ($action) {

    // ─────────────────────────────────────────
    // CRÉER / REMPLACER UNE ÉVALUATION COMPLÈTE
    // Reçoit un JSON : {
    //   lecon_id, titre, note_passage, tentatives_max,
    //   questions: [{ enonce, points, reponses: [{contenu, est_correcte}] }]
    // }
    // ─────────────────────────────────────────
    case 'save':
        if ($role !== 'enseignant') jsonResponse(false, null, 'Action réservée aux enseignants.');

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(false, null, 'Données JSON invalides.');

        $leconId       = (int)($input['lecon_id'] ?? 0);
        $titre         = sanitize($input['titre'] ?? '');
        $notePassage   = (int)($input['note_passage'] ?? 50);
        $tentativesMax = (int)($input['tentatives_max'] ?? 3);
        $questions     = $input['questions'] ?? [];

        if (!leconAppartientA($db, $leconId, $userId)) {
            jsonResponse(false, null, 'Leçon introuvable ou accès refusé.');
        }
        if (empty($titre))      jsonResponse(false, null, 'Le titre de l\'évaluation est obligatoire.');
        if (empty($questions))  jsonResponse(false, null, 'Ajoutez au moins une question.');
        if ($notePassage < 0 || $notePassage > 100) jsonResponse(false, null, 'La note de passage doit être entre 0 et 100.');

        // Validation de chaque question
        foreach ($questions as $i => $q) {
            if (empty(trim($q['enonce'] ?? ''))) {
                jsonResponse(false, null, "La question " . ($i + 1) . " n'a pas d'énoncé.");
            }
            $reponses = $q['reponses'] ?? [];
            if (count($reponses) < 2) {
                jsonResponse(false, null, "La question " . ($i + 1) . " doit avoir au moins 2 réponses.");
            }
            $nbCorrectes = 0;
            foreach ($reponses as $r) {
                if (empty(trim($r['contenu'] ?? ''))) {
                    jsonResponse(false, null, "Une réponse de la question " . ($i + 1) . " est vide.");
                }
                if (!empty($r['est_correcte'])) $nbCorrectes++;
            }
            if ($nbCorrectes === 0) {
                jsonResponse(false, null, "La question " . ($i + 1) . " doit avoir au moins une réponse correcte.");
            }
        }

        $db->beginTransaction();
        try {
            // Vérifier si une évaluation existe déjà pour cette leçon
            $stmt = $db->prepare("SELECT id FROM evaluations WHERE lecon_id = ?");
            $stmt->execute([$leconId]);
            $existing = $stmt->fetch();

            if ($existing) {
                $evalId = $existing['id'];
                // Mettre à jour l'évaluation
                $stmt = $db->prepare("
                    UPDATE evaluations SET titre = ?, note_passage = ?, tentatives_max = ?
                    WHERE id = ?
                ");
                $stmt->execute([$titre, $notePassage, $tentativesMax, $evalId]);

                // Supprimer les anciennes questions (cascade supprime aussi les réponses)
                $stmt = $db->prepare("DELETE FROM questions WHERE evaluation_id = ?");
                $stmt->execute([$evalId]);
            } else {
                // Créer une nouvelle évaluation
                $stmt = $db->prepare("
                    INSERT INTO evaluations (lecon_id, titre, note_passage, tentatives_max, created_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$leconId, $titre, $notePassage, $tentativesMax]);
                $evalId = $db->lastInsertId();
            }

            // Insérer les questions et réponses
            $stmtQ = $db->prepare("
                INSERT INTO questions (evaluation_id, enonce, points, ordre) VALUES (?, ?, ?, ?)
            ");
            $stmtR = $db->prepare("
                INSERT INTO reponses (question_id, contenu, est_correcte) VALUES (?, ?, ?)
            ");

            foreach ($questions as $i => $q) {
                $stmtQ->execute([
                    $evalId,
                    sanitize($q['enonce']),
                    (int)($q['points'] ?? 1),
                    $i + 1
                ]);
                $questionId = $db->lastInsertId();

                foreach ($q['reponses'] as $r) {
                    $stmtR->execute([
                        $questionId,
                        sanitize($r['contenu']),
                        !empty($r['est_correcte']) ? 1 : 0
                    ]);
                }
            }

            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            jsonResponse(false, null, 'Erreur lors de l\'enregistrement : ' . $e->getMessage());
        }

        jsonResponse(true, ['id' => $evalId], 'Évaluation enregistrée avec succès.');
        break;

    // ─────────────────────────────────────────
    // RÉCUPÉRER UNE ÉVALUATION (avec questions/réponses)
    // Pour l'enseignant : inclut les bonnes réponses
    // Pour l'étudiant : masque les bonnes réponses
    // ─────────────────────────────────────────
    case 'get':
        $leconId = (int)($_GET['lecon_id'] ?? $_POST['lecon_id'] ?? 0);

        $stmt = $db->prepare("SELECT * FROM evaluations WHERE lecon_id = ?");
        $stmt->execute([$leconId]);
        $eval = $stmt->fetch();

        if (!$eval) jsonResponse(true, null, 'Aucune évaluation pour cette leçon.');

        // Contrôle d'accès
        if ($role === 'enseignant' && !leconAppartientA($db, $leconId, $userId)) {
            jsonResponse(false, null, 'Accès refusé.');
        }

        $stmt = $db->prepare("SELECT * FROM questions WHERE evaluation_id = ? ORDER BY ordre ASC, id ASC");
        $stmt->execute([$eval['id']]);
        $questions = $stmt->fetchAll();

        foreach ($questions as &$q) {
            $stmt = $db->prepare("SELECT * FROM reponses WHERE question_id = ? ORDER BY id ASC");
            $stmt->execute([$q['id']]);
            $reponses = $stmt->fetchAll();

            // Masquer les bonnes réponses pour les étudiants
            if ($role === 'etudiant') {
                foreach ($reponses as &$r) {
                    unset($r['est_correcte']);
                }
                unset($r);
            }
            $q['reponses'] = $reponses;
        }
        unset($q);

        $eval['questions'] = $questions;

        // Si étudiant : infos sur les tentatives déjà effectuées
        if ($role === 'etudiant') {
            $stmt = $db->prepare("
                SELECT COUNT(*) AS nb_tentatives, MAX(est_reussie) AS deja_reussi
                FROM tentatives WHERE etudiant_id = ? AND evaluation_id = ?
            ");
            $stmt->execute([$userId, $eval['id']]);
            $info = $stmt->fetch();
            $eval['nb_tentatives'] = (int)$info['nb_tentatives'];
            $eval['deja_reussi']   = (bool)$info['deja_reussi'];
            $eval['peut_repasser'] = $eval['tentatives_max'] == 0
                || $eval['nb_tentatives'] < $eval['tentatives_max'];
        }

        jsonResponse(true, $eval);
        break;

    // ─────────────────────────────────────────
    // SUPPRIMER UNE ÉVALUATION
    // ─────────────────────────────────────────
    case 'delete':
        if ($role !== 'enseignant') jsonResponse(false, null, 'Action réservée aux enseignants.');

        $leconId = (int)($_POST['lecon_id'] ?? 0);
        if (!leconAppartientA($db, $leconId, $userId)) {
            jsonResponse(false, null, 'Accès refusé.');
        }

        $stmt = $db->prepare("DELETE FROM evaluations WHERE lecon_id = ?");
        $stmt->execute([$leconId]);

        jsonResponse(true, null, 'Évaluation supprimée.');
        break;

    default:
        jsonResponse(false, null, 'Action inconnue.');
}