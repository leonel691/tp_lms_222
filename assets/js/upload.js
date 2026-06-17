// assets/js/upload.js — Upload de fichiers avec barre de progression
// Utilise XMLHttpRequest (et non fetch) pour accéder à l'événement "progress"

/**
 * Upload un fichier vers /api/upload.php avec suivi de progression.
 *
 * @param {File}   file       - Le fichier sélectionné
 * @param {string} action     - 'upload_pdf' | 'upload_video' | 'upload_cover'
 * @param {Object} extraData  - Données supplémentaires (ex: { cours_id: 5 })
 * @param {Function} onProgress - callback(percent)
 * @returns {Promise<Object>} - { success, data, message }
 */
function uploadFichier(file, action, extraData = {}, onProgress = null) {
  return new Promise((resolve) => {
    const formData = new FormData();
    formData.append('action', action);
    formData.append('fichier', file);

    for (const [key, value] of Object.entries(extraData)) {
      formData.append(key, value);
    }

    const xhr = new XMLHttpRequest();
    const uploadUrl = appUrl('/api/upload.php');
    xhr.open('POST', uploadUrl);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

    // Suivi de la progression
    xhr.upload.addEventListener('progress', (e) => {
      if (e.lengthComputable && onProgress) {
        const percent = Math.round((e.loaded / e.total) * 100);
        onProgress(percent);
      }
    });

    xhr.onload = () => {
      if (xhr.status === 413) {
        resolve({ success: false, message: 'Fichier trop volumineux (max 38 Mo pour les vidéos, 20 Mo pour les PDF).' });
        return;
      }
      try {
        resolve(JSON.parse(xhr.responseText));
      } catch {
        const msg = xhr.status >= 500
          ? 'Erreur serveur pendant l\'upload. Vérifiez que MySQL est démarré.'
          : 'Réponse serveur invalide.';
        resolve({ success: false, message: msg });
      }
    };

    xhr.onerror = () => resolve({ success: false, message: 'Erreur réseau pendant l\'upload. Vérifiez votre connexion et la taille du fichier.' });

    xhr.send(formData);
  });
}

/**
 * Initialise une zone de dépôt de fichier (drag & drop + clic).
 *
 * @param {string} dropZoneId  - ID de la zone de drop
 * @param {string} inputId     - ID de l'input[type=file] caché
 * @param {Function} onFileSelected - callback(file)
 */
function initDropZone(dropZoneId, inputId, onFileSelected) {
  const dropZone = document.getElementById(dropZoneId);
  const input    = document.getElementById(inputId);
  if (!dropZone || !input) return;

  dropZone.addEventListener('click', () => input.click());

  dropZone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropZone.classList.add('dragover');
  });

  dropZone.addEventListener('dragleave', () => {
    dropZone.classList.remove('dragover');
  });

  dropZone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropZone.classList.remove('dragover');
    if (e.dataTransfer.files.length > 0) {
      onFileSelected(e.dataTransfer.files[0]);
    }
  });

  input.addEventListener('change', () => {
    if (input.files.length > 0) {
      onFileSelected(input.files[0]);
    }
  });
}

/**
 * Formate une taille en octets en chaîne lisible (Ko/Mo)
 */
function formatTaille(octets) {
  if (octets < 1024) return octets + ' o';
  if (octets < 1024 * 1024) return (octets / 1024).toFixed(1) + ' Ko';
  return (octets / (1024 * 1024)).toFixed(1) + ' Mo';
}

/**
 * Gère le widget complet de barre de progression dans le DOM.
 * Attend une structure HTML avec :
 *   #{prefix}_progress_wrap, #{prefix}_progress_fill, #{prefix}_progress_text
 */
function afficherProgression(prefix, percent) {
  const wrap = document.getElementById(prefix + '_progress_wrap');
  const fill = document.getElementById(prefix + '_progress_fill');
  const text = document.getElementById(prefix + '_progress_text');

  if (wrap) wrap.style.display = 'block';
  if (fill) fill.style.width = percent + '%';
  if (text) text.textContent = percent + '%';
}