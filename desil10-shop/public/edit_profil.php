<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$uid = (int)$_SESSION['user_id'];

$sql = "SELECT nama, username, email, no_telp, foto_profil, password FROM pengguna WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $uid);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = '';
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
    }

    if ($action == 'profile') {

        $nama = '';
        $email = '';
        $telp = '';
        if (isset($_POST['nama'])) {
            $nama = trim($_POST['nama']);
        }
        if (isset($_POST['email'])) {
            $email = strtolower(trim($_POST['email']));
        }
        if (isset($_POST['no_telp'])) {
            $telp = trim($_POST['no_telp']);
        }

        $err = '';

        if ($nama == '' || strlen($nama) > 45) {
            $err = 'Name is required (max 45 characters).';
        } elseif (strlen($email) > 45 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = 'Invalid email address.';
        } elseif (!preg_match('/^[0-9]{8,15}$/', $telp)) {
            $err = 'Phone number must be 8-15 digits.';
        } else {
            $sql = "SELECT id FROM pengguna WHERE email=? AND id<>?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $email, $uid);
            $stmt->execute();
            $check = $stmt->get_result();
            if ($check->num_rows > 0) {
                $err = 'Email is already used.';
            }
        }

        $newPhoto = $user['foto_profil'];

        if ($err == '' && isset($_FILES['foto_profil']) && $_FILES['foto_profil']['name']) {

            if (!$_FILES['foto_profil']['error']) {

                $file_info = getimagesize($_FILES['foto_profil']['tmp_name']);

                if (empty($file_info)) {
                    $err = "The uploaded file doesn't seem to be an image.";
                } else {
                    if ($file_info['mime'] == 'image/jpeg' || $file_info['mime'] == 'image/png') {

                        if ($_FILES['foto_profil']['size'] > 1048000) {
                            $err = "Oops! Your file's size is too large.";
                        } else {
                            $nama_file_baru = "profil" . time() . "_" . basename($_FILES['foto_profil']['name']);
                            $target_path = "uploads/profil/" . $nama_file_baru;

                            if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_path)) {
                                $newPhoto = $nama_file_baru;
                            } else {
                                $err = "Failed to move uploaded file.";
                            }
                        }
                    } else {
                        $err = "Invalid file type! (" . $file_info['mime'] . ")! Only JPEG and PNG are allowed.";
                    }
                }
            } else {
                $err = "Ooops! Your upload triggered the following error: " . $_FILES['foto_profil']['error'];
            }
        }

        if ($err == '') {
            $sql = "UPDATE pengguna SET nama=?, email=?, no_telp=?, foto_profil=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssi", $nama, $email, $telp, $newPhoto, $uid);
            $stmt->execute();

            $_SESSION['name'] = $nama;
            $log_aksi = 'UPDATE_PROFIL';
            $log_tabel = 'pengguna';
            $log_ket = "User #$uid updated profile";
            $sql = "INSERT INTO audit_logs (pengguna_id, aksi, target_table, keterangan, waktu) VALUES (?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isss", $uid, $log_aksi, $log_tabel, $log_ket);
            $stmt->execute();
            $_SESSION['pesan_type'] = 'ok';
            $_SESSION['pesan_text'] = 'Profile updated.';
        } else {
            $_SESSION['pesan_type'] = 'err';
            $_SESSION['pesan_text'] = $err;
        }

        header('Location: edit_profil.php');
        exit;
    }

    if ($action == 'password') {

        $old = '';
        $new = '';
        $confirm = '';
        if (isset($_POST['old_password'])) {
            $old = $_POST['old_password'];
        }
        if (isset($_POST['new_password'])) {
            $new = $_POST['new_password'];
        }
        if (isset($_POST['confirm_password'])) {
            $confirm = $_POST['confirm_password'];
        }

        if (!password_verify($old, $user['password'])) {
            $_SESSION['pesan_type'] = 'err';
            $_SESSION['pesan_text'] = 'Current password is incorrect.';
        } elseif ($new != $confirm) {
            $_SESSION['pesan_type'] = 'err';
            $_SESSION['pesan_text'] = 'New passwords do not match.';
        } elseif (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
            $_SESSION['pesan_type'] = 'err';
            $_SESSION['pesan_text'] = 'Password must be at least 8 characters with letters and numbers.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);

            $sql = "UPDATE pengguna SET password=? WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $hash, $uid);
            $stmt->execute();

            session_regenerate_id(true);
            $log_aksi = 'GANTI_PASSWORD';
            $log_tabel = 'pengguna';
            $log_ket = "User #$uid changed password";
            $sql = "INSERT INTO audit_logs (pengguna_id, aksi, target_table, keterangan, waktu) VALUES (?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isss", $uid, $log_aksi, $log_tabel, $log_ket);
            $stmt->execute();
            $_SESSION['pesan_type'] = 'ok';
            $_SESSION['pesan_text'] = 'Password changed.';
        }

        header('Location: edit_profil.php');
        exit;
    }
}


