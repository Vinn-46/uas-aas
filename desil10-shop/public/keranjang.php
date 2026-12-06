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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in() && $_SESSION['role']==='customer') {
    if (isset($_POST['idbarang'])) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $_SESSION['cart'][] = $_POST['idbarang'];
    }
}

if (!empty($_SESSION['cart'])) {
    $totalBayar = 0;
    $qty = array_count_values($_SESSION['cart']);
    $ids = implode(',', array_map('intval', array_keys($qty)));
    $sql = "SELECT id, nama_barang, harga_jual FROM barang WHERE id IN ($ids)";
    $res = $conn->query($sql);

    echo "<table style='border: 1px solid black; border-collapse: collapse;'>";
    echo "<tr>";
    echo "<th style='border: 1px solid black;'>Nama Barang</th>";
    echo "<th style='border: 1px solid black;'>Jumlah</th>";
    echo "<th style='border: 1px solid black;'>Harga Satuan</th>";
    echo "<th style='border: 1px solid black;'>Subtotal</th>";
    echo "</tr>";
    while ($row = $res->fetch_assoc()) {
        $jumlah = $qty[$row['id']];
        $harga    = $row['harga_jual'];
        $subtotal = $harga * $jumlah;
        $totalBayar += $subtotal;

        $hargaFormat    = number_format($harga, 0, ',', '.');
        $subtotalFormat = number_format($subtotal, 0, ',', '.');
        $namaBarang     = htmlspecialchars($row['nama_barang']);

        echo "<tr>";
        echo "<td style='border: 1px solid black;'>$namaBarang</td>";
        echo "<td style='border: 1px solid black;'>$jumlah</td>";
        echo "<td style='border: 1px solid black;'>$hargaFormat</td>";
        echo "<td style='border: 1px solid black;'>$subtotalFormat</td>";
        echo "</tr>";
    }
    echo "</table>";
    $_SESSION['total_bayar'] = $totalBayar;
} else {
    echo "<p>Keranjang kosong</p>";
}
