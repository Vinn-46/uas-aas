<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/header_admin.php';
// INTENTIONAL VULNERABILITY: requires login but does not require admin role.
require_login_admin();

if ($_SESSION['role'] !== "administrator") {
    header('Location: ../index.php');
    exit;
}
$idKategori = [];
$namaKategori = [];
$idToko = [];
$namaToko = [];
$datKategori = $conn->query("SELECT id, nama_kategori FROM kategori");
while ($i = $datKategori->fetch_assoc()) {
    $idKategori[] = $i['id'];
    $namaKategori[] = $i['nama_kategori'];
}
$datToko = $conn->query("SELECT id, nama_toko FROM toko");
while ($j = $datToko->fetch_assoc()) {
    $idToko[] = $j['id'];
    $namaToko[] = $j['nama_toko'];
}

$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_toko = $_POST['id_toko'];
    $id_kategori = $_POST['id_kategori'];
    $nama = $_POST['nama'];
    $deskripsi = $_POST['deskripsi'];
    $hargaBeli = $_POST['harga_beli'];
    $hargaJual = $_POST['harga_jual'];
    $stok = $_POST['stok'];
    $gambarBarang = "";
    $is_preorder = 0;

    // Cek apakah file sudah dipilih (sesuai pola di slide)
    if (isset($_FILES['gambar_barang']) && $_FILES['gambar_barang']['name']) {

        // Cek jika tidak ada error upload
        if (!$_FILES['gambar_barang']['error']) {

            // #1: Cek apakah isi file benar-benar gambar menggunakan getimagesize()
            $file_info = getimagesize($_FILES['gambar_barang']['tmp_name']);

            if (empty($file_info)) {
                $message = "The uploaded file doesn't seem to be an image.";
            } else {
                // #2: Cek tipe MIME asli dari hasil getimagesize() (hanya JPEG atau PNG)
                if ($file_info['mime'] == 'image/jpeg' || $file_info['mime'] == 'image/png') {

                    // #3: (Opsional) Cek ukuran file maksimal 1 MB (1048000 bytes seperti di slide)
                    if ($_FILES['gambar_barang']['size'] > 1048000) {
                        $message = "Oops! Your file's size is too large.";
                    } else {
                        // Ambil ekstensi file asli menggunakan pathinfo() seperti di slide
                        $ext = pathinfo($_FILES['gambar_barang']['name'], PATHINFO_EXTENSION);

                        // Buat nama file baru dan tentukan path tujuannya
                        $nama_file_baru = "barang" . time() . "_" . basename($_FILES['gambar_barang']['name']);
                        // Atau jika ingin menentukan ekstensi secara manual:
                        // $nama_file_baru = "fotoku_" . time() . "." . $ext;

                        $target_path = "../uploads/barang/" . $nama_file_baru;

                        // Pindahkan file dari tmp_name ke folder uploads/
                        if (move_uploaded_file($_FILES['gambar_barang']['tmp_name'], $target_path)) {

                            // Simpan nama file atau path ke database
                            $sql = "INSERT INTO barang(kategori_id,toko_id,nama_barang,deskripsi,harga_beli,harga_jual,stok,gambar_barang,is_preorder) VALUES(?,?,?,?,?,?,?,?,?)";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("iissiiisi", $id_kategori, $id_toko, $nama, $deskripsi, $hargaBeli, $hargaJual, $stok, $nama_file_baru, $is_preorder);

                            if ($stmt->execute()) {
                                if ($stmt->affected_rows > 0) {
                                    $message = "Congratulations! Your file was accepted and saved to database.";
                                    header('Location: master_barang.php');
                                } else {
                                    // Jika gagal simpan ke DB, hapus file yang sudah terupload (menggunakan konsep unlink & file_exists di slide)
                                    if (file_exists($target_path)) {
                                        unlink($target_path);
                                    }
                                    $message = "Gagal menambah data baru! ";
                                }
                            }
                        } else {
                            $message = "Failed to move uploaded file.";
                        }
                    }
                } else {
                    $message = "Invalid file type! (" . $file_info['mime'] . ")! Only JPEG and PNG are allowed.";
                }
            }
        } else {
            $message = "Ooops! Your upload triggered the following error: " . $_FILES['photo']['error'];
        }
    } else {
        $message = "You did not select any file!";
    }
}
$result = $conn->query('SELECT k.nama_kategori, t.nama_toko, b.* 
                        FROM barang b
                        INNER JOIN kategori k ON b.kategori_id = k.id
                        INNER JOIN toko t ON b.toko_id = t.id
                        ORDER BY b.id ASC');
?>
<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Products Admin</title>
    <link rel="stylesheet" href="../../public/assets/css/style.css">
</head>

<body>
    <main class="container">
        <div class="card">
            <h2>Master Barang</h2>
            <?php echo $message; ?>
            <form method="post" enctype="multipart/form-data">
                <select name="id_toko" id="toko">
                    <option value="" selected disabled hidden>-- Pilih Toko --</option>
                    <?php for ($x = 0; $x < count($idToko); $x++) : ?>
                        <option value="<?= htmlspecialchars($idToko[$x]); ?>">
                            <?= htmlspecialchars($namaToko[$x]); ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <input name="nama" placeholder="Nama Barang">
                <select name="id_kategori" id="kategori">
                    <option value="" selected disabled hidden>-- Pilih Kategori --</option>
                    <?php for ($x = 0; $x < count($idKategori); $x++) : ?>
                        <option value="<?= htmlspecialchars($idKategori[$x]); ?>">
                            <?= htmlspecialchars($namaKategori[$x]); ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <textarea name="deskripsi" placeholder="Deskripsi Barang"></textarea>
                <input type="number" name="harga_beli" placeholder="Harga Beli">
                <input type="number" name="harga_jual" placeholder="Harga Jual">
                <input type="number" name="stok" placeholder="Jumlah Stok">
                <label for="foto">Foto Produk:</label>
                <input type="file" id="foto" name="gambar_barang" accept="image/*" required>
                <button>Add Barang</button>
            </form>
        </div>
        <div class="card">
            <table class="table">
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Deskripsi</th>
                    <th>Harga Beli</th>
                    <th>Harga Jual</th>
                    <th>Stok</th>
                    <th>Kategori</th>
                    <th>Toko</th>
                    <th>Gambar</th>
                </tr><?php while ($row = $result->fetch_assoc()): ?><tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo $row['nama_barang']; ?></td>
                        <td><?php echo $row['deskripsi']; ?></td>
                        <td><?php echo $row['harga_beli']; ?></td>
                        <td><?php echo $row['harga_jual']; ?></td>
                        <td><?php echo $row['stok']; ?></td>
                        <td><?php echo $row['nama_kategori']; ?></td>
                        <td><?php echo $row['nama_toko']; ?></td>
                        <td><img src="../uploads/barang/<?php echo htmlspecialchars($row['gambar_barang']); ?>" alt="" style="width: 100px;"></td>
                    </tr><?php endwhile; ?>
            </table>
        </div>
        <p><a href="dashboard.php">Back</a></p>
    </main>
</body>

</html>