<?php
/**
 * promoteur/module_form.php — Édition d'un module + association de cours
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('promoteur');
$user = currentUser();
$db   = getDB();

$moduleId = (int)($_GET['id'] ?? 0);
if ($moduleId <= 0) {
    header('Location: ' . url('promoteur/modules.php'));
    exit;
}

$stmt = $db->prepare("SELECT * FROM modules WHERE id = ? AND promoteur_id = ?");
$stmt->execute([$moduleId, $user['id']]);
$module = $stmt->fetch();

if (!$module) {
    header('Location: ' . url('promoteur/modules.php'));
    exit;
}

$stmt = $db->prepare("
  SELECT c.*, mc.ordre, u.nom AS ens_nom, u.prenom AS ens_prenom
  FROM module_cours mc
  JOIN cours c ON c.id = mc.cours_id
  JOIN users u ON u.id = c.enseignant_id
  WHERE mc.module_id = ?
  ORDER BY mc.ordre ASC
");
$stmt->execute([$moduleId]);
$coursModule = $stmt->fetchAll();

$coursIds = array_column($coursModule, 'id');

$stmt = $db->prepare("
  SELECT c.*, u.nom AS ens_nom, u.prenom AS ens_prenom
  FROM cours c
  JOIN users u ON u.id = c.enseignant_id
  WHERE c.statut = 'publie'
  ORDER BY c.titre ASC
");
$stmt->execute();
$tousCours = $stmt->fetchAll();

$pageTitle    = 'Gérer le module';
$pageSubtitle = $module['titre'];
$activePage   = 'modules';

require_once __DIR__ . '/../includes/header.php';
?>

<a href="<?= url('promoteur/modules.php') ?>" class="btn btn--ghost btn--sm" style="margin-bottom:16px">
  <i class="ti ti-arrow-left"></i> Retour aux modules
</a>

<div class="cours-form-grid">

  <div class="panel">
    <h2 class="section-title" style="margin-bottom:16px">Informations</h2>
    <form id="form_module">
      <div class="form-field">
        <label for="module_titre">Titre *</label>
        <input type="text" id="module_titre" value="<?= htmlspecialchars($module['titre']) ?>">
      </div>
      <div class="form-field">
        <label for="module_desc">Description</label>
        <textarea id="module_desc" rows="4"><?= htmlspecialchars($module['description'] ?? '') ?></textarea>
      </div>
      <div class="form-field">
        <label for="module_actif">Statut</label>
        <select id="module_actif">
          <option value="1" <?= $module['actif'] ? 'selected' : '' ?>>Actif (visible aux étudiants)</option>
          <option value="0" <?= !$module['actif'] ? 'selected' : '' ?>>Inactif</option>
        </select>
      </div>
      <button type="submit" class="btn btn--primary"><i class="ti ti-check"></i> Enregistrer</button>
      <button type="button" class="btn btn--danger" style="margin-left:8px" onclick="supprimerModule()">
        <i class="ti ti-trash"></i> Supprimer
      </button>
    </form>
  </div>

  <div class="panel">
    <div class="section-header">
      <h2 class="section-title">Cours du module (<?= count($coursModule) ?>)</h2>
    </div>

    <?php if (empty($coursModule)): ?>
    <p style="color:var(--text-muted);font-size:14px;margin-bottom:16px">Aucun cours associé.</p>
    <?php else: ?>
    <div class="lesson-list" style="margin-bottom:20px">
      <?php foreach ($coursModule as $c): ?>
      <div class="lesson-item" data-cours-id="<?= $c['id'] ?>">
        <div class="lesson-item__icon pdf"><i class="ti ti-book"></i></div>
        <div class="lesson-item__info">
          <div class="lesson-item__title"><?= htmlspecialchars($c['titre']) ?></div>
          <div class="lesson-item__meta"><?= htmlspecialchars($c['ens_prenom'] . ' ' . $c['ens_nom']) ?></div>
        </div>
        <button class="btn btn--danger btn--sm" onclick="retirerCours(<?= $c['id'] ?>, this)">
          <i class="ti ti-x"></i>
        </button>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="form-field">
      <label for="select_cours">Ajouter un cours publié</label>
      <select id="select_cours">
        <option value="">— Choisir un cours —</option>
        <?php foreach ($tousCours as $c): ?>
          <?php if (!in_array($c['id'], $coursIds, true)): ?>
          <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['titre']) ?> (<?= htmlspecialchars($c['ens_prenom'] . ' ' . $c['ens_nom']) ?>)</option>
          <?php endif; ?>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn--outline" onclick="ajouterCours()"><i class="ti ti-plus"></i> Ajouter au module</button>
  </div>

</div>

<script>
const MODULE_ID = <?= $moduleId ?>;

document.getElementById('form_module').addEventListener('submit', async function(e) {
  e.preventDefault();
  const fd = new FormData();
  fd.append('action', 'update');
  fd.append('id', MODULE_ID);
  fd.append('titre', document.getElementById('module_titre').value.trim());
  fd.append('description', document.getElementById('module_desc').value.trim());
  fd.append('actif', document.getElementById('module_actif').value);
  const res = await ajax('/api/modules.php', 'POST', fd);
  if (res.success) showToast('Module enregistré.');
  else showToast(res.message || 'Erreur.', 'error');
});

async function ajouterCours() {
  const coursId = document.getElementById('select_cours').value;
  if (!coursId) { showToast('Sélectionnez un cours.', 'error'); return; }
  const fd = new FormData();
  fd.append('action', 'add_cours');
  fd.append('module_id', MODULE_ID);
  fd.append('cours_id', coursId);
  const res = await ajax('/api/modules.php', 'POST', fd);
  if (res.success) {
    showToast('Cours ajouté.');
    setTimeout(() => location.reload(), 600);
  } else showToast(res.message || 'Erreur.', 'error');
}

async function retirerCours(coursId, btn) {
  if (!confirm('Retirer ce cours du module ?')) return;
  btn.disabled = true;
  const fd = new FormData();
  fd.append('action', 'remove_cours');
  fd.append('module_id', MODULE_ID);
  fd.append('cours_id', coursId);
  const res = await ajax('/api/modules.php', 'POST', fd);
  if (res.success) {
    showToast('Cours retiré.');
    document.querySelector(`[data-cours-id="${coursId}"]`)?.remove();
  } else {
    showToast(res.message || 'Erreur.', 'error');
    btn.disabled = false;
  }
}

async function supprimerModule() {
  if (!confirm('Supprimer ce module ? Les inscriptions et certificats associés seront supprimés.')) return;
  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('id', MODULE_ID);
  const res = await ajax('/api/modules.php', 'POST', fd);
  if (res.success) {
    showToast('Module supprimé.');
    setTimeout(() => window.location.href = appUrl('/promoteur/modules.php'), 700);
  } else showToast(res.message || 'Erreur.', 'error');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
