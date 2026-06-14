<?php
// config/session.php — Paramètres de session sécurisés

ini_set('session.cookie_httponly', 1);   // Inaccessible via JS
ini_set('session.cookie_secure', 0);     // Mettre à 1 en HTTPS
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

session_start();

// Régénérer l'ID de session périodiquement
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} elseif (time() - $_SESSION['created'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}