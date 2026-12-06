<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_pegawai();

$uid = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role != "pegawai") {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = '';
    $id = 0;
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
    }
    if (isset($_POST['id'])) {
        $id = (int)$_POST['id'];
    }

    $sql = '';
    $log_aksi = '';
    $log_ket = '';

    if ($action == 'approve') {
        $sql = "UPDATE transaksi SET status_pembayaran='Lunas', status_pesanan='diproses'
                WHERE id=? AND status_pembayaran='Menunggu Verifikasi' AND status_pesanan='menunggu_bayar'";
        $log_aksi = 'VERIFIKASI_BAYAR';
        $log_ket = "IP Add " . $_SERVER['REMOTE_ADDR'] . " Staff #$uid approved payment of order #$id";
    } elseif ($action == 'reject') {
        $sql = "UPDATE transaksi SET status_pembayaran='Ditolak', status_pesanan='batal'
                WHERE id=? AND status_pembayaran='Menunggu Verifikasi' AND status_pesanan='menunggu_bayar'";
        $log_aksi = 'TOLAK_BAYAR';
        $log_ket = "IP Add " . $_SERVER['REMOTE_ADDR'] . " Staff #$uid rejected payment of order #$id";
    } elseif ($action == 'ship') {
        $sql = "UPDATE transaksi SET status_pesanan='dikirim'
                WHERE id=? AND status_pesanan='diproses'";
        $log_aksi = 'KIRIM_PESANAN';
        $log_ket = "IP Add " . $_SERVER['REMOTE_ADDR'] . " Staff #$uid shipped order #$id";
    } elseif ($action == 'finish') {
        $sql = "UPDATE transaksi SET status_pesanan='selesai'
                WHERE id=? AND status_pesanan='dikirim'";
        $log_aksi = 'SELESAI_PESANAN';
        $log_ket = "IP Add " . $_SERVER['REMOTE_ADDR'] . " Staff #$uid finished order #$id";
    }

    $boleh_akses = false;
    if (!$boleh_akses && $id > 0) {
        $stmt_cek = $conn->prepare("SELECT 1 FROM detail_transaksi dt 
                                    JOIN barang b ON b.id = dt.barang_id 
                                    JOIN toko tk ON tk.id = b.toko_id 
                                    WHERE dt.transaksi_id = ? AND tk.pemilik_toko_id = ? LIMIT 1");
        $stmt_cek->bind_param("ii", $id, $uid);
        $stmt_cek->execute();
        $boleh_akses = ($stmt_cek->get_result()->num_rows > 0);
        $stmt_cek->close();
    }

    if ($sql == '' || $id <= 0 || !$boleh_akses) {
        $_SESSION['pesan_type'] = 'err';
        $_SESSION['pesan_text'] = 'Invalid request.';
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();

        if ($stmt->affected_rows == 1) {

            $log_tabel = 'transaksi';
            write_log($log_aksi, $log_tabel, $log_ket);

            $_SESSION['pesan_type'] = 'ok';
            $_SESSION['pesan_text'] = 'Order updated.';
        } else {
            $_SESSION['pesan_type'] = 'err';
            $_SESSION['pesan_text'] = 'Order could not be updated (wrong status?).';
        }
    }

    header('Location: pesanan_pegawai.php');
    exit;
}

$sql = "SELECT DISTINCT t.id, t.nomor_nota, t.tanggal_beli, t.total_bayar, t.status_pesanan, t.status_pembayaran, p.nama
        FROM transaksi t
        JOIN pengguna p ON p.id = t.pengguna_id
        JOIN detail_transaksi dt ON dt.transaksi_id = t.id
        JOIN barang b ON b.id = dt.barang_id
        JOIN toko tk ON tk.id = b.toko_id
        WHERE tk.pemilik_toko_id = ?
        ORDER BY t.id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $uid);
$stmt->execute();
$result = $stmt->get_result();

$rows = array();
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

require_once __DIR__ . '/../../includes/header_pegawai.php';
?>

