// assets/js/ajax.js — Wrapper fetch() pour tous les appels AJAX

/**
 * Envoie une requête AJAX vers un endpoint PHP.
 * @param {string} url     - ex: '/api/cours.php'
 * @param {string} method  - 'GET' | 'POST'
 * @param {Object|FormData} data - données à envoyer
 * @returns {Promise<Object>} - { success, data, message }
 */
async function ajax(url, method = 'GET', data = null) {
    const options = {
        method,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    };

    if (data instanceof FormData) {
        options.body = data; // multipart pour les fichiers
    } else if (data) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(data);
    }

    try {
        const response = await fetch(url, options);
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return await response.json();
    } catch (err) {
        console.error('Erreur AJAX :', err);
        return { success: false, message: 'Erreur réseau.' };
    }
}

/** Affiche un message toast temporaire */
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast toast--${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3500);
}