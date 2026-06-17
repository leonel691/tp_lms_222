<?php
/**
 * etudiant/catalogue.php — Catalogue des cours publiés + modules
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('etudiant');
$user = currentUser();
$db   = getDB();

$stmt = $db->prepare("
  SELECT c.*, u.nom AS ens_nom, u.prenom AS ens_prenom,
    (SELECT COUNT(*) FROM lecons WHERE cours_id = c.id AND actif = 1) AS nb_lecons,
    (SELECT id FROM inscriptions WHERE etudiant_id = ? AND cours_id = c.id) AS inscription_id
  FROM cours c
  JOIN users u ON u.id = c.enseignant_id
  WHERE c.statut = 'publie'
  ORDER BY c.created_at DESC
");
$stmt->execute([$user['id']]);
$coursList = $stmt->fetchAll();

$stmt = $db->prepare("
  SELECT m.*,
    (SELECT COUNT(*) FROM module_cours WHERE module_id = m.id) AS nb_cours,
    (SELECT id FROM inscriptions_modules WHERE etudiant_id = ? AND module_id = m.id) AS inscription_id
  FROM modules m
  WHERE m.actif = 1
  ORDER BY m.created_at DESC
");
$stmt->execute([$user['id']]);
$modulesList = $stmt->fetchAll();

$pageTitle  = 'Catalogue';
$activePage = 'catalogue';
$extraJs    = '/assets/js/cours.js';
$extraCss   = '/assets/css/cours.css';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="catalogue-hero">
  <div>
    <h1 class="catalogue-hero__title">Catalogue de formation</h1>
    <p class="catalogue-hero__sub">Découvrez des cours et modules pour développer vos compétences à votre rythme.</p>
  </div>
  <img class="catalogue-hero__img" src="<?= roleHeroImage('etudiant') ?>" alt="">
</div>

<div class="catalogue-tabs">
  <button class="catalogue-tab active" data-tab="cours" onclick="switchTab('cours')">
    <i class="ti ti-book"></i> Cours (<?= count($coursList) ?>)
  </button>
  <button class="catalogue-tab" data-tab="modules" onclick="switchTab('modules')">
    <i class="ti ti-stack"></i> Modules (<?= count($modulesList) ?>)
  </button>
</div>

<!-- ── Cours ─────────────────────────────── -->
<div id="tab_cours">
  <?php if (empty($coursList)): ?>
  <div class="empty-state">
    <img class="empty-state__img" src="<?= assetImg('empty-state.svg') ?>" alt="">
    <p>Aucun cours publié pour le moment.</p>
  </div>
  <?php else: ?>
  <div class="cards-grid">
    <?php foreach ($coursList as $cours): ?>
    <div class="card">
      <div class="card__cover<?= empty($cours['image_couverture']) ? ' card__cover--default' : '' ?>">
        <img src="<?= courseCoverUrl($cours['image_couverture'] ?? null, (int)$cours['id']) ?>" alt="<?= htmlspecialchars($cours['titre']) ?>">
      </div>
      <div class="card__body">
        <div class="card__title"><?= htmlspecialchars($cours['titre']) ?></div>
        <div class="card__desc"><?= htmlspecialchars($cours['description'] ?? '—') ?></div>
        <div class="card__meta">
          <span class="card__meta-item"><i class="ti ti-user"></i> <?= htmlspecialchars($cours['ens_prenom'] . ' ' . $cours['ens_nom']) ?></span>
          <span class="card__meta-item"><i class="ti ti-file-text"></i> <?= $cours['nb_lecons'] ?> leçon<?= $cours['nb_lecons'] > 1 ? 's' : '' ?></span>
        </div>
        <div style="margin-top:14px">
          <?php if ($cours['inscription_id']): ?>
          <a href="<?= url('etudiant/cours.php?id=' . $cours['id']) ?>" class="btn btn--primary btn--sm btn-block">
            <i class="ti ti-player-play"></i> Continuer
          </a>
          <?php else: ?>
          <button class="btn btn--primary btn--sm btn-block" onclick="inscrireAuCours(<?= $cours['id'] ?>, this)">
            <i class="ti ti-plus"></i> S'inscrire
          </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- ── Modules ───────────────────────────── -->
<div id="tab_modules" class="hidden">
  <?php if (empty($modulesList)): ?>
  <div class="empty-state">
    <img class="empty-state__img" src="<?= assetImg('empty-state.svg') ?>" alt="">
    <p>Aucun module disponible pour le moment.</p>
  </div>
  <?php else: ?>
  <div class="cards-grid">
    <?php foreach ($modulesList as $m): ?>
    <div class="card">
      <div class="card__cover card__cover--default">
        <img src="<?= moduleCoverUrl($m['image_couverture'] ?? null, (int)$m['id']) ?>" alt="<?= htmlspecialchars($m['titre']) ?>">
      </div>
      <div class="card__body">
        <div class="card__title"><?= htmlspecialchars($m['titre']) ?></div>
        <div class="card__desc"><?= htmlspecialchars($m['description'] ?? '—') ?></div>
        <div class="card__meta">
          <span class="card__meta-item"><i class="ti ti-book"></i> <?= $m['nb_cours'] ?> cours</span>
        </div>
        <div style="margin-top:14px">
          <?php if ($m['inscription_id']): ?>
          <span class="badge badge--success"><i class="ti ti-check"></i> Inscrit</span>
          <?php else: ?>
          <button class="btn btn--primary btn--sm btn-block" onclick="inscrireAuModule(<?= $m['id'] ?>, this)">
            <i class="ti ti-plus"></i> S'inscrire au module
          </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<script>
function switchTab(tab) {
  document.querySelectorAll('.catalogue-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === tab));
  document.getElementById('tab_cours').classList.toggle('hidden', tab !== 'cours');
  document.getElementById('tab_modules').classList.toggle('hidden', tab !== 'modules');
}

async function inscrireAuModule(moduleId, btn) {
  btn.disabled = true;
  const fd = new FormData();
  fd.append('action', 'inscrire_module');
  fd.append('module_id', moduleId);
  const res = await ajax('/api/inscriptions.php', 'POST', fd);
  if (res.success) {
    showToast('Inscription au module réussie !');
    setTimeout(() => location.reload(), 700);
  } else {
    btn.disabled = false;
    showToast(res.message || 'Erreur.', 'error');
  }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
