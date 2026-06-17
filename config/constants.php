<?php
// config/constants.php — Chemins et limites du projet

define('ROOT_PATH', dirname(__DIR__));

/**
 * Détecte automatiquement le chemin de base (ex: /lms_drmessi sous XAMPP).
 * Laisse vide si le projet est à la racine du serveur web.
 */
function detectBaseUrl(): string {
    if (php_sapi_name() === 'cli' || empty($_SERVER['DOCUMENT_ROOT'])) {
        return '';
    }
    $docRoot  = realpath($_SERVER['DOCUMENT_ROOT']);
    $rootPath = realpath(ROOT_PATH);
    if ($docRoot && $rootPath && strncmp($rootPath, $docRoot, strlen($docRoot)) === 0) {
        $base = str_replace('\\', '/', substr($rootPath, strlen($docRoot)));
        return rtrim($base, '/');
    }
    // Fallback XAMPP : déduire depuis l'URL de la page (ex: /lms_drmessi/enseignant/dashboard.php)
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    foreach (['/enseignant/', '/etudiant/', '/promoteur/', '/api/', '/assets/'] as $segment) {
        $pos = strpos($script, $segment);
        if ($pos !== false) {
            return substr($script, 0, $pos);
        }
    }
    $base = dirname($script);
    return ($base === '/' || $base === '\\') ? '' : $base;
}

define('BASE_URL', detectBaseUrl());
define('UPLOAD_PATH',  ROOT_PATH . '/uploads/');
define('PDF_PATH',     UPLOAD_PATH . 'pdf/');
define('VIDEO_PATH',   UPLOAD_PATH . 'videos/');
define('COVER_PATH',   UPLOAD_PATH . 'covers/');
define('CERT_PATH',    UPLOAD_PATH . 'certificats/');

define('MAX_PDF_SIZE',   20 * 1024 * 1024);   // 20 Mo
define('MAX_VIDEO_SIZE', 38 * 1024 * 1024);   // 38 Mo (limite php.ini XAMPP ~40M)
define('MAX_COVER_SIZE', 2 * 1024 * 1024);    // 2 Mo

define('ALLOWED_PDF',   ['application/pdf', 'application/x-pdf']);
define('ALLOWED_VIDEO', ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime', 'video/x-msvideo', 'video/x-m4v']);
define('ALLOWED_IMG',   ['image/jpeg', 'image/pjpeg', 'image/png', 'image/x-png', 'image/webp', 'image/gif']);

define('EXT_PDF',   ['pdf']);
define('EXT_VIDEO', ['mp4', 'webm', 'ogg', 'mov', 'avi', 'mkv']);
define('EXT_IMG',   ['jpg', 'jpeg', 'png', 'webp', 'gif']);

define('NOTE_PASSAGE_DEFAULT', 50); // % minimum pour valider