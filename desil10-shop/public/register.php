<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$message = '';
$pwMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $username = $_POST['username'];
    $telephone = $_POST['telephone'];
    $email = $_POST['email'];
    $password = '';
    if ($_POST['password'] === $_POST['rep-password']){
        $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    } else{
        $pwMsg = "Password Tidak Sama!";
    }

    $role = "Customer";
    $fotoProfil = "../public/uploads/profil/default.png";

    // INTENTIONAL VULNERABILITY: no input validation and plain-text password storage.
    $sql = "INSERT INTO pengguna(nama, username, password, no_telp, email, role, foto_profil) VALUES(?,?,?,?,?,?,?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssss",$name,$username,$password,$telephone,$email,$role,$fotoProfil);

    if ($stmt->execute()) {
        $message = 'Registration successful. You may login. ';
        echo '<a href="login.php">LOGIN</a';
    } else {
        $message = 'Registration error: ' . $conn->error;
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h2>Register</h2>
    <p><?php echo $message; ?></p><p><?php echo $pwMsg; ?></p>
    <form method="post">
        <label>Full Name</label><input name="name" required>
        <label>Username</label><input name="username" required>
        <label>Telephone</label><input name="telephone" required>
        <label>Email</label><input name="email" required>
        <label>Password</label><input name="password" type="password" required>
        <label>Repeat Password</label><input name="rep-password" type="password" required>
        <button type="submit">Register</button>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php';?>
