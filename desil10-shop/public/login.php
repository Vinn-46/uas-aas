<?php
// require_once '../uas-aas/desil10-shop/includes/bootstrap.php';
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

if(isset($_SESSION['user_id'])){
    header('Location: index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // INTENTIONAL VULNERABILITY: SQL query concatenation and plain-text password comparison.
    $sql = "SELECT * FROM pengguna WHERE username=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if(password_verify($password, $user['password'])){
        // if($user && $password === $user['password']){
            // INTENTIONAL WEAKNESS: session ID is not regenerated after login.
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['name'] = $user['nama'];
            $_SESSION['role'] = $user['role'];

            if($user['role'] == "administrator"){
                header('Location: ../public/admin/dashboard.php');
            }else{
                header('Location: index.php');
            }
            exit;
        } else{
            $error = 'Invalid username or password';
        }
    } else {
        $error = 'Invalid username or password'; // INTENTIONAL INFORMATION DISCLOSURE.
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