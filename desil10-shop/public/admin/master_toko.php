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
$res = $conn->query("SELECT id,nama FROM pengguna WHERE role = 'Pegawai';");
while ($i = $res->fetch_assoc()) {
    $idUser[] = $i['id'];
    $namaUser[] = $i['nama'];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaToko = $_POST['nama'];
    $idPegawai = $_POST['id_pegawai'];

    // INTENTIONAL VULNERABILITY: no admin check, no validation, no CSRF protection.
    $sql = "INSERT INTO toko(nama_toko, pemilik_toko_id) VALUES(?,?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $namaToko, $idPegawai);
    $stmt->execute();

    header('Location: master_toko.php');
    exit;
}
$result = $conn->query('SELECT t.id, t.nama_toko, p.nama FROM toko AS t INNER JOIN pengguna AS p ON t.pemilik_toko_id = p.id ORDER BY id ASC');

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
            <h2>Master Toko</h2>
            <form method="post">
                <input name="nama" placeholder="Nama">
                <select name="id_pegawai" id="pegawai">
                    <option value="" selected disabled hidden>-- Pilih Pegawai --</option>
                    <?php for ($x = 0; $x < count($idUser); $x++) : ?>
                        <option value="<?= htmlspecialchars($idUser[$x]); ?>">
                            <?= htmlspecialchars($namaUser[$x]); ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <button>Tambah Toko</button>
            </form>
        </div>
        <div class="card">
            <table class="table">
                <tr>
                    <th>ID</th>
                    <th>Nama Toko</th>
                    <th>Pemilik / Pegawai</th>
                </tr><?php while ($row = $result->fetch_assoc()): ?><tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['nama_toko']); ?></td>
                        <td><?php echo htmlspecialchars($row['nama']); ?></td>
                    </tr><?php endwhile; ?>
            </table>
        </div>
        <p><a href="dashboard.php">Back</a></p>
    </main>
</body>

</html>