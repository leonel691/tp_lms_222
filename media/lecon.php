<?php
/**
 * media/lecon.php — Diffusion sécurisée des PDF et vidéos de leçon
 * Supporte les requêtes Range (lecture vidéo avec avance rapide)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Accès refusé.');
}

$leconId = (int)($_GET['id'] ?? 0);
if ($leconId <= 0) {
    http_response_code(404);
    exit('Leçon introuvable.');
}

$db = getDB();
$stmt = $db->prepare("
    SELECT l.*, c.statut AS cours_statut, c.enseignant_id
    FROM lecons l
    JOIN cours c ON c.id = l.cours_id
    WHERE l.id = ? AND l.actif = 1
");
$stmt->execute([$leconId]);
$lecon = $stmt->fetch();

if (!$lecon || $lecon['cours_statut'] !== 'publie') {
    http_response_code(404);
    exit('Leçon introuvable.');
}

$role   = $_SESSION['role'] ?? '';
$userId = (int)$_SESSION['user_id'];

if ($role === 'enseignant' && (int)$lecon['enseignant_id'] !== $userId) {
    http_response_code(403);
    exit('Accès refusé.');
}

if ($role === 'etudiant') {
    $stmt = $db->prepare("SELECT id FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
    $stmt->execute([$userId, $lecon['cours_id']]);
    if (!$stmt->fetch()) {
        $stmt = $db->prepare("INSERT INTO inscriptions (etudiant_id, cours_id, date_inscription, statut) VALUES (?, ?, NOW(), 'en_cours')");
        $stmt->execute([$userId, $lecon['cours_id']]);
    }
}

$filePath = resolveLeconFilePath($lecon);
if (!$filePath) {
    http_response_code(404);
    exit('Fichier introuvable sur le serveur.');
}

$detected = detectMediaTypeFromFilename(basename($filePath));
if ($detected && $detected !== $lecon['type_media']) {
    $stmt = $db->prepare("UPDATE lecons SET type_media = ? WHERE id = ?");
    $stmt->execute([$detected, $leconId]);
    $lecon['type_media'] = $detected;
}

$mime     = mediaMimeType(basename($filePath), $lecon['type_media']);
$fileSize = filesize($filePath);

header('Content-Type: ' . $mime);
header('Accept-Ranges: bytes');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');

$start  = 0;
$end    = $fileSize - 1;
$length = $fileSize;

if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
    if ($m[1] !== '') $start = (int)$m[1];
    if ($m[2] !== '') $end   = (int)$m[2];
    if ($end >= $fileSize) $end = $fileSize - 1;
    if ($start > $end) {
        http_response_code(416);
        header("Content-Range: bytes */$fileSize");
        exit;
    }
    $length = $end - $start + 1;
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$fileSize");
}

header('Content-Length: ' . $length);

$fp = fopen($filePath, 'rb');
if ($fp === false) {
    http_response_code(500);
    exit('Erreur de lecture.');
}

if ($start > 0) fseek($fp, $start);

$bufferSize = 8192;
$bytesLeft  = $length;
while ($bytesLeft > 0 && !feof($fp)) {
    $read = ($bytesLeft > $bufferSize) ? $bufferSize : $bytesLeft;
    echo fread($fp, $read);
    $bytesLeft -= $read;
    if (connection_aborted()) break;
}
fclose($fp);
exit;
