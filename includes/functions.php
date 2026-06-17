<?php
// includes/functions.php — Fonctions utilitaires globales

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/images.php';

/** Construit une URL absolue compatible sous-dossier XAMPP */
function url(string $path = ''): string {
    $path = ltrim($path, '/');
    if ($path === '') {
        return BASE_URL !== '' ? BASE_URL . '/' : '/';
    }
    return (BASE_URL !== '' ? BASE_URL : '') . '/' . $path;
}

/** Libellé et classe CSS pour le statut d'inscription module */
function statutModuleBadge(string $statut): array {
    switch ($statut) {
        case 'valide':
            return ['class' => 'badge--success', 'label' => 'Validé'];
        case 'echoue':
            return ['class' => 'badge--danger', 'label' => 'Échoué'];
        default:
            return ['class' => 'badge--info', 'label' => 'En cours'];
    }
}

/** Réponse JSON pour les endpoints AJAX */
function jsonResponse(bool $success, $data = null, string $message = ''): void {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'data' => $data, 'message' => $message]);
    exit;
}

/** Nettoyage des entrées utilisateur */
function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/** Génère un nom de fichier unique sécurisé */
function generateFilename(string $originalName): string {
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    return bin2hex(random_bytes(16)) . '.' . $ext;
}

/** Vérifie qu'une requête est bien une requête AJAX */
function isAjax(): bool {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Crée les dossiers d'upload et vérifie qu'ils sont inscriptibles.
 * Retourne null si OK, sinon un message d'erreur.
 */
function ensureUploadDirectories(): ?string {
    $dirs = [UPLOAD_PATH, PDF_PATH, VIDEO_PATH, COVER_PATH, CERT_PATH];

    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0777, true) && !is_dir($dir)) {
                return "Impossible de créer le dossier : $dir";
            }
        }
        if (!is_writable($dir)) {
            @chmod($dir, 0777);
            if (!is_writable($dir)) {
                return "Le dossier n'est pas accessible en écriture : $dir";
            }
        }
    }

    return null;
}

/**
 * Valide le type MIME d'un fichier (compatible Windows/XAMPP).
 * Accepte aussi application/octet-stream si l'extension correspond.
 */
function isAllowedMime(string $mimeType, string $originalName, array $allowedMimes, array $allowedExtensions = []): bool {
    if (in_array($mimeType, $allowedMimes, true)) {
        return true;
    }

    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext && in_array($ext, $allowedExtensions, true)) {
        $fallbackMimes = ['application/octet-stream', 'binary/octet-stream', 'application/x-empty'];
        if (in_array($mimeType, $fallbackMimes, true)) {
            return true;
        }
    }

    return false;
}

/** Recharge nom, email et rôle depuis la BDD (évite session corrompue) */
function refreshUserSession(): void {
    if (!isset($_SESSION['user_id'])) {
        return;
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id, nom, prenom, email, role, actif FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || !(int)$user['actif']) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        return;
    }

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['nom']     = $user['nom'];
    $_SESSION['prenom']  = $user['prenom'];
    $_SESSION['email']   = $user['email'];
    $_SESSION['role']    = $user['role'];
}

/** Calcule la progression d'un étudiant dans un cours (en %) */
function calculerProgression(int $etudiantId, int $coursId): float {
    $db = getDB();

    // Total de leçons actives du cours
    $stmt = $db->prepare("SELECT COUNT(*) FROM lecons WHERE cours_id = ? AND actif = 1");
    $stmt->execute([$coursId]);
    $total = (int) $stmt->fetchColumn();

    if ($total === 0) return 0.0;

    // Leçons complétées par l'étudiant
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM progression_lecons pl
        JOIN lecons l ON l.id = pl.lecon_id
        WHERE pl.etudiant_id = ? AND l.cours_id = ? AND pl.statut = 'complete'
    ");
    $stmt->execute([$etudiantId, $coursId]);
    $completees = (int) $stmt->fetchColumn();

    return round(($completees / $total) * 100, 1);
}

/** Détecte le type média à partir du nom de fichier */
function detectMediaTypeFromFilename(string $filename): ?string {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (in_array($ext, EXT_VIDEO, true)) return 'video';
    if (in_array($ext, EXT_PDF, true)) return 'pdf';
    return null;
}

/** MIME type pour un fichier leçon */
function mediaMimeType(string $filename, string $typeMedia = ''): string {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $map = [
        'pdf'  => 'application/pdf',
        'mp4'  => 'video/mp4',
        'webm' => 'video/webm',
        'ogg'  => 'video/ogg',
        'ogv'  => 'video/ogg',
        'mov'  => 'video/quicktime',
        'avi'  => 'video/x-msvideo',
        'mkv'  => 'video/x-matroska',
    ];
    if (isset($map[$ext])) return $map[$ext];
    return $typeMedia === 'video' ? 'video/mp4' : 'application/pdf';
}

/** Chemin physique d'un fichier leçon (corrige type_media / dossier incohérent) */
function resolveLeconFilePath(array $lecon): ?string {
    $filename = basename($lecon['fichier_url'] ?? '');
    if ($filename === '') return null;

    $candidates = [];
    if (($lecon['type_media'] ?? '') === 'pdf') {
        $candidates[] = PDF_PATH . $filename;
    } elseif (($lecon['type_media'] ?? '') === 'video') {
        $candidates[] = VIDEO_PATH . $filename;
    }
    $candidates[] = PDF_PATH . $filename;
    $candidates[] = VIDEO_PATH . $filename;

    foreach (array_unique($candidates) as $path) {
        if (is_file($path)) return $path;
    }
    return null;
}

/** URL publique pour lire le média d'une leçon */
function leconMediaUrl(int $leconId): string {
    return url('media/lecon.php?id=' . $leconId);
}