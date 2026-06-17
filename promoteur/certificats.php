<?php
/**
 * promoteur/certificats.php — Émission de certificats par module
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

$preselectedModule = (int)($_GET['module_id'] ?? 0);

$pageTitle  = 'Certificats';
$activePage = 'certificats';
$extraCss   = '/assets/css/certificats.css';
$extraJs    = '/assets/js/certificats.js';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="section-header">
  <h2 class="section-title">Émission de certificats</h2>
</div>

<div class="panel" style="margin-bottom:24px">
  <div class="form-field" style="margin-bottom:0">
    <label for="select-module">Module</label>
    <select id="select-module">
      <option value="">— Choisir un module —</option>
      <?php foreach ($modules as $m): ?>
      <option value="<?= (int)$m['id'] ?>" <?= $m['id'] == $preselectedModule ? 'selected' : '' ?>>
        <?= htmlspecialchars($m['titre']) ?>
      </option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

<div id="certificats-content" class="hidden">
  <div class="panel" style="margin-bottom:24px">
    <h3 class="section-title" id="module-titre" style="margin-bottom:16px"></h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Étudiant</th>
            <th>Email</th>
            <th>Progression</th>
            <th>Note moy.</th>
            <th>Statut</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody id="etudiants-tbody"></tbody>
      </table>
    </div>
    <p id="empty-message" class="empty-message hidden">Aucun étudiant inscrit à ce module.</p>
  </div>

  <div class="panel">
    <h3 class="section-title" style="margin-bottom:16px">Certificats déjà émis</h3>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Étudiant</th>
            <th>Code</th>
            <th>Note finale</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody id="emis-tbody"></tbody>
      </table>
    </div>
    <p id="emis-empty-message" class="empty-message hidden">Aucun certificat émis pour ce module.</p>
  </div>
</div>

<div class="modal-overlay" id="modal-confirm">
  <div class="modal">
    <div class="modal__header">
      <h3 class="modal__title">Confirmer l'émission</h3>
      <button class="modal__close" onclick="closeModal('modal-confirm')">&times;</button>
    </div>
    <p id="confirm-text" style="margin-bottom:20px;color:var(--text-muted)"></p>
    <div style="display:flex;gap:10px;justify-content:flex-end">
      <button class="btn btn--outline" onclick="closeModal('modal-confirm')">Annuler</button>
      <button class="btn btn--primary" id="btn-confirm-generer">Émettre le certificat</button>
    </div>
  </div>
</div>

<script>
window.PRESELECTED_MODULE = <?= $preselectedModule ?>;
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
