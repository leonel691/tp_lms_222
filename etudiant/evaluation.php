<?php
/**
 * etudiant/evaluation.php — Passer une évaluation (QCM)
 * Paramètre GET : id (id de l'évaluation)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('etudiant');
$user = currentUser();
$db   = getDB();

$evaluationId = (int)($_GET['id'] ?? 0);

// Charger l'évaluation + leçon + cours (vérifier que le cours est publié)
$stmt = $db->prepare("
    SELECT e.*, l.id AS lecon_id, l.titre AS lecon_titre, l.cours_id,
        c.titre AS cours_titre, c.statut AS cours_statut
    FROM evaluations e
    JOIN lecons l ON l.id = e.lecon_id
    JOIN cours c  ON c.id = l.cours_id
    WHERE e.id = ?
");
$stmt->execute([$evaluationId]);
$eval = $stmt->fetch();

if (!$eval || $eval['cours_statut'] !== 'publie') {
    header('Location: /etudiant/catalogue.php');
    exit;
}

// Charger les questions + réponses (SANS révéler les bonnes réponses)
$stmt = $db->prepare("SELECT * FROM questions WHERE evaluation_id = ? ORDER BY ordre ASC, id ASC");
$stmt->execute([$evaluationId]);
$questions = $stmt->fetchAll();

foreach ($questions as &$q) {
    $stmt = $db->prepare("SELECT id, contenu FROM reponses WHERE question_id = ? ORDER BY id ASC");
    $stmt->execute([$q['id']]);
    $q['reponses'] = $stmt->fetchAll();

    // Déterminer si c'est un choix unique ou multiple (compte les bonnes réponses)
    $stmt = $db->prepare("SELECT COUNT(*) FROM reponses WHERE question_id = ? AND est_correcte = 1");
    $stmt->execute([$q['id']]);
    $q['choix_multiple'] = $stmt->fetchColumn() > 1;
}
unset($q);

// Infos sur les tentatives précédentes
$stmt = $db->prepare("
    SELECT COUNT(*) AS nb, MAX(est_reussie) AS deja_reussi
    FROM tentatives WHERE etudiant_id = ? AND evaluation_id = ?
");
$stmt->execute([$user['id'], $evaluationId]);
$tentativeInfo = $stmt->fetch();

$peutRepasser = $eval['tentatives_max'] == 0 || $tentativeInfo['nb'] < $eval['tentatives_max'];
$tentativesRestantes = $eval['tentatives_max'] == 0 ? '∞' : max(0, $eval['tentatives_max'] - $tentativeInfo['nb']);

$pageTitle    = $eval['titre'];
$pageSubtitle = $eval['cours_titre'] . ' › ' . $eval['lecon_titre'];
$activePage   = 'cours';
$extraJs      = '/assets/js/evaluation.js';
$extraCss     = '/assets/css/evaluation.css';

require_once __DIR__ . '/../includes/header.php';
?>

<a href="<?= url('etudiant/lecon.php?id=' . $eval['lecon_id']) ?>" class="btn btn--ghost btn--sm" style="margin-bottom:16px">
  <i class="ti ti-arrow-left"></i> Retour à la leçon
</a>

<div style="max-width:760px">

  <!-- ── En-tête de l'évaluation ────────────── -->
  <div class="qcm-header">
    <div>
      <div class="qcm-header__title"><?= htmlspecialchars($eval['titre']) ?></div>
      <div class="qcm-header__meta">
        <?= count($questions) ?> question<?= count($questions) > 1 ? 's' : '' ?>
        · Note de passage : <?= $eval['note_passage'] ?>%
        · Tentatives restantes :
        <strong id="tentatives_restantes"><?= $tentativesRestantes ?></strong>
      </div>
    </div>
    <?php if ((bool)$tentativeInfo['deja_reussi']): ?>
      <span class="badge badge--success" style="font-size:13px;padding:6px 14px">
        <i class="ti ti-circle-check"></i> Déjà réussi
      </span>
    <?php endif; ?>
  </div>

  <?php if (!$peutRepasser && !$tentativeInfo['deja_reussi']): ?>
  <!-- ── Plus de tentatives disponibles ─────── -->
  <div class="qcm-result">
    <div class="qcm-result__icon danger"><i class="ti ti-ban"></i></div>
    <div class="qcm-result__score" style="color:var(--danger)">0/<?= $eval['tentatives_max'] ?></div>
    <div class="qcm-result__label">Tentatives épuisées</div>
    <div class="qcm-result__sub">Vous avez utilisé toutes vos tentatives pour cette évaluation. Contactez votre enseignant si besoin.</div>
  </div>

  <?php else: ?>

  <!-- ── Formulaire QCM (masqué après soumission) ─── -->
  <form id="form_qcm">
    <?php foreach ($questions as $i => $q): ?>
    <div class="qcm-question" data-question-id="<?= $q['id'] ?>">
      <span class="qcm-question__num">Question <?= $i + 1 ?> · <?= $q['points'] ?> pt<?= $q['points'] > 1 ? 's' : '' ?></span>
      <div class="qcm-question__enonce"><?= htmlspecialchars($q['enonce']) ?></div>

      <?php foreach ($q['reponses'] as $r): ?>
      <label class="qcm-option" data-reponse-id="<?= $r['id'] ?>">
        <input
          type="<?= $q['choix_multiple'] ? 'checkbox' : 'radio' ?>"
          name="question_<?= $q['id'] ?>"
          value="<?= $r['id'] ?>"
        >
        <span class="qcm-option__text"><?= htmlspecialchars($r['contenu']) ?></span>
      </label>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <div style="display:flex;justify-content:flex-end;margin-bottom:40px">
      <button type="submit" class="btn btn--primary" id="btn_submit_qcm" style="padding:12px 28px;font-size:14px">
        <i class="ti ti-send"></i> Soumettre mes réponses
      </button>
    </div>
  </form>

  <!-- ── Résultat (affiché dynamiquement après soumission) ─── -->
  <div id="resultat_container" style="display:none"></div>

  <?php endif; ?>

</div>

<script>
const EVALUATION_ID = <?= $evaluationId ?>;
const COURS_ID      = <?= $eval['cours_id'] ?>;

// Mise en évidence visuelle de l'option sélectionnée
document.querySelectorAll('.qcm-option').forEach(opt => {
  opt.addEventListener('click', () => {
    const input = opt.querySelector('input');
    const name  = input.name;

    if (input.type === 'radio') {
      // Désélectionner les autres options du même groupe
      document.querySelectorAll(`input[name="${name}"]`).forEach(i => {
        i.closest('.qcm-option').classList.remove('selected');
      });
    }
    setTimeout(() => {
      opt.classList.toggle('selected', input.checked);
    }, 0);
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>