<?php
/**
 * api/tentatives.php — Soumission et correction d'un QCM
 * Actions : submit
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
    // SOUMETTRE UN QCM
    // Reçoit un JSON : {
    //   evaluation_id: int,
    //   reponses: { [question_id]: reponse_id, ... }
    //   (ou [question_id]: [reponse_id1, reponse_id2] pour choix multiples)
    // }
    // ─────────────────────────────────────────
    case 'submit':
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) jsonResponse(false, null, 'Données invalides.');

        $evaluationId   = (int)($input['evaluation_id'] ?? 0);
        $reponsesEtud   = $input['reponses'] ?? [];

        // Récupérer l'évaluation et la leçon associée
        $stmt = $db->prepare("
            SELECT e.*, l.cours_id FROM evaluations e
            JOIN lecons l ON l.id = e.lecon_id
            WHERE e.id = ?
        ");
        $stmt->execute([$evaluationId]);
        $eval = $stmt->fetch();

        if (!$eval) jsonResponse(false, null, 'Évaluation introuvable.');

        // Vérifier le nombre de tentatives déjà effectuées
        $stmt = $db->prepare("
            SELECT COUNT(*) AS nb, COALESCE(MAX(numero_tentative), 0) AS dernier
            FROM tentatives WHERE etudiant_id = ? AND evaluation_id = ?
        ");
        $stmt->execute([$userId, $evaluationId]);
        $info = $stmt->fetch();

        if ($eval['tentatives_max'] > 0 && $info['nb'] >= $eval['tentatives_max']) {
            jsonResponse(false, null, 'Vous avez atteint le nombre maximum de tentatives (' . $eval['tentatives_max'] . ').');
        }

        // Charger toutes les questions + bonnes réponses
        $stmt = $db->prepare("SELECT * FROM questions WHERE evaluation_id = ?");
        $stmt->execute([$evaluationId]);
        $questions = $stmt->fetchAll();

        if (empty($questions)) jsonResponse(false, null, 'Cette évaluation ne contient aucune question.');

        $noteObtenue = 0;
        $noteMax     = 0;
        $detailCorrection = [];

        $db->beginTransaction();
        try {
            // Créer la tentative (note calculée après)
            $numeroTentative = $info['dernier'] + 1;
            $stmt = $db->prepare("
                INSERT INTO tentatives (etudiant_id, evaluation_id, note_obtenue, note_max, est_reussie, numero_tentative, date_tentative)
                VALUES (?, ?, 0, 0, 0, ?, NOW())
            ");
            $stmt->execute([$userId, $evaluationId, $numeroTentative]);
            $tentativeId = $db->lastInsertId();

            $stmtSaveReponse = $db->prepare("
                INSERT INTO reponses_etudiant (tentative_id, question_id, reponse_id) VALUES (?, ?, ?)
            ");

            foreach ($questions as $q) {
                $noteMax += (int)$q['points'];

                // Récupérer les bonnes réponses pour cette question
                $stmt = $db->prepare("SELECT id FROM reponses WHERE question_id = ? AND est_correcte = 1");
                $stmt->execute([$q['id']]);
                $bonnesReponses = array_column($stmt->fetchAll(), 'id');

                // Récupérer toutes les réponses possibles (pour valider l'ID envoyé)
                $stmt = $db->prepare("SELECT id FROM reponses WHERE question_id = ?");
                $stmt->execute([$q['id']]);
                $toutesReponses = array_column($stmt->fetchAll(), 'id');

                // Réponse(s) de l'étudiant pour cette question
                $reponseEtud = $reponsesEtud[$q['id']] ?? null;
                $reponsesChoisies = is_array($reponseEtud) ? $reponseEtud : ($reponseEtud !== null ? [$reponseEtud] : []);
                $reponsesChoisies = array_map('intval', $reponsesChoisies);

                // Enregistrer chaque réponse choisie (si valide)
                foreach ($reponsesChoisies as $rid) {
                    if (in_array($rid, $toutesReponses, true)) {
                        $stmtSaveReponse->execute([$tentativeId, $q['id'], $rid]);
                    }
                }

                // Correction : la question est correcte si l'ensemble choisi == ensemble des bonnes réponses
                sort($bonnesReponses);
                $choisiesValides = array_intersect($reponsesChoisies, $toutesReponses);
                sort($choisiesValides);

                $estCorrecte = ($choisiesValides == $bonnesReponses) && !empty($bonnesReponses);

                if ($estCorrecte) {
                    $noteObtenue += (int)$q['points'];
                }

                $detailCorrection[] = [
                    'question_id'      => $q['id'],
                    'est_correcte'     => $estCorrecte,
                    'bonnes_reponses'  => $bonnesReponses,
                    'reponses_choisies' => $reponsesChoisies,
                    'points'           => (int)$q['points'],
                ];
            }

            // Calcul du pourcentage et de la réussite
            $pourcentage = $noteMax > 0 ? round(($noteObtenue / $noteMax) * 100, 2) : 0;
            $estReussie  = $pourcentage >= $eval['note_passage'] ? 1 : 0;

            // Mettre à jour la tentative avec le résultat final
            $stmt = $db->prepare("
                UPDATE tentatives SET note_obtenue = ?, note_max = ?, est_reussie = ? WHERE id = ?
            ");
            $stmt->execute([$noteObtenue, $noteMax, $estReussie, $tentativeId]);

            // Si réussie : marquer la leçon comme complétée dans progression_lecons
            if ($estReussie) {
                $stmt = $db->prepare("
                    INSERT INTO progression_lecons (etudiant_id, lecon_id, statut, date_debut, date_completion)
                    VALUES (?, ?, 'complete', NOW(), NOW())
                    ON DUPLICATE KEY UPDATE statut = 'complete', date_completion = NOW()
                ");
                $stmt->execute([$userId, $eval['lecon_id']]);
            }

            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            jsonResponse(false, null, 'Erreur lors de la soumission : ' . $e->getMessage());
        }

        // Calcul de la progression mise à jour du cours
        $nouvelleProgression = calculerProgression($userId, $eval['cours_id']);

        jsonResponse(true, [
            'tentative_id'    => $tentativeId,
            'note_obtenue'    => $noteObtenue,
            'note_max'        => $noteMax,
            'pourcentage'     => $pourcentage,
            'note_passage'    => $eval['note_passage'],
            'est_reussie'     => (bool)$estReussie,
            'numero_tentative'=> $numeroTentative,
            'tentatives_max'  => $eval['tentatives_max'],
            'detail'          => $detailCorrection,
            'progression_cours' => $nouvelleProgression,
        ], $estReussie ? 'Félicitations, vous avez réussi !' : 'Évaluation non validée.');
        break;

    // ─────────────────────────────────────────
    // HISTORIQUE DES TENTATIVES D'UNE ÉVALUATION
    // ─────────────────────────────────────────
    case 'history':
        $evaluationId = (int)($_GET['evaluation_id'] ?? 0);

        $stmt = $db->prepare("
            SELECT id, note_obtenue, note_max, est_reussie, numero_tentative, date_tentative
            FROM tentatives
            WHERE etudiant_id = ? AND evaluation_id = ?
            ORDER BY numero_tentative ASC
        ");
        $stmt->execute([$userId, $evaluationId]);

        jsonResponse(true, $stmt->fetchAll());
        break;

    default:
        jsonResponse(false, null, 'Action inconnue.');
}