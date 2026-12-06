<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once '../includes/header.php';
require_login();

if ($_SESSION['role'] === "administrator") {
    header('Location: admin/dashboard.php');
    exit;
} else if ($_SESSION['role'] === "pegawai") {
    header('Location: pegawai/dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT t.*, u.nama, a.*, t.id AS id_transaksi
        FROM transaksi t 
        INNER JOIN pengguna u ON u.id=t.pengguna_id 
        INNER JOIN alamat a ON a.id = t.alamat_id
        WHERE t.pengguna_id=$user_id 
        ORDER BY t.id ASC";
$result = $conn->query($sql);
?>
<div class="card">
    <h2>List Transaksi</h2>
    <p></p>
    <table class="table">
        <tr>
            <th>ID</th>
            <th>No Nota</th>
            <th>Tgl Beli</th>
            <th>Total Bayar</th>
            <th>Alamat</th>
            <th>Status Pesanan</th>
            <th>Status Pembayaran</th>
            <th>Jenis Transaksi</th>
            <th>Detail</th>
            <th>Aksi</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['id_transaksi']; ?></td>
                <td><?php echo htmlspecialchars($row['nomor_nota']); ?></td>
                <td><?php echo htmlspecialchars($row['tanggal_beli']); ?></td>
                <td><?php echo htmlspecialchars("Rp ".number_format($row['total_bayar'], 0, ',', '.')); ?></td>
                <td><?php echo htmlspecialchars($row['alamat_lengkap']); ?></td>
                <td><?php echo htmlspecialchars($row['status_pesanan']); ?></td>
                <td><?php echo htmlspecialchars($row['status_pembayaran']); ?></td>
                <td><?php echo htmlspecialchars($row['jenis_transaksi']); ?></td>
                <td><a href="detail_transaksi.php?id= <?php echo $row['id_transaksi']; ?>">Detail</a></td>
                <td>
                    <?php if ($row['status_pembayaran'] === 'Menunggu Pembayaran'):
                        $_SESSION['id_transaksi_bayar'] = (int)$row['id_transaksi']; ?>
                        <a href="pembayaran.php" class="btn">Bayar</a>
                    <?php else: ?>
                        <span>-</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>
<?php require_once '../includes/footer.php'; ?>