<?php
/**
 * etudiant/lecon.php — Lecture d'une leçon (PDF ou vidéo)
 * Paramètre GET : id (id de la leçon)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('etudiant');
$user = currentUser();
$db   = getDB();

$leconId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT l.*, c.id AS cours_id, c.titre AS cours_titre, c.statut AS cours_statut,
        e.id AS evaluation_id, e.titre AS eval_titre
    FROM lecons l
    JOIN cours c ON c.id = l.cours_id
    LEFT JOIN evaluations e ON e.lecon_id = l.id
    WHERE l.id = ? AND l.actif = 1
");
$stmt->execute([$leconId]);
$lecon = $stmt->fetch();

if (!$lecon || $lecon['cours_statut'] !== 'publie') {
    header('Location: ' . url('etudiant/catalogue.php'));
    exit;
}

$filePath = resolveLeconFilePath($lecon);
$detected = $filePath ? detectMediaTypeFromFilename(basename($filePath)) : null;
if ($detected && $detected !== $lecon['type_media']) {
    $stmt = $db->prepare("UPDATE lecons SET type_media = ? WHERE id = ?");
    $stmt->execute([$detected, $leconId]);
    $lecon['type_media'] = $detected;
}

$mediaUrl  = leconMediaUrl($leconId);
$mediaMime = $filePath ? mediaMimeType(basename($filePath), $lecon['type_media']) : '';
$hasMedia  = $filePath !== null;

$stmt = $db->prepare("
    SELECT l.id, l.titre, l.ordre,
        COALESCE(pl.statut, 'non_commence') AS progression_statut
    FROM lecons l
    LEFT JOIN progression_lecons pl ON pl.lecon_id = l.id AND pl.etudiant_id = ?
    WHERE l.cours_id = ? AND l.actif = 1
    ORDER BY l.ordre ASC
");
$stmt->execute([$user['id'], $lecon['cours_id']]);
$toutesLecons = $stmt->fetchAll();

$progression = calculerProgression($user['id'], $lecon['cours_id']);

$stmt = $db->prepare("SELECT id FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
$stmt->execute([$user['id'], $lecon['cours_id']]);
if (!$stmt->fetch()) {
    $stmt = $db->prepare("INSERT INTO inscriptions (etudiant_id, cours_id, date_inscription, statut) VALUES (?, ?, NOW(), 'en_cours')");
    $stmt->execute([$user['id'], $lecon['cours_id']]);
}

$pageTitle    = $lecon['titre'];
$pageSubtitle = $lecon['cours_titre'];
$activePage   = 'cours';
$extraJs      = '/assets/js/progression.js';
$extraCss     = '/assets/css/lecon.css';
$extraJsFiles = $lecon['type_media'] === 'video'
    ? ['https://cdn.jsdelivr.net/npm/plyr@3.7.8/dist/plyr.polyfilled.min.js']
    : [];

require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($lecon['type_media'] === 'video'): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/plyr@3.7.8/dist/plyr.css">
<?php endif; ?>

<div class="lecon-layout">

  <div>
    <div class="lecon-viewer">
      <div class="lecon-viewer__header">
        <div class="lecon-viewer__title"><?= htmlspecialchars($lecon['titre']) ?></div>
        <?php if ($lecon['description']): ?>
        <div class="lecon-viewer__desc"><?= htmlspecialchars($lecon['description']) ?></div>
        <?php endif; ?>
      </div>

      <?php if (!$hasMedia): ?>
        <div class="lecon-viewer__empty">
          <i class="ti ti-file-off"></i>
          <p>Le fichier de cette leçon est introuvable. Contactez votre enseignant.</p>
        </div>
      <?php elseif ($lecon['type_media'] === 'pdf'): ?>
        <div class="lecon-viewer__pdf-wrap">
          <iframe
            class="lecon-viewer__pdf"
            src="<?= htmlspecialchars($mediaUrl) ?>#toolbar=1"
            title="<?= htmlspecialchars($lecon['titre']) ?>"
          ></iframe>
        </div>
        <div class="lecon-viewer__pdf-actions">
          <a href="<?= htmlspecialchars($mediaUrl) ?>" target="_blank" rel="noopener" class="btn btn--outline btn--sm">
            <i class="ti ti-external-link"></i> Ouvrir le PDF dans un nouvel onglet
          </a>
        </div>
      <?php else: ?>
        <div class="lecon-viewer__video-wrap">
          <video
            id="video_player"
            class="lecon-viewer__video"
            playsinline
            controls
            preload="metadata"
            crossorigin="anonymous"
          >
            <source src="<?= htmlspecialchars($mediaUrl) ?>" type="<?= htmlspecialchars($mediaMime) ?>">
            Votre navigateur ne supporte pas la lecture vidéo.
          </video>
        </div>
      <?php endif; ?>

      <div class="lecon-viewer__footer">
        <div id="statut_progression" style="font-size:13px;color:var(--text-muted)">
          <i class="ti ti-loader-2"></i> Chargement du statut…
        </div>

        <?php if ($lecon['evaluation_id']): ?>
          <a href="<?= url('etudiant/evaluation.php?id=' . $lecon['evaluation_id']) ?>" class="btn btn--primary">
            <i class="ti ti-clipboard-check"></i> Passer l'évaluation
          </a>
        <?php else: ?>
          <button class="btn btn--primary" id="btn_marquer_termine" onclick="marquerLeconTerminee()">
            <i class="ti ti-check"></i> Marquer comme terminée
          </button>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="lecon-sidebar">
    <div class="lecon-sidebar__title">Progression du cours</div>
    <div class="lecon-sidebar__progress">
      <div class="progress-bar"><div class="progress-fill" id="sidebar_progress_fill" style="width:<?= $progression ?>%"></div></div>
      <div class="progress-label"><span>Complété</span><strong id="sidebar_progress_label"><?= $progression ?>%</strong></div>
    </div>

    <div class="lecon-sidebar__title" style="margin-bottom:8px">Leçons</div>
    <?php foreach ($toutesLecons as $i => $l): ?>
    <a href="<?= url('etudiant/lecon.php?id=' . $l['id']) ?>"
       class="lecon-sidebar-item <?= $l['id'] == $leconId ? 'active' : '' ?> <?= $l['progression_statut'] === 'complete' ? 'done' : '' ?>">
      <span class="lecon-sidebar-item__num"><?= $l['progression_statut'] === 'complete' ? '' : $i + 1 ?></span>
      <span><?= htmlspecialchars($l['titre']) ?></span>
    </a>
    <?php endforeach; ?>
  </div>

</div>

<script>
const LECON_ID = <?= $leconId ?>;
const HAS_EVAL = <?= $lecon['evaluation_id'] ? 'true' : 'false' ?>;

<?php if ($lecon['type_media'] === 'video' && $hasMedia): ?>
document.addEventListener('DOMContentLoaded', () => {
  if (typeof Plyr !== 'undefined') {
    const player = new Plyr('#video_player', {
      controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'fullscreen'],
      ratio: '16:9',
      i18n: {
        play: 'Lecture', pause: 'Pause', mute: 'Couper le son', unmute: 'Activer le son',
        enterFullscreen: 'Plein écran', exitFullscreen: 'Quitter le plein écran'
      }
    });
    player.on('ended', () => {
      if (!HAS_EVAL) marquerLeconTerminee();
    });
  }
});
<?php endif; ?>

async function marquerVue() {
  const fd = new FormData();
  fd.append('action', 'marquer_vue');
  fd.append('lecon_id', LECON_ID);

  const res = await ajax('/api/progression.php', 'POST', fd);
  if (res.success) {
    afficherStatut(res.data.statut);
    document.getElementById('sidebar_progress_fill').style.width = res.data.progression + '%';
    document.getElementById('sidebar_progress_label').textContent = res.data.progression + '%';
  }
}

function afficherStatut(statut) {
  const el = document.getElementById('statut_progression');
  if (statut === 'complete') {
    el.innerHTML = '<span style="color:var(--success);display:flex;align-items:center;gap:6px"><i class="ti ti-circle-check"></i> Leçon terminée</span>';
  } else if (HAS_EVAL) {
    el.innerHTML = '<span style="display:flex;align-items:center;gap:6px"><i class="ti ti-info-circle"></i> Réussissez l\'évaluation pour terminer cette leçon</span>';
  } else {
    el.innerHTML = '<span style="display:flex;align-items:center;gap:6px"><i class="ti ti-circle"></i> Leçon en cours</span>';
  }
}

async function marquerLeconTerminee() {
  const btn = document.getElementById('btn_marquer_termine');
  if (btn) btn.disabled = true;
  await marquerVue();
  showToast('Leçon marquée comme terminée !');
  if (btn) btn.innerHTML = '<i class="ti ti-circle-check"></i> Terminée';
}

marquerVue();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
