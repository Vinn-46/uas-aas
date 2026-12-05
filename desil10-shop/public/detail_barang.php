<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';

if (!empty($_GET['id'])) {
    $id = $_GET['id'];
} else {
    header("Location: barang.php");
    exit;
}

// INTENTIONAL VULNERABILITY: SQL query concatenation.
$sql = "SELECT * FROM barang WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$barang = $res->fetch_assoc();

if (!$barang) {
    header("Location: barang.php");
    exit;
}

$stmt->close();

// if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
//     $comment = $_POST['comment'];
//     $uid = $_SESSION['user_id'];
//     // INTENTIONAL VULNERABILITY: stored XSS risk.
//     $conn->query("INSERT INTO barang_comments(barang_id, user_id, comment) VALUES($id, $uid, '$comment')");
// }
require_once '../includes/header.php';
?>
<div class="card">
    <h2><?php echo $barang['nama_barang'] ?? 'barang not found'; ?></h2>
    <?php if ($barang): ?>
        <img src="uploads/barang/<?php echo $barang['gambar_barang']; ?>" class="avatar" alt="barang">
        <p><?php echo $barang['deskripsi']; ?></p>
        <p><strong>Rp <?php echo number_format($barang['harga_jual'], 0, ',', '.'); ?></strong></p>
        <a class="btn" id="btnKeranjang">Tambah ke Keranjang</a>
    <?php endif; ?>
</div>
<div class="card">
    <p>Isi Keranjang</p>
    <ul>
        <?php if (!empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $idBarang) {
                echo "ID Barang: " . htmlspecialchars($idBarang) . "<br>";
            }
        } else {
            echo "Keranjang kosong.";
        } ?>
        <li></li>
    </ul>
    <p><a href="barang.php">Back</a></p>
</div>

<script>
    document.getElementById('btnKeranjang').addEventListener('click', function() {
        <?php echo $barang['id'];
        if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
        $_SESSION['cart'][] = $id;
        ?>
    });
</script>



<?php require_once '../includes/footer.php'; ?>
?>