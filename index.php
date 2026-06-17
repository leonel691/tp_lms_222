<?php
// index.php — Point d'entrée, redirection selon rôle

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . url('login.php'));
    exit;
}

$redirects = [
    'enseignant' => url('enseignant/dashboard.php'),
    'etudiant'   => url('etudiant/dashboard.php'),
    'promoteur'  => url('promoteur/dashboard.php'),
];

$role = $_SESSION['role'] ?? '';
header('Location: ' . ($redirects[$role] ?? url('login.php')));
exit;