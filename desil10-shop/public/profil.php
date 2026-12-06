<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once '../includes/header.php';
require_login();

$idUser = $_SESSION['user_id'];

$sql = "SELECT id,nama,username,no_telp,email,role,foto_profil
        FROM pengguna
        WHERE id=$idUser";
$result = $conn->query($sql);

$alamat = $conn->query("SELECT id,alamat_lengkap FROM alamat WHERE is_deleted=0 AND pengguna_id=$idUser")
?>

<body>
    <main class="container">
        <div class="card" style="text-align: center;">
            <h2>Data Profil Pengguna</h2>
        </div>
        <div class="card" style="text-align: center;">
            <?php while ($row = $result->fetch_assoc()): ?>
                <img src="uploads/profil/<?php echo htmlspecialchars($row['foto_profil']); ?>" alt="" style="width:120px;height:120px;object-fit:cover;border-radius:50%">
                <p>Nama: <span><?php echo htmlspecialchars($row['nama']); ?></span></p>
                <p>Username: <span><?php echo htmlspecialchars($row['username']); ?></span></p>
                <p>No Telepon: <span><?php echo htmlspecialchars($row['no_telp']); ?></span></p>
                <p>Email: <span><?php echo htmlspecialchars($row['email']); ?></span></p>
                <br>
                <p><a href="edit_profil.php">Edit Data Profil</a></p>
                </p>
            <?php endwhile; ?>
        </div>
        <div class="card">
            <p>Alamat Terdaftar:</p>
            <ul>
                <?php while ($i = $alamat->fetch_assoc()): ?>
                    <?php echo "<li>" . htmlspecialchars($i['alamat_lengkap']) ?>
                <?php endwhile; ?>
            </ul>
        </div>
        <p><a href="index.php">Back</a></p>
    </main>
</body>

<?php require_once '../includes/footer.php'; ?>