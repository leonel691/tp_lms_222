<?php
/**
 * enseignant/lecons.php — Toutes les leçons de l'enseignant (gestion + upload)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('enseignant');
$user = currentUser();
$db   = getDB();

$stmt = $db->prepare("
  SELECT l.*, c.id AS cours_id, c.titre AS cours_titre,
    e.id AS evaluation_id
  FROM lecons l
  JOIN cours c ON c.id = l.cours_id
  LEFT JOIN evaluations e ON e.lecon_id = l.id
  WHERE c.enseignant_id = ? AND l.actif = 1
  ORDER BY c.titre ASC, l.ordre ASC
");
$stmt->execute([$user['id']]);
$lecons = $stmt->fetchAll();

$pageTitle  = 'Mes leçons';
$activePage = 'lecons';
$extraCss   = '/assets/css/cours.css';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="section-header">
  <h2 class="section-title">Toutes mes leçons</h2>
  <a href="<?= url('enseignant/cours.php') ?>" class="btn btn--primary btn--sm">
    <i class="ti ti-plus"></i> Ajouter via un cours
  </a>
</div>

<p style="color:var(--text-muted);font-size:14px;margin-bottom:20px">
  Pour ajouter une leçon avec PDF ou vidéo, sélectionnez d'abord un cours puis cliquez sur « Ajouter une leçon ».
</p>

<?php if (empty($lecons)): ?>
<div class="empty-state">
  <img class="empty-state__img" src="<?= assetImg('empty-state.svg') ?>" alt="">
  <p>Aucune leçon pour le moment.</p>
  <a href="<?= url('enseignant/cours_form.php?new=1') ?>" class="btn btn--primary">
    <i class="ti ti-plus"></i> Créer un cours et ajouter une leçon
  </a>
</div>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Cours</th>
        <th>Leçon</th>
        <th>Type</th>
        <th>Fichier</th>
        <th>QCM</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($lecons as $l): ?>
      <tr>
        <td><?= htmlspecialchars($l['cours_titre']) ?></td>
        <td><?= htmlspecialchars($l['titre']) ?></td>
        <td><span class="badge badge--info"><?= strtoupper($l['type_media']) ?></span></td>
        <td style="font-size:12px;color:var(--text-muted)"><?= htmlspecialchars($l['fichier_url']) ?></td>
        <td>
          <?php if ($l['evaluation_id']): ?>
            <span class="badge badge--success"><i class="ti ti-check"></i> Oui</span>
          <?php else: ?>
            <span class="badge badge--warning">Non</span>
          <?php endif; ?>
        </td>
        <td style="display:flex;gap:6px;flex-wrap:wrap">
          <a href="<?= url('enseignant/lecon_form.php?cours_id=' . $l['cours_id'] . '&id=' . $l['id']) ?>" class="btn btn--outline btn--sm" title="Modifier / remplacer fichier">
            <i class="ti ti-edit"></i>
          </a>
          <?php if ($l['evaluation_id']): ?>
          <a href="<?= url('enseignant/evaluation_form.php?lecon_id=' . $l['id']) ?>" class="btn btn--outline btn--sm" title="QCM">
            <i class="ti ti-clipboard-check"></i>
          </a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
