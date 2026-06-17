<?php
/**
 * enseignant/dashboard.php — Tableau de bord Enseignant
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('enseignant');
$user = currentUser();
$db   = getDB();

// ── Stats ─────────────────────────────────
$stmt = $db->prepare("SELECT COUNT(*) FROM cours WHERE enseignant_id = ?");
$stmt->execute([$user['id']]);
$totalCours = $stmt->fetchColumn();

$stmt = $db->prepare("
  SELECT COUNT(DISTINCT i.etudiant_id)
  FROM inscriptions i
  JOIN cours c ON c.id = i.cours_id
  WHERE c.enseignant_id = ?
");
$stmt->execute([$user['id']]);
$totalEtudiants = $stmt->fetchColumn();

$stmt = $db->prepare("
  SELECT COUNT(*)
  FROM lecons l
  JOIN cours c ON c.id = l.cours_id
  WHERE c.enseignant_id = ? AND l.actif = 1
");
$stmt->execute([$user['id']]);
$totalLecons = $stmt->fetchColumn();

$stmt = $db->prepare("
  SELECT COUNT(*)
  FROM evaluations e
  JOIN lecons l ON l.id = e.lecon_id
  JOIN cours c  ON c.id = l.cours_id
  WHERE c.enseignant_id = ?
");
$stmt->execute([$user['id']]);
$totalEvals = $stmt->fetchColumn();

// ── Derniers cours ────────────────────────
$stmt = $db->prepare("
  SELECT c.*,
    (SELECT COUNT(*) FROM lecons WHERE cours_id = c.id AND actif = 1) AS nb_lecons,
    (SELECT COUNT(DISTINCT etudiant_id) FROM inscriptions WHERE cours_id = c.id) AS nb_etudiants
  FROM cours c
  WHERE c.enseignant_id = ?
  ORDER BY c.updated_at DESC
  LIMIT 6
");
$stmt->execute([$user['id']]);
$coursList = $stmt->fetchAll();

// ── Dernières tentatives ──────────────────
$stmt = $db->prepare("
  SELECT t.*, u.nom, u.prenom, e.titre AS eval_titre, l.titre AS lecon_titre
  FROM tentatives t
  JOIN users u       ON u.id = t.etudiant_id
  JOIN evaluations e ON e.id = t.evaluation_id
  JOIN lecons l      ON l.id = e.lecon_id
  JOIN cours c       ON c.id = l.cours_id
  WHERE c.enseignant_id = ?
  ORDER BY t.date_tentative DESC
  LIMIT 8
");
$stmt->execute([$user['id']]);
$tentatives = $stmt->fetchAll();

$pageTitle    = 'Tableau de bord';
$pageSubtitle = 'Bonjour, ' . $user['prenom'] . ' !';
$activePage   = 'dashboard';
$extraJs      = '/assets/js/cours.js';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ── Bannière ──────────────────────────── -->
<div class="hero-banner hero-banner--enseignant">
  <div class="hero-banner__content">
    <h2 class="hero-banner__title">Bonjour, <?= htmlspecialchars($user['prenom']) ?> !</h2>
    <p class="hero-banner__sub">
      Vous avez créé <strong><?= $totalCours ?></strong> cours et accompagnez <strong><?= $totalEtudiants ?></strong> étudiant<?= $totalEtudiants > 1 ? 's' : '' ?>.
    </p>
  </div>
  <div class="hero-banner__actions">
    <button class="btn btn--outline" onclick="openModal('modal_new_cours')">
      <i class="ti ti-plus"></i> Nouveau cours
    </button>
  </div>
  <img class="hero-banner__img" src="<?= roleHeroImage('enseignant') ?>" alt="">
</div>

<!-- ── Stats ────────────────────────────── -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#EEF2FF;color:#4F46E5">
      <i class="ti ti-book" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $totalCours ?></div>
      <div class="stat-card__label">Cours créés</div>
      <div class="stat-card__trend up"><i class="ti ti-trending-up"></i> Actifs</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#ECFDF5;color:#10B981">
      <i class="ti ti-users" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $totalEtudiants ?></div>
      <div class="stat-card__label">Étudiants inscrits</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#FFF7ED;color:#F97316">
      <i class="ti ti-file-text" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $totalLecons ?></div>
      <div class="stat-card__label">Leçons publiées</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-card__icon" style="background:#F0F9FF;color:#0EA5E9">
      <i class="ti ti-clipboard-check" aria-hidden="true"></i>
    </div>
    <div class="stat-card__body">
      <div class="stat-card__value"><?= $totalEvals ?></div>
      <div class="stat-card__label">Évaluations créées</div>
    </div>
  </div>
</div>

<!-- ── Mes cours ─────────────────────────── -->
<div class="section-header">
  <h2 class="section-title">Mes cours récents</h2>
  <div style="display:flex;gap:10px">
    <a href="<?= url('enseignant/cours.php') ?>" class="section-action">Voir tout <i class="ti ti-arrow-right"></i></a>
    <button class="btn btn--primary btn--sm" onclick="openModal('modal_new_cours')">
      <i class="ti ti-plus"></i> Nouveau cours
    </button>
  </div>
</div>

<?php if (empty($coursList)): ?>
<div style="text-align:center;padding:60px 20px;background:var(--white);border:1px dashed var(--border);border-radius:var(--radius);margin-bottom:28px">
  <i class="ti ti-book-off" style="font-size:40px;color:var(--text-hint)"></i>
  <p style="margin-top:12px;color:var(--text-muted);font-size:14px">Vous n'avez pas encore créé de cours.</p>
  <button class="btn btn--primary" style="margin-top:16px" onclick="openModal('modal_new_cours')">
    <i class="ti ti-plus"></i> Créer mon premier cours
  </button>
</div>
<?php else: ?>
<div class="cards-grid" id="cours_grid">
  <?php foreach ($coursList as $cours): ?>
  <div class="card" onclick="window.location=appUrl('/enseignant/cours_form.php?id=<?= $cours['id'] ?>')">
    <div class="card__cover<?= empty($cours['image_couverture']) ? ' card__cover--default' : '' ?>">
      <img src="<?= courseCoverUrl($cours['image_couverture'] ?? null, (int)$cours['id']) ?>" alt="<?= htmlspecialchars($cours['titre']) ?>">
      <span class="card__status <?= $cours['statut'] ?>"><?= ucfirst($cours['statut']) ?></span>
    </div>
    <div class="card__body">
      <div class="card__title"><?= htmlspecialchars($cours['titre']) ?></div>
      <div class="card__desc"><?= htmlspecialchars($cours['description'] ?? '—') ?></div>
      <div class="card__meta">
        <span class="card__meta-item"><i class="ti ti-file-text"></i> <?= $cours['nb_lecons'] ?> leçon<?= $cours['nb_lecons'] > 1 ? 's' : '' ?></span>
        <span class="card__meta-item"><i class="ti ti-users"></i> <?= $cours['nb_etudiants'] ?> étudiant<?= $cours['nb_etudiants'] > 1 ? 's' : '' ?></span>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ── Dernières tentatives ───────────────── -->
<div class="section-header">
  <h2 class="section-title">Dernières tentatives d'évaluation</h2>
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Étudiant</th>
        <th>Leçon</th>
        <th>Évaluation</th>
        <th>Note</th>
        <th>Résultat</th>
        <th>Date</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($tentatives)): ?>
      <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:32px">Aucune tentative pour le moment.</td></tr>
      <?php else: ?>
      <?php foreach ($tentatives as $t): ?>
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <div class="avatar" style="width:28px;height:28px;font-size:11px">
              <?= strtoupper(mb_substr($t['prenom'],0,1).mb_substr($t['nom'],0,1)) ?>
            </div>
            <?= htmlspecialchars($t['prenom'] . ' ' . $t['nom']) ?>
          </div>
        </td>
        <td><?= htmlspecialchars($t['lecon_titre']) ?></td>
        <td><?= htmlspecialchars($t['eval_titre']) ?></td>
        <td style="font-weight:600">
          <?= round(($t['note_obtenue'] / max($t['note_max'],1)) * 100) ?>%
        </td>
        <td>
          <?php if ($t['est_reussie']): ?>
            <span class="badge badge--success"><i class="ti ti-check"></i> Réussi</span>
          <?php else: ?>
            <span class="badge badge--danger"><i class="ti ti-x"></i> Échoué</span>
          <?php endif; ?>
        </td>
        <td style="color:var(--text-muted);font-size:12px">
          <?= date('d/m/Y H:i', strtotime($t['date_tentative'])) ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- ── Modal : Nouveau cours ─────────────── -->
<div class="modal-overlay" id="modal_new_cours">
  <div class="modal">
    <div class="modal__header">
      <h3 class="modal__title">Créer un nouveau cours</h3>
      <button class="modal__close" onclick="closeModal('modal_new_cours')">&times;</button>
    </div>
    <form id="form_new_cours">
      <div style="margin-bottom:16px">
        <label style="font-size:13px;font-weight:500;display:block;margin-bottom:6px">Titre du cours *</label>
        <input type="text" id="new_cours_titre" placeholder="Ex : Introduction à Python" style="width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-size:14px;outline:none;font-family:inherit">
      </div>
      <div style="margin-bottom:16px">
        <label style="font-size:13px;font-weight:500;display:block;margin-bottom:6px">Description</label>
        <textarea id="new_cours_desc" rows="3" placeholder="Décrivez brièvement ce cours…" style="width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-size:14px;resize:vertical;font-family:inherit;outline:none"></textarea>
      </div>
      <div style="margin-bottom:20px">
        <label style="font-size:13px;font-weight:500;display:block;margin-bottom:6px">Statut</label>
        <select id="new_cours_statut" style="width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-size:14px;font-family:inherit;outline:none">
          <option value="brouillon">Brouillon (non visible)</option>
          <option value="publie">Publié (visible aux étudiants)</option>
        </select>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end">
        <button type="button" class="btn btn--outline" onclick="closeModal('modal_new_cours')">Annuler</button>
        <button type="submit" class="btn btn--primary" id="btn_save_cours">
          <i class="ti ti-check"></i> Créer le cours
        </button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('form_new_cours')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = document.getElementById('btn_save_cours');
  btn.disabled = true;
  const fd = new FormData();
  fd.append('action',      'create');
  fd.append('titre',       document.getElementById('new_cours_titre').value.trim());
  fd.append('description', document.getElementById('new_cours_desc').value.trim());
  fd.append('statut',      document.getElementById('new_cours_statut').value);
  const res = await ajax('/api/cours.php', 'POST', fd);
  btn.disabled = false;
  if (res.success) {
    closeModal('modal_new_cours');
    showToast('Cours créé avec succès !');
    setTimeout(() => window.location.href = appUrl('/enseignant/cours_form.php?id=' + res.data.id), 900);
  } else {
    showToast(res.message || 'Erreur lors de la création.', 'error');
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>