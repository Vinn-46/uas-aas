<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

if(is_logged_in()){
    if ($_SESSION['role'] === "administrator") {
        header('Location: admin/dashboard.php');
        exit;
    } else if ($_SESSION['role'] === "pegawai") {
        header('Location: pegawai/dashboard.php');
        exit;
    }
}

require_once '../includes/header.php';

if (is_logged_in()) {
    $idUser = $_SESSION['user_id'];
    $roleUser = $_SESSION['role'];
    $res = $conn->query("SELECT saldo,foto_profil FROM pengguna WHERE id = $idUser");

    while ($i = $res->fetch_assoc()) {
        $saldo = $i['saldo'];
        $foto = $i['foto_profil'];
    }
}
?>
<div class="card">
    <h1>DESIL10 SHOP</h1>
    <p>Web Belanja Barang Nomor Satu!</p>
    <p></p>
</div>
<div class="grid">
    <div class="card">
        <h3>Role Kamu</h3>
        <p><?php if (is_logged_in()) {
                echo $_SESSION['role'];
            } else {
                echo 'Guest';
            } ?></p>
    </div>
    <div class="card">
        <h3>Saldo Kamu</h3>
        <p><?php if (is_logged_in()) {
                echo "Rp" . $saldo;
            } else {
                echo 'Guest tidak ada saldo';
            } ?></p>
    </div>
    <div class="card">
        <h3>Foto Profil Kamu</h3>
        <?php
        if (is_logged_in()) {
            echo "<img src='uploads/profil/$foto' width='100px'";
        } else {
            echo "<p>Tidak ada Foto Profil</p>";
        }
        ?>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>