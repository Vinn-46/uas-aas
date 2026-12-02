<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/header_admin.php';
// INTENTIONAL VULNERABILITY: requires login but does not require admin role.
require_login_admin();

if ($_SESSION['role'] !== "administrator"){
    header('Location: ../index.php');
}
require_once __DIR__ . '/../../includes/helpers.php';
?>
<!-- <!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../../public/assets/css/style.css">
</head>

<body>
    <header class="topbar">
        <div class="brand"><a href="../index.php">MiniShop Admin</a></div>
        <nav><a href="users.php">Users</a><a href="master_barang.php">Products</a><a href="master_kategori.php">Kategori</a><a href="../index.php">Back</a></nav>
    </header> -->
    <main class="container">
        <div class="card">
            <h2>Admin Dashboard</h2>
            <p>Logged in as: <?php echo current_user_name(); ?>. Role: <?php echo $_SESSION['role'] ?? 'unknown'; ?></p>
            <p><?php echo risk_badge('Desil 10 Administrator'); ?></p>
        </div>
    </main>
</body>

</html>