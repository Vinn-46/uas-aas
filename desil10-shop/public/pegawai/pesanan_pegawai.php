<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$uid = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role != "administrator" && $role != "pegawai") {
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
        $log_ket = "Staff #$uid approved payment of order #$id";

    } elseif ($action == 'reject') {
        $sql = "UPDATE transaksi SET status_pembayaran='Ditolak', status_pesanan='batal'
                WHERE id=? AND status_pembayaran='Menunggu Verifikasi' AND status_pesanan='menunggu_bayar'";
        $log_aksi = 'TOLAK_BAYAR';
        $log_ket = "Staff #$uid rejected payment of order #$id";

    } elseif ($action == 'ship') {
        $sql = "UPDATE transaksi SET status_pesanan='dikirim'
                WHERE id=? AND status_pesanan='diproses'";
        $log_aksi = 'KIRIM_PESANAN';
        $log_ket = "Staff #$uid shipped order #$id";

    } elseif ($action == 'finish') {
        $sql = "UPDATE transaksi SET status_pesanan='selesai'
                WHERE id=? AND status_pesanan='dikirim'";
        $log_aksi = 'SELESAI_PESANAN';
        $log_ket = "Staff #$uid finished order #$id";
    }

    if ($sql == '' || $id <= 0) {
        $_SESSION['pesan_type'] = 'err';
        $_SESSION['pesan_text'] = 'Invalid request.';
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();

        if ($stmt->affected_rows == 1) {

            $log_tabel = 'transaksi';
            $sql_log = "INSERT INTO audit_logs (pengguna_id, aksi, target_table, keterangan, waktu) VALUES (?, ?, ?, ?, NOW())";
            $stmt_log = $conn->prepare($sql_log);
            $stmt_log->bind_param("isss", $uid, $log_aksi, $log_tabel, $log_ket);
            $stmt_log->execute();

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

$sql = "SELECT t.id, t.nomor_nota, t.tanggal_beli, t.total_bayar, t.status_pesanan, t.status_pembayaran, p.nama
        FROM transaksi t
        JOIN pengguna p ON p.id = t.pengguna_id
        ORDER BY t.id DESC";
$result = $conn->query($sql);

$rows = array();
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Customer Orders</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <header class="topbar">
        <div class="brand"><a href="../index.php">DESIL10 SHOP</a></div>
        <nav>
            <a href="../index.php">Home</a>
            <a href="../barang.php">Catalog</a>
            <a href="../profil.php">Profile</a>
            <a href="../pesanan.php">Orders</a>
            <a href="pesanan_pegawai.php">Staff Orders</a>
            <a href="../transaksi.php">Transaction</a>
            <?php if ($role == "administrator"): ?>
                <a href="../admin/dashboard.php">Admin</a>
            <?php endif; ?>
            <a href="../logout.php">Logout</a>
        </nav>
    </header>
    <main class="container">

<div class="card">
    <h2>Customer Orders</h2>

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
                <td><?php echo $date; ?></td>
                <td><?php echo $r['nama']; ?></td>
                <td>Rp <?php echo number_format($r['total_bayar'], 0, ',', '.'); ?></td>
                <td><?php echo $status_text; ?></td>
                <td><?php echo $r['status_pembayaran']; ?></td>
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>