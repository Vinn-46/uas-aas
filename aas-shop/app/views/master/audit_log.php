<?php
/**
 * Audit Log Sensitif (Administrator Only)
 * Mencatat: login gagal, reset password, perubahan role, penghapusan data master, verifikasi pembayaran, cetak laporan PDF.
 *
 * Expected optional variables:
 * - array $logs    Rows from audit_logs joined with pengguna (waktu, username, pengguna_id, aksi, target_table, keterangan, ip_address)
 * - array $filters ['q' => '', 'aksi' => '', 'start_date' => '', 'end_date' => '']
 */
$pageTitle = 'Audit Log Aktivitas - NiagaSec';
$activeMenu = 'audit';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$logs = $logs ?? [];
$filters = $filters ?? [];
$q = (string)($filters['q'] ?? ($_GET['q'] ?? ''));
$aksiFilter = (string)($filters['aksi'] ?? ($_GET['aksi'] ?? ''));
$startDate = (string)($filters['start_date'] ?? ($_GET['start_date'] ?? ''));
$endDate = (string)($filters['end_date'] ?? ($_GET['end_date'] ?? ''));

$aksiOptions = [
    'LOGIN_FAILED' => 'Percobaan Login Gagal',
    'RESET_PASSWORD' => 'Reset Password',
    'CHANGE_ROLE' => 'Perubahan Role User',
    'DELETE_MASTER' => 'Penghapusan Data Master',
    'VERIFY_PAYMENT' => 'Verifikasi Pembayaran',
    'EXPORT_PDF' => 'Cetak Laporan / Nota PDF',
];
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Audit Log Aktivitas Sensitif</h1>
    <p class="page-subtitle">[Pemantauan otomatis peristiwa keamanan beserta waktu kejadian dan alamat IP pengguna.]</p>
  </div>
</div>

<form method="GET" action="<?= e(route_url('audit_log')) ?>" class="filter-bar">
  <div class="filter-item" style="flex: 2 1 220px;">
    <label class="form-label" for="log-q">Cari Keterangan / User / IP</label>
    <input
      type="text"
      id="log-q"
      name="q"
      class="form-control"
      value="<?= e($q) ?>"
      placeholder="Username, IP address, atau keterangan..."
    >
  </div>

  <div class="filter-item">
    <label class="form-label" for="log-aksi">Jenis Aktivitas</label>
    <select id="log-aksi" name="aksi" class="form-select">
      <option value="">Semua Aktivitas</option>
      <?php foreach ($aksiOptions as $code => $label): ?>
        <option value="<?= e($code) ?>" <?= $aksiFilter === $code ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="filter-item">
    <label class="form-label" for="log-start">Dari Tanggal</label>
    <input type="date" id="log-start" name="start_date" class="form-control" value="<?= e($startDate) ?>">
  </div>

  <div class="filter-item">
    <label class="form-label" for="log-end">Sampai Tanggal</label>
    <input type="date" id="log-end" name="end_date" class="form-control" value="<?= e($endDate) ?>">
  </div>

  <div class="actions-row">
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="<?= e(route_url('audit_log')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Riwayat Log Keamanan</h2>
    <span class="badge badge-neutral tabular"><?= count($logs) ?> entri</span>
  </div>
  <div class="table-wrap">
    <?php if (empty($logs)): ?>
      <div class="empty-state">
        <h3>Belum ada log tercatat</h3>
        <p>[Semua aktivitas sensitif akan muncul secara otomatis di sini.]</p>
      </div>
    <?php else: ?>
      <table class="table">
        <thead>
          <tr>
            <th>Waktu Kejadian</th>
            <th>Pengguna</th>
            <th>Aksi</th>
            <th>Tabel Target</th>
            <th>IP Address</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $log): ?>
            <?php
              $aksi = strtoupper((string)($log['aksi'] ?? ''));
              $aksiBadge = 'badge-neutral';
              if (strpos($aksi, 'FAIL') !== false || strpos($aksi, 'DELETE') !== false) $aksiBadge = 'badge-danger';
              elseif (strpos($aksi, 'ROLE') !== false || strpos($aksi, 'RESET') !== false) $aksiBadge = 'badge-warning';
              elseif (strpos($aksi, 'VERIFY') !== false) $aksiBadge = 'badge-success';
              elseif (strpos($aksi, 'PDF') !== false) $aksiBadge = 'badge-info';
            ?>
            <tr>
              <td class="tabular" style="white-space:nowrap; font-size:12.5px;"><?= e($log['waktu'] ?? '-') ?></td>
              <td>
                <strong><?= e($log['username'] ?? 'Guest / System') ?></strong>
                <?php if (!empty($log['pengguna_id'])): ?>
                  <span style="font-size:11.5px; color:var(--text-subtle);">(ID #<?= e($log['pengguna_id']) ?>)</span>
                <?php endif; ?>
              </td>
              <td><span class="badge <?= e($aksiBadge) ?>"><?= e($log['aksi'] ?? '-') ?></span></td>
              <td><code><?= e($log['target_table'] ?? '-') ?></code></td>
              <td class="tabular"><code><?= e($log['ip_address'] ?? '-') ?></code></td>
              <td><?= e($log['keterangan'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
