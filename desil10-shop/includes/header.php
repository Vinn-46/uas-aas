<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title><?php echo $APP_NAME ?? 'AAS Project'; ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../public/assets/css/style.css">
</head>

<body>
    <header class="topbar">
        <div class="brand"><a href="index.php">DESIL10 SHOP</a></div>
        <nav>
            <a href="index.php">Home</a>
            <a href="barang.php">Catalog</a>
            <?php if (is_logged_in()): ?>
                <a href="profil.php">Profile</a>
                <a href="pesanan.php">Orders</a>
                <a href="transaksi.php">Transaction</a>

                <?php if ($_SESSION['role'] === "administrator"): ?>
                    <a href="admin/dashboard.php">Admin</a>
                <?php endif; ?>

                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </nav>
    </header>
    <!-- <div class="notice">Classroom lab only. This application is intentionally vulnerable. Do not deploy publicly.</div> -->
    <main class="container">