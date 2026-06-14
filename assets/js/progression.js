// assets/js/progression.js — Mise à jour de la progression en temps réel

/**
 * Récupère et affiche la progression d'un cours.
 * Met à jour toutes les barres de progression portant data-cours-id="X".
 */
async function rafraichirProgression(coursId) {
  const res = await ajax(`/api/progression.php?action=get_progression&cours_id=${coursId}`, 'GET');
  if (!res.success) return null;

  const { progression_globale, lecons } = res.data;

  // Mettre à jour toutes les barres de progression de ce cours
  document.querySelectorAll(`[data-progress-bar="${coursId}"]`).forEach(bar => {
    bar.style.width = progression_globale + '%';
  });
  document.querySelectorAll(`[data-progress-label="${coursId}"]`).forEach(label => {
    label.textContent = progression_globale + '%';
  });

  // Mettre à jour les statuts de leçons dans la sidebar
  lecons.forEach(l => {
    const item = document.querySelector(`[data-lecon-status="${l.id}"]`);
    if (item) {
      const isDone = l.statut === 'complete';
      item.classList.toggle('done', isDone);
    }
  });

  return { progression_globale, lecons };
}

/**
 * Anime une barre de progression de l'ancienne à la nouvelle valeur.
 */
function animerProgression(elementId, ancienPct, nouveauPct) {
  const el = document.getElementById(elementId);
  if (!el) return;

  el.style.transition = 'width .6s ease';
  el.style.width = ancienPct + '%';

  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      el.style.width = nouveauPct + '%';
    });
  });
}