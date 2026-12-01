<?php
/**
 * Riwayat Transaksi (Customer) & Laporan Penjualan Cetak PDF (Admin / Pegawai)
 *
 * Expected optional variables:
 * - array $transaksiList List of transactions
 * - array $summary       ['total_transaksi' => int, 'total_item' => int, 'total_pendapatan' => int]
 * - array $filters       ['start_date' => '', 'end_date' => '', 'status' => '', 'metode' => '']
 */
$role = strtolower((string)($currentUser['role'] ?? 'customer'));
$isReportView = in_array($role, ['administrator', 'admin', 'pegawai', 'penjual'], true);

$pageTitle = ($isReportView ? 'Laporan Penjualan' : 'Riwayat Transaksi & Nota') . ' - NiagaSec';
$activeMenu = 'riwayat';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$transaksiList = $transaksiList ?? [];
$filters = $filters ?? [];
$startDate = (string)($filters['start_date'] ?? ($_GET['start_date'] ?? ''));
$endDate = (string)($filters['end_date'] ?? ($_GET['end_date'] ?? ''));
$statusFilter = (string)($filters['status'] ?? ($_GET['status'] ?? ''));
$metodeFilter = (string)($filters['metode'] ?? ($_GET['metode'] ?? ''));

$calcTotalTrx = count($transaksiList);
$calcTotalItem = 0;
$calcPendapatan = 0;
foreach ($transaksiList as $t) {
    $calcTotalItem += (int)($t['total_item'] ?? 0);
    $calcPendapatan += (int)($t['total_bayar'] ?? 0);
}

$summary = $summary ?? [];
$totalTransaksi = (int)($summary['total_transaksi'] ?? $calcTotalTrx);
$totalItemTerjual = (int)($summary['total_item'] ?? $calcTotalItem);
$totalPendapatan = (int)($summary['total_pendapatan'] ?? $calcPendapatan);

$pdfQuery = array_filter([
    'start_date' => $startDate,
    'end_date' => $endDate,
    'status' => $statusFilter,
    'metode' => $metodeFilter,
], static fn($v) => $v !== '');
?>

<div class="page-header">
  <div>
    <h1 class="page-title"><?= $isReportView ? 'Laporan Riwayat Penjualan' : 'Riwayat Transaksi Saya' ?></h1>
    <p class="page-subtitle">
      <?= $isReportView
        ? '[Filter laporan berdasarkan rentang tanggal, status transaksi, atau metode pembayaran serta cetak ke PDF.]'
        : '[Pantau status pesanan dan cetak struk/invoice transaksi Anda dalam format PDF.]' ?>
    </p>
  </div>
  <?php if ($isReportView): ?>
    <div class="actions-row no-print">
      <button type="button" class="btn btn-outline" data-print-trigger>Print Halaman</button>
      <a href="<?= e(route_url('laporan_pdf', $pdfQuery)) ?>" class="btn btn-primary">Cetak Laporan (.pdf)</a>
    </div>
  <?php endif; ?>
</div>

