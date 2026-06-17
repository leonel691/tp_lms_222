<?php
/**
 * includes/header.php — Sidebar + Topbar communs
 * Variables attendues : $pageTitle, $activePage
 * La variable $user est disponible via currentUser()
 */

require_once __DIR__ . '/auth.php';
refreshUserSession();
$user = currentUser();

// Initiale pour l'avatar
$initiale = strtoupper(mb_substr($user['prenom'], 0, 1) . mb_substr($user['nom'], 0, 1));

// Menus par rôle
$menus = [
  'enseignant' => [
    ['icon' => 'ti-home',       'label' => 'Tableau de bord',  'href' => url('enseignant/dashboard.php'),        'key' => 'dashboard'],
    ['icon' => 'ti-book',       'label' => 'Mes cours',        'href' => url('enseignant/cours.php'),            'key' => 'cours'],
    ['icon' => 'ti-circle-plus','label' => 'Nouveau cours',    'href' => url('enseignant/cours_form.php?new=1'),       'key' => 'cours_form'],
    ['icon' => 'ti-file-text',  'label' => 'Leçons',           'href' => url('enseignant/lecons.php'),               'key' => 'lecons'],
    ['icon' => 'ti-clipboard-check','label' => 'Évaluations', 'href' => url('enseignant/evaluations.php'),          'key' => 'evaluations'],
  ],
  'etudiant' => [
    ['icon' => 'ti-home',       'label' => 'Tableau de bord',  'href' => url('etudiant/dashboard.php'),         'key' => 'dashboard'],
    ['icon' => 'ti-books',      'label' => 'Catalogue',        'href' => url('etudiant/catalogue.php'),         'key' => 'catalogue'],
    ['icon' => 'ti-player-play','label' => 'Mes cours',        'href' => url('etudiant/cours.php'),             'key' => 'cours'],
    ['icon' => 'ti-award',      'label' => 'Mes certificats',  'href' => url('etudiant/certificats.php'),       'key' => 'certificats'],
  ],
  'promoteur' => [
    ['icon' => 'ti-home',       'label' => 'Tableau de bord',  'href' => url('promoteur/dashboard.php'),        'key' => 'dashboard'],
    ['icon' => 'ti-stack',      'label' => 'Modules',          'href' => url('promoteur/modules.php'),          'key' => 'modules'],
    ['icon' => 'ti-users',      'label' => 'Étudiants',        'href' => url('promoteur/etudiants.php'),        'key' => 'etudiants'],
    ['icon' => 'ti-certificate','label' => 'Certificats',      'href' => url('promoteur/certificats.php'),      'key' => 'certificats'],
  ],
];

$roleMenu = $menus[$user['role']] ?? [];

$roleColors = [
  'enseignant' => '#4F46E5',
  'etudiant'   => '#0891B2',
  'promoteur'  => '#7C3AED',
];
$roleColor = $roleColors[$user['role']] ?? '#4F46E5';

$roleLabels = [
  'enseignant' => 'Enseignant',
  'etudiant'   => 'Étudiant',
  'promoteur'  => 'Promoteur',
];
$roleLabel = $roleLabels[$user['role']] ?? $user['role'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'LearnHub') ?> — LearnHub LMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
  <link rel="stylesheet" href="<?= url('assets/css/dashboard.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/visuals.css') ?>">
  <?php if (!empty($extraCss)): ?>
  <link rel="stylesheet" href="<?= url(ltrim($extraCss, '/')) ?>">
  <?php endif; ?>
  <style>:root { --role-color: <?= $roleColor ?>; --role-light: <?= $roleColor ?>18; --role-dark: <?= $roleColor ?>; }</style>
  <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body>

<!-- ── Toast container ─────────────────── -->
<div class="toast-container" id="toast_container"></div>

<!-- ── Sidebar ─────────────────────────── -->
<aside class="sidebar" id="sidebar">

  <a href="<?= url() ?>" class="sidebar__logo">
    <div class="sidebar__logo-mark"><img src="<?= assetImg('logo.svg') ?>" alt="LearnHub"></div>
    <div class="sidebar__logo-text">Learn<span>Hub</span></div>
  </a>

  <div class="sidebar__role-badge"><?= $roleLabel ?></div>

  <nav class="sidebar__nav" aria-label="Navigation principale">
    <div class="nav-section">Menu</div>
    <?php foreach ($roleMenu as $item): ?>
    <a
      href="<?= $item['href'] ?>"
      class="nav-item <?= (($activePage ?? '') === $item['key']) ? 'active' : '' ?>"
    >
      <i class="ti <?= $item['icon'] ?>" aria-hidden="true"></i>
      <?= htmlspecialchars($item['label']) ?>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar__footer">
    <div class="sidebar__user" onclick="window.location=appUrl('/profil.php')">
      <div class="avatar"><?= $initiale ?></div>
      <div class="sidebar__user-info">
        <div class="sidebar__user-name"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></div>
        <div class="sidebar__user-role"><?= $roleLabel ?></div>
      </div>
      <a href="<?= url('logout.php') ?>" class="btn-logout" title="Se déconnecter" onclick="event.stopPropagation()">
        <i class="ti ti-logout" aria-hidden="true"></i>
      </a>
    </div>
  </div>

</aside>

<!-- ── Topbar ──────────────────────────── -->
<header class="topbar">
  <button class="hamburger" id="hamburger_btn" aria-label="Menu">
    <i class="ti ti-menu-2"></i>
  </button>

  <div class="topbar__title">
    <?= htmlspecialchars($pageTitle ?? 'Tableau de bord') ?>
    <?php if (!empty($pageSubtitle)): ?>
    <br><span class="topbar__subtitle"><?= htmlspecialchars($pageSubtitle) ?></span>
    <?php endif; ?>
  </div>

  <div class="topbar__actions">
    <div class="topbar__search">
      <i class="ti ti-search" aria-hidden="true"></i>
      <input type="text" placeholder="Rechercher…" id="global_search">
    </div>

    <button class="btn-icon" aria-label="Notifications">
      <i class="ti ti-bell" aria-hidden="true"></i>
      <span class="notif-dot"></span>
    </button>

    <div class="avatar" style="cursor:pointer" onclick="window.location=appUrl('/profil.php')" title="Mon profil">
      <?= $initiale ?>
    </div>
  </div>
</header>

<!-- ── Contenu ─────────────────────────── -->
<main class="main">
<div class="page-content">