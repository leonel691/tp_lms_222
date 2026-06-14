<?php
/**
 * api/upload.php — Upload sécurisé de fichiers (PDF, vidéo, image de couverture)
 * Actions : upload_pdf | upload_video | upload_cover
 * Réservé aux enseignants (cover aussi promoteurs pour leurs modules)
 *
 * SÉCURITÉ :
 * - Vérification du type MIME réel (finfo), pas seulement de l'extension
 * - Taille max par type
 * - Nom de fichier généré aléatoirement (jamais le nom original)
 * - Stockage hors-webroot exécutable (uploads/.htaccess bloque PHP)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAjax()) { http_response_code(403); jsonResponse(false, null, 'Accès direct interdit.'); }
if (!isset($_SESSION['user_id'])) { jsonResponse(false, null, 'Non authentifié.'); }

$action = $_POST['action'] ?? '';
$role   = $_SESSION['role'];
$userId = $_SESSION['user_id'];

/**
 * Valide et déplace un fichier uploadé.
 *
 * @param string $fieldName     Nom du champ $_FILES
 * @param array  $allowedMimes  Types MIME autorisés
 * @param int    $maxSize       Taille max en octets
 * @param string $destDir       Dossier de destination (avec slash final)
 * @return array ['filename' => string, 'original' => string, 'size' => int]
 */
function validerEtDeplacerFichier(string $fieldName, array $allowedMimes, int $maxSize, string $destDir): array {

    if (!isset($_FILES[$fieldName])) {
        jsonResponse(false, null, 'Aucun fichier reçu.');
    }

    $file = $_FILES[$fieldName];

    // ── Vérification des erreurs d'upload PHP ──
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $erreurs = [
            UPLOAD_ERR_INI_SIZE   => 'Le fichier dépasse la taille maximale autorisée par le serveur.',
            UPLOAD_ERR_FORM_SIZE  => 'Le fichier dépasse la taille maximale du formulaire.',
            UPLOAD_ERR_PARTIAL    => 'Le fichier n\'a été que partiellement téléchargé.',
            UPLOAD_ERR_NO_FILE    => 'Aucun fichier n\'a été sélectionné.',
            UPLOAD_ERR_NO_TMP_DIR => 'Erreur serveur : dossier temporaire manquant.',
            UPLOAD_ERR_CANT_WRITE => 'Erreur serveur : impossible d\'écrire le fichier.',
        ];
        jsonResponse(false, null, $erreurs[$file['error']] ?? 'Erreur d\'upload inconnue.');
    }

    // ── Vérification de la taille ──
    if ($file['size'] > $maxSize) {
        $maxMo = round($maxSize / (1024 * 1024));
        jsonResponse(false, null, "Le fichier est trop volumineux (max {$maxMo} Mo).");
    }

    if ($file['size'] === 0) {
        jsonResponse(false, null, 'Le fichier est vide.');
    }

    // ── Vérification du type MIME RÉEL (pas l'extension envoyée par le client) ──
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!in_array($mimeType, $allowedMimes, true)) {
        jsonResponse(false, null, "Type de fichier non autorisé ({$mimeType}). Types acceptés : " . implode(', ', $allowedMimes));
    }

    // ── Génération d'un nom de fichier sécurisé et unique ──
    $filename = generateFilename($file['name']);
    $destPath = $destDir . $filename;

    // ── Vérifier/créer le dossier de destination ──
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    // ── Déplacement du fichier (move_uploaded_file empêche les attaques par chemin) ──
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        jsonResponse(false, null, 'Erreur lors de l\'enregistrement du fichier.');
    }

    return [
        'filename' => $filename,
        'original' => sanitize($file['name']),
        'size'     => $file['size'],
        'mime'     => $mimeType,
    ];
}

switch ($action) {

    // ─────────────────────────────────────────
    // UPLOAD D'UN PDF (leçon)
    // ─────────────────────────────────────────
    case 'upload_pdf':
        requireAuth('enseignant');

        $result = validerEtDeplacerFichier('fichier', ALLOWED_PDF, MAX_PDF_SIZE, PDF_PATH);

        jsonResponse(true, [
            'fichier_url' => $result['filename'],
            'nom_original' => $result['original'],
            'taille' => $result['size'],
            'type_media' => 'pdf',
        ], 'PDF téléchargé avec succès.');
        break;

    // ─────────────────────────────────────────
    // UPLOAD D'UNE VIDÉO (leçon)
    // ─────────────────────────────────────────
    case 'upload_video':
        requireAuth('enseignant');

        $result = validerEtDeplacerFichier('fichier', ALLOWED_VIDEO, MAX_VIDEO_SIZE, VIDEO_PATH);

        jsonResponse(true, [
            'fichier_url' => $result['filename'],
            'nom_original' => $result['original'],
            'taille' => $result['size'],
            'type_media' => 'video',
        ], 'Vidéo téléchargée avec succès.');
        break;

    // ─────────────────────────────────────────
    // UPLOAD D'UNE IMAGE DE COUVERTURE (cours ou module)
    // Réservé aux enseignants et promoteurs
    // ─────────────────────────────────────────
    case 'upload_cover':
        if (!in_array($role, ['enseignant', 'promoteur'], true)) {
            jsonResponse(false, null, 'Action non autorisée.');
        }

        $result = validerEtDeplacerFichier('fichier', ALLOWED_IMG, MAX_COVER_SIZE, COVER_PATH);

        // Si un ID de cours/module est fourni, mettre à jour directement la BDD
        $coursId  = (int)($_POST['cours_id']  ?? 0);
        $moduleId = (int)($_POST['module_id'] ?? 0);

        if ($coursId > 0 && $role === 'enseignant') {
            $db = getDB();
            // Vérifier la propriété + récupérer l'ancienne image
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
            'url'         => '/uploads/covers/' . $result['filename'],
        ], 'Image téléchargée avec succès.');
        break;

    default:
        jsonResponse(false, null, 'Action inconnue.');
}