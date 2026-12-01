<?php
/**
 * Register Page (Role: Customer / Pembeli atau Pegawai / Penjual; Admin di-inject via DB)
 * Yotuway Split Card Layout with Customer / Vendor toggle buttons.
 *
 * Expected optional variables:
 * - array  $errors         List of validation error strings
 * - array  $oldInput       Previous form values
 * - string $registerAction Custom form action URL
 */
$pageTitle = 'Daftar Akun - NiagaSec';
$activeMenu = 'register';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$formAction = $registerAction ?? route_url('register');
$selectedRole = old('role', 'customer');
?>

<div class="auth-split">
  <div class="auth-split-brand">
    <div>
      <span class="auth-split-kicker">Buat Akun Baru</span>
      <h2 style="margin:0 0 10px; font-size:24px; font-weight:800; line-height:1.2; color:#ffffff;">
        Gabung sebagai Pembeli atau Penjual
      </h2>
      <p style="margin:0; font-size:13.5px; color:var(--cream);">
        [Daftarkan akun untuk berbelanja dengan saldo, memesan produk Pre-Order, atau membuka toko penjualan Anda.]
      </p>
    </div>

    <div style="padding-top:16px; border-top:1px solid rgba(238,220,200,0.28); font-size:12px; color:var(--cream);">
      [Akun Administrator hanya dapat dibuat langsung oleh sistem database.]
    </div>
  </div>

  <div class="auth-split-form">
    <div class="auth-tabs">
      <a href="<?= e(route_url('register')) ?>" class="auth-tab active">Daftar</a>
      <a href="<?= e(route_url('login')) ?>" class="auth-tab">Masuk</a>
    </div>

    <?php if (!empty($errors) && is_array($errors)): ?>
      <div class="alert alert-danger" role="alert">
        <div>
          <strong>Pendaftaran gagal:</strong>
          <ul style="margin:6px 0 0 18px; padding:0;">
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= e($formAction) ?>" autocomplete="on">
      <?= csrf_field() ?>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="reg-nama">Nama Lengkap <span class="required">*</span></label>
          <input
            type="text"
            id="reg-nama"
            name="nama"
            class="form-control"
            maxlength="45"
            value="<?= e(old('nama')) ?>"
            placeholder="Contoh: Budi Santoso"
            required
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="reg-username">Username <span class="required">*</span></label>
          <input
            type="text"
            id="reg-username"
            name="username"
            class="form-control"
            maxlength="45"
            pattern="[A-Za-z0-9_.-]{4,45}"
            value="<?= e(old('username')) ?>"
            placeholder="Minimal 4 karakter"
            autocomplete="username"
            required
          >
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="reg-email">Email <span class="required">*</span></label>
          <input
            type="email"
            id="reg-email"
            name="email"
            class="form-control"
            maxlength="45"
            value="<?= e(old('email')) ?>"
            placeholder="nama@email.com"
            autocomplete="email"
            required
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="reg-telp">No. Telepon <span class="required">*</span></label>
          <input
            type="tel"
            id="reg-telp"
            name="no_telp"
            class="form-control"
            maxlength="45"
            pattern="[0-9+\-\s]{8,20}"
            value="<?= e(old('no_telp')) ?>"
            placeholder="08xxxxxxxxxx"
            required
          >
        </div>
      </div>

      <div class="form-group">
        <span class="form-label">Peran Akun (Role) <span class="required">*</span></span>
        <div class="role-toggle-row">
          <label class="role-toggle-option">
            <input type="radio" name="role" value="customer" data-register-role <?= $selectedRole !== 'pegawai' ? 'checked' : '' ?>>
            <span class="role-toggle-btn">Saya Pembeli (Customer)</span>
          </label>
          <label class="role-toggle-option">
            <input type="radio" name="role" value="pegawai" data-register-role <?= $selectedRole === 'pegawai' ? 'checked' : '' ?>>
            <span class="role-toggle-btn">Saya Penjual (Pegawai)</span>
          </label>
        </div>
      </div>

      <div class="form-group" data-toko-group style="display:none;">
        <label class="form-label" for="reg-toko">Nama Toko <span class="required">*</span></label>
        <input
          type="text"
          id="reg-toko"
          name="nama_toko"
          class="form-control"
          maxlength="100"
          value="<?= e(old('nama_toko')) ?>"
          placeholder="Contoh: Toko Sumber Makmur"
        >
        <div class="form-hint">[Wajib diisi bagi penjual untuk mendaftarkan toko Anda.]</div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="reg-password">Password <span class="required">*</span></label>
          <div class="input-group">
            <input
              type="password"
              id="reg-password"
              name="password"
              class="form-control"
              minlength="8"
              autocomplete="new-password"
              data-password-strength="reg-meter"
              placeholder="Minimal 8 karakter"
              required
            >
            <button type="button" class="input-group-btn" data-toggle-password="reg-password">Lihat</button>
          </div>
          <div class="password-meter"><div id="reg-meter" class="password-meter-bar"></div></div>
          <div id="reg-meter-label" class="form-hint">[Minimal 8 karakter, kombinasi huruf besar, kecil, angka &amp; simbol.]</div>
        </div>

        <div class="form-group">
          <label class="form-label" for="reg-password-confirm">Verifikasi Password <span class="required">*</span></label>
          <div class="input-group">
            <input
              type="password"
              id="reg-password-confirm"
              name="password_confirm"
              class="form-control"
              minlength="8"
              autocomplete="new-password"
              data-match-target="reg-password"
              placeholder="Ulangi password"
              required
            >
            <button type="button" class="input-group-btn" data-toggle-password="reg-password-confirm">Lihat</button>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg">Daftar Akun</button>
    </form>

    <div style="margin-top:16px; text-align:center; font-size:13px; color:var(--text-subtle);">
      Sudah memiliki akun?
      <a href="<?= e(route_url('login')) ?>" style="font-weight:700;">Masuk di sini</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
