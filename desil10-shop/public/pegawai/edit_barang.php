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

if (!empty($_GET['id'])) {
    $id = $_GET['id'];
} else {
    header("Location: data_barang.php");
    exit;
}

$sql = "SELECT b.*, t.nama_toko FROM barang b JOIN toko t ON t.id=b.toko_id WHERE b.id=? AND t.pemilik_toko_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $id, $uid);
$stmt->execute();
$res = $stmt->get_result();
$barang = $res->fetch_assoc();

if (!$barang) {
    header("Location: data_barang.php");
    exit;
}

$stmt->close();
$idbarang = $barang['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $namaBarang = $_POST['nama'];
    $deskripsiBarang = $_POST['deskripsi'];
    $hargaBeli = $_POST['harga_beli'];
    $hargaJual = $_POST['harga_jual'];
    $stok = $_POST['stok'];

    $sqlEdit = "UPDATE barang SET nama_barang=?, deskripsi=?, harga_beli=?, harga_jual=?, stok=? WHERE id=?";
                $stmtEdit = $conn->prepare($sqlEdit);
                $stmtEdit->bind_param("ssiiii", $namaBarang, $deskripsiBarang, $hargaBeli, $hargaJual, $stok, $idbarang);
                $stmtEdit->execute();
    if ($stmtEdit->affected_rows > 0) {
        $log_aksi = 'EDIT DATA BARANG';
        $log_tabel = 'barang';
        $log_ket = "IP Add " . $_SERVER['REMOTE_ADDR'] . " User #" . $_SESSION['user_id'] . " Edit Barang ID- " . $idbarang;
        write_log($log_aksi, $log_tabel, $log_ket);
        header('Location: data_barang.php');
    }
}


require_once __DIR__ . '/../../includes/header_pegawai.php'
?>
<main class="container">
    <div class="card">
        <h2>Edit Barang <?php echo $barang['nama_toko'] ?></h2>
        <img src="../uploads/barang/<?php echo $barang['gambar_barang']; ?>" class="avatar" alt="barang">
        <form method="post" enctype="multipart/form-data">
            <label for="">Nama Barang:</label>
            <input name="nama" placeholder="Nama Barang" value="<?php echo htmlspecialchars($barang['nama_barang']); ?>">
            <label for="">Deskripsi:</label>
            <textarea name="deskripsi" placeholder="Deskripsi Barang"><?php echo htmlspecialchars($barang['deskripsi']);?></textarea>
            <label for="">Harga Beli:</label>
            <input type="number" name="harga_beli" placeholder="Harga Beli" value="<?php echo $barang['harga_beli']; ?>">
            <label for="">Harga Jual:</label>
            <input type="number" name="harga_jual" placeholder="Harga Jual" value="<?php echo $barang['harga_jual']; ?>">
            <label for="">Stok:</label>
            <input type="number" name="stok" placeholder="Jumlah Stok" value="<?php echo $barang['stok']; ?>">
            <button>Edit Barang</button>
        </form>
    </div>
    <p><a href="data_barang.php">Back</a></p>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php' ?>