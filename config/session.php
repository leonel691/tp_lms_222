<?php
/**
 * config/session.php — Sessions sécurisées, isolées par dossier du projet
 *
 * Chaque installation (ex: /lms_db, /lms_drmessi) a son propre cookie de session
 * pour éviter qu'une connexion écrase le rôle d'un autre compte sur localhost.
 */

require_once __DIR__ . '/constants.php';

if (session_status() === PHP_SESSION_NONE) {

    session_name('LMS_LEARNHUB');

    $cookiePath = (BASE_URL !== '') ? BASE_URL . '/' : '/';

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookiePath,
        'domain'   => '',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_only_cookies', 1);

    session_start();
}

// Régénérer l'ID périodiquement (sans supprimer les données de session)
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} elseif (time() - $_SESSION['created'] > 1800) {
    session_regenerate_id(false);
    $_SESSION['created'] = time();
}
