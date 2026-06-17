<?php
/**
 * enseignant/cours_form.php — Édition d'un cours + gestion des leçons
 * Paramètre GET : id (obligatoire pour édition, absent = redirection)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('enseignant');
$user = currentUser();
$db   = getDB();

$coursId = (int)($_GET['id'] ?? 0);
$isNew   = isset($_GET['new']) || $coursId <= 0;

$cours  = null;
$lecons = [];

if (!$isNew) {
    $stmt = $db->prepare("SELECT * FROM cours WHERE id = ? AND enseignant_id = ?");
    $stmt->execute([$coursId, $user['id']]);
    $cours = $stmt->fetch();

    if (!$cours) {
        header('Location: ' . url('enseignant/cours.php'));
        exit;
    }

    $stmt = $db->prepare("
      SELECT l.*, e.id AS evaluation_id,
        (SELECT COUNT(*) FROM questions WHERE evaluation_id = e.id) AS nb_questions
      FROM lecons l
      LEFT JOIN evaluations e ON e.lecon_id = l.id
      WHERE l.cours_id = ? AND l.actif = 1
      ORDER BY l.ordre ASC, l.id ASC
    ");
    $stmt->execute([$coursId]);
    $lecons = $stmt->fetchAll();
}

$pageTitle    = $isNew ? 'Nouveau cours' : 'Gérer le cours';
$pageSubtitle = $isNew ? '' : $cours['titre'];
$activePage   = 'cours_form';
$extraJsFiles = ['/assets/js/upload.js', '/assets/js/cours.js'];
$extraCss     = '/assets/css/cours.css';

require_once __DIR__ . '/../includes/header.php';
?>

<a href="<?= url('enseignant/cours.php') ?>" class="btn btn--ghost btn--sm" style="margin-bottom:16px">
  <i class="ti ti-arrow-left"></i> Retour aux cours
</a>

<div class="cours-form-grid">

  <div class="panel">
    <h2 class="section-title" style="margin-bottom:16px"><?= $isNew ? 'Créer un cours' : 'Informations du cours' ?></h2>

    <form id="form_cours">
      <div class="form-field">
        <label for="cours_titre">Titre *</label>
        <input type="text" id="cours_titre" value="<?= $isNew ? '' : htmlspecialchars($cours['titre']) ?>" placeholder="Ex : Introduction à Python">
      </div>
      <div class="form-field">
        <label for="cours_desc">Description</label>
        <textarea id="cours_desc" rows="4" placeholder="Décrivez ce cours…"><?= $isNew ? '' : htmlspecialchars($cours['description'] ?? '') ?></textarea>
      </div>
      <div class="form-field">
        <label for="cours_statut">Statut</label>
        <select id="cours_statut">
          <option value="brouillon" <?= (!$isNew && $cours['statut'] === 'brouillon') ? 'selected' : '' ?>>Brouillon</option>
          <option value="publie" <?= (!$isNew && $cours['statut'] === 'publie') ? 'selected' : '' ?>>Publié</option>
          <?php if (!$isNew): ?>
          <option value="archive" <?= $cours['statut'] === 'archive' ? 'selected' : '' ?>>Archivé</option>
          <?php endif; ?>
        </select>
      </div>

      <?php if (!$isNew): ?>
      <div class="form-field">
        <label>Image de couverture</label>
        <div class="cover-preview" id="cover_preview">
          <?php if ($cours['image_couverture']): ?>
            <img src="<?= url('uploads/covers/' . $cours['image_couverture']) ?>" alt="Couverture">
          <?php else: ?>
            <div class="cover-preview__placeholder"><i class="ti ti-photo"></i> Aucune image</div>
          <?php endif; ?>
        </div>
        <input type="file" id="input_cover" accept="image/jpeg,image/png,image/webp" style="margin-top:10px">
      </div>
      <?php endif; ?>

      <button type="submit" class="btn btn--primary" id="btn_save_cours">
        <i class="ti ti-check"></i> <?= $isNew ? 'Créer le cours' : 'Enregistrer' ?>
      </button>
    </form>
  </div>

  <?php if (!$isNew): ?>
  <!-- ── Leçons ────────────────────────────── -->
  <div class="panel">
    <div class="section-header">
      <h2 class="section-title">Leçons (<?= count($lecons) ?>)</h2>
      <a href="<?= url('enseignant/lecon_form.php?cours_id=' . $coursId) ?>" class="btn btn--primary btn--sm">
        <i class="ti ti-plus"></i> Ajouter une leçon
      </a>
    </div>

    <?php if (empty($lecons)): ?>
    <p style="color:var(--text-muted);font-size:14px;padding:20px 0">
      Aucune leçon. Ajoutez un PDF ou une vidéo pour commencer.
    </p>
    <?php else: ?>
    <div class="lesson-list" id="lecons_list">
      <?php foreach ($lecons as $i => $l): ?>
      <div class="lesson-item" data-lecon-id="<?= $l['id'] ?>">
        <div class="lesson-item__icon <?= $l['type_media'] ?>">
          <i class="ti ti-<?= $l['type_media'] === 'pdf' ? 'file-type-pdf' : 'video' ?>"></i>
        </div>
        <div class="lesson-item__info">
          <div class="lesson-item__title"><?= ($i + 1) ?>. <?= htmlspecialchars($l['titre']) ?></div>
          <div class="lesson-item__meta">
            <?= strtoupper($l['type_media']) ?>
            <?php if ($l['evaluation_id']): ?>
              · <i class="ti ti-clipboard-check"></i> QCM (<?= $l['nb_questions'] ?> question<?= $l['nb_questions'] > 1 ? 's' : '' ?>)
            <?php else: ?>
              · <span style="color:var(--warning)">Pas d'évaluation</span>
            <?php endif; ?>
          </div>
        </div>
        <div style="display:flex;gap:6px;flex-shrink:0">
          <a href="<?= url('enseignant/lecon_form.php?cours_id=' . $coursId . '&id=' . $l['id']) ?>" class="btn btn--outline btn--sm" title="Modifier">
            <i class="ti ti-edit"></i>
          </a>
          <?php if ($l['evaluation_id']): ?>
          <a href="<?= url('enseignant/evaluation_form.php?lecon_id=' . $l['id']) ?>" class="btn btn--outline btn--sm" title="QCM">
            <i class="ti ti-clipboard-check"></i>
          </a>
          <?php endif; ?>
          <button class="btn btn--danger btn--sm" onclick="supprimerLecon(<?= $l['id'] ?>, this)" title="Supprimer">
            <i class="ti ti-trash"></i>
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

</div>
<?php else: ?>
  <div class="panel">
    <p style="color:var(--text-muted);font-size:14px">
      Après la création, vous pourrez ajouter des leçons (PDF ou vidéo) et des évaluations QCM.
    </p>
  </div>
</div>
<?php endif; ?>

<script>
const COURS_ID = <?= $isNew ? 0 : $coursId ?>;
const IS_NEW   = <?= $isNew ? 'true' : 'false' ?>;

document.getElementById('form_cours').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = document.getElementById('btn_save_cours');
  btn.disabled = true;
  const fd = new FormData();
  fd.append('action', IS_NEW ? 'create' : 'update');
  if (!IS_NEW) fd.append('id', COURS_ID);
  fd.append('titre', document.getElementById('cours_titre').value.trim());
  fd.append('description', document.getElementById('cours_desc').value.trim());
  fd.append('statut', document.getElementById('cours_statut').value);
  const res = await ajax('/api/cours.php', 'POST', fd);
  btn.disabled = false;
  if (res.success) {
    showToast(IS_NEW ? 'Cours créé !' : 'Cours enregistré.');
    if (IS_NEW && res.data?.id) {
      setTimeout(() => window.location.href = appUrl('/enseignant/cours_form.php?id=' + res.data.id), 700);
    }
  } else {
    showToast(res.message || 'Erreur.', 'error');
  }
});

<?php if (!$isNew): ?>
document.getElementById('input_cover')?.addEventListener('change', async function() {
  if (!this.files.length) return;
  const res = await uploadFichier(this.files[0], 'upload_cover', { cours_id: COURS_ID });
  if (res.success) {
    document.getElementById('cover_preview').innerHTML =
      `<img src="${res.data.url}" alt="Couverture">`;
    showToast('Image de couverture mise à jour.');
  } else {
    showToast(res.message || 'Erreur upload.', 'error');
  }
});

async function supprimerLecon(id, btn) {
  if (!confirm('Supprimer cette leçon ?')) return;
  btn.disabled = true;
  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('id', id);
  const res = await ajax('/api/lecons.php', 'POST', fd);
  if (res.success) {
    showToast('Leçon supprimée.');
    document.querySelector(`[data-lecon-id="${id}"]`)?.remove();
  } else {
    showToast(res.message || 'Erreur.', 'error');
    btn.disabled = false;
  }
}
<?php endif; ?>
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
