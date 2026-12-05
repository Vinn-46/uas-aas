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
$idUser = [];
$namaUser = [];
$res = $conn->query("SELECT id,nama FROM pengguna WHERE role = 'Customer';");
while ($i = $res->fetch_assoc()) {
    $idUser[] = $i['id'];
    $namaUser[] = $i['nama'];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alamat = $_POST['alamat'];
    $idCustomer = $_POST['id_customer'];

    // INTENTIONAL VULNERABILITY: no admin check, no validation, no CSRF protection.
    $sql = "INSERT INTO alamat(alamat_lengkap, pengguna_id) VALUES(?,?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $alamat, $idCustomer);
    $stmt->execute();

    header('Location: master_alamat.php');
    exit;
}
$result = $conn->query('SELECT a.id, a.alamat_lengkap, p.nama FROM alamat AS a INNER JOIN pengguna AS p ON a.pengguna_id = p.id WHERE a.is_deleted = 0 ORDER BY id ASC');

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
            <h2>Master Alamat</h2>
            <form method="post">
                <input name="alamat" placeholder="Alamat">
                <select name="id_customer" id="customer">
                    <option value="" selected disabled hidden>-- Pilih Customer --</option>
                    <?php for ($x = 0; $x < count($idUser); $x++) : ?>
                        <option value="<?= htmlspecialchars($idUser[$x]); ?>">
                            <?= htmlspecialchars($namaUser[$x]); ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <button>Tambah Alamat</button>
            </form>
        </div>
        <div class="card">
            <table class="table">
                <tr>
                    <th>ID</th>
                    <th>Alamat Lengkap</th>
                    <th>Customer</th>
                </tr><?php while ($row = $result->fetch_assoc()): ?><tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['alamat_lengkap']); ?></td>
                        <td><?php echo htmlspecialchars($row['nama']); ?></td>
                    </tr><?php endwhile; ?>
            </table>
        </div>
        <p><a href="dashboard.php">Back</a></p>
    </main>
</body>

</html>