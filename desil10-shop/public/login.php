<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
}

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = 0;
}

$max_attempts = 5;
$lockout_seconds = 300;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $elapsed = time() - $_SESSION['last_attempt_time'];
    if ($_SESSION['login_attempts'] >= $max_attempts && $elapsed >= $lockout_seconds) {
        $_SESSION['login_attempts'] = 0;
    }
    if ($_SESSION['login_attempts'] >= $max_attempts) {
        $sisa_detik = $lockout_seconds - $elapsed;
        $error = "Terlalu banyak percobaan gagal. Coba lagi dalam $sisa_detik detik.";
    } else {
        $username = $_POST['username'];
        $password = $_POST['password'];

        $sql = "SELECT * FROM pengguna WHERE username=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['name'] = $user['nama'];
                $_SESSION['role'] = $user['role'];

                $_SESSION['login_attempts'] = 0;
                $log_aksi = 'LOGIN';
                $log_tabel = 'pengguna';
                $log_ket = "IP Add " . $_SERVER['REMOTE_ADDR'] . " User #" . $_SESSION['user_id'] . " Login as " . $_SESSION['role'];
                write_log($log_aksi, $log_tabel, $log_ket);

                if ($user['role'] == "administrator") {
                    header('Location: ../public/admin/dashboard.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            } else {
                $_SESSION['login_attempts']++;
                $_SESSION['last_attempt_time'] = time();
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Invalid username or password';
        }
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Login</h2>
    <?php if ($error): ?><p style="color:red"><?php echo $error; ?></p><?php endif; ?>
    <form method="post">
        <label>Username</label>
        <input name="username" required>
        <label>Password</label>
        <input name="password" type="password" required>
        <button type="submit">Login</button>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>