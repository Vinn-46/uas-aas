<?php
/**
 * Role-based Dashboard View (Administrator / Pegawai / Customer) — DESIL10
 *
 * Expected optional variables:
 * - array $stats              KPI numbers per role
 * - array $recentTransactions Recent transactions list
 * - array $recentLogs         Recent audit logs (admin only)
 */
$pageTitle = 'Dashboard - DESIL10';
$activeMenu = 'dashboard';
require_once __DIR__ . '/layouts/header.php';
require_once __DIR__ . '/layouts/navbar.php';

$role = strtolower((string)($currentUser['role'] ?? 'customer'));
$isAdmin = ($role === 'administrator' || $role === 'admin');
$isPegawai = ($role === 'pegawai' || $role === 'penjual');
$stats = $stats ?? [];
$recentTransactions = $recentTransactions ?? [];
$recentLogs = $recentLogs ?? [];
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Halo, <?= e($currentUser['nama'] ?? 'Pengguna') ?></h1>
    <p class="page-subtitle">
      [Ringkasan aktivitas akun <strong><?= e(ucfirst($role)) ?></strong> di sistem DESIL10.]
    </p>
  </div>
  <div class="actions-row">
    <?php if ($isAdmin || $isPegawai): ?>
      <a href="<?= e(route_url('barang_form')) ?>" class="btn btn-primary">+ Tambah Barang</a>
      <a href="<?= e(route_url('pembayaran')) ?>" class="btn btn-outline">Verifikasi Pembayaran</a>
    <?php else: ?>
      <a href="<?= e(route_url('barang_list')) ?>" class="btn btn-primary">Jelajahi Katalog</a>
      <a href="<?= e(route_url('pembayaran')) ?>" class="btn btn-outline">Bayar Pesanan</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($isAdmin || $isPegawai): ?>
  <div class="grid grid-4" style="margin-bottom:20px;">
    <div class="kpi-card">
      <div class="kpi-label">Total Transaksi</div>
      <div class="kpi-value tabular"><?= e($stats['total_transaksi'] ?? 0) ?></div>
      <div class="kpi-meta">[Penjualan, Pembelian &amp; PO]</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Menunggu Verifikasi</div>
      <div class="kpi-value tabular" style="color:var(--warning);"><?= e($stats['menunggu_verifikasi'] ?? 0) ?></div>
      <div class="kpi-meta">[Pembayaran perlu ditinjau]</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Total Barang</div>
      <div class="kpi-value tabular"><?= e($stats['total_barang'] ?? 0) ?></div>
      <div class="kpi-meta">[Produk aktif terdaftar]</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Total Pendapatan</div>
      <div class="kpi-value tabular" style="color:var(--brand);"><?= e(format_rupiah($stats['total_pendapatan'] ?? 0)) ?></div>
      <div class="kpi-meta">[Transaksi terverifikasi]</div>
    </div>
  </div>
<?php else: ?>
  <div class="grid grid-3" style="margin-bottom:20px;">
    <div class="kpi-card">
      <div class="kpi-label">Saldo Akun</div>
      <div class="kpi-value tabular" style="color:var(--brand);"><?= e(format_rupiah($currentUser['saldo'] ?? 0)) ?></div>
      <div class="kpi-meta">[Digunakan untuk pembayaran transaksi]</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Menunggu Pembayaran</div>
      <div class="kpi-value tabular" style="color:var(--warning);"><?= e($stats['menunggu_pembayaran'] ?? 0) ?></div>
      <div class="kpi-meta">[Pesanan belum dibayar]</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-label">Total Pesanan Saya</div>
      <div class="kpi-value tabular"><?= e($stats['total_pesanan'] ?? 0) ?></div>
      <div class="kpi-meta">[Termasuk pesanan Pre-Order (PO)]</div>
    </div>
  </div>
<?php endif; ?>

<div class="grid <?= $isAdmin ? 'grid-2' : '' ?>">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Transaksi Terbaru</h2>
      <a href="<?= e(route_url('riwayat')) ?>" class="btn btn-cream btn-sm">Lihat Semua</a>
    </div>
    <div class="table-wrap">
      <?php if (empty($recentTransactions)): ?>
        <div class="empty-state">
          <h3>Belum ada transaksi</h3>
          <p>[Transaksi terbaru akan muncul di sini.]</p>
        </div>
      <?php else: ?>
        <table class="table">
          <thead>
            <tr>
              <th>No. Nota</th>
              <th>Tanggal</th>
              <th>Jenis</th>
              <th>Status Bayar</th>
              <th>Total</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentTransactions as $trx): ?>
              <tr>
                <td class="tabular" style="font-weight:700;"><?= e($trx['nomor_nota'] ?? '-') ?></td>
                <td class="tabular" style="font-size:12.5px;"><?= e($trx['tanggal_beli'] ?? '-') ?></td>
                <td><span class="badge badge-neutral"><?= e($trx['jenis_transaksi'] ?? 'Penjualan') ?></span></td>
                <td>
                  <?php
                    $sp = (string)($trx['status_pembayaran'] ?? '');
                    $badge = 'badge-neutral';
                    if (stripos($sp, 'Lunas') !== false || stripos($sp, 'Terverifikasi') !== false) $badge = 'badge-success';
                    elseif (stripos($sp, 'Verifikasi') !== false) $badge = 'badge-info';
                    elseif (stripos($sp, 'Menunggu') !== false) $badge = 'badge-warning';
                    elseif (stripos($sp, 'Tolak') !== false || stripos($sp, 'Gagal') !== false) $badge = 'badge-danger';
                  ?>
                  <span class="badge <?= e($badge) ?>"><?= e($sp ?: '-') ?></span>
                </td>
                <td class="tabular" style="font-weight:700; color:var(--brand);"><?= e(format_rupiah($trx['total_bayar'] ?? 0)) ?></td>
                <td style="text-align:right;">
                  <a href="<?= e(route_url('detail_nota', ['id' => $trx['id'] ?? 0])) ?>" class="btn btn-primary btn-sm">Lihat</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($isAdmin): ?>
    <div class="card">
      <div class="card-header">
        <h2 class="card-title">Audit Log Sensitif Terbaru</h2>
        <a href="<?= e(route_url('audit_log')) ?>" class="btn btn-cream btn-sm">Lihat Semua</a>
      </div>
      <div class="table-wrap">
        <?php if (empty($recentLogs)): ?>
          <div class="empty-state">
            <h3>Belum ada catatan log</h3>
            <p>[Aktivitas sensitif tercatat secara otomatis.]</p>
          </div>
        <?php else: ?>
          <table class="table">
            <thead>
              <tr>
                <th>Waktu</th>
                <th>Pengguna</th>
                <th>Aksi</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentLogs as $log): ?>
                <tr>
                  <td class="tabular" style="white-space:nowrap; font-size:12px;"><?= e($log['waktu'] ?? '-') ?></td>
                  <td><?= e($log['username'] ?? ('ID #' . ($log['pengguna_id'] ?? '-'))) ?></td>
                  <td><span class="badge badge-primary"><?= e($log['aksi'] ?? '-') ?></span></td>
                  <td><?= e($log['keterangan'] ?? '-') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/layouts/footer.php'; ?>
