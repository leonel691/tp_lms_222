// assets/js/cours.js — Gestion AJAX des cours (utilisé sur plusieurs pages)

/**
 * Charge la liste des cours et l'affiche (utilisé sur cours.php enseignant/étudiant)
 */
async function chargerCours(containerId) {
  const res = await ajax('/api/cours.php?action=list', 'GET');
  if (!res.success) {
    showToast(res.message || 'Erreur de chargement.', 'error');
    return;
  }
  return res.data;
}

/**
 * Supprime un cours après confirmation
 */
async function supprimerCours(id, btn) {
  if (!confirm('Supprimer ce cours ? Cette action est irréversible et supprimera toutes les leçons associées.')) return;

  btn.disabled = true;
  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('id', id);

  const res = await ajax('/api/cours.php', 'POST', fd);
  if (res.success) {
    showToast('Cours supprimé.');
    document.getElementById('cours-card-' + id)?.remove();
  } else {
    showToast(res.message || 'Erreur lors de la suppression.', 'error');
    btn.disabled = false;
  }
}

/**
 * Change le statut d'un cours (publier / archiver)
 */
async function changerStatutCours(id, nouveauStatut, titre, description) {
  const fd = new FormData();
  fd.append('action', 'update');
  fd.append('id', id);
  fd.append('titre', titre);
  fd.append('description', description);
  fd.append('statut', nouveauStatut);

  const res = await ajax('/api/cours.php', 'POST', fd);
  if (res.success) {
    showToast('Statut mis à jour : ' + nouveauStatut);
    setTimeout(() => location.reload(), 600);
  } else {
    showToast(res.message || 'Erreur.', 'error');
  }
}

/**
 * S'inscrire à un cours (étudiant)
 */
async function inscrireAuCours(coursId, btn) {
  btn.disabled = true;
  const original = btn.innerHTML;
  btn.innerHTML = '<i class="ti ti-loader-2"></i> Inscription…';

  const fd = new FormData();
  fd.append('action', 'inscrire_cours');
  fd.append('cours_id', coursId);

  const res = await ajax('/api/inscriptions.php', 'POST', fd);
  btn.disabled = false;

  if (res.success) {
    showToast('Inscription réussie !');
    setTimeout(() => window.location.href = appUrl('/etudiant/cours.php?id=' + coursId), 700);
  } else {
    btn.innerHTML = original;
    showToast(res.message || 'Erreur lors de l\'inscription.', 'error');
  }
}