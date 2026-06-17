<?php
/**
 * api/upload.php — Upload sécurisé de fichiers (PDF, vidéo, image de couverture)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAjax()) { http_response_code(403); jsonResponse(false, null, 'Accès direct interdit.'); }

refreshUserSession();
if (!isset($_SESSION['user_id'])) { jsonResponse(false, null, 'Non authentifié.'); }

$dirError = ensureUploadDirectories();
if ($dirError !== null) {
    jsonResponse(false, null, $dirError);
}

$action = $_POST['action'] ?? '';
$role   = $_SESSION['role'] ?? '';
$userId = (int)$_SESSION['user_id'];

/**
 * Valide et déplace un fichier uploadé.
 */
function validerEtDeplacerFichier(string $fieldName, array $allowedMimes, array $allowedExtensions, int $maxSize, string $destDir): array {

    if (!isset($_FILES[$fieldName])) {
        jsonResponse(false, null, 'Aucun fichier reçu.');
    }

    $file = $_FILES[$fieldName];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $erreurs = [
            UPLOAD_ERR_INI_SIZE   => 'Le fichier dépasse la taille maximale autorisée par le serveur (php.ini).',
            UPLOAD_ERR_FORM_SIZE  => 'Le fichier dépasse la taille maximale du formulaire.',
            UPLOAD_ERR_PARTIAL    => 'Le fichier n\'a été que partiellement téléchargé.',
            UPLOAD_ERR_NO_FILE    => 'Aucun fichier n\'a été sélectionné.',
            UPLOAD_ERR_NO_TMP_DIR => 'Erreur serveur : dossier temporaire manquant.',
            UPLOAD_ERR_CANT_WRITE => 'Erreur serveur : impossible d\'écrire le fichier temporaire.',
        ];
        jsonResponse(false, null, $erreurs[$file['error']] ?? 'Erreur d\'upload inconnue.');
    }

    if ($file['size'] > $maxSize) {
        $maxMo = round($maxSize / (1024 * 1024));
        jsonResponse(false, null, "Le fichier est trop volumineux (max {$maxMo} Mo).");
    }

    if ($file['size'] === 0) {
        jsonResponse(false, null, 'Le fichier est vide.');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        jsonResponse(false, null, 'Fichier uploadé invalide.');
    }

    $mimeType = 'application/octet-stream';
    if (function_exists('finfo_open')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->file($file['tmp_name']);
        if ($detected) {
            $mimeType = $detected;
        }
    }

    if (!isAllowedMime($mimeType, $file['name'], $allowedMimes, $allowedExtensions)) {
        jsonResponse(false, null, "Type de fichier non autorisé ({$mimeType}). Extensions acceptées : " . implode(', ', $allowedExtensions));
    }

    $filename = generateFilename($file['name']);
    $destPath = $destDir . $filename;

    if (!is_dir($destDir)) {
        @mkdir($destDir, 0777, true);
    }

    if (!is_writable($destDir)) {
        @chmod($destDir, 0777);
    }

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $detail = '';
        if (!is_writable($destDir)) {
            $detail = ' Le dossier uploads n\'a pas les permissions d\'écriture.';
        }
        jsonResponse(false, null, 'Erreur lors de l\'enregistrement du fichier.' . $detail);
    }

    @chmod($destPath, 0644);

    return [
        'filename' => $filename,
        'original' => sanitize($file['name']),
        'size'     => $file['size'],
        'mime'     => $mimeType,
    ];
}

switch ($action) {

    case 'upload_pdf':
        requireAuth('enseignant');
        $result = validerEtDeplacerFichier('fichier', ALLOWED_PDF, EXT_PDF, MAX_PDF_SIZE, PDF_PATH);
        jsonResponse(true, [
            'fichier_url'  => $result['filename'],
            'nom_original' => $result['original'],
            'taille'       => $result['size'],
            'type_media'   => 'pdf',
        ], 'PDF téléchargé avec succès.');
        break;

    case 'upload_video':
        requireAuth('enseignant');
        $result = validerEtDeplacerFichier('fichier', ALLOWED_VIDEO, EXT_VIDEO, MAX_VIDEO_SIZE, VIDEO_PATH);
        jsonResponse(true, [
            'fichier_url'  => $result['filename'],
            'nom_original' => $result['original'],
            'taille'       => $result['size'],
            'type_media'   => 'video',
        ], 'Vidéo téléchargée avec succès.');
        break;

    case 'upload_cover':
        if (!in_array($role, ['enseignant', 'promoteur'], true)) {
            jsonResponse(false, null, 'Action non autorisée.');
        }

        $result = validerEtDeplacerFichier('fichier', ALLOWED_IMG, EXT_IMG, MAX_COVER_SIZE, COVER_PATH);

        $coursId  = (int)($_POST['cours_id']  ?? 0);
        $moduleId = (int)($_POST['module_id'] ?? 0);

        if ($coursId > 0 && $role === 'enseignant') {
            $db = getDB();
            $stmt = $db->prepare("SELECT image_couverture FROM cours WHERE id = ? AND enseignant_id = ?");
            $stmt->execute([$coursId, $userId]);
            $ancien = $stmt->fetch();

            if ($ancien) {
                $stmt = $db->prepare("UPDATE cours SET image_couverture = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$result['filename'], $coursId]);

                if (!empty($ancien['image_couverture'])) {
                    @unlink(COVER_PATH . $ancien['image_couverture']);
                }
            }
        }

        if ($moduleId > 0 && $role === 'promoteur') {
            $db = getDB();
            $stmt = $db->prepare("SELECT image_couverture FROM modules WHERE id = ? AND promoteur_id = ?");
            $stmt->execute([$moduleId, $userId]);
            $ancien = $stmt->fetch();

            if ($ancien) {
                $stmt = $db->prepare("UPDATE modules SET image_couverture = ? WHERE id = ?");
                $stmt->execute([$result['filename'], $moduleId]);

                if (!empty($ancien['image_couverture'])) {
                    @unlink(COVER_PATH . $ancien['image_couverture']);
                }
            }
        }

        jsonResponse(true, [
            'fichier_url' => $result['filename'],
            'url'         => url('uploads/covers/' . $result['filename']),
        ], 'Image téléchargée avec succès.');
        break;

    default:
        jsonResponse(false, null, 'Action inconnue.');
}
