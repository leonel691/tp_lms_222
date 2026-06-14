// assets/js/auth.js — Logique client pour login et register

// ─────────────────────────────────────────────
// UTILITAIRES
// ─────────────────────────────────────────────

/** Affiche ou masque un message d'erreur sous un champ */
function setFieldError(fieldId, message) {
  const field = document.getElementById(fieldId);
  const error = document.getElementById(fieldId + '_error');
  if (!field) return;
  if (message) {
    field.classList.add('error');
    field.classList.remove('valid');
    if (error) { error.textContent = message; error.classList.add('visible'); }
  } else {
    field.classList.remove('error');
    field.classList.add('valid');
    if (error) { error.classList.remove('visible'); }
  }
}

/** Affiche une alerte globale dans le formulaire */
function showAlert(type, message) {
  const alert = document.getElementById('form_alert');
  if (!alert) return;
  alert.className = `alert alert--${type} visible`;
  alert.innerHTML = `<i class="ti ti-${type === 'error' ? 'alert-circle' : 'circle-check'}"></i> ${message}`;
}

function hideAlert() {
  const alert = document.getElementById('form_alert');
  if (alert) alert.className = 'alert';
}

/** Active/désactive le bouton de soumission avec spinner */
function setLoading(btn, loading) {
  btn.disabled = loading;
  btn.classList.toggle('loading', loading);
}

/** Toggle visibilité mot de passe */
function togglePassword(inputId, btn) {
  const input = document.getElementById(inputId);
  const icon  = btn.querySelector('i');
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'ti ti-eye-off';
  } else {
    input.type = 'password';
    icon.className = 'ti ti-eye';
  }
}

// ─────────────────────────────────────────────
// FORCE DU MOT DE PASSE
// ─────────────────────────────────────────────

function checkPasswordStrength(password) {
  let score = 0;
  if (password.length >= 8)  score++;
  if (password.length >= 12) score++;
  if (/[A-Z]/.test(password)) score++;
  if (/[0-9]/.test(password)) score++;
  if (/[^A-Za-z0-9]/.test(password)) score++;

  const levels = [
    { label: '', color: '' },
    { label: 'Très faible', color: '#EF4444' },
    { label: 'Faible',      color: '#F97316' },
    { label: 'Moyen',       color: '#EAB308' },
    { label: 'Fort',        color: '#10B981' },
    { label: 'Très fort',   color: '#059669' },
  ];

  const fill = document.getElementById('strength_fill');
  const text = document.getElementById('strength_text');
  if (!fill || !text) return;

  const level = levels[score] || levels[0];
  fill.style.width    = (score * 20) + '%';
  fill.style.background = level.color;
  text.textContent    = level.label;
  text.style.color    = level.color;
}

// ─────────────────────────────────────────────
// FORMULAIRE LOGIN
// ─────────────────────────────────────────────

const loginForm = document.getElementById('login_form');
if (loginForm) {
  loginForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    hideAlert();

    const btn      = document.getElementById('login_btn');
    const email    = document.getElementById('login_email').value.trim();
    const password = document.getElementById('login_password').value;

    // Validation côté client
    let valid = true;
    if (!email) { setFieldError('login_email', 'Email requis.'); valid = false; }
    else setFieldError('login_email', '');

    if (!password) { setFieldError('login_password', 'Mot de passe requis.'); valid = false; }
    else setFieldError('login_password', '');

    if (!valid) return;

    setLoading(btn, true);

    const formData = new FormData();
    formData.append('action',   'login');
    formData.append('email',    email);
    formData.append('password', password);

    const result = await ajax('/api/auth.php', 'POST', formData);
    setLoading(btn, false);

    if (result.success) {
      showAlert('success', result.message);
      setTimeout(() => { window.location.href = result.data.redirect; }, 800);
    } else {
      showAlert('error', result.message);
    }
  });

  // Effacer erreur à la saisie
  ['login_email', 'login_password'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', () => setFieldError(id, ''));
  });
}

// ─────────────────────────────────────────────
// FORMULAIRE REGISTER
// ─────────────────────────────────────────────

const registerForm = document.getElementById('register_form');
if (registerForm) {

  // Barre de force en temps réel
  document.getElementById('reg_password')?.addEventListener('input', function () {
    checkPasswordStrength(this.value);
  });

  registerForm.addEventListener('submit', async function (e) {
    e.preventDefault();
    hideAlert();

    const btn             = document.getElementById('register_btn');
    const nom             = document.getElementById('reg_nom').value.trim();
    const prenom          = document.getElementById('reg_prenom').value.trim();
    const email           = document.getElementById('reg_email').value.trim();
    const password        = document.getElementById('reg_password').value;
    const passwordConfirm = document.getElementById('reg_password_confirm').value;
    const role            = document.querySelector('input[name="role"]:checked')?.value || '';

    let valid = true;

    if (!nom)    { setFieldError('reg_nom',    'Nom requis.');    valid = false; } else setFieldError('reg_nom', '');
    if (!prenom) { setFieldError('reg_prenom', 'Prénom requis.'); valid = false; } else setFieldError('reg_prenom', '');

    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      setFieldError('reg_email', 'Email invalide.'); valid = false;
    } else setFieldError('reg_email', '');

    if (password.length < 8) {
      setFieldError('reg_password', 'Minimum 8 caractères.'); valid = false;
    } else setFieldError('reg_password', '');

    if (password !== passwordConfirm) {
      setFieldError('reg_password_confirm', 'Les mots de passe ne correspondent pas.'); valid = false;
    } else setFieldError('reg_password_confirm', '');

    if (!role) {
      showAlert('error', 'Veuillez sélectionner un rôle.');
      valid = false;
    }

    if (!valid) return;

    setLoading(btn, true);

    const formData = new FormData();
    formData.append('action',           'register');
    formData.append('nom',              nom);
    formData.append('prenom',           prenom);
    formData.append('email',            email);
    formData.append('password',         password);
    formData.append('password_confirm', passwordConfirm);
    formData.append('role',             role);

    const result = await ajax('/api/auth.php', 'POST', formData);
    setLoading(btn, false);

    if (result.success) {
      showAlert('success', result.message);
      setTimeout(() => { window.location.href = result.data.redirect; }, 800);
    } else {
      showAlert('error', result.message);
    }
  });

  // Effacer erreurs à la saisie
  ['reg_nom','reg_prenom','reg_email','reg_password','reg_password_confirm'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', () => setFieldError(id, ''));
  });
}