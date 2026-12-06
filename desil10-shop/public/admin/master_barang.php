<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/header_admin.php';
require_admin();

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
    $isPreorder = $_POST['is_preorder'];
    $estimasiPo = $_POST['estimasi_po'];

    if (isset($_FILES['gambar_barang']) && $_FILES['gambar_barang']['name']) {

        if (!$_FILES['gambar_barang']['error']) {

            $file_info = getimagesize($_FILES['gambar_barang']['tmp_name']);
            $ext = strtolower(pathinfo($_FILES['gambar_barang']['name'], PATHINFO_EXTENSION));

            if (empty($file_info)) {
                $message = "The uploaded file doesn't seem to be an image.";
            } else {
                if ($file_info['mime'] == 'image/jpeg' || $file_info['mime'] == 'image/png' && in_array($ext, ['jpg', 'jpeg', 'png'])) {

                    if ($_FILES['gambar_barang']['size'] > 1048000) {
                        $message = "Oops! Your file's size is too large.";
                    } else {
                        $ext = pathinfo($_FILES['gambar_barang']['name'], PATHINFO_EXTENSION);

                        $nama_file_baru = "barang_" . time() . "_" . uniqid() . "." . $ext;

                        $target_path = "../uploads/barang/" . $nama_file_baru;

                        if (move_uploaded_file($_FILES['gambar_barang']['tmp_name'], $target_path)) {

                            $sql = "INSERT INTO barang(kategori_id,toko_id,nama_barang,deskripsi,harga_beli,harga_jual,stok,gambar_barang,is_preorder,estimasi_po) VALUES(?,?,?,?,?,?,?,?,?,?)";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("iissiiisii", $id_kategori, $id_toko, $nama, $deskripsi, $hargaBeli, $hargaJual, $stok, $nama_file_baru, $isPreorder, $estimasiPo);

                            if ($stmt->execute()) {
                                if ($stmt->affected_rows > 0) {
                                    $message = "Congratulations! Your file was accepted and saved to database.";
                                    header('Location: master_barang.php');
                                } else {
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
                <textarea name="deskripsi" placeholder="Deskripsi Barang" required></textarea>
                <input type="number" name="harga_beli" placeholder="Harga Beli" required>
                <input type="number" name="harga_jual" placeholder="Harga Jual" required>
                <input type="number" name="stok" placeholder="Jumlah Stok" required>
                <label for="foto">Foto Produk:</label>
                <input type="file" id="foto" name="gambar_barang" accept="image/*" required>

                <h4 for="">Status Barang:</h4>
                <div class="">
                    <div class="radio-group">
                        <label class="radio-item">Ready Stock</label>
                        <input type="radio" name="is_preorder" value="0" checked>
                        <label class="radio-item">Pre-Order</label>
                        <input type="radio" name="is_preorder" value="1">
                    </div>

                    <div id="kolom-estimasi" style="display: none; margin-top: 12px;">
                        <label for="estimasi_po">Estimasi Pre-Order (Hari):</label>
                        <input type="number" name="estimasi_po" id="estimasi_po" min="1" placeholder="Contoh: 7">
                    </div>
                </div>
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
                    <th>Status</th>
                </tr><?php while ($row = $result->fetch_assoc()): ?><tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                        <td><?php echo htmlspecialchars($row['deskripsi']); ?></td>
                        <td><?php echo "Rp" . number_format($row['harga_beli'], 0, ',', '.'); ?></td>
                        <td><?php echo "Rp" . number_format($row['harga_jual'], 0, ',', '.'); ?></td>
                        <td><?php echo $row['stok']; ?></td>
                        <td><?php echo htmlspecialchars($row['nama_kategori']); ?></td>
                        <td><?php echo htmlspecialchars($row['nama_toko']); ?></td>
                        <td><img src="../uploads/barang/<?php echo htmlspecialchars($row['gambar_barang']); ?>" alt="" style="width: 100px;"></td>
                        <td><?php if($row['is_preorder'] == 1){
                            echo "PO - " . $row['estimasi_po'] . " Hari";
                        } else {
                            echo "Reguler";
                        }?></td>
                    </tr><?php endwhile; ?>
            </table>
        </div>
        <p><a href="dashboard.php">Back</a></p>
    </main>

    <script>
        $('input[name="is_preorder"]').change(function() {
        if ($(this).val() === '1') {
            $('#kolom-estimasi').slideDown();
            $('#estimasi_po').prop('required', true);
        } else {
            $('#kolom-estimasi').slideUp();
            $('#estimasi_po').prop('required', false).val('');
        }
    });
    </script>
</body>

</html>