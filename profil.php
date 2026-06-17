<?php
/**
 * profil.php — Profil de l'utilisateur connecté (tous rôles)
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requireAuth();
$user = currentUser();
$db   = getDB();

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$profil = $stmt->fetch();

if (!$profil) {
    header('Location: ' . url('logout.php'));
    exit;
}

$stats = [];
switch ($user['role']) {
    case 'enseignant':
        $stmt = $db->prepare("SELECT COUNT(*) FROM cours WHERE enseignant_id = ?");
        $stmt->execute([$user['id']]);
        $stats['cours'] = (int)$stmt->fetchColumn();
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM lecons l JOIN cours c ON c.id = l.cours_id WHERE c.enseignant_id = ?
        ");
        $stmt->execute([$user['id']]);
        $stats['lecons'] = (int)$stmt->fetchColumn();
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM evaluations e
            JOIN lecons l ON l.id = e.lecon_id
            JOIN cours c ON c.id = l.cours_id
            WHERE c.enseignant_id = ?
        ");
        $stmt->execute([$user['id']]);
        $stats['evaluations'] = (int)$stmt->fetchColumn();
        break;
    case 'etudiant':
        $stmt = $db->prepare("SELECT COUNT(*) FROM inscriptions WHERE etudiant_id = ?");
        $stmt->execute([$user['id']]);
        $stats['cours'] = (int)$stmt->fetchColumn();
        $stmt = $db->prepare("SELECT COUNT(*) FROM tentatives WHERE etudiant_id = ? AND est_reussie = 1");
        $stmt->execute([$user['id']]);
        $stats['evaluations'] = (int)$stmt->fetchColumn();
        $stmt = $db->prepare("SELECT COUNT(*) FROM certificats WHERE etudiant_id = ?");
        $stmt->execute([$user['id']]);
        $stats['certificats'] = (int)$stmt->fetchColumn();
        break;
    case 'promoteur':
        $stmt = $db->prepare("SELECT COUNT(*) FROM modules WHERE promoteur_id = ?");
        $stmt->execute([$user['id']]);
        $stats['modules'] = (int)$stmt->fetchColumn();
        $stmt = $db->prepare("
            SELECT COUNT(DISTINCT im.etudiant_id) FROM inscriptions_modules im
            JOIN modules m ON m.id = im.module_id WHERE m.promoteur_id = ?
        ");
        $stmt->execute([$user['id']]);
        $stats['etudiants'] = (int)$stmt->fetchColumn();
        $stmt = $db->prepare("SELECT COUNT(*) FROM certificats WHERE promoteur_id = ?");
        $stmt->execute([$user['id']]);
        $stats['certificats'] = (int)$stmt->fetchColumn();
        break;
}

$pageTitle  = 'Mon profil';
$activePage = 'profil';

require_once __DIR__ . '/includes/header.php';

$initiale = strtoupper(mb_substr($profil['prenom'], 0, 1) . mb_substr($profil['nom'], 0, 1));
$roleLabels = ['enseignant' => 'Enseignant', 'etudiant' => 'Étudiant', 'promoteur' => 'Promoteur'];
?>

<div class="profil-grid">

  <div class="panel profil-card">
    <div class="profil-card__avatar"><?= $initiale ?></div>
    <h2 class="profil-card__name"><?= htmlspecialchars($profil['prenom'] . ' ' . $profil['nom']) ?></h2>
    <p class="profil-card__role"><?= $roleLabels[$profil['role']] ?? $profil['role'] ?></p>
    <p class="profil-card__email"><i class="ti ti-mail"></i> <?= htmlspecialchars($profil['email']) ?></p>
    <p class="profil-card__since">
      <i class="ti ti-calendar"></i>
      Membre depuis le <?= date('d/m/Y', strtotime($profil['created_at'])) ?>
    </p>
  </div>

  <div class="panel">
    <h3 class="section-title" style="margin-bottom:16px">Statistiques</h3>
    <div class="stats-grid" style="margin-bottom:0">
      <?php if ($user['role'] === 'enseignant'): ?>
      <div class="stat-card">
        <div class="stat-card__body">
          <div class="stat-card__value"><?= $stats['cours'] ?? 0 ?></div>
          <div class="stat-card__label">Cours créés</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-card__body">
          <div class="stat-card__value"><?= $stats['lecons'] ?? 0 ?></div>
          <div class="stat-card__label">Leçons</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-card__body">
          <div class="stat-card__value"><?= $stats['evaluations'] ?? 0 ?></div>
          <div class="stat-card__label">Évaluations</div>
        </div>
      </div>
      <?php elseif ($user['role'] === 'etudiant'): ?>
      <div class="stat-card">
        <div class="stat-card__body">
          <div class="stat-card__value"><?= $stats['cours'] ?? 0 ?></div>
          <div class="stat-card__label">Cours suivis</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-card__body">
          <div class="stat-card__value"><?= $stats['evaluations'] ?? 0 ?></div>
          <div class="stat-card__label">QCM réussis</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-card__body">
          <div class="stat-card__value"><?= $stats['certificats'] ?? 0 ?></div>
          <div class="stat-card__label">Certificats</div>
        </div>
      </div>
      <?php else: ?>
      <div class="stat-card">
        <div class="stat-card__body">
          <div class="stat-card__value"><?= $stats['modules'] ?? 0 ?></div>
          <div class="stat-card__label">Modules</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-card__body">
          <div class="stat-card__value"><?= $stats['etudiants'] ?? 0 ?></div>
          <div class="stat-card__label">Étudiants</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-card__body">
          <div class="stat-card__value"><?= $stats['certificats'] ?? 0 ?></div>
          <div class="stat-card__label">Certificats émis</div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

</div>

<style>
.profil-grid { display:grid; grid-template-columns:320px 1fr; gap:24px; align-items:start; }
.profil-card { text-align:center; padding:32px 24px; }
.profil-card__avatar {
  width:88px; height:88px; border-radius:50%; margin:0 auto 16px;
  background:var(--role-color); color:#fff; font-size:32px; font-weight:700;
  display:flex; align-items:center; justify-content:center;
}
.profil-card__name { font-size:22px; font-weight:700; margin-bottom:4px; }
.profil-card__role { color:var(--role-color); font-weight:600; font-size:13px; margin-bottom:16px; }
.profil-card__email, .profil-card__since { color:var(--text-muted); font-size:14px; margin-top:8px; }
@media (max-width:768px) { .profil-grid { grid-template-columns:1fr; } }
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
