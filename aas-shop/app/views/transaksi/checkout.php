<?php
/**
 * Checkout / Penjualan / Pembelian / Pemesanan (PO) View
 *
 * Expected optional variables:
 * - array  $cartItems      Items in cart: [['barang_id', 'nama_barang', 'harga_satuan', 'qty', 'stok', 'is_preorder', 'estimasi_po', 'gambar_barang']]
 * - array  $alamatList     Customer's active addresses from table `alamat`
 * - array  $barangList     Optional product list (for Pegawai/Admin creating Penjualan/Pembelian/PO)
 * - string $checkoutAction POST URL to process order
 * - string $removeAction   POST URL to remove item from cart
 */
$pageTitle = 'Checkout & Pemesanan - NiagaSec';
$activeMenu = 'checkout';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$role = strtolower((string)($currentUser['role'] ?? 'customer'));
$isStaff = in_array($role, ['administrator', 'admin', 'pegawai', 'penjual'], true);
$cartItems = $cartItems ?? [];
$alamatList = $alamatList ?? [];
$barangList = $barangList ?? [];
$checkoutAction = $checkoutAction ?? route_url('checkout');
$removeAction = $removeAction ?? route_url('checkout');
$userSaldo = (int)($currentUser['saldo'] ?? 0);

$grandTotal = 0;
$hasPreorder = false;
foreach ($cartItems as $cItem) {
    $qty = max(1, (int)($cItem['qty'] ?? 1));
    $price = (int)($cItem['harga_satuan'] ?? ($cItem['harga_jual'] ?? 0));
    $grandTotal += ($qty * $price);
    if (!empty($cItem['is_preorder'])) {
        $hasPreorder = true;
    }
}
?>

<div class="page-header">
  <div>
    <h1 class="page-title"><?= $isStaff ? 'Buat Transaksi Penjualan / Pembelian / PO' : 'Checkout Pesanan' ?></h1>
    <p class="page-subtitle">[Periksa rincian barang, pilih jenis transaksi, dan tentukan alamat pengiriman.]</p>
  </div>
  <a href="<?= e(route_url('barang_list')) ?>" class="btn btn-outline">+ Tambah Barang Lain</a>
</div>

