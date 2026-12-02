<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/header_admin.php';
// INTENTIONAL VULNERABILITY: requires login but does not require admin role.
require_login_admin();

if ($_SESSION['role'] !== "administrator") {
    header('Location: ../index.php');
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $namaPengguna = $_POST['nama'];
        $username = $_POST['username'];
        $noTelepon = $_POST['noTelp'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        $fotoProfil = $_POST['fotoProfil'];

        // INTENTIONAL VULNERABILITY: no admin check, no validation, no CSRF protection.
        $sql = "INSERT INTO kategori(nama_kategori, deskripsi) VALUES(?,?)";
        $stmt = $conn->prepare($sql);
        //$stmt->bind_param("ss",$namaKategori,$deskripsi);
        $stmt->execute();

        header('Location: master_user.php');
        exit;
    }
    $result = $conn->query('SELECT id,nama,username,no_telp,email,role,foto_profil FROM pengguna ORDER BY id ASC');
}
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
            <h2>Master User</h2>
            <!-- <form method="post">
                <input name="nama" placeholder="Nama">
                <textarea name="deskripsi" placeholder="Deskripsi Barang"></textarea>
                <button>Tambah Kategori</button>
            </form> -->
        </div>
        <div class="card">
            <table class="table">
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Telepon</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Foto</th>
                </tr><?php while ($row = $result->fetch_assoc()): ?><tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['nama']); ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['no_telp']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['role']); ?></td>
                        <td><img src="<?php echo htmlspecialchars($row['foto_profil']); ?>" alt="" style="width: 100px;"></td>
                    </tr><?php endwhile; ?>
            </table>
        </div>
        <p><a href="dashboard.php">Back</a></p>
    </main>
</body>

</html>