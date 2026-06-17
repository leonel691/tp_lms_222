<?php
/**
 * includes/footer.php — Fermeture du layout + JS commun
 */
?>
</div><!-- /.page-content -->
</main><!-- /.main -->

<script src="<?= url('assets/js/ajax.js') ?>"></script>
<script>
// ── Hamburger menu (mobile) ───────────────
document.getElementById('hamburger_btn')?.addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('open');
});

// ── Toast helper ──────────────────────────
function showToast(message, type = 'success') {
  const container = document.getElementById('toast_container');
  const toast = document.createElement('div');
  toast.className = `toast toast--${type}`;
  const icons = { success: 'ti-circle-check', error: 'ti-alert-circle', info: 'ti-info-circle' };
  toast.innerHTML = `<i class="ti ${icons[type] || 'ti-info-circle'}"></i> ${message}`;
  container.appendChild(toast);
  setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateX(20px)';
    setTimeout(() => toast.remove(), 300); }, 3200);
}

// ── Modal helper ──────────────────────────
function openModal(id)  { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

// Fermer modal au clic overlay
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('open'); });
});

// Fermer sidebar au clic extérieur (mobile)
document.addEventListener('click', e => {
  const sidebar = document.getElementById('sidebar');
  const btn     = document.getElementById('hamburger_btn');
  if (sidebar?.classList.contains('open') && !sidebar.contains(e.target) && e.target !== btn) {
    sidebar.classList.remove('open');
  }
});
</script>
<?php if (isset($extraJs)): ?>
<script src="<?= url(ltrim($extraJs, '/')) ?>"></script>
<?php endif; ?>
<?php if (!empty($extraJsFiles) && is_array($extraJsFiles)): ?>
<?php foreach ($extraJsFiles as $jsFile): ?>
<script src="<?= str_starts_with($jsFile, 'http') ? $jsFile : url(ltrim($jsFile, '/')) ?>"></script>
<?php endforeach; ?>
<?php endif; ?>
<?php if (!empty($pageScripts)): ?>
<?= $pageScripts ?>
<?php endif; ?>
</body>
</html>