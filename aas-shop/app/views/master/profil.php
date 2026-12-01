<?php
/**
 * Profil Pengguna — DESIL10
 * Mendukung edit Nama, Email, No Telp, Alamat (tabel alamat), Upload Foto Profil (JPG/PNG/WEBP <= 2MB), & Ganti Password.
 *
 * Expected optional variables:
 * - array  $user            Current user row (fallbacks to $currentUser)
 * - array  $alamatList      Active rows from table `alamat` (is_deleted = 0)
 * - array  $tokoInfo        Optional toko row if user is pegawai
 * - string $profilAction    POST URL for updating profile & photo
 * - string $alamatAction    POST URL for adding/deleting alamat
 * - string $passwordAction  POST URL for changing password
 */
$pageTitle = 'Profil Saya - DESIL10';
$activeMenu = 'profil';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$user = $user ?? ($currentUser ?? []);
$alamatList = $alamatList ?? [];
$tokoInfo = $tokoInfo ?? null;
$profilAction = $profilAction ?? route_url('profil');
$alamatAction = $alamatAction ?? route_url('profil');
$passwordAction = $passwordAction ?? route_url('profil');

$foto = (string)($user['foto_profil'] ?? '');
$nama = (string)($user['nama'] ?? 'Pengguna');
$initials = strtoupper(substr(trim($nama), 0, 2) ?: 'U');
$role = strtolower((string)($user['role'] ?? 'customer'));
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Pengaturan Profil &amp; Akun</h1>
    <p class="page-subtitle">[Kelola informasi pribadi, foto profil, daftar alamat, dan keamanan kata sandi Anda.]</p>
  </div>
</div>

