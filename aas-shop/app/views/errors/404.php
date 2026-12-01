<?php
/**
 * 404 Not Found - Generic Error Page (OWASP-safe: no path disclosure)
 */
$pageTitle = '404 Halaman Tidak Ditemukan - NiagaSec';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
?>

<div class="error-box">
  <div class="error-code">404</div>
  <h1 style="margin:0 0 8px; font-size:20px;">Halaman Tidak Ditemukan</h1>
  <p style="margin:0 0 22px; color:var(--text-subtle);">
    [Halaman yang Anda cari tidak tersedia atau telah dipindahkan.]
  </p>
  <div class="actions-row" style="justify-content:center;">
    <a href="<?= e(route_url(!empty($currentUser) ? 'dashboard' : 'barang_list')) ?>" class="btn btn-primary">Ke Katalog Barang</a>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
