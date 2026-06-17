<?php
/**
 * enseignant/evaluation_form.php — Créer/éditer le QCM d'une leçon
 * Paramètre GET : lecon_id (obligatoire)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('enseignant');
$user = currentUser();
$db   = getDB();

$leconId = (int)($_GET['lecon_id'] ?? 0);

// Vérifier que la leçon appartient à l'enseignant
$stmt = $db->prepare("
    SELECT l.*, c.id AS cours_id, c.titre AS cours_titre
    FROM lecons l
    JOIN cours c ON c.id = l.cours_id
    WHERE l.id = ? AND c.enseignant_id = ?
");
$stmt->execute([$leconId, $user['id']]);
$lecon = $stmt->fetch();

if (!$lecon) {
    header('Location: /enseignant/cours.php');
    exit;
}

// Charger l'évaluation existante (si elle existe)
$stmt = $db->prepare("SELECT * FROM evaluations WHERE lecon_id = ?");
$stmt->execute([$leconId]);
$evaluation = $stmt->fetch();

$questions = [];
if ($evaluation) {
    $stmt = $db->prepare("SELECT * FROM questions WHERE evaluation_id = ? ORDER BY ordre ASC, id ASC");
    $stmt->execute([$evaluation['id']]);
    $questions = $stmt->fetchAll();

    foreach ($questions as &$q) {
        $stmt = $db->prepare("SELECT * FROM reponses WHERE question_id = ? ORDER BY id ASC");
        $stmt->execute([$q['id']]);
        $q['reponses'] = $stmt->fetchAll();
    }
    unset($q);
}

$pageTitle    = 'Évaluation (QCM)';
$pageSubtitle = $lecon['cours_titre'] . ' › ' . $lecon['titre'];
$activePage   = 'evaluations';

require_once __DIR__ . '/../includes/header.php';
?>

<a href="<?= url('enseignant/lecon_form.php?cours_id=' . $lecon['cours_id'] . '&id=' . $leconId) ?>" class="btn btn--ghost btn--sm" style="margin-bottom:16px">
  <i class="ti ti-arrow-left"></i> Retour à la leçon
</a>

<div style="max-width:760px">

  <div class="section-header">
    <h2 class="section-title">Configurer l'évaluation</h2>
  </div>

  <!-- Paramètres généraux -->
  <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:20px">
    <div class="form-field">
      <label for="eval_titre">Titre de l'évaluation *</label>
      <input type="text" id="eval_titre" placeholder="Ex : QCM — Les boucles en Python"
             value="<?= htmlspecialchars($evaluation['titre'] ?? 'QCM : ' . $lecon['titre']) ?>">
    </div>

    <div class="form-row-2">
      <div class="form-field">
        <label for="eval_note_passage">Note de passage (%) *</label>
        <input type="number" id="eval_note_passage" min="0" max="100"
               value="<?= $evaluation['note_passage'] ?? 50 ?>">
        <div class="hint">L'étudiant doit obtenir au moins ce pourcentage pour réussir.</div>
      </div>
      <div class="form-field">
        <label for="eval_tentatives_max">Tentatives maximum</label>
        <input type="number" id="eval_tentatives_max" min="0"
               value="<?= $evaluation['tentatives_max'] ?? 3 ?>">
        <div class="hint">0 = illimité.</div>
      </div>
    </div>
  </div>

  <!-- Liste des questions -->
  <div class="section-header">
    <h3 class="section-title">Questions</h3>
    <button class="btn btn--outline btn--sm" type="button" onclick="ajouterQuestion()">
      <i class="ti ti-plus"></i> Ajouter une question
    </button>
  </div>

  <div id="questions_container"></div>

  <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px;padding-bottom:40px">
    <?php if ($evaluation): ?>
    <button type="button" class="btn btn--danger" onclick="supprimerEvaluation()">
      <i class="ti ti-trash"></i> Supprimer l'évaluation
    </button>
    <?php endif; ?>
    <button type="button" class="btn btn--primary" id="btn_save_eval" onclick="enregistrerEvaluation()">
      <i class="ti ti-check"></i> Enregistrer l'évaluation
    </button>
  </div>

</div>

<!-- Template pour une question (cloné en JS) -->
<template id="template_question">
  <div class="question-block" data-question>
    <div class="question-block__header">
      <span class="question-block__num" data-num>Question 1</span>
      <div style="display:flex;gap:8px;align-items:center">
        <label style="font-size:12px;color:var(--text-muted);display:flex;align-items:center;gap:4px;margin:0">
          Points :
          <input type="number" min="1" value="1" data-points
                 style="width:55px;padding:4px 8px;border:1.5px solid var(--border);border-radius:6px;font-size:12px">
        </label>
        <button type="button" class="btn-icon" style="width:30px;height:30px" onclick="supprimerQuestion(this)" title="Supprimer la question">
          <i class="ti ti-trash"></i>
        </button>
      </div>
    </div>

    <div class="form-field">
      <label>Énoncé de la question *</label>
      <input type="text" data-enonce placeholder="Ex : Quelle est la sortie de print(2 + 2) ?">
    </div>

    <div class="form-field">
      <label>Réponses (cochez la/les bonne(s) réponse(s)) *</label>
      <div data-reponses></div>
      <button type="button" class="btn btn--ghost btn--sm" onclick="ajouterReponse(this)" style="margin-top:6px">
        <i class="ti ti-plus"></i> Ajouter une réponse
      </button>
    </div>
  </div>
</template>

<!-- Template pour une réponse -->
<template id="template_reponse">
  <div class="reponse-row" data-reponse>
    <input type="checkbox" data-correcte title="Cocher si c'est une bonne réponse">
    <input type="text" data-contenu placeholder="Texte de la réponse">
    <button type="button" class="btn-remove-rep" onclick="this.closest('[data-reponse]').remove()">
      <i class="ti ti-x"></i>
    </button>
  </div>
</template>

<script>
const LECON_ID = <?= $leconId ?>;
let questionCounter = 0;

// ── Création d'un bloc question ──────────────
function creerBlocQuestion(data = null) {
  const tpl = document.getElementById('template_question').content.cloneNode(true);
  questionCounter++;

  const block = tpl.querySelector('[data-question]');
  block.querySelector('[data-num]').textContent = 'Question ' + questionCounter;

  if (data) {
    block.querySelector('[data-enonce]').value = data.enonce;
    block.querySelector('[data-points]').value = data.points;
  }

  document.getElementById('questions_container').appendChild(block);

  // Ajouter les réponses
  const reponsesContainer = document.getElementById('questions_container').lastElementChild.querySelector('[data-reponses]');
  if (data && data.reponses && data.reponses.length) {
    data.reponses.forEach(r => creerBlocReponse(reponsesContainer, r));
  } else {
    // Par défaut : 2 réponses vides
    creerBlocReponse(reponsesContainer);
    creerBlocReponse(reponsesContainer);
  }
}

// ── Création d'un bloc réponse ────────────────
function creerBlocReponse(container, data = null) {
  const tpl = document.getElementById('template_reponse').content.cloneNode(true);
  const row = tpl.querySelector('[data-reponse]');

  if (data) {
    row.querySelector('[data-contenu]').value = data.contenu;
    row.querySelector('[data-correcte]').checked = !!data.est_correcte;
  }

  container.appendChild(row);
}

function ajouterQuestion() {
  creerBlocQuestion();
  renumeroterQuestions();
}

function ajouterReponse(btn) {
  const container = btn.closest('[data-question]').querySelector('[data-reponses]');
  creerBlocReponse(container);
}

function supprimerQuestion(btn) {
  if (document.querySelectorAll('[data-question]').length <= 1) {
    showToast('L\'évaluation doit contenir au moins une question.', 'error');
    return;
  }
  btn.closest('[data-question]').remove();
  renumeroterQuestions();
}

function renumeroterQuestions() {
  document.querySelectorAll('[data-question]').forEach((block, i) => {
    block.querySelector('[data-num]').textContent = 'Question ' + (i + 1);
  });
  questionCounter = document.querySelectorAll('[data-question]').length;
}

// ── Chargement initial (édition) ──────────────
<?php if (!empty($questions)): ?>
const questionsExistantes = <?= json_encode($questions) ?>;
questionsExistantes.forEach(q => creerBlocQuestion(q));
<?php else: ?>
// Nouvelle évaluation : 1 question par défaut
creerBlocQuestion();
<?php endif; ?>

// ── Collecte des données du formulaire ────────
function collecterDonnees() {
  const questions = [];

  document.querySelectorAll('[data-question]').forEach(block => {
    const reponses = [];
    block.querySelectorAll('[data-reponse]').forEach(row => {
      reponses.push({
        contenu: row.querySelector('[data-contenu]').value.trim(),
        est_correcte: row.querySelector('[data-correcte]').checked,
      });
    });

    questions.push({
      enonce: block.querySelector('[data-enonce]').value.trim(),
      points: parseInt(block.querySelector('[data-points]').value) || 1,
      reponses,
    });
  });

  return {
    lecon_id: LECON_ID,
    titre: document.getElementById('eval_titre').value.trim(),
    note_passage: parseInt(document.getElementById('eval_note_passage').value) || 50,
    tentatives_max: parseInt(document.getElementById('eval_tentatives_max').value) || 0,
    questions,
  };
}

// ── Enregistrement ─────────────────────────────
async function enregistrerEvaluation() {
  const data = collecterDonnees();

  if (!data.titre) { showToast('Le titre est obligatoire.', 'error'); return; }
  if (data.questions.length === 0) { showToast('Ajoutez au moins une question.', 'error'); return; }

  // Validation côté client
  for (let i = 0; i < data.questions.length; i++) {
    const q = data.questions[i];
    if (!q.enonce) { showToast(`La question ${i + 1} n'a pas d'énoncé.`, 'error'); return; }
    if (q.reponses.length < 2) { showToast(`La question ${i + 1} doit avoir au moins 2 réponses.`, 'error'); return; }
    if (q.reponses.some(r => !r.contenu)) { showToast(`Une réponse de la question ${i + 1} est vide.`, 'error'); return; }
    if (!q.reponses.some(r => r.est_correcte)) { showToast(`La question ${i + 1} doit avoir une bonne réponse cochée.`, 'error'); return; }
  }

  const btn = document.getElementById('btn_save_eval');
  btn.disabled = true;

  const res = await fetch(appUrl('/api/evaluations.php?action=save'), {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify(data),
  });
  const result = await res.json();
  btn.disabled = false;

  if (result.success) {
    showToast(result.message);
    setTimeout(() => location.reload(), 700);
  } else {
    showToast(result.message || 'Erreur lors de l\'enregistrement.', 'error');
  }
}

// ── Suppression ─────────────────────────────────
async function supprimerEvaluation() {
  if (!confirm('Supprimer cette évaluation ? Toutes les tentatives des étudiants seront également supprimées.')) return;

  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('lecon_id', LECON_ID);

  const res = await ajax('/api/evaluations.php', 'POST', fd);
  if (res.success) {
    showToast('Évaluation supprimée.');
    setTimeout(() => location.reload(), 700);
  } else {
    showToast(res.message || 'Erreur.', 'error');
  }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>