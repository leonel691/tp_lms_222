<?php
// config/constants.php — Chemins et limites du projet

define('ROOT_PATH',    dirname(__DIR__));
define('UPLOAD_PATH',  ROOT_PATH . '/uploads/');
define('PDF_PATH',     UPLOAD_PATH . 'pdf/');
define('VIDEO_PATH',   UPLOAD_PATH . 'videos/');
define('COVER_PATH',   UPLOAD_PATH . 'covers/');
define('CERT_PATH',    UPLOAD_PATH . 'certificats/');

define('MAX_PDF_SIZE',   20 * 1024 * 1024);   // 20 Mo
define('MAX_VIDEO_SIZE', 200 * 1024 * 1024);  // 200 Mo
define('MAX_COVER_SIZE', 2 * 1024 * 1024);    // 2 Mo

define('ALLOWED_PDF',   ['application/pdf']);
define('ALLOWED_VIDEO', ['video/mp4', 'video/webm', 'video/ogg']);
define('ALLOWED_IMG',   ['image/jpeg', 'image/png', 'image/webp']);

define('NOTE_PASSAGE_DEFAULT', 50); // % minimum pour valider