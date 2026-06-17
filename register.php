<?php
/**
 * register.php — Page d'inscription
 */

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . url());
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Créer un compte — LearnHub LMS</title>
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
    <div class="auth-brand__tagline">Rejoignez<br>la communauté<br>LearnHub.</div>
    <p class="auth-brand__sub">
      Créez votre compte en moins d'une minute et accédez à des centaines de cours en ligne.
    </p>
    <img class="auth-brand__illustration" src="<?= assetImg('auth-illustration.svg') ?>" alt="">
    <div class="auth-brand__stats">
      <div class="stat">
        <div class="stat__value">3</div>
        <div class="stat__label">Rôles</div>
      </div>
      <div class="stat">
        <div class="stat__value">100%</div>
        <div class="stat__label">Gratuit</div>
      </div>
      <div class="stat">
        <div class="stat__value">∞</div>
        <div class="stat__label">Certificats</div>
      </div>
    </div>
  </div>

  <!-- ── Panneau droit : formulaire ── -->
  <div class="auth-panel">
    <div class="auth-panel__header">
      <h1 class="auth-panel__title">Créer un compte</h1>
      <p class="auth-panel__sub">Remplissez les informations ci-dessous</p>
    </div>

    <!-- Alerte globale -->
    <div class="alert" id="form_alert" role="alert"></div>

    <form id="register_form" novalidate>

      <!-- Nom & Prénom -->
      <div class="form-group">
        <div class="form-row">
          <div>
            <label for="reg_nom">Nom</label>
            <div class="input-wrap">
              <i class="ti ti-user" aria-hidden="true"></i>
              <input type="text" id="reg_nom" name="nom" placeholder="Dupont" autocomplete="family-name" required>
            </div>
            <div class="form-error" id="reg_nom_error"></div>
          </div>
          <div>
            <label for="reg_prenom">Prénom</label>
            <div class="input-wrap">
              <i class="ti ti-user" aria-hidden="true"></i>
              <input type="text" id="reg_prenom" name="prenom" placeholder="Marie" autocomplete="given-name" required>
            </div>
            <div class="form-error" id="reg_prenom_error"></div>
          </div>
        </div>
      </div>

      <!-- Email -->
      <div class="form-group">
        <label for="reg_email">Adresse email</label>
        <div class="input-wrap">
          <i class="ti ti-mail" aria-hidden="true"></i>
          <input type="email" id="reg_email" name="email" placeholder="vous@exemple.com" autocomplete="email" required>
        </div>
        <div class="form-error" id="reg_email_error"></div>
      </div>

      <!-- Mot de passe -->
      <div class="form-group">
        <label for="reg_password">Mot de passe</label>
        <div class="input-wrap">
          <i class="ti ti-lock" aria-hidden="true"></i>
          <input
            type="password"
            id="reg_password"
            name="password"
            placeholder="Minimum 8 caractères"
            class="has-eye"
            autocomplete="new-password"
            required
          >
          <button type="button" class="btn-eye" onclick="togglePassword('reg_password', this)" aria-label="Afficher">
            <i class="ti ti-eye"></i>
          </button>
        </div>
        <!-- Barre de force -->
        <div class="password-strength">
          <div class="strength-bar"><div class="strength-fill" id="strength_fill"></div></div>
          <div class="strength-text" id="strength_text"></div>
        </div>
        <div class="form-error" id="reg_password_error"></div>
      </div>

      <!-- Confirmer le mot de passe -->
      <div class="form-group">
        <label for="reg_password_confirm">Confirmer le mot de passe</label>
        <div class="input-wrap">
          <i class="ti ti-lock-check" aria-hidden="true"></i>
          <input
            type="password"
            id="reg_password_confirm"
            name="password_confirm"
            placeholder="••••••••"
            class="has-eye"
            autocomplete="new-password"
            required
          >
          <button type="button" class="btn-eye" onclick="togglePassword('reg_password_confirm', this)" aria-label="Afficher">
            <i class="ti ti-eye"></i>
          </button>
        </div>
        <div class="form-error" id="reg_password_confirm_error"></div>
      </div>

      <!-- Sélection du rôle -->
      <div class="form-group">
        <label>Je suis…</label>
        <div class="role-selector">

          <input type="radio" name="role" id="role_etudiant" value="etudiant" class="role-option">
          <label for="role_etudiant" class="role-label">
            <i class="ti ti-school" aria-hidden="true"></i>
            Étudiant
          </label>

          <input type="radio" name="role" id="role_enseignant" value="enseignant" class="role-option">
          <label for="role_enseignant" class="role-label">
            <i class="ti ti-chalkboard" aria-hidden="true"></i>
            Enseignant
          </label>

          <input type="radio" name="role" id="role_promoteur" value="promoteur" class="role-option">
          <label for="role_promoteur" class="role-label">
            <i class="ti ti-building" aria-hidden="true"></i>
            Promoteur
          </label>

        </div>
      </div>

      <!-- Bouton inscription -->
      <button type="submit" class="btn-primary" id="register_btn">
        <div class="spinner" aria-hidden="true"></div>
        <span class="btn-text">Créer mon compte</span>
      </button>

    </form>

    <div class="auth-link">
      Déjà un compte ?
      <a href="<?= url('login.php') ?>">Se connecter</a>
    </div>
  </div>

</div>

<script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= url('assets/js/ajax.js') ?>"></script>
<script src="<?= url('assets/js/auth.js') ?>"></script>
</body>
</html>