<form method="GET" action="<?= e(route_url('riwayat')) ?>" class="filter-bar">
  <div class="filter-item">
    <label class="form-label" for="rep-start">Dari Tanggal</label>
    <input type="date" id="rep-start" name="start_date" class="form-control" value="<?= e($startDate) ?>">
  </div>

  <div class="filter-item">
    <label class="form-label" for="rep-end">Sampai Tanggal</label>
    <input type="date" id="rep-end" name="end_date" class="form-control" value="<?= e($endDate) ?>">
  </div>

  <div class="filter-item">
    <label class="form-label" for="rep-status">Status Transaksi</label>
    <select id="rep-status" name="status" class="form-select">
      <option value="">Semua Status</option>
      <option value="Menunggu Pembayaran" <?= $statusFilter === 'Menunggu Pembayaran' ? 'selected' : '' ?>>Menunggu Pembayaran</option>
      <option value="Menunggu Verifikasi" <?= $statusFilter === 'Menunggu Verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
      <option value="Terverifikasi" <?= $statusFilter === 'Terverifikasi' ? 'selected' : '' ?>>Terverifikasi / Lunas</option>
      <option value="Ditolak" <?= $statusFilter === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
    </select>
  </div>

  <?php if ($isReportView): ?>
    <div class="filter-item">
      <label class="form-label" for="rep-metode">Metode / Jenis</label>
      <select id="rep-metode" name="metode" class="form-select">
        <option value="">Semua Metode</option>
        <option value="Saldo" <?= $metodeFilter === 'Saldo' ? 'selected' : '' ?>>Saldo Akun</option>
        <option value="Penjualan" <?= $metodeFilter === 'Penjualan' ? 'selected' : '' ?>>Penjualan Langsung</option>
        <option value="Pre-Order" <?= $metodeFilter === 'Pre-Order' ? 'selected' : '' ?>>Pre-Order (PO)</option>
        <option value="Pembelian" <?= $metodeFilter === 'Pembelian' ? 'selected' : '' ?>>Pembelian</option>
      </select>
    </div>
  <?php endif; ?>

  <div class="actions-row">
    <button type="submit" class="btn btn-primary">Terapkan Filter</button>
    <a href="<?= e(route_url('riwayat')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<?php if ($isReportView): ?>
  <div class="grid grid-3" style="margin-bottom:20px;">
    <div class="kpi-card">
      <div class="kpi-label">Total Transaksi</div>
      <div class="kpi-value tabular"><?= e($totalTransaksi) ?></div>
      <div class="kpi-meta">[Sesuai filter aktif]</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Total Item Terjual</div>
      <div class="kpi-value tabular"><?= e($totalItemTerjual) ?></div>
      <div class="kpi-meta">[Akumulasi kuantitas barang]</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Total Pendapatan Penjualan</div>
      <div class="kpi-value tabular" style="color:var(--success);"><?= e(format_rupiah($totalPendapatan)) ?></div>
      <div class="kpi-meta">[Akumulasi nilai transaksi]</div>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title"><?= $isReportView ? 'Rincian Transaksi Penjualan' : 'Daftar Transaksi' ?></h2>
    <span class="badge badge-neutral tabular"><?= count($transaksiList) ?> nota</span>
  </div>
  <div class="table-wrap">
    <?php if (empty($transaksiList)): ?>
      <div class="empty-state">
        <h3>Belum ada data transaksi</h3>
        <p>[Tidak ditemukan transaksi pada rentang filter yang dipilih.]</p>
      </div>
    <?php else: ?>
      <table class="table">
        <thead>
          <tr>
            <th>No. Nota</th>
            <th>Tanggal Beli</th>
            <?php if ($isReportView): ?>
              <th>Pelanggan</th>
            <?php endif; ?>
            <th>Jenis</th>
            <th>Status Pesanan</th>
            <th>Status Pembayaran</th>
            <th>Total Bayar</th>
            <th class="no-print" style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transaksiList as $trx): ?>
            <?php
              $sp = (string)($trx['status_pembayaran'] ?? '');
              $spBadge = 'badge-neutral';
              if (stripos($sp, 'Lunas') !== false || stripos($sp, 'Terverifikasi') !== false) $spBadge = 'badge-success';
              elseif (stripos($sp, 'Verifikasi') !== false) $spBadge = 'badge-info';
              elseif (stripos($sp, 'Menunggu') !== false) $spBadge = 'badge-warning';
              elseif (stripos($sp, 'Tolak') !== false) $spBadge = 'badge-danger';
            ?>
            <tr>
              <td class="tabular" style="font-weight:700;"><?= e($trx['nomor_nota'] ?? '-') ?></td>
              <td class="tabular"><?= e($trx['tanggal_beli'] ?? '-') ?></td>
              <?php if ($isReportView): ?>
                <td><?= e($trx['nama_customer'] ?? ($trx['nama'] ?? '-')) ?></td>
              <?php endif; ?>
              <td><span class="badge badge-neutral"><?= e($trx['jenis_transaksi'] ?? 'Penjualan') ?></span></td>
              <td><span class="badge badge-primary"><?= e($trx['status_pesanan'] ?? '-') ?></span></td>
              <td><span class="badge <?= e($spBadge) ?>"><?= e($sp ?: '-') ?></span></td>
              <td class="tabular" style="font-weight:700;"><?= e(format_rupiah($trx['total_bayar'] ?? 0)) ?></td>
              <td class="no-print" style="text-align:right; white-space:nowrap;">
                <a href="<?= e(route_url('detail_nota', ['id' => $trx['id'] ?? 0])) ?>" class="btn btn-outline btn-sm">Detail Nota</a>
                <a href="<?= e(route_url('nota_pdf', ['id' => $trx['id'] ?? 0])) ?>" class="btn btn-primary btn-sm">Cetak PDF</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
