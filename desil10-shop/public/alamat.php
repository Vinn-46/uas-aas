<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = '';
    $id = 0;
    $alamat = '';
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
    }
    if (isset($_POST['id'])) {
        $id = (int)$_POST['id'];
    }
    if (isset($_POST['alamat_lengkap'])) {
        $alamat = trim($_POST['alamat_lengkap']);
    }

    if ($action == 'add') {

        if (strlen($alamat) < 10 || strlen($alamat) > 500) {
            $_SESSION['pesan_type'] = 'err';
            $_SESSION['pesan_text'] = 'Address must be 10-500 characters.';
        } else {
            $sql = "INSERT INTO alamat (alamat_lengkap, is_deleted, pengguna_id) VALUES (?, 0, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $alamat, $uid);
            $stmt->execute();

            $new_id = $conn->insert_id;
            $log_aksi = 'TAMBAH_ALAMAT';
            $log_tabel = 'alamat';
            $log_ket = "User #$uid added address #$new_id";
            $sql = "INSERT INTO audit_logs (pengguna_id, aksi, target_table, keterangan, waktu) VALUES (?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isss", $uid, $log_aksi, $log_tabel, $log_ket);
            $stmt->execute();
            $_SESSION['pesan_type'] = 'ok';
            $_SESSION['pesan_text'] = 'Address added.';
        }
    }

    if ($action == 'update') {

        if (strlen($alamat) < 10 || strlen($alamat) > 500) {
            $_SESSION['pesan_type'] = 'err';
            $_SESSION['pesan_text'] = 'Address must be 10-500 characters.';
        } else {
            $sql = "SELECT id FROM alamat WHERE id=? AND pengguna_id=? AND is_deleted=0";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $id, $uid);
            $stmt->execute();
            $check = $stmt->get_result();

            if ($check->num_rows == 0) {
                $_SESSION['pesan_type'] = 'err';
                $_SESSION['pesan_text'] = 'Could not update the address.';
            } else {
                $sql = "UPDATE alamat SET is_deleted=1 WHERE id=? AND pengguna_id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ii", $id, $uid);
                $stmt->execute();

                $sql = "INSERT INTO alamat (alamat_lengkap, is_deleted, pengguna_id) VALUES (?, 0, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $alamat, $uid);
                $stmt->execute();

                $new_id = $conn->insert_id;
                $log_aksi = 'EDIT_ALAMAT';
                $log_tabel = 'alamat';
                $log_ket = "User #$uid replaced address #$id with #$new_id";
                $sql = "INSERT INTO audit_logs (pengguna_id, aksi, target_table, keterangan, waktu) VALUES (?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isss", $uid, $log_aksi, $log_tabel, $log_ket);
                $stmt->execute();
                $_SESSION['pesan_type'] = 'ok';
                $_SESSION['pesan_text'] = 'Address updated.';
            }
        }
    }

    if ($action == 'delete') {

        $sql = "UPDATE alamat SET is_deleted=1 WHERE id=? AND pengguna_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $id, $uid);
        $stmt->execute();

        $log_aksi = 'HAPUS_ALAMAT';
        $log_tabel = 'alamat';
        $log_ket = "User #$uid deleted address #$id";
        $sql = "INSERT INTO audit_logs (pengguna_id, aksi, target_table, keterangan, waktu) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isss", $uid, $log_aksi, $log_tabel, $log_ket);
        $stmt->execute();
        $_SESSION['pesan_type'] = 'ok';
        $_SESSION['pesan_text'] = 'Address deleted.';
    }

    header('Location: alamat.php');
    exit;
}

$sql = "SELECT id, alamat_lengkap FROM alamat WHERE pengguna_id=? AND is_deleted=0 ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $uid);
$stmt->execute();
$result = $stmt->get_result();

$rows = array();
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

$edit_id = 0;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
}

$edit_row = null;
foreach ($rows as $r) {
    if ((int)$r['id'] == $edit_id) {
        $edit_row = $r;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <?php if ($edit_row): ?>
        <h2>Edit Address</h2>
    <?php else: ?>
        <h2>Add Address</h2>
    <?php endif; ?>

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

    <form method="post">

        <?php if ($edit_row): ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?php echo (int)$edit_row['id']; ?>">
        <?php else: ?>
            <input type="hidden" name="action" value="add">
        <?php endif; ?>

        <textarea name="alamat_lengkap" maxlength="500" required
                  placeholder="Street, number, city, province, postal code"><?php
            if ($edit_row) {
                echo $edit_row['alamat_lengkap'];
            }
        ?></textarea>

        <?php if ($edit_row): ?>
            <button type="submit">Update</button>
            <a href="alamat.php">Cancel</a>
        <?php else: ?>
            <button type="submit">Add</button>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h2>My Addresses</h2>
    <table class="table">
        <tr>
            <th>Address</th>
            <th>Action</th>
        </tr>

        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?php echo $r['alamat_lengkap']; ?></td>
                <td>
                    <a href="alamat.php?edit=<?php echo (int)$r['id']; ?>">Edit</a>

                    <form method="post" style="display:inline" onsubmit="return confirm('Delete this address?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                        <button type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>

        <?php if (count($rows) == 0): ?>
            <tr>
                <td colspan="2">No addresses yet.</td>
            </tr>
        <?php endif; ?>
    </table>
</div>

<p><a href="profil.php">Back</a> | <a href="edit_profil.php">Edit Profile</a></p>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>