<?php
// index.php — Point d'entrée, redirection selon rôle

require_once 'config/session.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

// Redirection vers le bon dashboard selon le rôle
$redirects = [
    'enseignant' => '/enseignant/dashboard.php',
    'etudiant'   => '/etudiant/dashboard.php',
    'promoteur'  => '/promoteur/dashboard.php',
];

$role = $_SESSION['role'] ?? '';
header('Location: ' . ($redirects[$role] ?? '/login.php'));
exit;