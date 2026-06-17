// assets/js/evaluation.js — Soumission du QCM et affichage de la correction

document.getElementById('form_qcm')?.addEventListener('submit', async function(e) {
  e.preventDefault();

  // ── Collecte des réponses sélectionnées ──
  const reponses = {};
  document.querySelectorAll('.qcm-question').forEach(qBlock => {
    const questionId = qBlock.dataset.questionId;
    const inputs = qBlock.querySelectorAll('input:checked');

    if (inputs.length === 0) return; // question non répondue

    if (inputs.length === 1 && inputs[0].type === 'radio') {
      reponses[questionId] = parseInt(inputs[0].value);
    } else {
      reponses[questionId] = Array.from(inputs).map(i => parseInt(i.value));
    }
  });

  // Vérifier que toutes les questions ont une réponse
  const totalQuestions = document.querySelectorAll('.qcm-question').length;
  if (Object.keys(reponses).length < totalQuestions) {
    if (!confirm('Certaines questions n\'ont pas de réponse sélectionnée. Voulez-vous soumettre quand même ?')) {
      return;
    }
  }

  const btn = document.getElementById('btn_submit_qcm');
  btn.disabled = true;
  btn.innerHTML = '<i class="ti ti-loader-2"></i> Correction en cours…';

  // ── Envoi via JSON (et non FormData) ──
  const res = await fetch(appUrl('/api/tentatives.php?action=submit'), {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify({ evaluation_id: EVALUATION_ID, reponses }),
  });
  const result = await res.json();

  if (!result.success) {
    showToast(result.message || 'Erreur lors de la soumission.', 'error');
    btn.disabled = false;
    btn.innerHTML = '<i class="ti ti-send"></i> Soumettre mes réponses';
    return;
  }

  afficherCorrection(result.data);
  afficherResultat(result.data);

  // Masquer le bouton de soumission
  btn.style.display = 'none';
});

/**
 * Colore chaque option (vert = correct, rouge = incorrect/manqué)
 */
function afficherCorrection(data) {
  data.detail.forEach(d => {
    const qBlock = document.querySelector(`.qcm-question[data-question-id="${d.question_id}"]`);
    if (!qBlock) return;

    qBlock.querySelectorAll('.qcm-option').forEach(opt => {
      const reponseId = parseInt(opt.dataset.reponseId);
      const input = opt.querySelector('input');
      input.disabled = true;

      const estBonne   = d.bonnes_reponses.includes(reponseId);
      const estChoisie = d.reponses_choisies.includes(reponseId);

      opt.classList.remove('selected');

      if (estBonne) {
        opt.classList.add('correct');
        if (estChoisie || !d.reponses_choisies.length) {
          opt.insertAdjacentHTML('beforeend', '<i class="ti ti-circle-check result-icon"></i>');
        } else {
          opt.insertAdjacentHTML('beforeend', '<i class="ti ti-circle-check result-icon"></i>');
        }
      } else if (estChoisie) {
        opt.classList.add('incorrect');
        opt.insertAdjacentHTML('beforeend', '<i class="ti ti-circle-x result-icon"></i>');
      }
    });

    // Badge de statut de la question
    const num = qBlock.querySelector('.qcm-question__num');
    if (d.est_correcte) {
      num.insertAdjacentHTML('beforeend', ' <span class="badge badge--success" style="margin-left:8px"><i class="ti ti-check"></i> Correct</span>');
    } else {
      num.insertAdjacentHTML('beforeend', ' <span class="badge badge--danger" style="margin-left:8px"><i class="ti ti-x"></i> Incorrect</span>');
    }
  });
}

/**
 * Affiche le résultat final (score, % réussite, message)
 */
function afficherResultat(data) {
  const container = document.getElementById('resultat_container');
  const reussi = data.est_reussie;

  let tentativesInfo = '';
  if (!reussi) {
    if (data.tentatives_max == 0) {
      tentativesInfo = `Vous pouvez retenter cette évaluation autant de fois que nécessaire.`;
    } else {
      const restantes = data.tentatives_max - data.numero_tentative;
      tentativesInfo = restantes > 0
        ? `Il vous reste ${restantes} tentative${restantes > 1 ? 's' : ''}.`
        : `Vous avez utilisé toutes vos tentatives.`;
    }
  }

  container.innerHTML = `
    <div class="qcm-result">
      <div class="qcm-result__icon ${reussi ? 'success' : 'danger'}">
        <i class="ti ti-${reussi ? 'circle-check' : 'circle-x'}"></i>
      </div>
      <div class="qcm-result__score" style="color:${reussi ? 'var(--success)' : 'var(--danger)'}">
        ${data.pourcentage}%
      </div>
      <div class="qcm-result__label">
        ${reussi ? 'Félicitations, évaluation réussie !' : 'Évaluation non validée'}
      </div>
      <div class="qcm-result__sub">
        Score : ${data.note_obtenue} / ${data.note_max} points · Note de passage : ${data.note_passage}%
        ${tentativesInfo ? '<br>' + tentativesInfo : ''}
      </div>
      <div style="margin-top:20px;display:flex;gap:10px;justify-content:center">
        ${!reussi && (data.tentatives_max == 0 || data.numero_tentative < data.tentatives_max)
          ? `<button class="btn btn--primary" onclick="location.reload()"><i class="ti ti-refresh"></i> Réessayer</button>`
          : ''
        }
        <a href="${(window.BASE_URL||'')}/etudiant/cours.php?id=${COURS_ID}" class="btn btn--outline">
          <i class="ti ti-arrow-left"></i> Retour au cours
        </a>
      </div>
    </div>
  `;
  container.style.display = 'block';
  container.scrollIntoView({ behavior: 'smooth', block: 'start' });

  if (reussi) {
    showToast('Bravo ! Vous avez réussi cette évaluation 🎉');
  } else {
    showToast('Évaluation non réussie. Consultez la correction ci-dessus.', 'error');
  }
}