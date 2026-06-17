<?php
/**
 * api/auth.php — Endpoint AJAX pour l'authentification
 * Actions : login | register | check_session
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

// Vérifier que c'est une requête AJAX
if (!isAjax()) {
    http_response_code(403);
    jsonResponse(false, null, 'Accès direct interdit.');
}

// Récupérer l'action
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ─────────────────────────────────────────
    // CONNEXION
    // ─────────────────────────────────────────
    case 'login':
        $email    = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            jsonResponse(false, null, 'Email et mot de passe requis.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(false, null, 'Email invalide.');
        }

        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND actif = 1 LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            jsonResponse(false, null, 'Email ou mot de passe incorrect.');
        }

        // Régénérer l'ID de session après connexion (protection fixation)
        session_regenerate_id(false);

        // Stocker les infos en session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nom']     = $user['nom'];
        $_SESSION['prenom']  = $user['prenom'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['created'] = time();

        // Définir la redirection selon le rôle
        $redirects = [
            'enseignant' => url('enseignant/dashboard.php'),
            'etudiant'   => url('etudiant/dashboard.php'),
            'promoteur'  => url('promoteur/dashboard.php'),
        ];

        jsonResponse(true, [
            'redirect' => $redirects[$user['role']] ?? url(),
            'role'     => $user['role'],
            'prenom'   => $user['prenom'],
        ], 'Connexion réussie.');
        break;

    // ─────────────────────────────────────────
    // INSCRIPTION
    // ─────────────────────────────────────────
    case 'register':
        $nom      = sanitize($_POST['nom']      ?? '');
        $prenom   = sanitize($_POST['prenom']   ?? '');
        $email    = sanitize($_POST['email']    ?? '');
        $password = $_POST['password']           ?? '';
        $confirm  = $_POST['password_confirm']   ?? '';
        $role     = sanitize($_POST['role']      ?? '');

        // Validation champs obligatoires
        if (empty($nom) || empty($prenom) || empty($email) || empty($password) || empty($role)) {
            jsonResponse(false, null, 'Tous les champs sont obligatoires.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(false, null, 'Adresse email invalide.');
        }

        if (strlen($password) < 8) {
            jsonResponse(false, null, 'Le mot de passe doit contenir au moins 8 caractères.');
        }

        if ($password !== $confirm) {
            jsonResponse(false, null, 'Les mots de passe ne correspondent pas.');
        }

        $rolesAutorises = ['enseignant', 'etudiant', 'promoteur'];
        if (!in_array($role, $rolesAutorises, true)) {
            jsonResponse(false, null, 'Rôle invalide.');
        }

        $db = getDB();

        // Vérifier si l'email existe déjà
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            jsonResponse(false, null, 'Cette adresse email est déjà utilisée.');
        }

        // Hasher le mot de passe (bcrypt, coût 12)
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Insérer l'utilisateur
        $stmt = $db->prepare("
            INSERT INTO users (nom, prenom, email, password_hash, role, actif, created_at)
            VALUES (?, ?, ?, ?, ?, 1, NOW())
        ");
        $stmt->execute([$nom, $prenom, $email, $hash, $role]);
        $newId = $db->lastInsertId();

        // Connecter automatiquement après inscription
        session_regenerate_id(false);
        $_SESSION['user_id'] = $newId;
        $_SESSION['nom']     = $nom;
        $_SESSION['prenom']  = $prenom;
        $_SESSION['email']   = $email;
        $_SESSION['role']    = $role;
        $_SESSION['created'] = time();

        $redirects = [
            'enseignant' => url('enseignant/dashboard.php'),
            'etudiant'   => url('etudiant/dashboard.php'),
            'promoteur'  => url('promoteur/dashboard.php'),
        ];

        jsonResponse(true, [
            'redirect' => $redirects[$role] ?? url(),
            'role'     => $role,
            'prenom'   => $prenom,
        ], 'Compte créé avec succès.');
        break;

    // ─────────────────────────────────────────
    // VÉRIFICATION DE SESSION (pour SPA-like)
    // ─────────────────────────────────────────
    case 'check_session':
        refreshUserSession();
        if (isset($_SESSION['user_id'])) {
            jsonResponse(true, [
                'user_id' => $_SESSION['user_id'],
                'role'    => $_SESSION['role'],
                'prenom'  => $_SESSION['prenom'],
            ]);
        } else {
            jsonResponse(false, null, 'Non connecté.');
        }
        break;

    default:
        jsonResponse(false, null, 'Action inconnue.');
}