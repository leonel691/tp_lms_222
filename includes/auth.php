<?php
// includes/auth.php — Vérification de session et de rôle

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/functions.php';

/**
 * Redirige vers login si non connecté.
 * $role : 'enseignant' | 'etudiant' | 'promoteur' | null (tous rôles)
 */
function requireAuth(?string $role = null): void {
    refreshUserSession();

    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . url('login.php'));
        exit;
    }
    if ($role !== null && ($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        die('Accès interdit.');
    }
}

/** Retourne l'utilisateur courant depuis la session */
function currentUser(): array {
    return [
        'id'     => $_SESSION['user_id']  ?? null,
        'nom'    => $_SESSION['nom']      ?? '',
        'prenom' => $_SESSION['prenom']   ?? '',
        'email'  => $_SESSION['email']    ?? '',
        'role'   => $_SESSION['role']     ?? '',
    ];
}