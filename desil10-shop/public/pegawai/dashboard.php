<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/header_pegawai.php';
require_pegawai();

if ($_SESSION['role'] !== "pegawai"){
    header('Location: ../index.php');
}
require_once __DIR__ . '/../../includes/helpers.php';
?>

    <main class="container">
        <div class="card">
            <h2>Staff Dashboard</h2>
            <p>Welcome <?php echo current_user_name(); ?> -- <?php echo $_SESSION['role'] ?? 'unknown'; ?></p>
        </div>
    </main>
</body>

</html>