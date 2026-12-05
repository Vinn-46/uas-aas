<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once '../includes/header.php';
require_login();

$idUser = $_SESSION['user_id'];

if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['name']) {

        // Cek jika tidak ada error upload
        if (!$_FILES['foto_profil']['error']) {

            // #1: Cek apakah isi file benar-benar gambar menggunakan getimagesize()
            $file_info = getimagesize($_FILES['foto_profil']['tmp_name']);

            if (empty($file_info)) {
                $message = "The uploaded file doesn't seem to be an image.";
            } else {
                // #2: Cek tipe MIME asli dari hasil getimagesize() (hanya JPEG atau PNG)
                if ($file_info['mime'] == 'image/jpeg' || $file_info['mime'] == 'image/png') {

                    // #3: (Opsional) Cek ukuran file maksimal 1 MB (1048000 bytes seperti di slide)
                    if ($_FILES['foto_profil']['size'] > 1048000) {
                        $message = "Oops! Your file's size is too large.";
                    } else {
                        // Ambil ekstensi file asli menggunakan pathinfo() seperti di slide
                        $ext = pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION);

                        // Buat nama file baru dan tentukan path tujuannya
                        $nama_file_baru = "profil" . time() . "_" . basename($_FILES['foto_profil']['name']);
                        // Atau jika ingin menentukan ekstensi secara manual:
                        // $nama_file_baru = "fotoku_" . time() . "." . $ext;

                        $target_path = "uploads/profil/" . $nama_file_baru;

                        // Pindahkan file dari tmp_name ke folder uploads/
                        if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_path)) {

                            // Simpan nama file atau path ke database
                            $sql = "UPDATE pengguna SET foto_profil=? WHERE id=?";
                            $stmt = $conn->prepare($sql);
                            $stmt->bind_param("si",$nama_file_baru,$idUser);

                            if ($stmt->execute()) {
                                if ($stmt->affected_rows > 0) {
                                    $message = "Congratulations! Your file was accepted and saved to database.";
                                    header('Location: profil.php');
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
            $message = "Ooops! Your upload triggered the following error: " . $_FILES['foto_profil']['error'];
        }
    } else {
        $message = "You did not select any file!";
    }


$sql = "SELECT id,nama,username,no_telp,email,role,foto_profil
        FROM pengguna
        WHERE id=$idUser";
$result = $conn->query($sql);

$alamat = $conn ->query("SELECT id,alamat_lengkap FROM alamat WHERE is_deleted=0 AND pengguna_id=$idUser")
?>

<body>
    <main class="container">
        <div class="card" style="text-align: center;">
            <h2>Data Profil Pengguna</h2>
        </div>
        <div class="card" style="text-align: center;">
            <?php while ($row = $result->fetch_assoc()): ?>
                <img src="uploads/profil/<?php echo $row['foto_profil']; ?>" alt="" width="100px">
                <p>Nama: <span><?php echo $row['nama']; ?></span></p>
                <p>Username: <span><?php echo $row['username']; ?></span></p>
                <p>No Telepon: <span><?php echo $row['no_telp']; ?></span></p>
                <p>Email: <span><?php echo $row['email']; ?></span></p>
                <br><p><a href="edit_profil.php">Edit Data Profil</a></p></p>
            <?php endwhile; ?>
        </div>
        <div class="card">
            <p>Alamat Terdaftar:</p>
            <ul>
                <?php while($i = $alamat->fetch_assoc()): ?>
                <?php echo "<li>" . $i['alamat_lengkap']. " --- <a href='edit_alamat.php'>Ganti Alamat</a></li>" ?>
                <?php endwhile; ?>
            </ul>
        </div>
        <div class="card">
            <form method="post" enctype="multipart/form-data">
                <label for="foto">Ganti Foto Profil:</label>
                <input type="file" id="foto" name="foto_profil" accept="image/*" required>
                <button>Ganti</button>
            </form>
        </div>
        <p><a href="index.php">Back</a></p>
    </main>
</body>

<?php require_once '../includes/footer.php'; ?>