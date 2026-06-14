<?php
/**
 * promoteur/dashboard.php — Tableau de bord Promoteur
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('promoteur');
$user = currentUser();
$db   = getDB();

// ── Stats ─────────────────────────────────
$stmt = $db->prepare("SELECT COUNT(*) FROM modules WHERE promoteur_id = ?");
$stmt->execute([$user['id']]);
$totalModules = $stmt->fetchColumn();

$stmt = $db->prepare("
  SELECT COUNT(DISTINCT im.etudiant_id)
  FROM inscriptions_modules im
  JOIN modules m ON m.id = im.module_id
  WHERE m.promoteur_id = ?
");
$stmt->execute([$user['id']]);
$totalEtudiants = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM certificats WHERE promoteur_id = ?");
$stmt->execute([$user['id']]);
$totalCerts = $stmt->fetchColumn();

$stmt = $db->prepare("
  SELECT COUNT(*)
  FROM inscriptions_modules im
  JOIN modules m ON m.id = im.module_id
  WHERE m.promoteur_id = ? AND im.statut = 'valide'
");
$stmt->execute([$user['id']]);
$totalValides = $stmt->fetchColumn();

// ── Mes modules ───────────────────────────
$stmt = $db->prepare("
  SELECT m.*,
    (SELECT COUNT(*) FROM module_cours WHERE module_id = m.id) AS nb_cours,
    (SELECT COUNT(*) FROM inscriptions_modules WHERE module_id = m.id) AS nb_etudiants,
    (SELECT COUNT(*) FROM inscriptions_modules WHERE module_id = m.id AND statut = 'valide') AS nb_valides
  FROM modules m
  WHERE m.promoteur_id = ?
  ORDER BY m.created_at DESC
  LIMIT 6
");
$stmt->execute([$user['id']]);
$modulesList = $stmt->fetchAll();

// ── Étudiants récents ─────────────────────
$stmt = $db->prepare("
  SELECT u.nom, u.prenom, u.email, im.date_inscription, im.statut, m.titre AS module_titre
  FROM inscriptions_modules im
  JOIN modules m ON m.id = im.module_id
  JOIN users u   ON u.id = im.etudiant_id
  WHERE m.promoteur_id = ?
  ORDER BY im.date_inscription DESC
  LIMIT 8
");
$stmt->execute([$user['id']]);
$etudiantsRecents = $stmt->fetchAll();

// ── Taux de complétion global ─────────────
$tauxCompletion = $totalEtudiants > 0
  ? round(($totalValides / $totalEtudiants) * 100)
  : 0;

$pageTitle  = 'Tableau de bord';
$activePage = 'dashboard';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ── Bannière ──────────────────────────── -->
<div style="background:linear-gradient(135deg,#7C3AED,#6D28D9);border-radius:var(--radius);padding:28px 32px;margin-bottom:28px;color:#fff;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px">
  <div>
    <h2 style="font-size:22px;font-weight:700;margin-bottom:6px">
      Bonjour, <?= htmlspecialchars($user['prenom']) ?> !
    </h2>
    <p style="opacity:.82;font-size:14px">
      Vous gérez <strong><?= $totalModules ?></strong> module<?= $totalModules > 1 ? 's' : '' ?> et suivez <strong><?= $totalEtudiants ?></strong> étudiant<?= $totalEtudiants > 1 ? 's' : '' ?>.
    </p>
  </div>
  <button class="btn btn--outline" style="border-color:rgba(255,255,255,.5);color:#fff" onclick="openModal('modal_new_module')">
    <i class="ti ti-plus"></i> Nouveau module
  </button>
</div>

<!-- ── Stats ─────────────────────────────── -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#F5F3FF;color:#7C3AED">
      <i class="ti ti-stack" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $totalModules ?></div>
      <div class="stat-card__label">Modules créés</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#EFF6FF;color:#3B82F6">
      <i class="ti ti-users" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $totalEtudiants ?></div>
      <div class="stat-card__label">Étudiants suivis</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#ECFDF5;color:#10B981">
      <i class="ti ti-circle-check" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $tauxCompletion ?>%</div>
      <div class="stat-card__label">Taux de complétion</div>
      <div class="progress-bar" style="margin-top:8px">
        <div class="progress-fill" style="width:<?= $tauxCompletion ?>%"></div>
      </div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#FFF7ED;color:#F97316">
      <i class="ti ti-certificate" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $totalCerts ?></div>
      <div class="stat-card__label">Certificats émis</div>
    </div>
  </div>
</div>

<!-- ── Mes modules ────────────────────────── -->
<div class="section-header">
  <h2 class="section-title">Mes modules</h2>
  <a href="/promoteur/modules.php" class="section-action">Gérer <i class="ti ti-arrow-right"></i></a>
</div>

<?php if (empty($modulesList)): ?>
<div style="text-align:center;padding:60px 20px;background:var(--white);border:1px dashed var(--border);border-radius:var(--radius);margin-bottom:28px">
  <i class="ti ti-stack" style="font-size:40px;color:var(--text-hint)"></i>
  <p style="margin-top:12px;color:var(--text-muted)">Aucun module créé pour l'instant.</p>
  <button class="btn btn--primary" style="margin-top:16px" onclick="openModal('modal_new_module')">
    <i class="ti ti-plus"></i> Créer un module
  </button>
</div>
<?php else: ?>
<div class="cards-grid" style="margin-bottom:28px">
  <?php foreach ($modulesList as $m): ?>
  <div class="card" onclick="window.location='/promoteur/module_form.php?id=<?= $m['id'] ?>'">
    <div class="card__cover" style="background:linear-gradient(135deg,#F5F3FF,#EDE9FE)">
      <i class="ti ti-stack" style="font-size:42px;color:#7C3AED;opacity:.5"></i>
      <?php if ($m['actif']): ?>
        <span class="card__status publie">Actif</span>
      <?php else: ?>
        <span class="card__status archive">Inactif</span>
      <?php endif; ?>
    </div>
    <div class="card__body">
      <div class="card__title"><?= htmlspecialchars($m['titre']) ?></div>
      <div class="card__desc"><?= htmlspecialchars($m['description'] ?? '—') ?></div>
      <div class="card__meta">
        <span class="card__meta-item"><i class="ti ti-book"></i> <?= $m['nb_cours'] ?> cours</span>
        <span class="card__meta-item"><i class="ti ti-users"></i> <?= $m['nb_etudiants'] ?> étudiants</span>
        <span class="card__meta-item"><i class="ti ti-check"></i> <?= $m['nb_valides'] ?> validés</span>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ── Étudiants récents ───────────────────── -->
<div class="section-header">
  <h2 class="section-title">Étudiants récents</h2>
  <a href="/promoteur/etudiants.php" class="section-action">Voir tout <i class="ti ti-arrow-right"></i></a>
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Étudiant</th>
        <th>Email</th>
        <th>Module</th>
        <th>Statut</th>
        <th>Inscrit le</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($etudiantsRecents)): ?>
      <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:32px">Aucun étudiant inscrit.</td></tr>
      <?php else: ?>
      <?php foreach ($etudiantsRecents as $e): ?>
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
        <td><?= htmlspecialchars($e['module_titre']) ?></td>
        <td>
          <?php
          $badgeClass = match($e['statut']) {
            'valide'   => 'badge--success',
            'echoue'   => 'badge--danger',
            default    => 'badge--info',
          };
          $badgeLabel = match($e['statut']) {
            'valide'   => 'Validé',
            'echoue'   => 'Échoué',
            default    => 'En cours',
          };
          ?>
          <span class="badge <?= $badgeClass ?>"><?= $badgeLabel ?></span>
        </td>
        <td style="color:var(--text-muted);font-size:12px"><?= date('d/m/Y', strtotime($e['date_inscription'])) ?></td>
        <td>
          <?php if ($e['statut'] === 'en_cours'): ?>
          <button class="btn btn--sm btn--outline" onclick="event.stopPropagation()">
            <i class="ti ti-certificate"></i> Certifier
          </button>
          <?php else: ?>
          <span style="font-size:12px;color:var(--text-hint)">—</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- ── Modal : Nouveau module ─────────────── -->
<div class="modal-overlay" id="modal_new_module">
  <div class="modal">
    <div class="modal__header">
      <h3 class="modal__title">Créer un nouveau module</h3>
      <button class="modal__close" onclick="closeModal('modal_new_module')">&times;</button>
    </div>
    <form id="form_new_module">
      <div style="margin-bottom:16px">
        <label style="font-size:13px;font-weight:500;display:block;margin-bottom:6px">Titre du module *</label>
        <input type="text" id="new_module_titre" placeholder="Ex : Développement Web Full-Stack" style="width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-size:14px;outline:none;font-family:inherit">
      </div>
      <div style="margin-bottom:20px">
        <label style="font-size:13px;font-weight:500;display:block;margin-bottom:6px">Description</label>
        <textarea id="new_module_desc" rows="3" placeholder="Décrivez ce module…" style="width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-size:14px;resize:vertical;font-family:inherit;outline:none"></textarea>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end">
        <button type="button" class="btn btn--outline" onclick="closeModal('modal_new_module')">Annuler</button>
        <button type="submit" class="btn btn--primary" id="btn_save_module">
          <i class="ti ti-check"></i> Créer le module
        </button>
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
  fd.append('action',      'create');
  fd.append('titre',       document.getElementById('new_module_titre').value.trim());
  fd.append('description', document.getElementById('new_module_desc').value.trim());
  const res = await ajax('/api/modules.php', 'POST', fd);
  btn.disabled = false;
  if (res.success) {
    closeModal('modal_new_module');
    showToast('Module créé !');
    setTimeout(() => window.location.href = '/promoteur/module_form.php?id=' + res.data.id, 900);
  } else {
    showToast(res.message || 'Erreur.', 'error');
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>