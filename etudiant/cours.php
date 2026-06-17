<?php
/**
 * etudiant/cours.php — Détail d'un cours + liste des leçons
 * Paramètre GET : id (id du cours)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('etudiant');
$user = currentUser();
$db   = getDB();

$coursId = (int)($_GET['id'] ?? 0);
if ($coursId <= 0) {
    header('Location: ' . url('etudiant/catalogue.php'));
    exit;
}

$stmt = $db->prepare("
  SELECT c.*, u.nom AS ens_nom, u.prenom AS ens_prenom
  FROM cours c
  JOIN users u ON u.id = c.enseignant_id
  WHERE c.id = ? AND c.statut = 'publie'
");
$stmt->execute([$coursId]);
$cours = $stmt->fetch();

if (!$cours) {
    header('Location: ' . url('etudiant/catalogue.php'));
    exit;
}

$stmt = $db->prepare("SELECT id FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
$stmt->execute([$user['id'], $coursId]);
if (!$stmt->fetch()) {
    $stmt = $db->prepare("INSERT INTO inscriptions (etudiant_id, cours_id, date_inscription, statut) VALUES (?, ?, NOW(), 'en_cours')");
    $stmt->execute([$user['id'], $coursId]);
}

$stmt = $db->prepare("
  SELECT l.id, l.titre, l.type_media, l.ordre,
    COALESCE(pl.statut, 'non_commence') AS progression_statut,
    e.id AS evaluation_id,
    (SELECT MAX(est_reussie) FROM tentatives t JOIN evaluations ev ON ev.id = t.evaluation_id WHERE ev.lecon_id = l.id AND t.etudiant_id = ?) AS eval_reussie
  FROM lecons l
  LEFT JOIN progression_lecons pl ON pl.lecon_id = l.id AND pl.etudiant_id = ?
  LEFT JOIN evaluations e ON e.lecon_id = l.id
  WHERE l.cours_id = ? AND l.actif = 1
  ORDER BY l.ordre ASC
");
$stmt->execute([$user['id'], $user['id'], $coursId]);
$lecons = $stmt->fetchAll();

$progression = calculerProgression($user['id'], $coursId);

$pageTitle    = $cours['titre'];
$pageSubtitle = 'Par ' . $cours['ens_prenom'] . ' ' . $cours['ens_nom'];
$activePage   = 'cours';
$extraCss     = '/assets/css/cours.css';

require_once __DIR__ . '/../includes/header.php';
?>

<a href="<?= url('etudiant/catalogue.php') ?>" class="btn btn--ghost btn--sm" style="margin-bottom:16px">
  <i class="ti ti-arrow-left"></i> Retour au catalogue
</a>

<div class="cours-detail-header">
  <div class="cours-detail-header__cover">
    <img src="<?= courseCoverUrl($cours['image_couverture'] ?? null, (int)$cours['id']) ?>" alt="<?= htmlspecialchars($cours['titre']) ?>">
  </div>
  <div class="cours-detail-header__body">
    <h1><?= htmlspecialchars($cours['titre']) ?></h1>
    <p><?= htmlspecialchars($cours['description'] ?? '') ?></p>
    <div class="progress-bar" style="margin:16px 0 8px">
      <div class="progress-fill" style="width:<?= $progression ?>%"></div>
    </div>
    <div class="progress-label">
      <span>Progression du cours</span>
      <strong><?= $progression ?>%</strong>
    </div>
  </div>
</div>

<div class="section-header">
  <h2 class="section-title">Leçons (<?= count($lecons) ?>)</h2>
</div>

<?php if (empty($lecons)): ?>
<div class="empty-state">
  <img class="empty-state__img" src="<?= assetImg('empty-state.svg') ?>" alt="">
  <p>Ce cours ne contient pas encore de leçons.</p>
</div>
<?php else: ?>
<div class="lesson-list">
  <?php foreach ($lecons as $i => $l):
    $done = $l['progression_statut'] === 'complete';
    $locked = false;
  ?>
  <a href="<?= url('etudiant/lecon.php?id=' . $l['id']) ?>" class="lesson-item lesson-item--link <?= $done ? 'done' : '' ?>">
    <div class="lesson-item__icon <?= $l['type_media'] ?>">
      <i class="ti ti-<?= $done ? 'circle-check' : ($l['type_media'] === 'pdf' ? 'file-type-pdf' : 'video') ?>"></i>
    </div>
    <div class="lesson-item__info">
      <div class="lesson-item__title">Leçon <?= $i + 1 ?> — <?= htmlspecialchars($l['titre']) ?></div>
      <div class="lesson-item__meta">
        <?= strtoupper($l['type_media']) ?>
        <?php if ($l['evaluation_id']): ?>
          · QCM
          <?php if ($l['eval_reussie']): ?>
            · <span style="color:var(--success)">Validé</span>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
    <i class="ti ti-chevron-right" style="color:var(--text-hint)"></i>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
