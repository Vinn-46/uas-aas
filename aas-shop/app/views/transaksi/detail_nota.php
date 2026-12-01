<?php
/**
 * Detail Nota / Invoice Transaksi + Cetak Struk (.pdf)
 *
 * Expected optional variables:
 * - array $transaksi  Row from transaksi joined with pengguna & alamat:
 *                     (id, nomor_nota, tanggal_beli, status_pesanan, status_pembayaran, total_bayar,
 *                      jenis_transaksi, nama_customer, email, no_telp, alamat_lengkap)
 * - array $details    Rows from detail_transaksi joined with barang:
 *                     [['nama_barang', 'jumlah', 'harga_satuan', 'subtotal', 'is_preorder', 'estimasi_po']]
 */
$transaksi = $transaksi ?? [];
$details = $details ?? [];
$nomorNota = (string)($transaksi['nomor_nota'] ?? 'INV-0000');
$pageTitle = 'Nota ' . $nomorNota . ' - NiagaSec';
$activeMenu = 'riwayat';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$sp = (string)($transaksi['status_pembayaran'] ?? 'Menunggu Pembayaran');
$spBadge = 'badge-neutral';
if (stripos($sp, 'Lunas') !== false || stripos($sp, 'Terverifikasi') !== false) $spBadge = 'badge-success';
elseif (stripos($sp, 'Verifikasi') !== false) $spBadge = 'badge-info';
elseif (stripos($sp, 'Menunggu') !== false) $spBadge = 'badge-warning';
elseif (stripos($sp, 'Tolak') !== false) $spBadge = 'badge-danger';
?>

<div class="page-header no-print">
  <div>
    <h1 class="page-title">Detail Nota &amp; Invoice</h1>
    <p class="page-subtitle">[Rincian transaksi nomor <strong class="tabular"><?= e($nomorNota) ?></strong>.]</p>
  </div>
  <div class="actions-row">
    <a href="<?= e(route_url('riwayat')) ?>" class="btn btn-outline">&larr; Kembali ke Riwayat</a>
    <button type="button" class="btn btn-outline" data-print-trigger>Print Struk</button>
    <a href="<?= e(route_url('nota_pdf', ['id' => $transaksi['id'] ?? 0])) ?>" class="btn btn-primary">Cetak Invoice (.pdf)</a>
  </div>
</div>

<div class="invoice-box">
  <div class="invoice-top">
    <div>
      <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
        <span class="brand-badge">NS</span>
        <strong style="font-size:18px; color:var(--brand);">NIAGASEC Invoice</strong>
      </div>
      <div style="color:var(--text-subtle); font-size:13px;">
        Nomor Nota: <strong class="tabular" style="color:var(--text);"><?= e($nomorNota) ?></strong><br>
        Tanggal Transaksi: <span class="tabular"><?= e($transaksi['tanggal_beli'] ?? '-') ?></span><br>
        Jenis Transaksi: <strong><?= e($transaksi['jenis_transaksi'] ?? 'Penjualan') ?></strong>
      </div>
    </div>

    <div style="text-align:right;">
      <div style="margin-bottom:8px;">
        <span class="badge <?= e($spBadge) ?>" style="font-size:12.5px; padding:5px 12px;">
          Pembayaran: <?= e($sp) ?>
        </span>
      </div>
      <div>
        <span class="badge badge-primary">Pesanan: <?= e($transaksi['status_pesanan'] ?? '-') ?></span>
      </div>
    </div>
  </div>

  <div class="grid grid-2" style="margin-bottom:22px;">
    <div>
      <div class="kpi-label" style="margin-bottom:6px;">Informasi Pelanggan</div>
      <div style="font-weight:700;"><?= e($transaksi['nama_customer'] ?? ($transaksi['nama'] ?? '-')) ?></div>
      <div style="color:var(--text-muted); font-size:13px;">
        <?= e($transaksi['email'] ?? '-') ?><br>
        <span class="tabular"><?= e($transaksi['no_telp'] ?? '-') ?></span>
      </div>
    </div>
    <div>
      <div class="kpi-label" style="margin-bottom:6px;">Alamat Pengiriman</div>
      <div style="color:var(--text-muted); font-size:13.5px;">
        <?= e($transaksi['alamat_lengkap'] ?? '-') ?>
      </div>
    </div>
  </div>

  <div class="table-wrap" style="margin-bottom:20px;">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Nama Barang</th>
          <th>Harga Satuan</th>
          <th>Jumlah</th>
          <th style="text-align:right;">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($details)): ?>
          <tr>
            <td colspan="5" style="text-align:center; color:var(--text-subtle);">[Tidak ada detail item transaksi.]</td>
          </tr>
        <?php else: ?>
          <?php foreach ($details as $i => $d): ?>
            <tr>
              <td class="tabular"><?= e($i + 1) ?></td>
              <td>
                <strong><?= e($d['nama_barang'] ?? '-') ?></strong>
                <?php if (!empty($d['is_preorder'])): ?>
                  <span class="badge badge-warning" style="margin-left:6px;">PO <?= e((int)($d['estimasi_po'] ?? 0)) ?> hari</span>
                <?php endif; ?>
              </td>
              <td class="tabular"><?= e(format_rupiah($d['harga_satuan'] ?? 0)) ?></td>
              <td class="tabular"><?= e((int)($d['jumlah'] ?? 0)) ?></td>
              <td class="tabular" style="text-align:right; font-weight:700;"><?= e(format_rupiah($d['subtotal'] ?? 0)) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div style="display:flex; justify-content:flex-end;">
    <div style="width:100%; max-width:340px;">
      <div class="summary-list">
        <div class="summary-row">
          <span style="color:var(--text-subtle);">Metode Pembayaran</span>
          <strong>Saldo Akun</strong>
        </div>
        <div class="summary-row total">
          <span>Total Bayar</span>
          <span class="tabular" style="color:var(--brand);"><?= e(format_rupiah($transaksi['total_bayar'] ?? 0)) ?></span>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