<?php if ($isStaff && !empty($barangList)): ?>
  <div class="card" style="margin-bottom:18px;">
    <div class="card-header">
      <h2 class="card-title">Tambah Item ke Transaksi</h2>
    </div>
    <div class="card-body">
      <form method="POST" action="<?= e($checkoutAction) ?>" class="form-row" style="align-items:end;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_to_cart">
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label" for="add-brg">Pilih Barang</label>
          <select id="add-brg" name="barang_id" class="form-select" required>
            <option value="">-- Pilih Barang --</option>
            <?php foreach ($barangList as $b): ?>
              <option value="<?= e($b['id'] ?? 0) ?>">
                <?= e($b['nama_barang'] ?? '') ?> (<?= e(format_rupiah($b['harga_jual'] ?? 0)) ?> &bull; Stok: <?= e((int)($b['stok'] ?? 0)) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:flex; gap:10px; align-items:end;">
          <div class="form-group" style="margin-bottom:0; width:110px;">
            <label class="form-label" for="add-qty">Jumlah</label>
            <input type="number" id="add-qty" name="qty" value="1" min="1" class="form-control tabular" required>
          </div>
          <button type="submit" class="btn btn-primary">+ Tambah</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php if (empty($cartItems)): ?>
  <div class="card">
    <div class="empty-state">
      <h3>Keranjang belanja masih kosong</h3>
      <p>[Silakan pilih barang dari katalog terlebih dahulu untuk melakukan pembelian atau Pre-Order (PO).]</p>
      <a href="<?= e(route_url('barang_list')) ?>" class="btn btn-primary" style="margin-top:10px;">Lihat Katalog Barang</a>
    </div>
  </div>
<?php else: ?>
  <form
    method="POST"
    action="<?= e($checkoutAction) ?>"
    class="split-layout"
    data-checkout-calc
    data-user-saldo="<?= e($userSaldo) ?>"
  >
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="submit_order">

    <div style="display:flex; flex-direction:column; gap:18px;">
      <!-- Daftar Item -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Daftar Barang</h2>
          <span class="badge badge-neutral tabular"><?= count($cartItems) ?> item</span>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Barang</th>
                <th>Harga Satuan</th>
                <th style="width:110px;">Jumlah</th>
                <th>Subtotal</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($cartItems as $idx => $item): ?>
                <?php
                  $bId = (int)($item['barang_id'] ?? ($item['id'] ?? 0));
                  $price = (int)($item['harga_satuan'] ?? ($item['harga_jual'] ?? 0));
                  $qty = max(1, (int)($item['qty'] ?? 1));
                  $isPo = !empty($item['is_preorder']);
                  $stok = (int)($item['stok'] ?? 0);
                  $img = !empty($item['gambar_barang']) ? (string)$item['gambar_barang'] : asset_url('img/no-image.svg');
                ?>
                <tr data-checkout-row data-unit-price="<?= e($price) ?>">
                  <td>
                    <div style="display:flex; align-items:center; gap:12px;">
                      <img src="<?= e($img) ?>" alt="<?= e($item['nama_barang'] ?? '') ?>" style="width:46px; height:46px; border-radius:4px; object-fit:cover; border:1px solid var(--border);">
                      <div>
                        <div style="font-weight:700;"><?= e($item['nama_barang'] ?? '-') ?></div>
                        <?php if ($isPo): ?>
                          <span class="badge badge-warning">Pre-Order (<?= e((int)($item['estimasi_po'] ?? 0)) ?> hari)</span>
                        <?php else: ?>
                          <span style="font-size:12px; color:var(--text-subtle);">Stok: <?= e($stok) ?></span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td class="tabular"><?= e(format_rupiah($price)) ?></td>
                  <td>
                    <input
                      type="number"
                      name="items[<?= e($bId) ?>]"
                      value="<?= e($qty) ?>"
                      min="1"
                      <?= !$isPo && $stok > 0 ? 'max="' . e($stok) . '"' : '' ?>
                      class="form-control tabular"
                      data-qty-input
                      aria-label="Jumlah <?= e($item['nama_barang'] ?? '') ?>"
                    >
                  </td>
                  <td class="tabular" style="font-weight:700;" data-row-subtotal><?= e(format_rupiah($price * $qty)) ?></td>
                  <td style="text-align:right;">
                    <a
                      href="<?= e(route_url('checkout', ['remove' => $bId])) ?>"
                      class="btn btn-ghost btn-sm"
                      title="Hapus dari daftar"
                    >Hapus</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Alamat Pengiriman & Jenis Transaksi -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Detail Pengiriman &amp; Transaksi</h2>
        </div>
        <div class="card-body">
          <div class="form-group">
            <label class="form-label" for="co-jenis">Jenis Transaksi <span class="required">*</span></label>
            <select id="co-jenis" name="jenis_transaksi" class="form-select" required>
              <?php if ($isStaff): ?>
                <option value="Penjualan" <?= $hasPreorder ? '' : 'selected' ?>>Penjualan</option>
                <option value="Pembelian">Pembelian (Stok / Supplier)</option>
                <option value="Pre-Order" <?= $hasPreorder ? 'selected' : '' ?>>Pemesanan (PO)</option>
              <?php else: ?>
                <option value="<?= $hasPreorder ? 'Pre-Order' : 'Pembelian' ?>" selected>
                  <?= $hasPreorder ? 'Pemesanan Pre-Order (PO)' : 'Pembelian Reguler' ?>
                </option>
              <?php endif; ?>
            </select>
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="co-alamat">Alamat Pengiriman <span class="required">*</span></label>
            <?php if (!empty($alamatList)): ?>
              <select id="co-alamat" name="alamat_id" class="form-select" required>
                <?php foreach ($alamatList as $alm): ?>
                  <option value="<?= e($alm['id'] ?? 0) ?>"><?= e($alm['alamat_lengkap'] ?? '') ?></option>
                <?php endforeach; ?>
              </select>
              <div class="form-hint">
                [Ingin menambah alamat baru? Kelola di halaman <a href="<?= e(route_url('profil')) ?>">Profil Saya</a>.]
              </div>
            <?php else: ?>
              <textarea
                id="co-alamat"
                name="alamat_baru"
                class="form-textarea"
                placeholder="Masukkan alamat lengkap pengiriman..."
                required
              ></textarea>
              <div class="form-hint">[Alamat ini akan disimpan ke daftar alamat akun Anda.]</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Ringkasan Pembayaran -->
    <div class="card">
      <div class="card-header">
        <h2 class="card-title">Ringkasan Pesanan</h2>
      </div>
      <div class="card-body">
        <div class="summary-list" style="margin-bottom:18px;">
          <div class="summary-row">
            <span style="color:var(--text-subtle);">Total Item</span>
            <strong class="tabular" data-total-items><?= count($cartItems) ?> item</strong>
          </div>
          <div class="summary-row">
            <span style="color:var(--text-subtle);">Saldo Anda</span>
            <strong class="tabular" style="color:var(--success);"><?= e(format_rupiah($userSaldo)) ?></strong>
          </div>
          <div class="summary-row total">
            <span>Total Bayar</span>
            <span class="tabular" style="color:var(--brand);" data-grand-total><?= e(format_rupiah($grandTotal)) ?></span>
          </div>
        </div>

        <?php if (!$isStaff && $userSaldo < $grandTotal): ?>
          <div class="alert alert-warning" style="margin-bottom:14px;">
            <div>
              [<strong>Saldo belum mencukupi</strong> untuk bayar langsung, namun pesanan tetap dapat dibuat dengan status <em>Menunggu Pembayaran</em>.]
            </div>
          </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary btn-block btn-lg" data-checkout-submit>
          Buat Pesanan
        </button>
        <div class="form-hint" style="text-align:center; margin-top:10px;">
          [Pesanan baru akan berstatus <strong>Menunggu Pembayaran</strong> sebelum dibayar &amp; diverifikasi.]
        </div>
      </div>
    </div>
  </form>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
