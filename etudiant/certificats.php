<?php
/**
 * etudiant/certificats.php — Liste des certificats obtenus
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth('etudiant');

$pageTitle  = 'Mes certificats';
$activePage = 'certificats';
$extraCss   = '/assets/css/certificats.css';
$extraJs    = '/assets/js/mes_certificats.js';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="section-header">
  <h2 class="section-title">Mes certificats</h2>
</div>

<div id="certificats-grid" class="cards-grid"></div>

<p id="empty-message" class="empty-message hidden">
  Vous n'avez pas encore de certificat. Validez tous les cours d'un module pour en obtenir un !
</p>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
