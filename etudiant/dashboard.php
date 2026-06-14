<?php
/**
 * etudiant/dashboard.php — Tableau de bord Étudiant
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('etudiant');
$user = currentUser();
$db   = getDB();

// ── Stats ─────────────────────────────────
$stmt = $db->prepare("SELECT COUNT(*) FROM inscriptions WHERE etudiant_id = ?");
$stmt->execute([$user['id']]);
$totalInscrits = $stmt->fetchColumn();

$stmt = $db->prepare("
  SELECT COUNT(*) FROM tentatives WHERE etudiant_id = ? AND est_reussie = 1
");
$stmt->execute([$user['id']]);
$evalsReussies = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM certificats WHERE etudiant_id = ?");
$stmt->execute([$user['id']]);
$totalCerts = $stmt->fetchColumn();

// ── Mes cours avec progression ────────────
$stmt = $db->prepare("
  SELECT c.*, u.nom AS ens_nom, u.prenom AS ens_prenom, i.date_inscription, i.statut AS insc_statut
  FROM inscriptions i
  JOIN cours c ON c.id = i.cours_id
  JOIN users u ON u.id = c.enseignant_id
  WHERE i.etudiant_id = ?
  ORDER BY i.date_inscription DESC
  LIMIT 6
");
$stmt->execute([$user['id']]);
$mesCours = $stmt->fetchAll();

// Calcul progression pour chaque cours
foreach ($mesCours as &$cours) {
  $cours['progression'] = calculerProgression($user['id'], $cours['id']);
  // Nb leçons total
  $s = $db->prepare("SELECT COUNT(*) FROM lecons WHERE cours_id = ? AND actif = 1");
  $s->execute([$cours['id']]);
  $cours['nb_lecons'] = $s->fetchColumn();
}
unset($cours);

// ── Dernières tentatives ──────────────────
$stmt = $db->prepare("
  SELECT t.*, e.titre AS eval_titre, l.titre AS lecon_titre, c.titre AS cours_titre
  FROM tentatives t
  JOIN evaluations e ON e.id = t.evaluation_id
  JOIN lecons l      ON l.id = e.lecon_id
  JOIN cours c       ON c.id = l.cours_id
  WHERE t.etudiant_id = ?
  ORDER BY t.date_tentative DESC
  LIMIT 5
");
$stmt->execute([$user['id']]);
$dernieresTentatives = $stmt->fetchAll();

// ── Progression globale (toutes inscriptions) ──
$progressionGlobale = 0;
if ($totalInscrits > 0) {
  $total = 0;
  foreach ($mesCours as $c) { $total += $c['progression']; }
  $progressionGlobale = round($total / count($mesCours));
}

$pageTitle  = 'Mon espace';
$activePage = 'dashboard';
$extraJs    = '/assets/js/progression.js';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ── Bannière de bienvenue ─────────────── -->
<div style="background:linear-gradient(135deg,#0891B2,#0E7490);border-radius:var(--radius);padding:28px 32px;margin-bottom:28px;color:#fff;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px">
  <div>
    <h2 style="font-size:22px;font-weight:700;margin-bottom:6px">
      Bonjour, <?= htmlspecialchars($user['prenom']) ?> !
    </h2>
    <p style="opacity:.82;font-size:14px">
      Vous avez complété <strong><?= $progressionGlobale ?>%</strong> de votre parcours d'apprentissage.
    </p>
  </div>
  <a href="/etudiant/catalogue.php" class="btn btn--outline" style="border-color:rgba(255,255,255,.5);color:#fff">
    <i class="ti ti-search"></i> Explorer les cours
  </a>
</div>

<!-- ── Stats ─────────────────────────────── -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#EFF6FF;color:#3B82F6">
      <i class="ti ti-books" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $totalInscrits ?></div>
      <div class="stat-card__label">Cours suivis</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#ECFDF5;color:#10B981">
      <i class="ti ti-circle-check" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $evalsReussies ?></div>
      <div class="stat-card__label">Évaluations réussies</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#FFF7ED;color:#F97316">
      <i class="ti ti-award" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $totalCerts ?></div>
      <div class="stat-card__label">Certificats obtenus</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#F0FDFA;color:#0891B2">
      <i class="ti ti-chart-line" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $progressionGlobale ?>%</div>
      <div class="stat-card__label">Progression globale</div>
      <div class="progress-bar" style="margin-top:8px">
        <div class="progress-fill" style="width:<?= $progressionGlobale ?>%"></div>
      </div>
    </div>
  </div>
</div>

<!-- ── Mes cours en cours ─────────────────── -->
<div class="section-header">
  <h2 class="section-title">Mes cours</h2>
  <a href="/etudiant/cours.php" class="section-action">Voir tout <i class="ti ti-arrow-right"></i></a>
</div>

<?php if (empty($mesCours)): ?>
<div style="text-align:center;padding:60px 20px;background:var(--white);border:1px dashed var(--border);border-radius:var(--radius);margin-bottom:28px">
  <i class="ti ti-books" style="font-size:40px;color:var(--text-hint)"></i>
  <p style="margin-top:12px;color:var(--text-muted)">Vous n'êtes inscrit à aucun cours.</p>
  <a href="/etudiant/catalogue.php" class="btn btn--primary" style="margin-top:16px">
    <i class="ti ti-search"></i> Parcourir le catalogue
  </a>
</div>
<?php else: ?>
<div class="cards-grid">
  <?php foreach ($mesCours as $cours): ?>
  <div class="card" onclick="window.location='/etudiant/cours.php?id=<?= $cours['id'] ?>'">
    <div class="card__cover">
      <?php if ($cours['image_couverture']): ?>
        <img src="/uploads/covers/<?= htmlspecialchars($cours['image_couverture']) ?>" alt="">
      <?php else: ?>
        <i class="ti ti-book" style="font-size:42px;color:var(--role-color);opacity:.4"></i>
      <?php endif; ?>
    </div>
    <div class="card__body">
      <div class="card__title"><?= htmlspecialchars($cours['titre']) ?></div>
      <div class="card__meta" style="margin-bottom:10px">
        <span class="card__meta-item">
          <i class="ti ti-user"></i>
          <?= htmlspecialchars($cours['ens_prenom'] . ' ' . $cours['ens_nom']) ?>
        </span>
        <span class="card__meta-item"><i class="ti ti-file-text"></i> <?= $cours['nb_lecons'] ?> leçon<?= $cours['nb_lecons'] > 1 ? 's' : '' ?></span>
      </div>
      <div class="progress-bar">
        <div class="progress-fill" style="width:<?= $cours['progression'] ?>%"></div>
      </div>
      <div class="progress-label">
        <span>Progression</span>
        <strong><?= $cours['progression'] ?>%</strong>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ── Dernières tentatives ───────────────── -->
<?php if (!empty($dernieresTentatives)): ?>
<div class="section-header">
  <h2 class="section-title">Mes dernières évaluations</h2>
</div>
<div class="lesson-list">
  <?php foreach ($dernieresTentatives as $t): ?>
  <div class="lesson-item">
    <div class="lesson-item__icon <?= $t['est_reussie'] ? 'video' : 'pdf' ?>">
      <i class="ti ti-<?= $t['est_reussie'] ? 'circle-check' : 'circle-x' ?>"></i>
    </div>
    <div class="lesson-item__info">
      <div class="lesson-item__title"><?= htmlspecialchars($t['eval_titre']) ?></div>
      <div class="lesson-item__meta"><?= htmlspecialchars($t['cours_titre']) ?> · <?= htmlspecialchars($t['lecon_titre']) ?></div>
    </div>
    <div style="text-align:right;flex-shrink:0">
      <div style="font-size:16px;font-weight:700;color:<?= $t['est_reussie'] ? 'var(--success)' : 'var(--danger)' ?>">
        <?= round(($t['note_obtenue'] / max($t['note_max'],1)) * 100) ?>%
      </div>
      <div style="font-size:11px;color:var(--text-muted)"><?= date('d/m/Y', strtotime($t['date_tentative'])) ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>