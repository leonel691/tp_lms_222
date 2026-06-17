<?php
/**
 * api/lecons.php — CRUD des leçons (sans gestion fichier, voir upload.php)
 * Actions : create | update | delete | reorder
 * Réservé aux enseignants propriétaires du cours
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAjax()) { http_response_code(403); jsonResponse(false, null, 'Accès direct interdit.'); }
requireAuth('enseignant');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db     = getDB();
$userId = $_SESSION['user_id'];

/** Vérifie que le cours appartient bien à l'enseignant connecté */
function verifierProprietaireCours(PDO $db, int $coursId, int $userId): bool {
    $stmt = $db->prepare("SELECT id FROM cours WHERE id = ? AND enseignant_id = ?");
    $stmt->execute([$coursId, $userId]);
    return (bool) $stmt->fetch();
}

/** Vérifie que la leçon appartient bien à l'enseignant connecté (via son cours) */
function verifierProprietaireLecon(PDO $db, int $leconId, int $userId): ?array {
    $stmt = $db->prepare("
        SELECT l.* FROM lecons l
        JOIN cours c ON c.id = l.cours_id
        WHERE l.id = ? AND c.enseignant_id = ?
    ");
    $stmt->execute([$leconId, $userId]);
    $lecon = $stmt->fetch();
    return $lecon ?: null;
}

switch ($action) {

    // ─────────────────────────────────────────
    // CRÉER UNE LEÇON (métadonnées seulement,
    // le fichier est uploadé séparément via upload.php
    // et son nom transmis ici)
    // ─────────────────────────────────────────
    case 'create':
        $coursId     = (int)($_POST['cours_id'] ?? 0);
        $titre       = sanitize($_POST['titre'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $typeMedia   = $_POST['type_media'] ?? '';
        $fichierUrl  = basename($_POST['fichier_url'] ?? '');

        if (!verifierProprietaireCours($db, $coursId, $userId)) {
            jsonResponse(false, null, 'Cours introuvable ou accès refusé.');
        }
        if (empty($titre)) jsonResponse(false, null, 'Le titre est obligatoire.');
        if (empty($fichierUrl)) jsonResponse(false, null, 'Fichier manquant. Uploadez d\'abord le fichier.');

        $detected = detectMediaTypeFromFilename($fichierUrl);
        if ($detected) {
            $typeMedia = $detected;
        }
        if (!in_array($typeMedia, ['pdf', 'video'], true)) {
            jsonResponse(false, null, 'Type de média invalide.');
        }

        $filePath = ($typeMedia === 'pdf' ? PDF_PATH : VIDEO_PATH) . $fichierUrl;
        if (!is_file($filePath)) {
            jsonResponse(false, null, 'Fichier introuvable sur le serveur. Ré-uploadez le fichier.');
        }

        // Déterminer l'ordre (dernière position + 1)
        $stmt = $db->prepare("SELECT COALESCE(MAX(ordre), 0) + 1 FROM lecons WHERE cours_id = ?");
        $stmt->execute([$coursId]);
        $ordre = $stmt->fetchColumn();

        $stmt = $db->prepare("
            INSERT INTO lecons (cours_id, titre, description, type_media, fichier_url, ordre, actif, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
        ");
        $stmt->execute([$coursId, $titre, $description, $typeMedia, $fichierUrl, $ordre]);

        jsonResponse(true, ['id' => $db->lastInsertId(), 'ordre' => $ordre], 'Leçon ajoutée avec succès.');
        break;

    // ─────────────────────────────────────────
    // METTRE À JOUR UNE LEÇON
    // ─────────────────────────────────────────
    case 'update':
        $id          = (int)($_POST['id'] ?? 0);
        $titre       = sanitize($_POST['titre'] ?? '');
        $description = sanitize($_POST['description'] ?? '');

        $lecon = verifierProprietaireLecon($db, $id, $userId);
        if (!$lecon) jsonResponse(false, null, 'Leçon introuvable ou accès refusé.');
        if (empty($titre)) jsonResponse(false, null, 'Le titre est obligatoire.');

        $typeMedia      = $_POST['type_media'] ?? $lecon['type_media'];
        $nouveauFichier = basename($_POST['fichier_url'] ?? '');

        if ($nouveauFichier !== '') {
            $detected = detectMediaTypeFromFilename($nouveauFichier);
            if ($detected) $typeMedia = $detected;
        }
        if (!in_array($typeMedia, ['pdf', 'video'], true)) {
            jsonResponse(false, null, 'Type de média invalide.');
        }

        if (!empty($nouveauFichier) && $nouveauFichier !== $lecon['fichier_url']) {
            $newPath = ($typeMedia === 'pdf' ? PDF_PATH : VIDEO_PATH) . $nouveauFichier;
            if (!is_file($newPath)) {
                jsonResponse(false, null, 'Fichier introuvable. Ré-uploadez le fichier.');
            }
            $dir = $lecon['type_media'] === 'pdf' ? PDF_PATH : VIDEO_PATH;
            $oldPath = $dir . $lecon['fichier_url'];
            if (file_exists($oldPath)) @unlink($oldPath);

            $stmt = $db->prepare("
                UPDATE lecons SET titre = ?, description = ?, type_media = ?, fichier_url = ? WHERE id = ?
            ");
            $stmt->execute([$titre, $description, $typeMedia, $nouveauFichier, $id]);
        } else {
            $stmt = $db->prepare("UPDATE lecons SET titre = ?, description = ?, type_media = ? WHERE id = ?");
            $stmt->execute([$titre, $description, $typeMedia, $id]);
        }

        jsonResponse(true, null, 'Leçon mise à jour.');
        break;

    // ─────────────────────────────────────────
    // SUPPRIMER UNE LEÇON
    // ─────────────────────────────────────────
    case 'delete':
        $id = (int)($_POST['id'] ?? 0);

        $lecon = verifierProprietaireLecon($db, $id, $userId);
        if (!$lecon) jsonResponse(false, null, 'Leçon introuvable ou accès refusé.');

        $stmt = $db->prepare("DELETE FROM lecons WHERE id = ?");
        $stmt->execute([$id]);

        // Supprimer le fichier physique
        $dir  = $lecon['type_media'] === 'pdf' ? PDF_PATH : VIDEO_PATH;
        $path = $dir . $lecon['fichier_url'];
        if (file_exists($path)) @unlink($path);

        jsonResponse(true, null, 'Leçon supprimée.');
        break;

    // ─────────────────────────────────────────
    // RÉORGANISER L'ORDRE DES LEÇONS (drag & drop)
    // Attend : ordre[] = tableau d'IDs dans le nouvel ordre
    // ─────────────────────────────────────────
    case 'reorder':
        $coursId = (int)($_POST['cours_id'] ?? 0);
        $ordreIds = $_POST['ordre'] ?? [];

        if (!verifierProprietaireCours($db, $coursId, $userId)) {
            jsonResponse(false, null, 'Cours introuvable ou accès refusé.');
        }
        if (!is_array($ordreIds) || empty($ordreIds)) {
            jsonResponse(false, null, 'Ordre invalide.');
        }

        $db->beginTransaction();
        try {
            foreach ($ordreIds as $position => $leconId) {
                $stmt = $db->prepare("
                    UPDATE lecons SET ordre = ?
                    WHERE id = ? AND cours_id = ?
                ");
                $stmt->execute([$position + 1, (int)$leconId, $coursId]);
            }
            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            jsonResponse(false, null, 'Erreur lors de la réorganisation.');
        }

        jsonResponse(true, null, 'Ordre mis à jour.');
        break;

    default:
        jsonResponse(false, null, 'Action inconnue.');
}