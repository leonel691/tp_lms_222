// assets/js/certificats.js — Émission de certificats (promoteur)

const selectModule   = document.getElementById('select-module');
const content        = document.getElementById('certificats-content');
const moduleTitre    = document.getElementById('module-titre');
const etudiantsTbody = document.getElementById('etudiants-tbody');
const emisTbody      = document.getElementById('emis-tbody');
const emptyMessage   = document.getElementById('empty-message');
const emisEmptyMessage = document.getElementById('emis-empty-message');
const confirmText    = document.getElementById('confirm-text');
const btnConfirm     = document.getElementById('btn-confirm-generer');

let currentModuleId = null;
let pendingEtudiantId = null;

selectModule.addEventListener('change', () => {
    const moduleId = selectModule.value;
    if (!moduleId) {
        content.classList.add('hidden');
        return;
    }
    currentModuleId = moduleId;
    chargerEligibles(moduleId);
    chargerEmis(moduleId);
    content.classList.remove('hidden');
});

/** Charge la liste des étudiants éligibles pour un module */
async function chargerEligibles(moduleId) {
    const res = await ajax(`/api/certificats.php?action=eligibles&module_id=${moduleId}`, 'GET');

    if (!res.success) {
        showToast(res.message || 'Erreur de chargement.', 'error');
        return;
    }

    moduleTitre.textContent = res.data.module.titre;
    const etudiants = res.data.etudiants;

    etudiantsTbody.innerHTML = '';

    if (etudiants.length === 0) {
        emptyMessage.classList.remove('hidden');
        return;
    }
    emptyMessage.classList.add('hidden');

    etudiants.forEach(e => {
        const tr = document.createElement('tr');

        let statutBadge;
        let actionCell;

        if (e.certificat_emis) {
            statutBadge = `<span class="badge badge--success">Certificat émis</span>`;
            actionCell = `<a href="${appUrl('/etudiant/certificat.php?code=' + e.certificat_code)}" target="_blank" class="btn btn--sm btn--outline">Voir</a>`;
        } else if (e.eligible) {
            statutBadge = `<span class="badge badge--info">Éligible</span>`;
            actionCell = `<button class="btn btn--sm btn--primary" onclick="confirmerGeneration(${e.etudiant_id}, '${escapeHtml(e.prenom + ' ' + e.nom)}')">Émettre</button>`;
        } else {
            statutBadge = `<span class="badge badge--warning">En cours (${e.progression}%)</span>`;
            actionCell = `<span class="text-muted">—</span>`;
        }

        tr.innerHTML = `
            <td>${escapeHtml(e.prenom)} ${escapeHtml(e.nom)}</td>
            <td>${escapeHtml(e.email)}</td>
            <td>
                <div class="progress-bar-mini">
                    <div class="progress-bar-mini-fill" style="width: ${e.progression}%"></div>
                </div>
                <span class="progress-label">${e.progression}%</span>
            </td>
            <td>${e.note_moyenne !== null ? e.note_moyenne + '%' : '—'}</td>
            <td>${statutBadge}</td>
            <td>${actionCell}</td>
        `;
        etudiantsTbody.appendChild(tr);
    });
}

/** Charge la liste des certificats déjà émis pour un module */
async function chargerEmis(moduleId) {
    const res = await ajax(`/api/certificats.php?action=liste_module&module_id=${moduleId}`, 'GET');

    if (!res.success) return;

    emisTbody.innerHTML = '';

    if (res.data.length === 0) {
        emisEmptyMessage.classList.remove('hidden');
        return;
    }
    emisEmptyMessage.classList.add('hidden');

    res.data.forEach(c => {
        const tr = document.createElement('tr');
        const date = new Date(c.date_emission).toLocaleDateString('fr-FR');
        tr.innerHTML = `
            <td>${escapeHtml(c.prenom)} ${escapeHtml(c.nom)}</td>
            <td><code>${c.code_unique}</code></td>
            <td>${c.note_finale !== null ? c.note_finale + '%' : '—'}</td>
            <td>${date}</td>
        `;
        emisTbody.appendChild(tr);
    });
}

/** Ouvre la modal de confirmation avant émission */
function confirmerGeneration(etudiantId, nomComplet) {
    pendingEtudiantId = etudiantId;
    confirmText.textContent = `Émettre un certificat pour ${nomComplet} ? Cette action est définitive.`;
    openModal('modal-confirm');
}

/** Soumet la génération du certificat */
btnConfirm.addEventListener('click', async () => {
    if (!pendingEtudiantId || !currentModuleId) return;

    btnConfirm.disabled = true;
    btnConfirm.textContent = 'Émission...';

    const res = await ajax('/api/certificats.php?action=generer', 'POST', {
        module_id: currentModuleId,
        etudiant_id: pendingEtudiantId
    });

    btnConfirm.disabled = false;
    btnConfirm.textContent = 'Émettre le certificat';
    closeModal('modal-confirm');

    if (res.success) {
        showToast('Certificat émis avec succès.', 'success');
        chargerEligibles(currentModuleId);
        chargerEmis(currentModuleId);
    } else {
        showToast(res.message || 'Erreur lors de l\'émission.', 'error');
    }

    pendingEtudiantId = null;
});

if (window.PRESELECTED_MODULE && selectModule) {
    selectModule.value = String(window.PRESELECTED_MODULE);
    selectModule.dispatchEvent(new Event('change'));
}

/** Échappe le HTML pour éviter les injections XSS dans le DOM */
function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}