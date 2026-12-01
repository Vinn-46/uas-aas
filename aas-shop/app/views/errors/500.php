<?php
/**
 * 500 Internal Server Error - Generic Error Page (OWASP-safe: hides stack traces)
 */
$pageTitle = '500 Terjadi Kesalahan Server - NiagaSec';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';
?>

<div class="error-box">
  <div class="error-code" style="color:var(--danger);">500</div>
  <h1 style="margin:0 0 8px; font-size:20px;">Terjadi Kesalahan Sistem</h1>
  <p style="margin:0 0 22px; color:var(--text-subtle);">
    [Maaf, permintaan Anda belum dapat diproses saat ini. Silakan coba beberapa saat lagi.]
  </p>
  <div class="actions-row" style="justify-content:center;">
    <a href="<?= e(route_url(!empty($currentUser) ? 'dashboard' : 'barang_list')) ?>" class="btn btn-primary">Kembali ke Beranda</a>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
