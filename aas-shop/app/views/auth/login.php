<?php
/**
 * Login Page (Admin / Pegawai / Customer) — Yotuway Split Card Layout
 *
 * Expected optional variables:
 * - string $error       Generic login error message (e.g. "Username atau password salah.")
 * - array  $oldInput    ['username' => '...']
 * - string $loginAction Custom form action URL
 */
$pageTitle = 'Masuk - NiagaSec';
$activeMenu = 'login';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$formAction = $loginAction ?? route_url('login');
?>

<div class="auth-split">
  <div class="auth-split-brand">
    <div>
      <span class="auth-split-kicker">NiagaSec Marketplace</span>
      <h2 style="margin:0 0 10px; font-size:24px; font-weight:800; line-height:1.2; color:#ffffff;">
        Beli. Jual. Aman.
      </h2>
      <p style="margin:0; font-size:13.5px; color:var(--cream);">
        [Masuk untuk mengakses katalog barang, melakukan transaksi, memantau Pre-Order (PO), dan mencetak invoice PDF.]
      </p>
    </div>

    <div style="padding-top:16px; border-top:1px solid rgba(238,220,200,0.28); font-size:12px; color:var(--cream);">
      [Dilindungi kontrol akses peran &amp; audit log aktivitas sensitif.]
    </div>
  </div>

  <div class="auth-split-form">
    <div class="auth-tabs">
      <a href="<?= e(route_url('register')) ?>" class="auth-tab">Daftar</a>
      <a href="<?= e(route_url('login')) ?>" class="auth-tab active">Masuk</a>
    </div>

    <p style="margin:0 0 16px; color:var(--text-subtle); font-size:13px;">
      [Silakan masukkan username dan password Anda untuk melanjutkan.]
    </p>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger" role="alert">
        <div><?= e($error) ?></div>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= e($formAction) ?>" autocomplete="on" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label class="form-label" for="login-username">Username <span class="required">*</span></label>
        <input
          type="text"
          id="login-username"
          name="username"
          class="form-control"
          maxlength="45"
          value="<?= e(old('username')) ?>"
          placeholder="Masukkan username"
          autocomplete="username"
          required
          autofocus
        >
      </div>

      <div class="form-group">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:5px;">
          <label class="form-label" for="login-password" style="margin-bottom:0;">Password <span class="required">*</span></label>
          <a href="<?= e(route_url('forgot_password')) ?>" style="font-size:12.5px; font-weight:600;">Lupa Password?</a>
        </div>
        <div class="input-group">
          <input
            type="password"
            id="login-password"
            name="password"
            class="form-control"
            placeholder="Masukkan password"
            autocomplete="current-password"
            required
          >
          <button type="button" class="input-group-btn" data-toggle-password="login-password">Lihat</button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk Sekarang</button>
    </form>

    <div style="margin-top:16px; text-align:center; font-size:13px; color:var(--text-subtle);">
      Belum memiliki akun?
      <a href="<?= e(route_url('register')) ?>" style="font-weight:700;">Daftar di sini</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
