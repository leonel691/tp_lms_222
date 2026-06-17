<?php
/**
 * enseignant/cours.php — Liste et gestion de tous les cours de l'enseignant
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('enseignant');
$user = currentUser();
$db   = getDB();

$stmt = $db->prepare("
  SELECT c.*,
    (SELECT COUNT(*) FROM lecons WHERE cours_id = c.id AND actif = 1) AS nb_lecons,
    (SELECT COUNT(DISTINCT etudiant_id) FROM inscriptions WHERE cours_id = c.id) AS nb_etudiants
  FROM cours c
  WHERE c.enseignant_id = ?
  ORDER BY c.updated_at DESC
");
$stmt->execute([$user['id']]);
$coursList = $stmt->fetchAll();

$pageTitle  = 'Mes cours';
$activePage = 'cours';
$extraJs    = '/assets/js/cours.js';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="section-header">
  <h2 class="section-title">Tous mes cours</h2>
  <a href="<?= url('enseignant/cours_form.php?new=1') ?>" class="btn btn--primary btn--sm">
    <i class="ti ti-plus"></i> Nouveau cours
  </a>
</div>

<?php if (empty($coursList)): ?>
<div class="empty-state">
  <img class="empty-state__img" src="<?= assetImg('empty-state.svg') ?>" alt="">
  <p>Vous n'avez pas encore créé de cours.</p>
  <a href="<?= url('enseignant/cours_form.php') ?>" class="btn btn--primary">
    <i class="ti ti-plus"></i> Créer mon premier cours
  </a>
</div>
<?php else: ?>
<div class="cards-grid">
  <?php foreach ($coursList as $cours): ?>
  <div class="card" id="cours-card-<?= $cours['id'] ?>">
    <div class="card__cover<?= empty($cours['image_couverture']) ? ' card__cover--default' : '' ?>" onclick="window.location='<?= url('enseignant/cours_form.php?id=' . $cours['id']) ?>'">
      <img src="<?= courseCoverUrl($cours['image_couverture'] ?? null, (int)$cours['id']) ?>" alt="<?= htmlspecialchars($cours['titre']) ?>">
      <span class="card__status <?= $cours['statut'] ?>"><?= ucfirst($cours['statut']) ?></span>
    </div>
    <div class="card__body">
      <div class="card__title" onclick="window.location='<?= url('enseignant/cours_form.php?id=' . $cours['id']) ?>'" style="cursor:pointer">
        <?= htmlspecialchars($cours['titre']) ?>
      </div>
      <div class="card__desc"><?= htmlspecialchars($cours['description'] ?? '—') ?></div>
      <div class="card__meta">
        <span class="card__meta-item"><i class="ti ti-file-text"></i> <?= $cours['nb_lecons'] ?> leçon<?= $cours['nb_lecons'] > 1 ? 's' : '' ?></span>
        <span class="card__meta-item"><i class="ti ti-users"></i> <?= $cours['nb_etudiants'] ?> étudiant<?= $cours['nb_etudiants'] > 1 ? 's' : '' ?></span>
      </div>
      <div class="card__actions" style="display:flex;gap:8px;margin-top:14px;flex-wrap:wrap">
        <a href="<?= url('enseignant/cours_form.php?id=' . $cours['id']) ?>" class="btn btn--outline btn--sm">
          <i class="ti ti-edit"></i> Gérer
        </a>
        <?php if ($cours['statut'] !== 'publie'): ?>
        <button class="btn btn--primary btn--sm" onclick="changerStatutCours(<?= $cours['id'] ?>, 'publie', <?= json_encode($cours['titre']) ?>, <?= json_encode($cours['description'] ?? '') ?>)">
          <i class="ti ti-world"></i> Publier
        </button>
        <?php endif; ?>
        <button class="btn btn--danger btn--sm" onclick="supprimerCours(<?= $cours['id'] ?>, this)">
          <i class="ti ti-trash"></i>
        </button>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
