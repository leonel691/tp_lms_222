<?php
/**
 * promoteur/etudiants.php — Suivi des étudiants inscrits aux modules
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('promoteur');
$user = currentUser();
$db   = getDB();

$stmt = $db->prepare("SELECT id, titre FROM modules WHERE promoteur_id = ? ORDER BY titre");
$stmt->execute([$user['id']]);
$modules = $stmt->fetchAll();

$moduleId = (int)($_GET['module_id'] ?? ($modules[0]['id'] ?? 0));
$etudiants = [];

if ($moduleId > 0) {
    $stmt = $db->prepare("SELECT cours_id FROM module_cours WHERE module_id = ?");
    $stmt->execute([$moduleId]);
    $coursIds = array_column($stmt->fetchAll(), 'cours_id');

    $stmt = $db->prepare("
      SELECT u.id, u.nom, u.prenom, u.email, im.date_inscription, im.statut
      FROM inscriptions_modules im
      JOIN users u ON u.id = im.etudiant_id
      WHERE im.module_id = ?
      ORDER BY im.date_inscription DESC
    ");
    $stmt->execute([$moduleId]);
    $etudiants = $stmt->fetchAll();

    foreach ($etudiants as &$e) {
        if (empty($coursIds)) {
            $e['progression_moyenne'] = 0;
            continue;
        }
        $total = 0;
        foreach ($coursIds as $cid) {
            $total += calculerProgression($e['id'], (int)$cid);
        }
        $e['progression_moyenne'] = round($total / count($coursIds));
    }
    unset($e);
}

$pageTitle  = 'Étudiants';
$activePage = 'etudiants';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="section-header">
  <h2 class="section-title">Suivi des étudiants</h2>
</div>

<div class="panel" style="margin-bottom:24px">
  <div class="form-field" style="margin-bottom:0">
    <label for="filter_module">Filtrer par module</label>
    <select id="filter_module" onchange="window.location='?module_id=' + this.value">
      <?php if (empty($modules)): ?>
      <option value="">Aucun module</option>
      <?php else: ?>
      <?php foreach ($modules as $m): ?>
      <option value="<?= $m['id'] ?>" <?= $m['id'] == $moduleId ? 'selected' : '' ?>>
        <?= htmlspecialchars($m['titre']) ?>
      </option>
      <?php endforeach; ?>
      <?php endif; ?>
    </select>
  </div>
</div>

<?php if (empty($modules)): ?>
<div class="empty-state">
  <img class="empty-state__img" src="<?= assetImg('empty-state.svg') ?>" alt="">
  <p>Créez d'abord un module pour suivre vos étudiants.</p>
  <a href="<?= url('promoteur/modules.php') ?>" class="btn btn--primary">Créer un module</a>
</div>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Étudiant</th>
        <th>Email</th>
        <th>Progression</th>
        <th>Statut</th>
        <th>Inscrit le</th>
        <th>Certificat</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($etudiants)): ?>
      <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-muted)">Aucun étudiant inscrit à ce module.</td></tr>
      <?php else: ?>
      <?php foreach ($etudiants as $e):
        $stmt = $db->prepare("SELECT code_unique FROM certificats WHERE etudiant_id = ? AND module_id = ?");
        $stmt->execute([$e['id'], $moduleId]);
        $cert = $stmt->fetch();
      ?>
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div class="avatar" style="width:30px;height:30px;font-size:11px;background:#7C3AED">
              <?= strtoupper(mb_substr($e['prenom'],0,1).mb_substr($e['nom'],0,1)) ?>
            </div>
            <?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?>
          </div>
        </td>
        <td style="color:var(--text-muted)"><?= htmlspecialchars($e['email']) ?></td>
        <td>
          <div class="progress-bar" style="width:100px;display:inline-block;vertical-align:middle">
            <div class="progress-fill" style="width:<?= $e['progression_moyenne'] ?>%"></div>
          </div>
          <span style="font-size:12px;margin-left:6px"><?= $e['progression_moyenne'] ?>%</span>
        </td>
        <td>
          <?php $badgeInfo = statutModuleBadge($e['statut']); ?>
          <span class="badge <?= $badgeInfo['class'] ?>"><?= $badgeInfo['label'] ?></span>
        </td>
        <td style="font-size:12px;color:var(--text-muted)"><?= date('d/m/Y', strtotime($e['date_inscription'])) ?></td>
        <td>
          <?php if ($cert): ?>
          <a href="<?= url('etudiant/certificat.php?code=' . urlencode($cert['code_unique'])) ?>" class="btn btn--outline btn--sm" target="_blank">
            <i class="ti ti-certificate"></i> Voir
          </a>
          <?php elseif ($e['progression_moyenne'] >= 100): ?>
          <a href="<?= url('promoteur/certificats.php') ?>?module_id=<?= $moduleId ?>" class="btn btn--primary btn--sm">
            Émettre
          </a>
          <?php else: ?>
          <span style="color:var(--text-hint)">—</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
