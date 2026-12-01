<?php
/**
 * Master Barang & Katalog Produk View — Yotuway Clean White Marketplace Layout
 *
 * Expected optional variables:
 * - array $barangList   Rows joined with kategori.nama_kategori & toko.nama_toko
 * - array $kategoriList List of kategori for filter dropdown
 * - array $filters      ['q' => '', 'kategori_id' => '', 'po' => '']
 * - string $cartAddAction POST endpoint to add item to cart/PO
 * - string $barangDeleteAction POST endpoint to delete product
 */
$pageTitle = 'Daftar & Katalog Barang - NiagaSec';
$activeMenu = 'barang';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$role = strtolower((string)($currentUser['role'] ?? 'guest'));
$canManage = in_array($role, ['administrator', 'admin', 'pegawai', 'penjual'], true);
$barangList = $barangList ?? [];
$kategoriList = $kategoriList ?? [];
$filters = $filters ?? [];
$q = (string)($filters['q'] ?? ($_GET['q'] ?? ''));
$selectedKat = (string)($filters['kategori_id'] ?? ($_GET['kategori_id'] ?? ''));
$selectedPo = (string)($filters['po'] ?? ($_GET['po'] ?? ''));
$cartAddAction = $cartAddAction ?? route_url('checkout');
$barangDeleteAction = $barangDeleteAction ?? route_url('barang_delete');
?>

<?php if (!$canManage && $q === '' && $selectedKat === '' && $selectedPo === ''): ?>
  <!-- Yotuway-inspired Clean Hero Banner (#5d0703 & #eedcc8) -->
  <section class="hero-banner">
    <div>
      <h1 class="hero-banner-title">Beli. Jual. Temukan Barang Terbaik.</h1>
      <p class="hero-banner-sub">
        [Jelajahi produk ready stock maupun Pre-Order (PO) dari toko terpercaya dengan pembayaran saldo yang aman.]
      </p>
    </div>
    <div class="hero-callout">
      <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--cream);">Frosted Checkout</div>
      <div style="font-size:15px; font-weight:800; margin:4px 0 10px; color:#ffffff;">Transaksi &amp; Struk PDF</div>
      <a href="<?= e(route_url('checkout')) ?>" class="btn btn-cream btn-sm">Buka Keranjang</a>
    </div>
  </section>
<?php endif; ?>

<div class="page-header">
  <div>
    <h1 class="page-title"><?= $canManage ? 'Manajemen Master Barang' : 'Katalog Barang & Pre-Order' ?></h1>
    <p class="page-subtitle">
      <?= $canManage
        ? '[Kelola stok, harga beli, harga jual, kategori, dan produk Pre-Order (PO).]'
        : '[Pilih barang ready stock atau lakukan pemesanan Pre-Order (PO).]' ?>
    </p>
  </div>
  <?php if ($canManage): ?>
    <div class="actions-row">
      <a href="<?= e(route_url('kategori')) ?>" class="btn btn-cream">Kelola Kategori</a>
      <a href="<?= e(route_url('barang_form')) ?>" class="btn btn-primary">+ Tambah Barang</a>
    </div>
  <?php endif; ?>
</div>

<?php if (!empty($kategoriList)): ?>
  <!-- Yotuway Category Chip Strip -->
  <div class="category-strip">
    <a href="<?= e(route_url('barang_list')) ?>" class="cat-chip <?= $selectedKat === '' ? 'active' : '' ?>">Semua Kategori</a>
    <?php foreach ($kategoriList as $kat): ?>
      <?php $kId = (string)($kat['id'] ?? ''); ?>
      <a
        href="<?= e(route_url('barang_list', array_filter(['kategori_id' => $kId, 'q' => $q, 'po' => $selectedPo], static fn($v) => $v !== ''))) ?>"
        class="cat-chip <?= $selectedKat === $kId ? 'active' : '' ?>"
      ><?= e($kat['nama_kategori'] ?? '') ?></a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="GET" action="<?= e(route_url('barang_list')) ?>" class="filter-bar">
  <div class="filter-item" style="flex: 2 1 240px;">
    <label class="form-label" for="filter-q">Cari Barang</label>
    <input
      type="text"
      id="filter-q"
      name="q"
      class="form-control"
      value="<?= e($q) ?>"
      placeholder="Nama barang atau toko..."
    >
  </div>

  <div class="filter-item">
    <label class="form-label" for="filter-kat">Kategori</label>
    <select id="filter-kat" name="kategori_id" class="form-select">
      <option value="">Semua Kategori</option>
      <?php foreach ($kategoriList as $kat): ?>
        <?php $katId = (string)($kat['id'] ?? ''); ?>
        <option value="<?= e($katId) ?>" <?= $selectedKat === $katId ? 'selected' : '' ?>>
          <?= e($kat['nama_kategori'] ?? '') ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="filter-item">
    <label class="form-label" for="filter-po">Tipe Stok</label>
    <select id="filter-po" name="po" class="form-select">
      <option value="">Semua</option>
      <option value="0" <?= $selectedPo === '0' ? 'selected' : '' ?>>Ready Stock</option>
      <option value="1" <?= $selectedPo === '1' ? 'selected' : '' ?>>Pre-Order (PO)</option>
    </select>
  </div>

  <div class="actions-row">
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="<?= e(route_url('barang_list')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<?php if (empty($barangList)): ?>
  <div class="card">
    <div class="empty-state">
      <h3>Barang tidak ditemukan</h3>
      <p>[Coba ubah kata kunci pencarian atau filter kategori Anda.]</p>
    </div>
  </div>
