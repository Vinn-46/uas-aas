<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/header_admin.php';
require_admin();

if ($_SESSION['role'] !== "administrator"){
    header('Location: ../index.php');
}
require_once __DIR__ . '/../../includes/helpers.php';
?>

    <main class="container">
        <div class="card">
            <h2>Admin Dashboard</h2>
            <p>Logged in as: <?php echo current_user_name(); ?>. Role: <?php echo $_SESSION['role'] ?? 'unknown'; ?></p>
            <p><?php echo risk_badge('Desil 10 Administrator'); ?></p>
        </div>
    </main>
</body>

</html>