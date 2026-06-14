<?php
/**
 * promoteur/certificats.php — Émission de certificats par module
 *
 * Le promoteur choisit un module, voit la liste des étudiants inscrits,
 * leur progression et leur éligibilité, et peut émettre un certificat
 * pour ceux ayant atteint 100% de progression sur le module.
 */

require_once '../includes/auth.php';
require_once '../config/database.php';

requireAuth('promoteur');

$pageTitle  = 'Certificats';
$activePage = 'certificats';

// Liste des modules du promoteur (pour le sélecteur)
$db = getDB();
$stmt = $db->prepare("SELECT id, titre FROM modules WHERE promoteur_id = ? ORDER BY titre");
$stmt->execute([$_SESSION['user_id']]);
$modules = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Émission de certificats</h1>
    <p class="page-subtitle">Sélectionnez un module pour voir les étudiants éligibles et émettre leurs certificats.</p>
</div>

<div class="card">
    <div class="form-field">
        <label for="select-module">Module</label>
        <select id="select-module" class="input">
            <option value="">— Choisir un module —</option>
            <?php foreach ($modules as $m): ?>
                <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['titre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<div id="certificats-content" class="hidden">

    <div class="card">
        <h2 id="module-titre" class="card-title"></h2>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Étudiant</th>
                    <th>Email</th>
                    <th>Progression</th>
                    <th>Note moyenne</th>
                    <th>Statut</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="etudiants-tbody">
                <!-- Rempli dynamiquement -->
            </tbody>
        </table>

        <p id="empty-message" class="empty-message hidden">Aucun étudiant inscrit à ce module pour le moment.</p>
    </div>

    <div class="card">
        <h2 class="card-title">Certificats déjà émis</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Étudiant</th>
                    <th>Code</th>
                    <th>Note finale</th>
                    <th>Date d'émission</th>
                </tr>
            </thead>
            <tbody id="emis-tbody"></tbody>
        </table>
        <p id="emis-empty-message" class="empty-message hidden">Aucun certificat émis pour ce module.</p>
    </div>

</div>

<!-- Modal de confirmation -->
<div id="modal-confirm" class="modal">
    <div class="modal-content modal-sm">
        <h3>Confirmer l'émission</h3>
        <p id="confirm-text"></p>
        <div class="modal-actions">
            <button class="btn btn-secondary" onclick="closeModal('modal-confirm')">Annuler</button>
            <button class="btn btn-primary" id="btn-confirm-generer">Émettre le certificat</button>
        </div>
    </div>
</div>

<script src="../assets/js/certificats.js"></script>

<?php require_once '../includes/footer.php'; ?>