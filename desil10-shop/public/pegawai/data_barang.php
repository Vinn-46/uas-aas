<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_pegawai();

$uid = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role != "pegawai") {
    header('Location: ../index.php');
    exit;
}

$sqlBarang = "SELECT b.*, t.nama_toko 
              FROM barang b
              INNER JOIN toko t ON t.id = b.toko_id
              WHERE t.pemilik_toko_id = ?
              ORDER BY b.id DESC";

$stmtBarang = $conn->prepare($sqlBarang);
$stmtBarang->bind_param("i", $uid);
$stmtBarang->execute();
$resultBarang = $stmtBarang->get_result();

$daftarBarang = [];
while ($row = $resultBarang->fetch_assoc()) {
    $daftarBarang[] = $row;
}
$stmtBarang->close();

require_once __DIR__ . '/../../includes/header_pegawai.php';
?>
<main class="container">
    <div class="card">
        <h2>Data Barang</h2>
        <table class="table">
            <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>Deskripsi</th>
                <th>Harga Jual</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
            <?php if (count($daftarBarang) > 0) : ?>
                <?php $no = 1; ?>
                <?php foreach ($daftarBarang as $b) : ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($b['nama_barang']); ?></td>
                        <td><?php echo htmlspecialchars($b['deskripsi']) ?></td>
                        <td>Rp <?php echo number_format($b['harga_jual'], 0, ',', '.'); ?></td>
                        <td><?php echo (int) $b['stok']; ?></td>
                        <td>
                            <a href="edit_barang.php?id=<?= (int) $b['id']; ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="5">Belum ada barang di toko Anda.</td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php' ?>