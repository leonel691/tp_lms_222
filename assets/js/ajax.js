// assets/js/ajax.js — Wrapper fetch() pour tous les appels AJAX

/** Construit une URL avec le chemin de base du projet (ex: /lms_drmessi) */
function appUrl(path) {
    if (!path.startsWith('/')) path = '/' + path;
    return (window.BASE_URL || '') + path;
}

/**
 * Envoie une requête AJAX vers un endpoint PHP.
 * @param {string} url     - ex: '/api/cours.php'
 * @param {string} method  - 'GET' | 'POST'
 * @param {Object|FormData} data - données à envoyer
 * @returns {Promise<Object>} - { success, data, message }
 */
async function ajax(url, method = 'GET', data = null) {
    if (url.startsWith('/')) {
        url = appUrl(url);
    }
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
        const text = await response.text();
        let result = null;
        try {
            result = text ? JSON.parse(text) : null;
        } catch (_) {
            result = null;
        }
        if (!response.ok) {
            return result && typeof result.message === 'string'
                ? result
                : { success: false, message: `Erreur serveur (HTTP ${response.status}).` };
        }
        return result ?? { success: false, message: 'Réponse serveur invalide.' };
    } catch (err) {
        console.error('Erreur AJAX :', err);
        return { success: false, message: 'Impossible de joindre le serveur. Vérifiez qu\'Apache et MySQL sont démarrés dans XAMPP.' };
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