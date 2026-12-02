<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
// INTENTIONAL VULNERABILITY: requires login but does not require admin role.
require_login_admin();

if ($_SESSION['role'] !== "administrator") {
    header('Location: ../index.php');
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nama = htmlspecialchars($_POST['name']);
        $deskripsi = htmlspecialchars($_POST['description']);
        $hargaBeli = htmlspecialchars($_POST['harga_beli']);
        $hargaJual = htmlspecialchars($_POST['harga_jual']);
        $stok = htmlspecialchars($_POST['stok']);
        $gambarBarang = $_POST['gambar_barang'];
        $is_preorder = 0;
        // INTENTIONAL VULNERABILITY: no admin check, no validation, no CSRF protection.
        $sql = "INSERT INTO barang(kategori_id,toko_id,nama_barang,deskripsi,harga_beli,harga_jual,stok,gambar_barang,is_preorder) VALUES(?,?,?,?,?,?,?,?,?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iissiiisi",);
        $stmt->execute();
    }
    $result = $conn->query('SELECT * FROM barang ORDER BY id DESC');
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
            <h2>Manage Products</h2>
            <form method="post">
                <input name="nama" placeholder="Nama">
                <textarea name="deskripsi" placeholder="Deskripsi Barang"></textarea>
                <input name="harga_beli" placeholder="Price">
                <input name="harga_jual" placeholder="Price">
                <button>Add Product</button>
            </form>
        </div>
        <div class="card">
            <table class="table">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Price</th>
                </tr><?php while ($row = $result->fetch_assoc()): ?><tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo $row['name']; ?></td>
                        <td><?php echo $row['description']; ?></td>
                        <td><?php echo $row['price']; ?></td>
                    </tr><?php endwhile; ?>
            </table>
        </div>
        <p><a href="dashboard.php">Back</a></p>
    </main>
</body>

</html>