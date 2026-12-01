<?php
/**
 * 403 Forbidden - Generic Error Page (OWASP-safe: no internal details)
 */
$pageTitle = '403 Akses Ditolak - NiagaSec';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
?>

<div class="error-box">
  <div class="error-code">403</div>
  <h1 style="margin:0 0 8px; font-size:20px;">Akses Ditolak</h1>
  <p style="margin:0 0 22px; color:var(--text-subtle);">
    [Anda tidak memiliki izin untuk mengakses halaman atau tindakan ini.]
  </p>
  <div class="actions-row" style="justify-content:center;">
    <a href="<?= e(route_url(!empty($currentUser) ? 'dashboard' : 'login')) ?>" class="btn btn-primary">Kembali ke Beranda</a>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