<?php elseif ($canManage): ?>
  <div class="card">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Barang</th>
            <th>Kategori</th>
            <th>Toko</th>
            <th>Harga Beli</th>
            <th>Harga Jual</th>
            <th>Stok</th>
            <th>Status</th>
            <th style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($barangList as $item): ?>
            <?php
              $img = !empty($item['gambar_barang']) ? (string)$item['gambar_barang'] : asset_url('img/no-image.svg');
              $isPo = !empty($item['is_preorder']);
              $stok = (int)($item['stok'] ?? 0);
            ?>
            <tr>
              <td>
                <div style="display:flex; align-items:center; gap:12px;">
                  <img
                    src="<?= e($img) ?>"
                    alt="<?= e($item['nama_barang'] ?? 'Barang') ?>"
                    style="width:48px; height:48px; border-radius:4px; object-fit:cover; border:1px solid var(--border); flex-shrink:0;"
                  >
                  <div>
                    <div style="font-weight:700;"><?= e($item['nama_barang'] ?? '-') ?></div>
                    <div style="font-size:12px; color:var(--text-subtle); max-width:260px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                      [<?= e($item['deskripsi'] ?? '') ?>]
                    </div>
                  </div>
                </div>
              </td>
              <td><span class="badge badge-primary"><?= e($item['nama_kategori'] ?? '-') ?></span></td>
              <td><?= e($item['nama_toko'] ?? '-') ?></td>
              <td class="tabular"><?= e(format_rupiah($item['harga_beli'] ?? 0)) ?></td>
              <td class="tabular" style="font-weight:700; color:var(--brand);"><?= e(format_rupiah($item['harga_jual'] ?? 0)) ?></td>
              <td class="tabular">
                <span class="badge <?= $stok > 5 ? 'badge-success' : ($stok > 0 ? 'badge-warning' : 'badge-danger') ?>">
                  <?= e($stok) ?> unit
                </span>
              </td>
              <td>
                <?php if ($isPo): ?>
                  <span class="badge badge-warning">PO (<?= e((int)($item['estimasi_po'] ?? 0)) ?> hari)</span>
                <?php else: ?>
                  <span class="badge badge-info">Ready</span>
                <?php endif; ?>
              </td>
              <td style="text-align:right; white-space:nowrap;">
                <a href="<?= e(route_url('barang_form', ['id' => $item['id'] ?? 0])) ?>" class="btn btn-outline btn-sm">Edit</a>
                <form
                  method="POST"
                  action="<?= e($barangDeleteAction) ?>"
                  style="display:inline-block; margin:0;"
                  data-confirm="Hapus barang '<?= e($item['nama_barang'] ?? '') ?>'? Tindakan ini akan dicatat di Audit Log."
                >
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= e($item['id'] ?? 0) ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php else: ?>
  <div class="product-grid">
    <?php foreach ($barangList as $item): ?>
      <?php
        $img = !empty($item['gambar_barang']) ? (string)$item['gambar_barang'] : asset_url('img/no-image.svg');
        $isPo = !empty($item['is_preorder']);
        $stok = (int)($item['stok'] ?? 0);
        $canOrder = $isPo || $stok > 0;
      ?>
      <article class="product-card">
        <div class="product-thumb">
          <img src="<?= e($img) ?>" alt="<?= e($item['nama_barang'] ?? 'Produk') ?>">
          <?php if ($isPo): ?>
            <span class="badge badge-warning po-tag">PO &bull; <?= e((int)($item['estimasi_po'] ?? 0)) ?> Hari</span>
          <?php endif; ?>
        </div>

        <div class="product-body">
          <div class="product-meta">
            <span><?= e($item['nama_kategori'] ?? 'Umum') ?></span>
            <span><?= e($item['nama_toko'] ?? 'Toko') ?></span>
          </div>
          <h2 class="product-title"><?= e($item['nama_barang'] ?? '-') ?></h2>
          <div class="product-price-row">
            <span class="product-price tabular"><?= e(format_rupiah($item['harga_jual'] ?? 0)) ?></span>
            <span style="font-size:11.5px; font-weight:600; color:<?= $isPo ? 'var(--warning-text)' : ($stok > 0 ? 'var(--success-text)' : 'var(--danger-text)') ?>;">
              <?= $isPo ? 'Pre-Order' : ($stok > 0 ? 'Stok: ' . e($stok) : 'Habis') ?>
            </span>
          </div>
          <p style="margin:2px 0 0; font-size:12px; color:var(--text-subtle); display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
            [<?= e($item['deskripsi'] ?? '') ?>]
          </p>
        </div>

        <form method="POST" action="<?= e($cartAddAction) ?>" class="product-footer">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_to_cart">
          <input type="hidden" name="barang_id" value="<?= e($item['id'] ?? 0) ?>">
          <input
            type="number"
            name="qty"
            value="1"
            min="1"
            <?= !$isPo && $stok > 0 ? 'max="' . e($stok) . '"' : '' ?>
            class="form-control"
            style="width:68px;"
            aria-label="Jumlah beli"
            <?= !$canOrder ? 'disabled' : '' ?>
          >
          <button type="submit" class="btn btn-primary" style="flex:1;" <?= !$canOrder ? 'disabled' : '' ?>>
            <?= $isPo ? 'Pesan (PO)' : ($stok > 0 ? 'Beli' : 'Habis') ?>
          </button>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
