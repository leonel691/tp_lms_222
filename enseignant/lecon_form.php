<?php
/**
 * enseignant/lecon_form.php — Ajouter ou éditer une leçon (PDF/vidéo)
 * Paramètres GET : cours_id (obligatoire), id (si édition)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('enseignant');
$user = currentUser();
$db   = getDB();

$coursId = (int)($_GET['cours_id'] ?? 0);
$leconId = (int)($_GET['id'] ?? 0);

// Vérifier que le cours appartient à l'enseignant
$stmt = $db->prepare("SELECT * FROM cours WHERE id = ? AND enseignant_id = ?");
$stmt->execute([$coursId, $user['id']]);
$cours = $stmt->fetch();

if (!$cours) {
    header('Location: ' . url('enseignant/cours.php'));
    exit;
}

// Si édition, charger la leçon
$lecon = null;
if ($leconId > 0) {
    $stmt = $db->prepare("SELECT * FROM lecons WHERE id = ? AND cours_id = ?");
    $stmt->execute([$leconId, $coursId]);
    $lecon = $stmt->fetch();

    if (!$lecon) {
        header('Location: ' . url('enseignant/cours_form.php?id=' . $coursId));
        exit;
    }
}

$pageTitle    = $lecon ? 'Modifier la leçon' : 'Nouvelle leçon';
$pageSubtitle = $cours['titre'];
$activePage   = 'cours';
$extraJsFiles = ['/assets/js/upload.js'];

require_once __DIR__ . '/../includes/header.php';
?>

<a href="<?= url('enseignant/cours_form.php?id=' . $coursId) ?>" class="btn btn--ghost btn--sm" style="margin-bottom:16px">
  <i class="ti ti-arrow-left"></i> Retour au cours
</a>

<div style="max-width:700px">
  <div class="section-header">
    <h2 class="section-title"><?= $lecon ? 'Modifier la leçon' : 'Ajouter une nouvelle leçon' ?></h2>
  </div>

  <form id="form_lecon">
    <input type="hidden" id="lecon_id" value="<?= $lecon['id'] ?? '' ?>">
    <input type="hidden" id="cours_id" value="<?= $coursId ?>">
    <input type="hidden" id="fichier_url" value="<?= htmlspecialchars($lecon['fichier_url'] ?? '') ?>">

    <!-- Titre -->
    <div class="form-field">
      <label for="lecon_titre">Titre de la leçon *</label>
      <input type="text" id="lecon_titre" placeholder="Ex : Les variables en Python"
             value="<?= htmlspecialchars($lecon['titre'] ?? '') ?>">
    </div>

    <!-- Description -->
    <div class="form-field">
      <label for="lecon_description">Description (optionnel)</label>
      <textarea id="lecon_description" rows="3" placeholder="Décrivez le contenu de cette leçon…"><?= htmlspecialchars($lecon['description'] ?? '') ?></textarea>
    </div>

    <!-- Type de média -->
    <div class="form-field">
      <label>Type de contenu *</label>
      <div class="media-tabs">
        <div class="media-tab <?= (!$lecon || $lecon['type_media'] === 'pdf') ? 'active' : '' ?>" data-type="pdf" onclick="selectMediaType('pdf')">
          <i class="ti ti-file-type-pdf"></i> Document PDF
        </div>
        <div class="media-tab <?= ($lecon && $lecon['type_media'] === 'video') ? 'active' : '' ?>" data-type="video" onclick="selectMediaType('video')">
          <i class="ti ti-video"></i> Vidéo
        </div>
      </div>
      <input type="hidden" id="type_media" value="<?= $lecon['type_media'] ?? 'pdf' ?>">
    </div>

    <!-- Zone d'upload PDF -->
    <div class="form-field" id="zone_pdf">
      <label>Fichier PDF *</label>
      <div class="dropzone" id="dropzone_pdf">
        <i class="ti ti-cloud-upload"></i>
        <div class="dropzone__title">Cliquez ou déposez un fichier PDF</div>
        <div class="dropzone__sub">Taille maximale : 20 Mo</div>
      </div>
      <input type="file" id="input_pdf" accept="application/pdf" style="display:none">

      <div class="upload-progress-wrap" id="pdf_progress_wrap">
        <div class="upload-progress-bar"><div class="upload-progress-fill" id="pdf_progress_fill"></div></div>
        <div class="upload-progress-text" id="pdf_progress_text">0%</div>
      </div>

      <div id="pdf_preview"></div>
    </div>

    <!-- Zone d'upload Vidéo -->
    <div class="form-field" id="zone_video" style="display:none">
      <label>Fichier vidéo *</label>
      <div class="dropzone" id="dropzone_video">
        <i class="ti ti-cloud-upload"></i>
        <div class="dropzone__title">Cliquez ou déposez un fichier vidéo</div>
        <div class="dropzone__sub">Formats acceptés : MP4, WebM, OGG · Taille maximale : 38 Mo</div>
      </div>
      <input type="file" id="input_video" accept="video/mp4,video/webm,video/ogg" style="display:none">

      <div class="upload-progress-wrap" id="video_progress_wrap">
        <div class="upload-progress-bar"><div class="upload-progress-fill" id="video_progress_fill"></div></div>
        <div class="upload-progress-text" id="video_progress_text">0%</div>
      </div>

      <div id="video_preview"></div>
    </div>

    <!-- Actions -->
    <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:24px">
      <a href="<?= url('enseignant/cours_form.php?id=' . $coursId) ?>" class="btn btn--outline">Annuler</a>
      <button type="submit" class="btn btn--primary" id="btn_save_lecon">
        <i class="ti ti-check"></i> <?= $lecon ? 'Enregistrer les modifications' : 'Ajouter la leçon' ?>
      </button>
    </div>
  </form>

  <?php if ($lecon): ?>
  <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--border)">
    <h3 class="section-title" style="margin-bottom:12px;font-size:14px">Évaluation (QCM)</h3>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:12px">
      Ajoutez un QCM pour valider la compréhension de cette leçon.
    </p>
    <a href="<?= url('enseignant/evaluation_form.php?lecon_id=' . $lecon['id']) ?>" class="btn btn--outline">
      <i class="ti ti-clipboard-check"></i> Gérer l'évaluation
    </a>
  </div>
  <?php endif; ?>
</div>

<?php
ob_start();
?>
<script>
// ── Type de média sélectionné ────────────────
let currentType = document.getElementById('type_media').value || 'pdf';
let fichierUploadeData = null;

function selectMediaType(type) {
  if (currentType !== type) {
    fichierUploadeData = null;
    document.getElementById('fichier_url').value = '';
    document.getElementById('pdf_preview').innerHTML = '';
    document.getElementById('video_preview').innerHTML = '';
  }
  currentType = type;
  document.getElementById('type_media').value = type;
  document.querySelectorAll('.media-tab').forEach(t => t.classList.toggle('active', t.dataset.type === type));
  document.getElementById('zone_pdf').style.display   = type === 'pdf'   ? 'block' : 'none';
  document.getElementById('zone_video').style.display = type === 'video' ? 'block' : 'none';
}
selectMediaType(currentType);

<?php if ($lecon): ?>
(function() {
  const previewId = '<?= $lecon['type_media'] ?>_preview';
  const container = document.getElementById(previewId);
  const icon = '<?= $lecon['type_media'] === 'pdf' ? 'ti-file-type-pdf' : 'ti-video' ?>';
  const iconClass = '<?= $lecon['type_media'] === 'pdf' ? 'pdf' : 'video' ?>';
  container.innerHTML = `
    <div class="file-preview">
      <div class="file-preview__icon ${iconClass}"><i class="ti ${icon}"></i></div>
      <div class="file-preview__info">
        <div class="file-preview__name">Fichier actuel : <?= htmlspecialchars($lecon['fichier_url']) ?></div>
        <div class="file-preview__size">Conservez ce fichier ou remplacez-le ci-dessus</div>
      </div>
    </div>`;
})();
<?php endif; ?>

initDropZone('dropzone_pdf', 'input_pdf', (file) => handleFileSelected(file, 'pdf'));
initDropZone('dropzone_video', 'input_video', (file) => handleFileSelected(file, 'video'));

async function handleFileSelected(file, type) {
  currentType = type;
  document.getElementById('type_media').value = type;
  selectMediaType(type);

  const action = type === 'pdf' ? 'upload_pdf' : 'upload_video';
  const previewEl = document.getElementById(type + '_preview');

  previewEl.innerHTML = `
    <div class="file-preview">
      <div class="file-preview__icon ${type}"><i class="ti ti-${type === 'pdf' ? 'file-type-pdf' : 'video'}"></i></div>
      <div class="file-preview__info">
        <div class="file-preview__name">${file.name}</div>
        <div class="file-preview__size">${formatTaille(file.size)} · Téléchargement en cours…</div>
      </div>
    </div>`;

  const res = await uploadFichier(file, action, {}, (percent) => afficherProgression(type, percent));

  if (res.success) {
    fichierUploadeData = res.data;
    document.getElementById('fichier_url').value = res.data.fichier_url;
    previewEl.innerHTML = `
      <div class="file-preview">
        <div class="file-preview__icon ${type}"><i class="ti ti-circle-check" style="color:var(--success)"></i></div>
        <div class="file-preview__info">
          <div class="file-preview__name">${file.name}</div>
          <div class="file-preview__size">${formatTaille(file.size)} · Téléchargé avec succès</div>
        </div>
        <button type="button" class="file-preview__remove" onclick="this.closest('.file-preview').remove(); document.getElementById('fichier_url').value='';">
          <i class="ti ti-trash"></i>
        </button>
      </div>`;
    showToast('Fichier téléchargé avec succès !');
  } else {
    previewEl.innerHTML = '';
    showToast(res.message || 'Erreur lors du téléchargement.', 'error');
  }
  document.getElementById(type + '_progress_wrap').style.display = 'none';
}

document.getElementById('form_lecon').addEventListener('submit', async function(e) {
  e.preventDefault();
  const titre       = document.getElementById('lecon_titre').value.trim();
  const description = document.getElementById('lecon_description').value.trim();
  const fichierUrl  = document.getElementById('fichier_url').value;
  const leconId     = document.getElementById('lecon_id').value;

  if (!titre) { showToast('Le titre est obligatoire.', 'error'); return; }
  if (!fichierUrl) { showToast('Veuillez uploader un fichier ' + (currentType === 'pdf' ? 'PDF' : 'vidéo') + '.', 'error'); return; }

  const btn = document.getElementById('btn_save_lecon');
  btn.disabled = true;
  const fd = new FormData();
  fd.append('action', leconId ? 'update' : 'create');
  fd.append('titre', titre);
  fd.append('description', description);
  fd.append('type_media', currentType);
  fd.append('fichier_url', fichierUrl);
  fd.append('cours_id', document.getElementById('cours_id').value);
  if (leconId) fd.append('id', leconId);

  const res = await ajax('/api/lecons.php', 'POST', fd);
  btn.disabled = false;

  if (res.success) {
    showToast(res.message);
    setTimeout(() => {
      if (!leconId && res.data?.id) {
        window.location.href = appUrl('/enseignant/lecon_form.php?cours_id=<?= $coursId ?>&id=' + res.data.id);
      } else {
        window.location.href = appUrl('/enseignant/cours_form.php?id=<?= $coursId ?>');
      }
    }, 700);
  } else {
    showToast(res.message || 'Erreur lors de l\'enregistrement.', 'error');
  }
});
</script>
<?php
$pageScripts = ob_get_clean();
require_once __DIR__ . '/../includes/footer.php';