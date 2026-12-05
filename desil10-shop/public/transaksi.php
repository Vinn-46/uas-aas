<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once '../includes/header.php';
require_login();
$user_id = $_SESSION['user_id'];
// INTENTIONAL VULNERABILITY: IDOR. User can change user_id in URL.
$sql = "SELECT t.*, u.nama, a.* FROM transaksi t 
        INNER JOIN pengguna u ON u.id=t.pengguna_id 
        INNER JOIN alamat a ON a.id = t.alamat_id
        WHERE t.pengguna_id=$user_id 
        ORDER BY t.id DESC";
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
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['nomor_nota']; ?></td>
                <td><?php echo $row['tanggal_beli']; ?></td>
                <td><?php echo $row['total_bayar']; ?></td>
                <td><?php echo $row['alamat_lengkap']; ?></td>
                <td><?php echo $row['status_pesanan']; ?></td>
                <td><?php echo $row['status_pembayaran']; ?></td>
                <td><?php echo $row['jenis_transaksi']; ?></td>
                <td><a href="detail_transaksi.php">Detail</a></td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>
<?php require_once '../includes/footer.php'; ?>