$foto = trim((string)$user['foto_profil']);
$foto_name = basename($foto);
$foto_src = '';

if (substr($foto, 0, 4) == 'http') {
    $foto_src = $foto;
} elseif ($foto_name != '' && file_exists(__DIR__ . '/uploads/profil/' . $foto_name)) {
    $foto_src = 'uploads/profil/' . $foto_name;
}

// Get the user's active addresses
$sql = "SELECT id, alamat_lengkap FROM alamat WHERE pengguna_id=? AND is_deleted=0 ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $uid);
$stmt->execute();
$result = $stmt->get_result();

$addresses = array();
while ($row = $result->fetch_assoc()) {
    $addresses[] = $row;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h2>Edit Profile</h2>
    <?php
    if (isset($_SESSION['pesan_text'])) {
        if ($_SESSION['pesan_type'] == 'ok') {
            $color = 'green';
        } else {
            $color = 'red';
        }
        echo '<p style="color:' . $color . '">' . $_SESSION['pesan_text'] . '</p>';
        unset($_SESSION['pesan_type']);
        unset($_SESSION['pesan_text']);
    }
    ?>

    <?php if ($foto_src != ''): ?>
        <img src="<?php echo $foto_src; ?>" alt="Profile photo"
             style="width:120px;height:120px;object-fit:cover;border-radius:50%">
    <?php else: ?>
        <p>No profile photo yet.</p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="profile">

        <label>Username (cannot be changed)</label>
        <input value="<?php echo $user['username']; ?>" disabled>

        <label>Name</label>
        <input name="nama" maxlength="45" required value="<?php echo $user['nama']; ?>">

        <label>Email</label>
        <input name="email" type="email" maxlength="45" required value="<?php echo $user['email']; ?>">

        <label>Phone</label>
        <input name="no_telp" maxlength="15" required value="<?php echo $user['no_telp']; ?>">

        <label>Profile photo (JPG/PNG, max 1 MB, optional)</label>
        <input type="file" name="foto_profil" accept="image/jpeg,image/png">

        <button type="submit">Save Profile</button>
    </form>
</div>

<div class="card">
    <h2>Change Password</h2>
    <form method="post">
        <input type="hidden" name="action" value="password">

        <label>Current password</label>
        <input name="old_password" type="password" required>

        <label>New password</label>
        <input name="new_password" type="password" minlength="8" required>

        <label>Confirm new password</label>
        <input name="confirm_password" type="password" minlength="8" required>

        <button type="submit">Change Password</button>
    </form>
</div>

<div class="card">
    <h2>Addresses</h2>

    <?php foreach ($addresses as $a): ?>
        <p>
            <?php echo $a['alamat_lengkap']; ?>
            <a href="alamat.php?edit=<?php echo (int)$a['id']; ?>">Edit</a>
        </p>
    <?php endforeach; ?>

    <?php if (count($addresses) == 0): ?>
        <p>No addresses yet.</p>
    <?php endif; ?>

    <a href="alamat.php">Add / manage addresses</a>
</div>

<p><a href="profil.php">Back</a> | <a href="alamat.php">Manage Addresses</a></p>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>