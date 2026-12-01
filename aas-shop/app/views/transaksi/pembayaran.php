<?php
/**
 * Halaman Pembayaran (Customer) & Verifikasi Pembayaran (Pegawai / Admin)
 *
 * Expected optional variables:
 * - array  $pendingOrders   Customer: pesanan berstatus "Menunggu Pembayaran"
 *                           Pegawai/Admin: pesanan berstatus "Menunggu Verifikasi"
 * - string $payAction       POST URL for customer paying with saldo
 * - string $verifyAction    POST URL for pegawai/admin verifying or rejecting payment
 */
$pageTitle = 'Pembayaran & Verifikasi - NiagaSec';
$activeMenu = 'pembayaran';
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/navbar.php';

$role = strtolower((string)($currentUser['role'] ?? 'customer'));
$canVerify = in_array($role, ['administrator', 'admin', 'pegawai', 'penjual'], true);
$pendingOrders = $pendingOrders ?? [];
$userSaldo = (int)($currentUser['saldo'] ?? 0);
$payAction = $payAction ?? route_url('pembayaran');
$verifyAction = $verifyAction ?? route_url('pembayaran');
?>

<div class="page-header">
  <div>
    <h1 class="page-title"><?= $canVerify ? 'Verifikasi Pembayaran Pesanan' : 'Pembayaran Pesanan' ?></h1>
    <p class="page-subtitle">
      <?= $canVerify
        ? '[Periksa transaksi berstatus Menunggu Verifikasi dan lakukan persetujuan atau penolakan.]'
        : '[Pilih pesanan berstatus Menunggu Pembayaran dan bayar menggunakan saldo akun Anda.]' ?>
    </p>
  </div>
  <a href="<?= e(route_url('riwayat')) ?>" class="btn btn-outline">Lihat Riwayat Transaksi</a>
</div>

<?php if (!$canVerify): ?>
  <!-- Info Saldo Customer -->
  <div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
      <div>
        <div class="kpi-label">Saldo Akun Tersedia</div>
        <div class="kpi-value tabular" style="color:<?= $userSaldo > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
          <?= e(format_rupiah($userSaldo)) ?>
        </div>
      </div>
      <?php if ($userSaldo <= 0): ?>
        <div class="alert alert-danger" style="margin:0; flex:1; min-width:260px;">
          <div>[<strong>Saldo Anda habis (Rp 0).</strong> Anda tidak dapat melakukan pembayaran sebelum saldo terisi.]</div>
        </div>
      <?php else: ?>
        <div style="font-size:13px; color:var(--text-subtle);">
          [Setelah dibayar, status pembayaran berubah menjadi <span class="badge badge-info">Menunggu Verifikasi</span>.]
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">
      <?= $canVerify ? 'Antrean Verifikasi Pembayaran' : 'Pesanan Menunggu Pembayaran' ?>
    </h2>
    <span class="badge badge-neutral tabular"><?= count($pendingOrders) ?> transaksi</span>
  </div>
  <div class="table-wrap">
    <?php if (empty($pendingOrders)): ?>
      <div class="empty-state">
        <h3><?= $canVerify ? 'Tidak ada pembayaran menunggu verifikasi' : 'Tidak ada tagihan menunggu pembayaran' ?></h3>
        <p><?= $canVerify ? '[Semua pembayaran telah diproses.]' : '[Pesanan baru yang belum dibayar akan muncul di sini.]' ?></p>
      </div>
    <?php else: ?>
      <table class="table">
        <thead>
          <tr>
            <th>No. Nota</th>
            <th>Tanggal</th>
            <?php if ($canVerify): ?>
              <th>Customer</th>
            <?php endif; ?>
            <th>Jenis</th>
            <th>Status Pembayaran</th>
            <th>Total Bayar</th>
            <th style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pendingOrders as $order): ?>
            <?php
              $total = (int)($order['total_bayar'] ?? 0);
              $canPay = ($userSaldo > 0 && $userSaldo >= $total);
            ?>
            <tr>
              <td class="tabular">
                <a href="<?= e(route_url('detail_nota', ['id' => $order['id'] ?? 0])) ?>" style="font-weight:700;">
                  <?= e($order['nomor_nota'] ?? '-') ?>
                </a>
              </td>
              <td class="tabular"><?= e($order['tanggal_beli'] ?? '-') ?></td>
              <?php if ($canVerify): ?>
                <td>
                  <strong><?= e($order['nama_customer'] ?? ($order['nama'] ?? '-')) ?></strong>
                  <?php if (!empty($order['username'])): ?>
                    <div style="font-size:12px; color:var(--text-subtle);">@<?= e($order['username']) ?></div>
                  <?php endif; ?>
                </td>
              <?php endif; ?>
              <td><span class="badge badge-neutral"><?= e($order['jenis_transaksi'] ?? 'Penjualan') ?></span></td>
              <td>
                <span class="badge <?= $canVerify ? 'badge-info' : 'badge-warning' ?>">
                  <?= e($order['status_pembayaran'] ?? ($canVerify ? 'Menunggu Verifikasi' : 'Menunggu Pembayaran')) ?>
                </span>
              </td>
              <td class="tabular" style="font-weight:800; color:var(--brand);"><?= e(format_rupiah($total)) ?></td>
              <td style="text-align:right; white-space:nowrap;">
                <a href="<?= e(route_url('detail_nota', ['id' => $order['id'] ?? 0])) ?>" class="btn btn-outline btn-sm">Detail</a>

                <?php if ($canVerify): ?>
                  <form
                    method="POST"
                    action="<?= e($verifyAction) ?>"
                    style="display:inline-block; margin:0;"
                    data-confirm="Setujui dan verifikasi pembayaran nota <?= e($order['nomor_nota'] ?? '') ?>?"
                  >
                    <?= csrf_field() ?>
                    <input type="hidden" name="transaksi_id" value="<?= e($order['id'] ?? 0) ?>">
                    <input type="hidden" name="decision" value="approve">
                    <button type="submit" class="btn btn-success btn-sm">Verifikasi</button>
                  </form>

                  <form
                    method="POST"
                    action="<?= e($verifyAction) ?>"
                    style="display:inline-block; margin:0;"
                    data-confirm="Tolak pembayaran nota <?= e($order['nomor_nota'] ?? '') ?>?"
                  >
                    <?= csrf_field() ?>
                    <input type="hidden" name="transaksi_id" value="<?= e($order['id'] ?? 0) ?>">
                    <input type="hidden" name="decision" value="reject">
                    <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                  </form>
                <?php else: ?>
                  <form
                    method="POST"
                    action="<?= e($payAction) ?>"
                    style="display:inline-block; margin:0;"
                    data-confirm="Bayar nota <?= e($order['nomor_nota'] ?? '') ?> sebesar <?= e(format_rupiah($total)) ?> menggunakan saldo?"
                  >
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="pay_with_saldo">
                    <input type="hidden" name="transaksi_id" value="<?= e($order['id'] ?? 0) ?>">
                    <button
                      type="submit"
                      class="btn btn-primary btn-sm"
                      <?= !$canPay ? 'disabled title="Saldo tidak mencukupi"' : '' ?>
                    >
                      <?= $canPay ? 'Bayar dengan Saldo' : 'Saldo Kurang' ?>
                    </button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
