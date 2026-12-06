<?php
require_once __DIR__ . '/bootstrap.php';

function current_user_name() {
    return isset($_SESSION['name']) ? $_SESSION['name'] : 'Guest';
}

function risk_badge($text) {
    return '<span class="badge">' . $text . '</span>';
}

function write_log($aksi, $tabel, $keterangan)
{
    global $conn;
    $user_id = $_SESSION['user_id'];

    $sql = "INSERT INTO audit_logs (pengguna_id, aksi, target_table, keterangan, waktu)
            VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $user_id, $aksi, $tabel, $keterangan);
    $stmt->execute();
}

?>

