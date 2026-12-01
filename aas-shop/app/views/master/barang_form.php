<?php
/**
 * Form Tambah / Edit Master Barang — Yotuway "Add New Product" Two-Column Panel Layout
 *
 * Expected optional variables:
 * - array  $barang       Existing row when editing (id, kategori_id, toko_id, nama_barang, deskripsi, harga_beli, harga_jual, stok, gambar_barang, is_preorder, estimasi_po)
 * - array  $kategoriList List of kategori
 * - array  $tokoList     List of toko (shown for Admin)
 * - array  $errors       Validation errors
 * - string $formAction   POST URL
 */
$isEdit = !empty($barang['id']);
$pageTitle = ($isEdit ? 'Edit Barang' : 'Tambah Barang Baru') . ' - NiagaSec';
$activeMenu = 'barang';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$barang = $barang ?? [];
$kategoriList = $kategoriList ?? [];
$tokoList = $tokoList ?? [];
$formAction = $formAction ?? route_url('barang_save');
$role = strtolower((string)($currentUser['role'] ?? 'pegawai'));
$isAdmin = ($role === 'administrator' || $role === 'admin');

$val = static function (string $key, $default = '') use ($barang): string {
    $oldVal = old($key);
    if ($oldVal !== '') {
        return $oldVal;
    }
    return (string)($barang[$key] ?? $default);
};

$isPreorder = ($val('is_preorder', '0') === '1');
$currentImg = (string)($barang['gambar_barang'] ?? '');
?>

<div class="page-header">
  <div>
    <h1 class="page-title"><?= $isEdit ? 'Edit Data Barang' : 'Tambah Barang Baru' ?></h1>
    <p class="page-subtitle">[Lengkapi informasi produk, harga, stok, opsi Pre-Order (PO), dan unggah gambar valid.]</p>
  </div>
  <a href="<?= e(route_url('barang_list')) ?>" class="btn btn-outline">&larr; Kembali ke Daftar</a>
</div>

<?php if (!empty($errors) && is_array($errors)): ?>
  <div class="alert alert-danger" role="alert">
    <div>
      <strong>Terdapat kesalahan input:</strong>
      <ul style="margin:6px 0 0 18px; padding:0;">
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
<?php endif; ?>

