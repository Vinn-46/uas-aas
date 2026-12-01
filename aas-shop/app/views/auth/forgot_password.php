<?php
/**
 * Forgot Password / Reset Password Page — Yotuway Split Card Layout
 *
 * Expected optional variables:
 * - string $error         Validation or reset error message
 * - string $resetToken    Optional token from query/DB (pengguna.token)
 * - array  $oldInput      ['email' => '...']
 * - string $forgotAction  Custom form action URL
 */
$pageTitle = 'Lupa Password - NiagaSec';
$activeMenu = 'login';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$formAction = $forgotAction ?? route_url('forgot_password');
$resetToken = $resetToken ?? ($_GET['token'] ?? '');
?>

<div class="auth-split">
  <div class="auth-split-brand">
    <div>
      <span class="auth-split-kicker">Pemulihan Akun</span>
      <h2 style="margin:0 0 10px; font-size:24px; font-weight:800; line-height:1.2; color:#ffffff;">
        Reset Password
      </h2>
      <p style="margin:0; font-size:13.5px; color:var(--cream);">
        [Masukkan email yang digunakan saat pendaftaran beserta password baru dan verifikasinya.]
      </p>
    </div>

    <div style="padding-top:16px; border-top:1px solid rgba(238,220,200,0.28); font-size:12px; color:var(--cream);">
      [Setiap aktivitas reset password tercatat otomatis di Audit Log.]
    </div>
  </div>

  <div class="auth-split-form">
    <div class="auth-tabs">
      <span class="auth-tab active">Reset Password</span>
      <a href="<?= e(route_url('login')) ?>" class="auth-tab">Masuk</a>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger" role="alert">
        <div><?= e($error) ?></div>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= e($formAction) ?>" autocomplete="off">
      <?= csrf_field() ?>
      <?php if ($resetToken !== ''): ?>
        <input type="hidden" name="token" value="<?= e($resetToken) ?>">
      <?php endif; ?>

      <div class="form-group">
        <label class="form-label" for="fp-email">Email Terdaftar <span class="required">*</span></label>
        <input
          type="email"
          id="fp-email"
          name="email"
          class="form-control"
          maxlength="45"
          value="<?= e(old('email')) ?>"
          placeholder="Masukkan email saat pendaftaran"
          required
          autofocus
        >
      </div>

      <div class="form-group">
        <label class="form-label" for="fp-new-password">Password Baru <span class="required">*</span></label>
        <div class="input-group">
          <input
            type="password"
            id="fp-new-password"
            name="new_password"
            class="form-control"
            minlength="8"
            data-password-strength="fp-meter"
            placeholder="Minimal 8 karakter"
            required
          >
          <button type="button" class="input-group-btn" data-toggle-password="fp-new-password">Lihat</button>
        </div>
        <div class="password-meter"><div id="fp-meter" class="password-meter-bar"></div></div>
        <div id="fp-meter-label" class="form-hint">[Minimal 8 karakter, kombinasi huruf besar, kecil, angka &amp; simbol.]</div>
      </div>

      <div class="form-group">
        <label class="form-label" for="fp-confirm-password">Verifikasi Password Baru <span class="required">*</span></label>
        <div class="input-group">
          <input
            type="password"
            id="fp-confirm-password"
            name="confirm_password"
            class="form-control"
            minlength="8"
            data-match-target="fp-new-password"
            placeholder="Ulangi password baru"
            required
          >
          <button type="button" class="input-group-btn" data-toggle-password="fp-confirm-password">Lihat</button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg">Simpan Password Baru</button>
    </form>

    <div style="margin-top:16px; text-align:center; font-size:13px;">
      <a href="<?= e(route_url('login')) ?>" style="font-weight:700;">&larr; Kembali ke Halaman Login</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
