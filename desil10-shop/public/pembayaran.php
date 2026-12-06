<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

if (empty($_SESSION['id_transaksi_bayar'])) {
    header("Location: transaksi.php");
    exit;
}

$idUser = $_SESSION['user_id'];
$idTransaksi = $_SESSION['id_transaksi_bayar'] ?? 0;
$message = '';

if ($idTransaksi === 0) {
    header("Location: transaksi.php");
    exit;
}

$sqlTransaksi = "SELECT t.*, a.alamat_lengkap, p.saldo
                 FROM transaksi t
                 INNER JOIN alamat a ON a.id = t.alamat_id
                 INNER JOIN pengguna p ON p.id = t.pengguna_id
                 WHERE t.id = ? AND t.pengguna_id = ?";
$stmtTransaksi = $conn->prepare($sqlTransaksi);
$stmtTransaksi->bind_param("ii", $idTransaksi, $idUser);
$stmtTransaksi->execute();
$dataTransaksi = $stmtTransaksi->get_result()->fetch_assoc();
$stmtTransaksi->close();

if (!$dataTransaksi) {
    unset($_SESSION['id_transaksi_bayar']);
    header("Location: transaksi.php");
    exit;
}
$sqlDetail = "SELECT dt.jumlah, dt.harga_satuan, dt.subtotal, b.nama_barang 
              FROM detail_transaksi dt
              INNER JOIN barang b ON b.id = dt.barang_id
              WHERE dt.transaksi_id = ?";
$stmtDetail = $conn->prepare($sqlDetail);
$stmtDetail->bind_param("i", $idTransaksi);
$stmtDetail->execute();
$resDetail = $stmtDetail->get_result();

$pesan = "";
if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $saldoSekarang = (int) $dataTransaksi['saldo'];
    $totalBayar    = (int) $dataTransaksi['total_bayar'];

    if ($dataTransaksi['saldo'] < $dataTransaksi['total_bayar']) {
        $pesan = "Saldo Tidak Mencukupi";
    } else {
        $conn->begin_transaction();

        $sqlSaldo = "UPDATE pengguna SET saldo = saldo - ? WHERE id = ? AND saldo >= ?";
        $stmtSaldo = $conn->prepare($sqlSaldo);
        $stmtSaldo->bind_param("iii", $totalBayar, $idUser, $totalBayar);
        $stmtSaldo->execute();
        $stmtSaldo->close();

        $sql = "UPDATE transaksi SET status_pembayaran = 'Menunggu Verifikasi' WHERE id = ? AND pengguna_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $idTransaksi, $idUser);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $pesan = "Pembayaran Berhasil! Mohon menunggu proses verifikasi.";
                header("Location: transaksi.php");
            }
        }
        $stmt->close();
        $conn->commit();

        unset($_SESSION['id_transaksi_bayar']);
        header("Location: transaksi.php");
        exit;
    }
}

require_once '../includes/header.php';
?>

<div class="card">
    <h2>Pembayaran Pesanan (<?= htmlspecialchars($dataTransaksi['nomor_nota']) ?>)</h2>
    <p><strong>Alamat Pengiriman:</strong> <?= htmlspecialchars($dataTransaksi['alamat_lengkap']) ?></p>

    <table class="table" style="margin: 16px 0;">
        <thead>
            <tr>
                <th>Nama Barang</th>
                <th>Harga Satuan</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($item = $resDetail->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($item['nama_barang']) ?></td>
                    <td>Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></td>
                    <td><?= (int)$item['jumlah'] ?></td>
                    <td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php $stmtDetail->close(); ?>

    <h3>Total Tagihan: Rp <?= number_format($dataTransaksi['total_bayar'], 0, ',', '.') ?></h3>
    <p>Saldo Kamu: <strong>Rp <?= number_format($dataTransaksi['saldo'], 0, ',', '.') ?></strong></p>
    <p style="color:red;"><?php echo $pesan; ?></p>
    <form method="POST" style="margin-top: 16px;">
        <button type="submit" class="btn">Bayar Sekarang</button>
    </form>
</div>


<?php require_once '../includes/footer.php'; ?>