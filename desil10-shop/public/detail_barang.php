<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';

if (!empty($_GET['id'])) {
    $id = $_GET['id'];
    } else {
        header("Location: barang.php");
        exit;
        }
        
        $sql = "SELECT * FROM barang WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $barang = $res->fetch_assoc();
        
        if (!$barang) {
            header("Location: barang.php");
            exit;
            }
            
            $stmt->close();
            
            $idbarang = $barang['id'];
            
            require_once '../includes/header.php';
            ?>
<div class="card">
    <h2><?php echo htmlspecialchars($barang['nama_barang']) ?? 'barang not found'; ?></h2>
    <?php if ($barang): ?>
        <img src="uploads/barang/<?php echo htmlspecialchars($barang['gambar_barang']); ?>" class="avatar" alt="barang">
        <p><?php echo htmlspecialchars($barang['deskripsi']); ?></p>
        <p><strong>Rp <?php echo number_format($barang['harga_jual'], 0, ',', '.'); ?></strong></p>
        
        <?php if (is_logged_in() && $_SESSION['role'] === "customer") {
            echo "<a class='btn' id='btnKeranjang'>Tambah ke Keranjang</a>";
            } elseif(is_logged_in()){
                if($_SESSION['role'] === 'administrator' || $_SESSION['role'] === 'pegawai'){
                     echo "<p>Login Sebagai Customer Untuk berbelanja</p>";
                }
            }
            else {
                echo "<p>Login Untuk Berbelanja</p>";
                }
                ?>
    <?php endif; ?>
</div>
<div class="card">
    <h3>Isi Keranjang</h3>
    <div id="hasil">
        <?php require_once 'keranjang.php';?>
    </div>
    <p><a href="barang.php">Back</a></p>
</div>

<script>
    $('#btnKeranjang').click(function() {
        var id = <?= $idbarang; ?>;
        $.post("keranjang.php", {
            idbarang: id
        })
        .done(function(x) {
            $('#hasil').html(x);
        });
    });
</script>


<?php require_once '../includes/footer.php'; ?>
?>