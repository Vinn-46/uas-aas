<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi'])) {
    if (!empty($_SESSION['cart']) && !empty($_POST['id_alamat'])) {

        $idUser    = $_SESSION['user_id'];
        $idAlamat  = (int) $_POST['id_alamat'];
        $total     = $_SESSION['total_bayar'] ?? 0;

        $qty = array_count_values($_SESSION['cart']);
        $ids = implode(',', array_map('intval', array_keys($qty)));
        $resBarang = $conn->query("SELECT is_preorder FROM barang WHERE id IN ($ids)");

        $jenisTrx = "reguler";
        while ($b = $resBarang->fetch_assoc()) {
            if ((int)$b['is_preorder'] === 1) {
                $jenisTrx = "po";
            }
        }

        $nomorNota = "INV-" . date("YmdHis");
        $tglBeli   = date("Y-m-d H:i:s");
        $statusPes = "menunggu_bayar";
        $statusBay = "Menunggu Pembayaran";

        $sqlTrx = "INSERT INTO transaksi (nomor_nota, tanggal_beli, status_pesanan, status_pembayaran, total_bayar, jenis_transaksi, pengguna_id, alamat_id) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtTrx = $conn->prepare($sqlTrx);
        $stmtTrx->bind_param("ssssdsii", $nomorNota, $tglBeli, $statusPes, $statusBay, $total, $jenisTrx, $idUser, $idAlamat);
        $stmtTrx->execute();

        $transaksiId = $conn->insert_id;
        $stmtTrx->close();

        $qty = array_count_values($_SESSION['cart']);
        $ids = implode(',', array_map('intval', array_keys($qty)));
        $resBarang = $conn->query("SELECT id, harga_jual FROM barang WHERE id IN ($ids)");

        $sqlDetail = "INSERT INTO detail_transaksi (transaksi_id, barang_id, jumlah, harga_satuan, subtotal) 
                      VALUES (?, ?, ?, ?, ?)";
        $stmtDetail = $conn->prepare($sqlDetail);

        while ($b = $resBarang->fetch_assoc()) {
            $barangId    = $b['id'];
            $jumlah      = $qty[$barangId];
            $hargaSatuan = $b['harga_jual'];
            $subtotal    = $hargaSatuan * $jumlah;

            $stmtDetail->bind_param("iiidd", $transaksiId, $barangId, $jumlah, $hargaSatuan, $subtotal);
            $stmtDetail->execute();
        }
        $stmtDetail->close();

        unset($_SESSION['cart'], $_SESSION['total_bayar']);
        $_SESSION['id_transaksi_bayar'] = $transaksiId;
        header("Location: pembayaran.php");
        exit;
    }
}

require_once '../includes/header.php';
?>

<div class="card">
    <h2>Keranjang Pesanan</h2>
    <?php
    $totalBayar = 0;

    if (empty($_SESSION['cart'])) {
        echo "<p>Keranjang Kosong!</p></div>";
    } else {
        require_once 'keranjang.php';

        $idUser = $_SESSION['user_id'];
        $idAlamat = [];
        $namaAlamat = [];
        $sql = "SELECT id, alamat_lengkap FROM alamat WHERE is_deleted=0 AND pengguna_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $idUser);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($alamat = $res->fetch_assoc()) {
            $idAlamat[] = $alamat['id'];
            $namaAlamat[] = $alamat['alamat_lengkap'];
        }
        $stmt->close();

        $totalBayar = $_SESSION['total_bayar'] ?? 0;
        $totalFormat = number_format($totalBayar, 0, ',', '.');
    ?>
</div>

<form method="POST" action="">
    <div class="card">
        <h3>Alamat Tujuan</h3>
        <select name="id_alamat" id="alamat" required>
            <option value="" selected disabled hidden>-- Pilih Alamat --</option>
            <?php for ($x = 0; $x < count($idAlamat); $x++) : ?>
                <option value="<?= htmlspecialchars($idAlamat[$x]); ?>"><?= htmlspecialchars($namaAlamat[$x]); ?></option>
            <?php endfor; ?>
        </select>
    </div>
    <div class="card">
        <h3>Total Bayar</h3>
        <p><strong>Rp <?= $totalFormat; ?></strong></p>
        <button type="submit" name="konfirmasi" class="btn">Konfirmasi pesanan</button>
    </div>
</form>
<?php } ?>

<?php require_once '../includes/footer.php'; ?>