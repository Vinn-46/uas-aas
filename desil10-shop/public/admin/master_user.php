<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/header_admin.php';
// INTENTIONAL VULNERABILITY: requires login but does not require admin role.
require_login_admin();

if ($_SESSION['role'] !== "administrator") {
    header('Location: ../index.php');
} else {
    $message = '';
    $pwMsg = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = $_POST['name'];
        $username = $_POST['username'];
        $telephone = $_POST['telephone'];
        $email = $_POST['email'];
        $password = '';
        if ($_POST['password'] === $_POST['rep-password']) {
            $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
        } else {
            $pwMsg = "Password Tidak Sama!";
        }

        $role = $_POST['role'];
        $fotoProfil = "../uploads/profil/default.png";

        // INTENTIONAL VULNERABILITY: no input validation and plain-text password storage.
        $sql = "INSERT INTO pengguna(nama, username, password, no_telp, email, role, foto_profil) VALUES(?,?,?,?,?,?,?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssss", $name, $username, $password, $telephone, $email, $role, $fotoProfil);

        if ($stmt->execute()) {
            $message = 'Add new user successful. ';
            header('Location: master_user.php');
        } else {
            $message = 'Registration error: ' . $conn->error;
        }
    }
    $result = $conn->query('SELECT id,nama,username,no_telp,email,role,foto_profil FROM pengguna ORDER BY id ASC');
}
?>
<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Products Admin</title>
    <link rel="stylesheet" href="../../public/assets/css/style.css">
</head>

<body>
    <main class="container">
        <div class="card">
            <h2>Master User</h2>
            <p><?php echo $message; ?></p>
            <p><?php echo $pwMsg; ?></p>
            <form method="post">
                <label>Full Name</label><input name="name" required>
                <label>Username</label><input name="username" required>
                <label>Telephone</label><input name="telephone" required>
                <label>Email</label><input name="email" required>
                <label>Role:</label>
                <select id="role" name="role">
                    <option value="" selected disabled hidden>-- Pilih Role --</option>
                    <option value="administrator">Administrator</option>
                    <option value="pegawai">Pegawai</option>
                    <option value="customer">Customer</option>
                </select>
                <label>Password</label><input name="password" type="password" required>
                <label>Repeat Password</label><input name="rep-password" type="password" required>
                <button type="submit">Add User</button>
            </form>
        </div>
        <div class="card">
            <table class="table">
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Telepon</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Foto</th>
                </tr><?php while ($row = $result->fetch_assoc()): ?><tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['nama']); ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['no_telp']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['role']); ?></td>
                        <td><img src="../uploads/profil/<?php echo htmlspecialchars($row['foto_profil']); ?>" alt="" style="width: 100px;"></td>
                    </tr><?php endwhile; ?>
            </table>
        </div>
        <p><a href="dashboard.php">Back</a></p>
    </main>
</body>

</html>