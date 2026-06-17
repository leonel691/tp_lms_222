<?php
/**
 * enseignant/evaluations.php — Toutes les évaluations QCM de l'enseignant
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('enseignant');
$user = currentUser();
$db   = getDB();

$stmt = $db->prepare("
  SELECT e.*, l.titre AS lecon_titre, l.id AS lecon_id, c.titre AS cours_titre, c.id AS cours_id,
    (SELECT COUNT(*) FROM questions WHERE evaluation_id = e.id) AS nb_questions
  FROM evaluations e
  JOIN lecons l ON l.id = e.lecon_id
  JOIN cours c ON c.id = l.cours_id
  WHERE c.enseignant_id = ?
  ORDER BY c.titre ASC, l.ordre ASC
");
$stmt->execute([$user['id']]);
$evaluations = $stmt->fetchAll();

// Leçons sans évaluation
$stmt = $db->prepare("
  SELECT l.id, l.titre, c.titre AS cours_titre, c.id AS cours_id
  FROM lecons l
  JOIN cours c ON c.id = l.cours_id
  LEFT JOIN evaluations e ON e.lecon_id = l.id
  WHERE c.enseignant_id = ? AND l.actif = 1 AND e.id IS NULL
  ORDER BY c.titre ASC
");
$stmt->execute([$user['id']]);
$sansEval = $stmt->fetchAll();

$pageTitle  = 'Mes évaluations';
$activePage = 'evaluations';
$extraCss   = '/assets/css/cours.css';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="section-header">
  <h2 class="section-title">Évaluations (QCM)</h2>
</div>

<?php if (!empty($sansEval)): ?>
<div class="panel" style="margin-bottom:24px;border-left:4px solid var(--warning)">
  <h3 class="section-title" style="font-size:14px;margin-bottom:12px">Leçons sans QCM (<?= count($sansEval) ?>)</h3>
  <div class="lesson-list">
    <?php foreach ($sansEval as $l): ?>
    <div class="lesson-item">
      <div class="lesson-item__icon pdf"><i class="ti ti-alert-circle"></i></div>
      <div class="lesson-item__info">
        <div class="lesson-item__title"><?= htmlspecialchars($l['titre']) ?></div>
        <div class="lesson-item__meta"><?= htmlspecialchars($l['cours_titre']) ?></div>
      </div>
      <a href="<?= url('enseignant/evaluation_form.php?lecon_id=' . $l['id']) ?>" class="btn btn--primary btn--sm">
        <i class="ti ti-plus"></i> Créer le QCM
      </a>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php if (empty($evaluations)): ?>
<div class="empty-state">
  <img class="empty-state__img" src="<?= assetImg('empty-state.svg') ?>" alt="">
  <p>Aucune évaluation créée.</p>
  <a href="<?= url('enseignant/lecons.php') ?>" class="btn btn--primary">Voir mes leçons</a>
</div>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Cours</th>
        <th>Leçon</th>
        <th>Évaluation</th>
        <th>Questions</th>
        <th>Passage</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($evaluations as $e): ?>
      <tr>
        <td><?= htmlspecialchars($e['cours_titre']) ?></td>
        <td><?= htmlspecialchars($e['lecon_titre']) ?></td>
        <td><?= htmlspecialchars($e['titre']) ?></td>
        <td><?= $e['nb_questions'] ?></td>
        <td><?= $e['note_passage'] ?>%</td>
        <td>
          <a href="<?= url('enseignant/evaluation_form.php?lecon_id=' . $e['lecon_id']) ?>" class="btn btn--outline btn--sm">
            <i class="ti ti-edit"></i> Modifier
          </a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