<div class="product-form-panel">
  <form method="POST" action="<?= e($formAction) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= e($barang['id']) ?>">
    <?php endif; ?>

    <div class="grid grid-2" style="gap:22px; align-items:start;">
      <!-- Kolom Kiri: Upload Cover Gambar Barang (seperti referensi Add New Product) -->
      <div>
        <label class="form-label" for="brg-gambar">Gambar Barang <?= $isEdit ? '' : '<span class="required">*</span>' ?></label>
        <div class="upload-drop-tall">
          <div id="brg-gambar-preview" class="upload-preview" style="width:140px; height:140px;">
            <?php if ($currentImg !== ''): ?>
              <img src="<?= e($currentImg) ?>" alt="Gambar saat ini" style="width:100%; height:100%; object-fit:cover;">
            <?php else: ?>
              Preview
            <?php endif; ?>
          </div>
          <input
            type="file"
            id="brg-gambar"
            name="gambar_barang"
            class="form-control"
            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            data-image-upload="brg-gambar-preview"
            data-max-mb="2"
            <?= $isEdit ? '' : 'required' ?>
          >
          <div class="form-hint">[Unggah foto produk format <strong>JPG, PNG, atau WEBP</strong> &bull; Maksimal <strong>2 MB</strong>. Server wajib memvalidasi MIME type &amp; magic bytes.]</div>
          <div id="brg-gambar-error" style="color:var(--danger); font-size:12.5px; font-weight:600;"></div>
        </div>
      </div>

      <!-- Kolom Kanan: Nama, Harga Beli, Harga Jual, Stok, Kategori, Toko -->
      <div>
        <div class="form-group">
          <label class="form-label" for="brg-nama">Nama Barang <span class="required">*</span></label>
          <input
            type="text"
            id="brg-nama"
            name="nama_barang"
            class="form-control"
            maxlength="100"
            value="<?= e($val('nama_barang')) ?>"
            placeholder="Contoh: Keyboard Mechanical Pro"
            required
          >
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="brg-harga-beli">Harga Beli (Rp) <span class="required">*</span></label>
            <input
              type="number"
              id="brg-harga-beli"
              name="harga_beli"
              class="form-control tabular"
              min="0"
              step="1"
              value="<?= e($val('harga_beli', '0')) ?>"
              required
            >
          </div>

          <div class="form-group">
            <label class="form-label" for="brg-harga-jual">Harga Jual (Rp) <span class="required">*</span></label>
            <input
              type="number"
              id="brg-harga-jual"
              name="harga_jual"
              class="form-control tabular"
              min="1"
              step="1"
              value="<?= e($val('harga_jual', '0')) ?>"
              required
            >
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="brg-kategori">Kategori <span class="required">*</span></label>
            <select id="brg-kategori" name="kategori_id" class="form-select" required>
              <option value="">-- Pilih Kategori --</option>
              <?php foreach ($kategoriList as $kat): ?>
                <?php $kId = (string)($kat['id'] ?? ''); ?>
                <option value="<?= e($kId) ?>" <?= $val('kategori_id') === $kId ? 'selected' : '' ?>>
                  <?= e($kat['nama_kategori'] ?? '') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="brg-stok">Stok (Unit) <span class="required">*</span></label>
            <input
              type="number"
              id="brg-stok"
              name="stok"
              class="form-control tabular"
              min="0"
              step="1"
              value="<?= e($val('stok', '0')) ?>"
              required
            >
          </div>
        </div>

        <?php if ($isAdmin && !empty($tokoList)): ?>
          <div class="form-group">
            <label class="form-label" for="brg-toko">Toko Pemilik <span class="required">*</span></label>
            <select id="brg-toko" name="toko_id" class="form-select" required>
              <option value="">-- Pilih Toko --</option>
              <?php foreach ($tokoList as $toko): ?>
                <?php $tId = (string)($toko['id'] ?? ''); ?>
                <option value="<?= e($tId) ?>" <?= $val('toko_id') === $tId ? 'selected' : '' ?>>
                  <?= e($toko['nama_toko'] ?? '') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php elseif (!empty($val('toko_id'))): ?>
          <input type="hidden" name="toko_id" value="<?= e($val('toko_id')) ?>">
        <?php endif; ?>

        <div class="form-row" style="align-items:center;">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-check">
              <input
                type="checkbox"
                name="is_preorder"
                value="1"
                data-po-toggle
                <?= $isPreorder ? 'checked' : '' ?>
              >
              <span><strong>Aktifkan Pre-Order (PO)</strong></span>
            </label>
            <div class="form-hint">[Pelanggan dapat memesan sebelum stok tersedia.]</div>
          </div>

          <div class="form-group" data-po-days-group style="<?= $isPreorder ? '' : 'display:none;' ?> margin-bottom:0;">
            <label class="form-label" for="brg-estimasi-po">Estimasi PO (Hari) <span class="required">*</span></label>
            <input
              type="number"
              id="brg-estimasi-po"
              name="estimasi_po"
              class="form-control tabular"
              min="1"
              max="365"
              value="<?= e($val('estimasi_po', '7')) ?>"
            >
          </div>
        </div>
      </div>
    </div>

    <div class="form-group" style="margin-top:18px;">
      <label class="form-label" for="brg-deskripsi">Deskripsi Barang <span class="required">*</span></label>
      <textarea
        id="brg-deskripsi"
        name="deskripsi"
        class="form-textarea"
        placeholder="Jelaskan spesifikasi dan kondisi barang..."
        required
      ><?= e($val('deskripsi')) ?></textarea>
    </div>

    <div class="actions-row" style="justify-content:flex-end; margin-top:18px;">
      <a href="<?= e(route_url('barang_list')) ?>" class="btn btn-outline">Batal</a>
      <button type="submit" class="btn btn-primary btn-lg">
        <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Barang' ?>
      </button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
