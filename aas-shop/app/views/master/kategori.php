<?php
/**
 * Master Kategori View (CRUD Kategori Barang)
 *
 * Expected optional variables:
 * - array  $kategoriList   List of kategori (id, nama_kategori, deskripsi, jumlah_barang)
 * - string $saveAction     POST URL for create/update
 * - string $deleteAction   POST URL for delete
 */
$pageTitle = 'Master Kategori - NiagaSec';
$activeMenu = 'kategori';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$kategoriList = $kategoriList ?? [];
$saveAction = $saveAction ?? route_url('kategori_save');
$deleteAction = $deleteAction ?? route_url('kategori_delete');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Master Kategori Barang</h1>
    <p class="page-subtitle">[Kelola pengelompokan kategori produk untuk mempermudah pencarian barang.]</p>
  </div>
  <a href="<?= e(route_url('barang_list')) ?>" class="btn btn-outline">Ke Master Barang</a>
</div>

<div class="split-layout">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Daftar Kategori</h2>
      <span class="badge badge-neutral tabular"><?= count($kategoriList) ?> kategori</span>
    </div>
    <div class="table-wrap">
      <?php if (empty($kategoriList)): ?>
        <div class="empty-state">
          <h3>Belum ada kategori</h3>
          <p>[Tambahkan kategori baru melalui formulir di samping.]</p>
        </div>
      <?php else: ?>
        <table class="table">
          <thead>
            <tr>
              <th>Nama Kategori</th>
              <th>Deskripsi</th>
              <th style="text-align:right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($kategoriList as $kat): ?>
              <tr>
                <td style="font-weight:700;"><?= e($kat['nama_kategori'] ?? '-') ?></td>
                <td style="color:var(--text-muted);">[<?= e($kat['deskripsi'] ?? '-') ?>]</td>
                <td style="text-align:right; white-space:nowrap;">
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-modal-open="modal-edit-kategori"
                    data-fill-id="<?= e($kat['id'] ?? 0) ?>"
                    data-fill-nama_kategori="<?= e($kat['nama_kategori'] ?? '') ?>"
                    data-fill-deskripsi="<?= e($kat['deskripsi'] ?? '') ?>"
                  >Edit</button>

                  <form
                    method="POST"
                    action="<?= e($deleteAction) ?>"
                    style="display:inline-block; margin:0;"
                    data-confirm="Hapus kategori '<?= e($kat['nama_kategori'] ?? '') ?>'? Aktivitas ini tercatat di Audit Log."
                  >
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= e($kat['id'] ?? 0) ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Tambah Kategori Baru</h2>
    </div>
    <div class="card-body">
      <form method="POST" action="<?= e($saveAction) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label" for="kat-nama">Nama Kategori <span class="required">*</span></label>
          <input
            type="text"
            id="kat-nama"
            name="nama_kategori"
            class="form-control"
            maxlength="45"
            placeholder="Contoh: Elektronik"
            required
          >
        </div>
        <div class="form-group">
          <label class="form-label" for="kat-desk">Deskripsi</label>
          <textarea
            id="kat-desk"
            name="deskripsi"
            class="form-textarea"
            placeholder="Keterangan singkat kategori..."
          ></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-block">+ Simpan Kategori</button>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit Kategori -->
<div id="modal-edit-kategori" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-kat-title">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 id="modal-kat-title" class="modal-title">Edit Kategori</h3>
      <button type="button" class="btn btn-ghost btn-sm" data-modal-close aria-label="Tutup">&times;</button>
    </div>
    <form method="POST" action="<?= e($saveAction) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label" for="edit-kat-nama">Nama Kategori <span class="required">*</span></label>
          <input type="text" id="edit-kat-nama" name="nama_kategori" class="form-control" maxlength="45" required>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label" for="edit-kat-desk">Deskripsi</label>
          <textarea id="edit-kat-desk" name="deskripsi" class="form-textarea"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