<div class="split-layout">
  <div style="display:flex; flex-direction:column; gap:18px;">
    <!-- Form Data Profil & Foto -->
    <div class="card">
      <div class="card-header">
        <h2 class="card-title">Data Akun &amp; Foto Profil</h2>
        <span class="badge badge-primary"><?= e(ucfirst($role)) ?></span>
      </div>
      <div class="card-body">
        <form method="POST" action="<?= e($profilAction) ?>" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_profile">

          <div class="form-group">
            <label class="form-label" for="prof-foto">Foto Profil</label>
            <div class="upload-box">
              <div id="prof-foto-preview" class="upload-preview">
                <?php if ($foto !== ''): ?>
                  <img src="<?= e($foto) ?>" alt="Foto Profil" style="width:100%; height:100%; object-fit:cover;">
                <?php else: ?>
                  <span style="font-size:20px; font-weight:800;"><?= e($initials) ?></span>
                <?php endif; ?>
              </div>
              <div style="flex:1; min-width:220px;">
                <input
                  type="file"
                  id="prof-foto"
                  name="foto_profil"
                  class="form-control"
                  accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                  data-image-upload="prof-foto-preview"
                  data-max-mb="2"
                >
                <div class="form-hint">[Format: <strong>JPG, PNG, atau WEBP</strong> &bull; Batas ukuran maksimal <strong>2 MB</strong>.]</div>
                <div id="prof-foto-error" style="color:var(--danger); font-size:12.5px; font-weight:600; margin-top:4px;"></div>
              </div>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="prof-username">Username</label>
              <input type="text" id="prof-username" class="form-control" value="<?= e($user['username'] ?? '') ?>" disabled>
            </div>
            <div class="form-group">
              <label class="form-label" for="prof-nama">Nama Lengkap <span class="required">*</span></label>
              <input
                type="text"
                id="prof-nama"
                name="nama"
                class="form-control"
                maxlength="45"
                value="<?= e(old('nama', (string)($user['nama'] ?? ''))) ?>"
                required
              >
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="prof-email">Email <span class="required">*</span></label>
              <input
                type="email"
                id="prof-email"
                name="email"
                class="form-control"
                maxlength="45"
                value="<?= e(old('email', (string)($user['email'] ?? ''))) ?>"
                required
              >
            </div>
            <div class="form-group">
              <label class="form-label" for="prof-telp">No. Telepon <span class="required">*</span></label>
              <input
                type="tel"
                id="prof-telp"
                name="no_telp"
                class="form-control"
                maxlength="45"
                value="<?= e(old('no_telp', (string)($user['no_telp'] ?? ''))) ?>"
                required
              >
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="prof-alamat-utama">Alamat Utama</label>
            <textarea
              id="prof-alamat-utama"
              name="alamat_lengkap"
              class="form-textarea"
              placeholder="Masukkan alamat lengkap Anda..."
            ><?= e(old('alamat_lengkap', (string)($user['alamat_lengkap'] ?? ($alamatList[0]['alamat_lengkap'] ?? '')))) ?></textarea>
          </div>

          <div style="display:flex; justify-content:flex-end;">
            <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Daftar Alamat Pengiriman -->
    <div class="card">
      <div class="card-header">
        <h2 class="card-title">Daftar Alamat Tersimpan</h2>
        <span class="badge badge-primary tabular"><?= count($alamatList) ?> alamat</span>
      </div>
      <div class="card-body">
        <?php if (empty($alamatList)): ?>
          <p style="color:var(--text-subtle); margin-top:0;">[Belum ada alamat tersimpan. Tambahkan alamat untuk mempermudah proses checkout.]</p>
        <?php else: ?>
          <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:16px;">
            <?php foreach ($alamatList as $alm): ?>
              <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; padding:10px 12px; border:1px solid var(--border); border-radius:4px; background:var(--surface-muted);">
                <div style="font-size:13px;"><?= e($alm['alamat_lengkap'] ?? '-') ?></div>
                <form method="POST" action="<?= e($alamatAction) ?>" style="margin:0;" data-confirm="Hapus alamat ini?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_alamat">
                  <input type="hidden" name="alamat_id" value="<?= e($alm['id'] ?? 0) ?>">
                  <button type="submit" class="btn btn-outline btn-sm">Hapus</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="<?= e($alamatAction) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_alamat">
          <div class="form-group">
            <label class="form-label" for="new-alamat">Tambah Alamat Baru</label>
            <textarea id="new-alamat" name="alamat_lengkap" class="form-textarea" placeholder="Jl. Contoh No. 123, Kota, Kode Pos..." required></textarea>
          </div>
          <button type="submit" class="btn btn-cream">+ Tambah Alamat</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Sidebar Saldo, Toko & Ubah Password -->
  <div style="display:flex; flex-direction:column; gap:18px;">
    <div class="card">
      <div class="card-header">
        <h2 class="card-title">Ringkasan Akun</h2>
      </div>
      <div class="card-body">
        <div class="summary-list">
          <div class="summary-row">
            <span style="color:var(--text-subtle);">Username</span>
            <strong>@<?= e($user['username'] ?? '-') ?></strong>
          </div>
          <div class="summary-row">
            <span style="color:var(--text-subtle);">Role</span>
            <strong><?= e(ucfirst($role)) ?></strong>
          </div>
          <div class="summary-row">
            <span style="color:var(--text-subtle);">Saldo Tersedia</span>
            <strong class="tabular" style="color:var(--brand);"><?= e(format_rupiah($user['saldo'] ?? 0)) ?></strong>
          </div>
          <?php if (!empty($tokoInfo)): ?>
            <div class="summary-row">
              <span style="color:var(--text-subtle);">Nama Toko</span>
              <strong><?= e($tokoInfo['nama_toko'] ?? '-') ?></strong>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h2 class="card-title">Ubah Password</h2>
      </div>
      <div class="card-body">
        <form method="POST" action="<?= e($passwordAction) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_password">

          <div class="form-group">
            <label class="form-label" for="pw-current">Password Saat Ini <span class="required">*</span></label>
            <input type="password" id="pw-current" name="current_password" class="form-control" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="pw-new">Password Baru <span class="required">*</span></label>
            <input
              type="password"
              id="pw-new"
              name="new_password"
              class="form-control"
              minlength="8"
              data-password-strength="prof-pw-meter"
              required
            >
            <div class="password-meter"><div id="prof-pw-meter" class="password-meter-bar"></div></div>
            <div id="prof-pw-meter-label" class="form-hint">[Minimal 8 karakter, kombinasi huruf, angka &amp; simbol.]</div>
          </div>

          <div class="form-group">
            <label class="form-label" for="pw-confirm">Konfirmasi Password Baru <span class="required">*</span></label>
            <input
              type="password"
              id="pw-confirm"
              name="confirm_password"
              class="form-control"
              minlength="8"
              data-match-target="pw-new"
              required
            >
          </div>

          <button type="submit" class="btn btn-primary btn-block">Perbarui Password</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
