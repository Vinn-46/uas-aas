<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SESSION['role'] === "administrator") {
    header('Location: admin/dashboard.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

$redirect_url = ($role === 'pegawai') ? 'pegawai/pesanan_pegawai.php' : 'transaksi.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: $redirect_url");
    exit;
}

if ($role === "pegawai") {
    $sql = "SELECT DISTINCT t.nomor_nota, t.tanggal_beli, t.status_pesanan, t.status_pembayaran, 
                   t.total_bayar, t.jenis_transaksi, a.alamat_lengkap, p.nama, p.no_telp, p.email
            FROM transaksi t
            JOIN alamat a ON a.id = t.alamat_id
            JOIN pengguna p ON p.id = t.pengguna_id
            JOIN detail_transaksi dt ON dt.transaksi_id = t.id
            JOIN barang b ON b.id = dt.barang_id
            JOIN toko tk ON tk.id = b.toko_id
            WHERE t.id = ? AND tk.pemilik_toko_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $id, $uid);
} else {
    $sql = "SELECT t.nomor_nota, t.tanggal_beli, t.status_pesanan, t.status_pembayaran, 
                   t.total_bayar, t.jenis_transaksi, a.alamat_lengkap, p.nama, p.no_telp, p.email
            FROM transaksi t
            JOIN alamat a ON a.id = t.alamat_id
            JOIN pengguna p ON p.id = t.pengguna_id
            WHERE t.id = ? AND t.pengguna_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $id, $uid);
}

$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    header("Location: $redirect_url");
    exit;
}

$sql = "SELECT dt.jumlah, dt.harga_satuan, dt.subtotal, b.nama_barang, b.gambar_barang 
FROM detail_transaksi dt
JOIN barang b ON dt.barang_id = b.id
WHERE dt.transaksi_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

$rows = array();
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

if ($order['status_pesanan'] == 'menunggu_bayar') {
    $status_text = "Waiting for payment";
} elseif ($order['status_pesanan'] == 'diproses') {
    $status_text = "Processing";
} elseif ($order['status_pesanan'] == 'dikirim') {
    $status_text = "Shipped";
} elseif ($order['status_pesanan'] == 'selesai') {
    $status_text = "Completed";
} else {
    $status_text = "Cancelled";
}

$date = date('d M Y H:i', strtotime($order['tanggal_beli']));

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <h2>Detail Transaksi <?= htmlspecialchars($order['nomor_nota']); ?></h2>
        <button type="button" onclick="window.print()" class="btn no-print">
            Download Invoice PDF
        </button>
    </div>
    <h2>Order Detail</h2>
    <p>Invoice: <?php echo htmlspecialchars($order['nomor_nota']); ?></p>
    <p>Date: <?php echo htmlspecialchars($date); ?></p>
    <p>Jenis Transaksi: <?php echo htmlspecialchars($order['jenis_transaksi']); ?></p>
    <p>Order Status: <?php echo htmlspecialchars($status_text); ?></p>
    <p>Payment Status: <?php echo htmlspecialchars($order['status_pembayaran']); ?></p>
</div>
<div class="card">
    <h2>Delivery</h2>
    <p>Address: <?php echo htmlspecialchars($order['alamat_lengkap']); ?></p>

    <?php
    if ($role == 'administrator' || $role == 'pegawai'): ?>
        <p>Buyer: <?php echo htmlspecialchars($order['nama'], ENT_QUOTES); ?></p>
        <p>Phone: <?php echo htmlspecialchars($order['no_telp'], ENT_QUOTES); ?></p>
        <p>Email: <?php echo htmlspecialchars($order['email'], ENT_QUOTES); ?></p>
    <?php endif; ?>

</div>
<div class="card">
    <h2>Items</h2>
    <table class="table">
        <tr>
            <th>No.</th>
            <th>Product</th>
            <th>Qty</th>
            <th>Unit Price</th>
            <th>Subtotal</th>
        </tr>
        <?php $no = 1; ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td> <?php echo $no; ?> </td>
                <td> <?php echo htmlspecialchars($r['nama_barang']); ?> </td>
                <td> <?php echo $r['jumlah']; ?> </td>
                <td> Rp. <?php echo number_format($r['harga_satuan'], 0, ',', '.'); ?> </td>
                <td> <?php echo number_format($r['subtotal'], 0, ',', '.'); ?> </td>
            </tr>
            <?php $no++; ?>
        <?php endforeach; ?>

        <?php if (count($rows) == 0): ?>
            <tr>
                <td colspan="5">No items</td>
            </tr>
        <?php endif; ?>

        <tr>
            <td colspan="4"><b>Total</b></td>
            <td><b>Rp <?php echo number_format($order['total_bayar'], 0, ',', '.'); ?></b></td>
        </tr>
    </table>
    <div>


        <?php if ($role == "administrator" || $role == "pegawai"): ?>
            <p><a href="pegawai/pesanan_pegawai.php">Back to Orders</a></p>
        <?php else: ?>
            <p><a href="transaksi.php">Back to Transactions</a></p>
        <?php endif; ?>

    </div>

    <style>
        @media print {
            header, nav, footer, .no-print, .btn {
                display: none !important;
            }
            body, .container, .card {
                box-shadow: none !important;
                border: none !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            table.table {
                width: 100%;
                border-collapse: collapse;
            }
            table.table th, table.table td {
                border: 1px solid #333 !important;
                padding: 8px !important;
            }
        }
</style>

        <?php require_once __DIR__ . '/../includes/footer.php'; ?>