<?php
/**
 * promoteur/modules.php — Liste des modules du promoteur
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('promoteur');
$user = currentUser();
$db   = getDB();

$stmt = $db->prepare("
  SELECT m.*,
    (SELECT COUNT(*) FROM module_cours WHERE module_id = m.id) AS nb_cours,
    (SELECT COUNT(*) FROM inscriptions_modules WHERE module_id = m.id) AS nb_etudiants
  FROM modules m
  WHERE m.promoteur_id = ?
  ORDER BY m.created_at DESC
");
$stmt->execute([$user['id']]);
$modules = $stmt->fetchAll();

$pageTitle  = 'Modules';
$activePage = 'modules';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="section-header">
  <h2 class="section-title">Mes modules</h2>
  <button class="btn btn--primary btn--sm" onclick="openModal('modal_new_module')">
    <i class="ti ti-plus"></i> Nouveau module
  </button>
</div>

<?php if (empty($modules)): ?>
<div class="empty-state">
  <img class="empty-state__img" src="<?= assetImg('empty-state.svg') ?>" alt="">
  <p>Aucun module créé.</p>
  <button class="btn btn--primary" onclick="openModal('modal_new_module')">
    <i class="ti ti-plus"></i> Créer un module
  </button>
</div>
<?php else: ?>
<div class="cards-grid">
  <?php foreach ($modules as $m): ?>
  <div class="card" onclick="window.location='<?= url('promoteur/module_form.php?id=' . $m['id']) ?>'">
    <div class="card__cover<?= empty($m['image_couverture']) ? ' card__cover--default' : '' ?>">
      <img src="<?= moduleCoverUrl($m['image_couverture'] ?? null, (int)$m['id']) ?>" alt="<?= htmlspecialchars($m['titre']) ?>">
      <span class="card__status <?= $m['actif'] ? 'publie' : 'archive' ?>"><?= $m['actif'] ? 'Actif' : 'Inactif' ?></span>
    </div>
    <div class="card__body">
      <div class="card__title"><?= htmlspecialchars($m['titre']) ?></div>
      <div class="card__desc"><?= htmlspecialchars($m['description'] ?? '—') ?></div>
      <div class="card__meta">
        <span class="card__meta-item"><i class="ti ti-book"></i> <?= $m['nb_cours'] ?> cours</span>
        <span class="card__meta-item"><i class="ti ti-users"></i> <?= $m['nb_etudiants'] ?> étudiants</span>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="modal-overlay" id="modal_new_module">
  <div class="modal">
    <div class="modal__header">
      <h3 class="modal__title">Créer un module</h3>
      <button class="modal__close" onclick="closeModal('modal_new_module')">&times;</button>
    </div>
    <form id="form_new_module">
      <div class="form-field">
        <label for="new_module_titre">Titre *</label>
        <input type="text" id="new_module_titre" placeholder="Ex : Parcours Développeur Web">
      </div>
      <div class="form-field">
        <label for="new_module_desc">Description</label>
        <textarea id="new_module_desc" rows="3" placeholder="Objectifs du module…"></textarea>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end">
        <button type="button" class="btn btn--outline" onclick="closeModal('modal_new_module')">Annuler</button>
        <button type="submit" class="btn btn--primary" id="btn_save_module"><i class="ti ti-check"></i> Créer</button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('form_new_module')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = document.getElementById('btn_save_module');
  btn.disabled = true;
  const fd = new FormData();
  fd.append('action', 'create');
  fd.append('titre', document.getElementById('new_module_titre').value.trim());
  fd.append('description', document.getElementById('new_module_desc').value.trim());
  const res = await ajax('/api/modules.php', 'POST', fd);
  btn.disabled = false;
  if (res.success) {
    closeModal('modal_new_module');
    showToast('Module créé !');
    setTimeout(() => window.location.href = appUrl('/promoteur/module_form.php?id=' + res.data.id), 700);
  } else {
    showToast(res.message || 'Erreur.', 'error');
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
