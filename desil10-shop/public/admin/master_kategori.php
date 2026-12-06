<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/header_admin.php';
require_admin();

if ($_SESSION['role'] !== "administrator") {
    header('Location: ../index.php');
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $namaKategori = $_POST['nama'];
        $deskripsi = $_POST['deskripsi'];

        $sql = "INSERT INTO kategori(nama_kategori, deskripsi) VALUES(?,?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss",$namaKategori,$deskripsi);
        $stmt->execute();

        header('Location: master_kategori.php');
        exit;
    }
    $result = $conn->query('SELECT * FROM kategori ORDER BY id ASC');
}
?>

    <main class="container">
        <div class="card">
            <h2>Master Kategori</h2>
            <form method="post">
                <input name="nama" placeholder="Nama" required>
                <textarea name="deskripsi" placeholder="Deskripsi Barang" required></textarea>
                <button>Tambah Kategori</button>
            </form>
        </div>
        <div class="card">
            <table class="table">
                <tr>
                    <th>ID</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                </tr><?php while ($row = $result->fetch_assoc()): ?><tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['nama_kategori']); ?></td>
                        <td><?php echo htmlspecialchars($row['deskripsi']); ?></td>
                    </tr><?php endwhile; ?>
            </table>
        </div>
        <p><a href="dashboard.php">Back</a></p>
    </main>
</body>

</html>