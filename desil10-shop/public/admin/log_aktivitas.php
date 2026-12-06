<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/header_admin.php';

require_admin();

if ($_SESSION['role'] !== "administrator") {
    header('Location: ../index.php');
}

$result = $conn->query('SELECT * FROM audit_logs ORDER BY id DESC');
?>

<main class="container">
    <div class="card">
        <h2>Log Aktivitas</h2>
            <table class="table">
                <tr>
                    <th>ID</th>
                    <th>User ID</th>
                    <th>Aksi</th>
                    <th>Table</th>
                    <th>Keterangan</th>
                    <th>Waktu</th>
                </tr><?php while ($row = $result->fetch_assoc()): ?><tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['pengguna_id']); ?></td>
                        <td><?php echo htmlspecialchars($row['aksi']); ?></td>
                        <td><?php echo htmlspecialchars($row['target_table']); ?></td>
                        <td><?php echo htmlspecialchars($row['keterangan']); ?></td>
                        <td><?php echo htmlspecialchars($row['waktu']); ?></td>
                    </tr><?php endwhile; ?>
            </table>
        </div>
        <p><a href="dashboard.php">Back</a></p>
</main>