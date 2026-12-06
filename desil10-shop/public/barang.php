<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';

?>
<div class="card">
    <h2>Katalog Barang</h2>
    <p>Barang Jualan Semua Toko</p>
</div>
<div class="grid">
    <?php
    $result = $conn->query('SELECT b.*,t.nama_toko FROM barang as b INNER JOIN toko as t ON b.toko_id=t.id ORDER BY id');
    while ($row = $result->fetch_assoc()):
    ?>
        <div class="card product">
            <h3><?php echo htmlspecialchars($row['nama_toko']); ?></h3>
            <img src="uploads/barang/<?php echo htmlspecialchars($row['gambar_barang']); ?>" alt="barang">
            <h3><?php echo htmlspecialchars($row['nama_barang']); ?></h3>
            <p><?php echo htmlspecialchars($row['deskripsi']); ?></p>
            <p><strong>Rp <?php echo number_format($row['harga_jual'], 0, ',', '.'); ?></strong></p>
            <?php
            if ($row['is_preorder'] == 1) {
                echo "<p><b>Keterangan:</b>&nbspPemesanan Pre Order</p>";
            } else{
                 echo "<p><b>Keterangan:</b>&nbspBisa Beli Sekarang</p>";
            }
            ?>
            <a class="btn" href="detail_barang.php?id=<?php echo $row['id']; ?>">Lihat Detil</a>
        </div>
    <?php endwhile; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>