<?php
/**
 * login.php — Page de connexion
 * Redirige automatiquement si déjà connecté
 */

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

if (isset($_SESSION['user_id'])) {
    $redirects = [
        'enseignant' => url('enseignant/dashboard.php'),
        'etudiant'   => url('etudiant/dashboard.php'),
        'promoteur'  => url('promoteur/dashboard.php'),
    ];
    header('Location: ' . ($redirects[$_SESSION['role']] ?? url()));
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion — LearnHub LMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
  <link rel="stylesheet" href="<?= url('assets/css/auth.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/visuals.css') ?>">
</head>
<body>

<div class="auth-layout">

  <!-- ── Panneau gauche : branding ── -->
  <div class="auth-brand">
    <div class="auth-brand__logo">Learn<span>Hub</span></div>
    <div class="auth-brand__tagline">Apprenez.<br>Progressez.<br>Réussissez.</div>
    <p class="auth-brand__sub">
      La plateforme de formation en ligne pensée pour les enseignants, étudiants et promoteurs.
    </p>
    <img class="auth-brand__illustration" src="<?= assetImg('auth-illustration.svg') ?>" alt="">
    <div class="auth-brand__stats">
      <div class="stat">
        <div class="stat__value">500+</div>
        <div class="stat__label">Cours</div>
      </div>
      <div class="stat">
        <div class="stat__value">12k</div>
        <div class="stat__label">Étudiants</div>
      </div>
      <div class="stat">
        <div class="stat__value">98%</div>
        <div class="stat__label">Satisfaction</div>
      </div>
    </div>
  </div>

  <!-- ── Panneau droit : formulaire ── -->
  <div class="auth-panel">
    <div class="auth-panel__header">
      <h1 class="auth-panel__title">Bon retour</h1>
      <p class="auth-panel__sub">Connectez-vous à votre espace LearnHub</p>
    </div>

    <!-- Alerte globale -->
    <div class="alert" id="form_alert" role="alert"></div>

    <form id="login_form" novalidate>

      <!-- Email -->
      <div class="form-group">
        <label for="login_email">Adresse email</label>
        <div class="input-wrap">
          <i class="ti ti-mail" aria-hidden="true"></i>
          <input
            type="email"
            id="login_email"
            name="email"
            placeholder="vous@exemple.com"
            autocomplete="email"
            required
          >
        </div>
        <div class="form-error" id="login_email_error"></div>
      </div>

      <!-- Mot de passe -->
      <div class="form-group">
        <label for="login_password">Mot de passe</label>
        <div class="input-wrap">
          <i class="ti ti-lock" aria-hidden="true"></i>
          <input
            type="password"
            id="login_password"
            name="password"
            placeholder="••••••••"
            class="has-eye"
            autocomplete="current-password"
            required
          >
          <button
            type="button"
            class="btn-eye"
            onclick="togglePassword('login_password', this)"
            aria-label="Afficher le mot de passe"
          >
            <i class="ti ti-eye"></i>
          </button>
        </div>
        <div class="form-error" id="login_password_error"></div>
      </div>

      <!-- Bouton connexion -->
      <button type="submit" class="btn-primary" id="login_btn">
        <div class="spinner" aria-hidden="true"></div>
        <span class="btn-text">Se connecter</span>
      </button>

    </form>

    <div class="auth-link">
      Pas encore de compte ?
      <a href="<?= url('register.php') ?>">Créer un compte</a>
    </div>
  </div>

</div>

<script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= url('assets/js/ajax.js') ?>"></script>
<script src="<?= url('assets/js/auth.js') ?>"></script>
</body>
</html>