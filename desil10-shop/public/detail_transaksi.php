<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$uid = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

if(!isset($_GET['id'])) {
    http_response_code(404);
    exit;
}

$id = (int)$_GET['id'];

if($id <= 0) {
    http_response_code(404);
    exit;
}

$sql = "SELECT t.nomor_nota, t.tanggal_beli, t.status_pesanan, t.status_pembayaran, t.total_bayar, t.jenis_transaksi, a.alamat_lengkap, p.nama, p.no_telp, p.email
FROM transaksi t
JOIN alamat a ON a.id = t.alamat_id
JOIN pengguna p ON p.id = t.pengguna_id";

if ($role == "administrator" || $role == "pegawai") {
    $stmt = $conn->prepare($sql . ' WHERE t.id = ?');
    $stmt->bind_param('i', $id);

} else {
    $stmt = $conn->prepare($sql . ' WHERE t.id = ? AND t.pengguna_id = ?');
    $stmt->bind_param('ii', $id, $uid);
}

$stmt->execute();
$result = $stmt->get_result();

$order = $result->fetch_assoc();
if(!$order) {
    http_response_code(404);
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
while($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

if($order['status_pesanan'] == 'menunggu_bayar'){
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
            <h2>Order Detail</h2>
            <p>Invoice: <?php echo $order['nomor_nota']; ?></p>
            <p>Date: <?php echo $date; ?></p>
            <p>Jenis Transaksi: <?php echo $order['jenis_transaksi']; ?></p>
            <p>Order Status: <?php echo $status_text; ?></p>
            <p>Payment Status: <?php echo $order['status_pembayaran']; ?></p>
        </div>
        <div class="card">
            <h2>Delivery</h2>
            <p>Address: <?php echo $order['alamat_lengkap']; ?></p>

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
                    <td> <?php echo $r['nama_barang']; ?> </td>
                    <td> <?php echo $r['jumlah']; ?> </td>
                    <td> Rp. <?php number_format($r['harga_satuan'], 0, ',', '.'); ?> </td>
                    <td> <?php number_format($r['subtotal'], 0, ',', '.'); ?> </td>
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
    <p><a href="pesanan_pegawai.php">Back to Orders</a></p>
<?php else: ?>
    <p><a href="transaksi.php">Back to Transactions</a></p>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>