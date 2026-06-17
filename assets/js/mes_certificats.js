// assets/js/mes_certificats.js — Liste des certificats de l'étudiant

document.addEventListener('DOMContentLoaded', chargerCertificats);

async function chargerCertificats() {
    const grid = document.getElementById('certificats-grid');
    const emptyMessage = document.getElementById('empty-message');

    const res = await ajax('/api/certificats.php?action=mes_certificats', 'GET');

    if (!res.success || res.data.length === 0) {
        emptyMessage.classList.remove('hidden');
        return;
    }

    res.data.forEach(c => {
        const date = new Date(c.date_emission).toLocaleDateString('fr-FR', {
            day: 'numeric', month: 'long', year: 'numeric'
        });

        const card = document.createElement('div');
        card.className = 'certificate-card';
        card.innerHTML = `
            <div class="certificate-card-icon">🏆</div>
            <h3 class="certificate-card-title">${escapeHtml(c.module_titre)}</h3>
            <p class="certificate-card-meta">Émis le ${date}</p>
            ${c.note_finale !== null ? `<p class="certificate-card-meta">Note finale : <strong>${c.note_finale}%</strong></p>` : ''}
            <p class="certificate-card-code">Code : <code>${c.code_unique}</code></p>
            <a href="${appUrl('/etudiant/certificat.php?code=' + c.code_unique)}" target="_blank" class="btn btn--primary btn-block">
                Voir / Imprimer le certificat
            </a>
        `;
        grid.appendChild(card);
    });
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}