<main class="container">

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <h2>Customer Orders</h2>
            <button type="button" onclick="window.print()" class="btn no-print">
                Cetak / Simpan PDF
            </button>
        </div>
        <div class="print-only" style="display: none; margin-bottom: 16px;">
            <h3>Laporan Daftar Pesanan Toko</h3>
            <p>Tanggal Cetak: <?= date('d M Y H:i'); ?></p>
            <hr>
        </div>

        <?php
        if (isset($_SESSION['pesan_text'])) {
            if ($_SESSION['pesan_type'] == 'ok') {
                $color = 'green';
            } else {
                $color = 'red';
            }
            echo '<p style="color:' . $color . '">' . $_SESSION['pesan_text'] . '</p>';
            unset($_SESSION['pesan_type']);
            unset($_SESSION['pesan_text']);
        }
        ?>

        <table class="table">
            <tr>
                <th>Invoice</th>
                <th>Date</th>
                <th>Buyer</th>
                <th>Total</th>
                <th>Order Status</th>
                <th>Payment</th>
                <th>Action</th>
            </tr>

            <?php foreach ($rows as $r): ?>
                <?php
                if ($r['status_pesanan'] == 'menunggu_bayar') {
                    $status_text = "Waiting for payment";
                } elseif ($r['status_pesanan'] == 'diproses') {
                    $status_text = "Processing";
                } elseif ($r['status_pesanan'] == 'dikirim') {
                    $status_text = "Shipped";
                } elseif ($r['status_pesanan'] == 'selesai') {
                    $status_text = "Completed";
                } else {
                    $status_text = "Cancelled";
                }

                $date = date('d M Y H:i', strtotime($r['tanggal_beli']));
                ?>
                <tr>
                    <td>
                        <a href="../detail_transaksi.php?id=<?php echo (int)$r['id']; ?>">
                            <?php echo $r['nomor_nota']; ?>
                        </a>
                    </td>
                    <td><?php echo htmlspecialchars($date); ?></td>
                    <td><?php echo htmlspecialchars($r['nama']); ?></td>
                    <td>Rp <?php echo number_format($r['total_bayar'], 0, ',', '.'); ?></td>
                    <td><?php echo htmlspecialchars($status_text); ?></td>
                    <td><?php echo htmlspecialchars($r['status_pembayaran']); ?></td>
                    <td>
                        <?php if ($r['status_pembayaran'] == 'Menunggu Verifikasi' && $r['status_pesanan'] == 'menunggu_bayar'): ?>

                            <form method="post" style="display:inline">
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                <button type="submit">Approve</button>
                            </form>

                            <form method="post" style="display:inline" onsubmit="return confirm('Reject this payment?')">
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                <button type="submit">Reject</button>
                            </form>

                        <?php elseif ($r['status_pesanan'] == 'diproses'): ?>

                            <form method="post" style="display:inline">
                                <input type="hidden" name="action" value="ship">
                                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                <button type="submit">Mark as shipped</button>
                            </form>

                        <?php elseif ($r['status_pesanan'] == 'dikirim'): ?>

                            <form method="post" style="display:inline">
                                <input type="hidden" name="action" value="finish">
                                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                <button type="submit">Mark as finished</button>
                            </form>

                        <?php else: ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($rows) == 0): ?>
                <tr>
                    <td colspan="7">No orders yet.</td>
                </tr>
            <?php endif; ?>
        </table>
    </div>

    <p><a href="../index.php">Back</a></p>

</main>

<style>
@media print {
    header, nav, footer, .no-print, a[href*="index.php"] {
        display: none !important;
    }
    .print-only {
        display: block !important;
    }
    body, .container, .card {
        box-shadow: none !important;
        border: none !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    table.table {
        width: 100%;
        border-collapse: collapse;
    }
    table.table th, table.table td {
        border: 1px solid #333 !important;
        padding: 8px !important;
        color: #000 !important;
    }
    table.table a {
        text-decoration: none;
        color: #000 !important;
    }
}
</style>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>