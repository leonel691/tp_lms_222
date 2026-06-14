<?php
/**
 * etudiant/certificats.php — Liste des certificats obtenus par l'étudiant
 */

require_once '../includes/auth.php';
requireAuth('etudiant');

$pageTitle  = 'Mes certificats';
$activePage = 'certificats';

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Mes certificats</h1>
    <p class="page-subtitle">Téléchargez ou imprimez les certificats obtenus pour vos modules validés.</p>
</div>

<div id="certificats-grid" class="cards-grid">
    <!-- Rempli dynamiquement -->
</div>

<p id="empty-message" class="empty-message hidden">
    Vous n'avez pas encore de certificat. Continuez vos cours pour valider un module !
</p>

<script src="../assets/js/mes_certificats.js"></script>

<?php require_once '../includes/footer.php'; ?>