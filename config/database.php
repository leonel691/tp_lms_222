<?php
// config/database.php — Connexion PDO à lms_db

define('DB_HOST', 'localhost');
define('DB_NAME', 'lms_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function dbConnectionErrorMessage(PDOException $e): string {
    $code = (int) $e->getCode();
    $msg  = $e->getMessage();
    if ($code === 2002 || str_contains($msg, 'Connection refused') || str_contains($msg, 'No such file or directory')) {
        return 'MySQL n\'est pas démarré. Ouvrez le panneau XAMPP et cliquez sur « Start » à côté de MySQL.';
    }
    if ($code === 1049 || str_contains($msg, 'Unknown database')) {
        return 'La base « lms_db » est introuvable. Importez le fichier database/lms_db.sql dans phpMyAdmin.';
    }
    return 'Impossible de se connecter à la base de données. Vérifiez que MySQL est démarré dans XAMPP.';
}

function reportDbError(PDOException $e): void {
    $message = dbConnectionErrorMessage($e);
    $isApi   = !empty($_SERVER['REQUEST_URI']) && str_contains($_SERVER['REQUEST_URI'], '/api/');
    $isAjax  = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    if ($isApi || $isAjax) {
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'data' => null, 'message' => $message]);
        exit;
    }

    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Base de données</title></head><body style="font-family:sans-serif;max-width:520px;margin:80px auto;padding:0 20px">';
    echo '<h1>Service temporairement indisponible</h1>';
    echo '<p>' . htmlspecialchars($message) . '</p>';
    echo '</body></html>';
    exit;
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            reportDbError($e);
        }
    }
    return $pdo;
}