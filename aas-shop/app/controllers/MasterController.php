<?php
require_once __DIR__ . '/../model/KategoriModel.php';
require_once __DIR__ . '/../model/TokoModel.php';
require_once __DIR__ . '/../model/BarangModel.php';
require_once __DIR__ . '/../model/AlamatModel.php';
require_once __DIR__ . '/../model/AuditLogsModel.php';

class MasterController {
    private $conn;
    private $kategoriModel;
    private $tokoModel;
    private $barangModel;
    private $alamatModel;
    private $auditModel;

    public function __construct(mysqli $conn) {
        $this->conn          = $conn;
        $this->kategoriModel = new KategoriModel($conn);
        $this->tokoModel     = new TokoModel($conn);
        $this->barangModel   = new BarangModel($conn);
        $this->alamatModel   = new AlamatModel($conn);
        $this->auditModel    = new AuditLogModel($conn);
    }

    // 1. Dashboard (GET /dashboard)
    public function dashboard() {
        cekLogin();
        global $baseUrl, $currentUser, $cartCount, $flash;

        $role   = $_SESSION['user']['role'];
        $userId = (int) $_SESSION['user']['id'];

        $stats = [];
        $recentTransactions = [];
        $recentLogs = [];

        try {
            if ($role === 'admin' || $role === 'penjual') {
                // Ambil ringkasan transaksi & barang
                $resTrx = $this->conn->query("SELECT COUNT(*) AS total FROM transaksi");
                $stats['total_transaksi'] = (int) ($resTrx->fetch_assoc()['total'] ?? 0);

                $resPending = $this->conn->query("SELECT COUNT(*) AS total FROM transaksi WHERE status_pembayaran = 'pending'");
                $stats['menunggu_verifikasi'] = (int) ($resPending->fetch_assoc()['total'] ?? 0);

                $resBrg = $this->conn->query("SELECT COUNT(*) AS total FROM barang");
                $stats['total_barang'] = (int) ($resBrg->fetch_assoc()['total'] ?? 0);

                $resOmzet = $this->conn->query("SELECT COALESCE(SUM(total_bayar), 0) AS total FROM transaksi WHERE status_pembayaran = 'lunas'");
                $stats['total_pendapatan'] = (int) ($resOmzet->fetch_assoc()['total'] ?? 0);

                $stmt = $this->conn->prepare("SELECT * FROM transaksi ORDER BY id DESC LIMIT 5");
                $stmt->execute();
                $recentTransactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                if ($role === 'admin') {
                    $recentLogs = $this->auditModel->ambilTerbaru(5);
                }
            } else {
                // Ringkasan untuk pembeli
                $stmtP = $this->conn->prepare("SELECT COUNT(*) AS total FROM transaksi WHERE pengguna_id = ?");
                $stmtP->bind_param("i", $userId);
                $stmtP->execute();
                $stats['total_pesanan'] = (int) ($stmtP->get_result()->fetch_assoc()['total'] ?? 0);
                $stmtP->close();

                $stmtM = $this->conn->prepare("SELECT COUNT(*) AS total FROM transaksi WHERE pengguna_id = ? AND status_pembayaran = 'pending'");
                $stmtM->bind_param("i", $userId);
                $stmtM->execute();
                $stats['menunggu_pembayaran'] = (int) ($stmtM->get_result()->fetch_assoc()['total'] ?? 0);
                $stmtM->close();

                $stmtT = $this->conn->prepare("SELECT * FROM transaksi WHERE pengguna_id = ? ORDER BY id DESC LIMIT 5");
                $stmtT->bind_param("i", $userId);
                $stmtT->execute();
                $recentTransactions = $stmtT->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmtT->close();
            }
        } catch (mysqli_sql_exception $e) {
            error_log("Error dashboard: " . $e->getMessage());
        }

        require __DIR__ . '/../views/dashboard.php';
    }

    // 2. Katalog & Daftar Barang (GET / dan GET /master/barang)
    public function katalog() {
        global $baseUrl, $currentUser, $cartCount, $flash;

        $barangList   = $this->barangModel->ambilKatalog();
        $kategoriList = $this->kategoriModel->ambilSemua();
        $filters = [
            'q'           => $_GET['q'] ?? '',
            'kategori_id' => $_GET['kategori_id'] ?? '',
            'po'          => $_GET['po'] ?? '',
        ];

        require __DIR__ . '/../views/master/barang_list.php';
    }

    // 3. Form Tambah / Edit Barang (GET /master/barang/form)
    public function formBarang() {
        cekRoleUser(['penjual', 'admin']);
        global $baseUrl, $currentUser, $cartCount, $flash;

        $userId = (int) $_SESSION['user']['id'];
        $kategoriList = $this->kategoriModel->ambilSemua();
        $tokoList = $this->tokoModel->ambilByPemilik($userId);

        $barang = [];
        if (isset($_GET['id'])) {
            $idBarang = (int) $_GET['id'];
            $stmt = $this->conn->prepare("SELECT * FROM barang WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $idBarang);
            $stmt->execute();
            $barang = $stmt->get_result()->fetch_assoc() ?: [];
            $stmt->close();
        }

        require __DIR__ . '/../views/master/barang_form.php';
    }

    // 4. Halaman Kategori (GET /master/kategori)
    public function halamanKategori() {
        cekRoleUser(['penjual', 'admin']);
        global $baseUrl, $currentUser, $cartCount, $flash;

        $kategoriList = $this->kategoriModel->ambilSemua();
        require __DIR__ . '/../views/master/kategori.php';
    }

    // 5. Halaman Master User (GET /master/users)
    public function halamanUsers() {
        cekRoleUser('admin');
        global $baseUrl, $currentUser, $cartCount, $flash;

        $stmt = $this->conn->prepare("SELECT id, nama, username, email, no_telp, role, saldo FROM pengguna ORDER BY id DESC");
        $stmt->execute();
        $userList = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $filters = [
            'q'    => $_GET['q'] ?? '',
            'role' => $_GET['role'] ?? '',
        ];

        require __DIR__ . '/../views/master/user_list.php';
    }

    // 6. Halaman Audit Log (GET /master/audit-log)
    public function halamanAuditLog() {
        cekRoleUser('admin');
        global $baseUrl, $currentUser, $cartCount, $flash;

        $logs = $this->auditModel->ambilTerbaru(100);
        $filters = [
            'q'          => $_GET['q'] ?? '',
            'aksi'       => $_GET['aksi'] ?? '',
            'start_date' => $_GET['start_date'] ?? '',
            'end_date'   => $_GET['end_date'] ?? '',
        ];

        require __DIR__ . '/../views/master/audit_log.php';
    }

    // 7. Halaman Profil (GET /profil)
    public function halamanProfil() {
        cekLogin();
        global $baseUrl, $currentUser, $cartCount, $flash;

        $userId = (int) $_SESSION['user']['id'];

        $stmt = $this->conn->prepare("SELECT id, nama, username, email, no_telp, role, saldo, foto_profil FROM pengguna WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $alamatList = $this->alamatModel->ambilByUser($userId);
        $tokoList   = $this->tokoModel->ambilByPemilik($userId);
        $tokoInfo   = $tokoList[0] ?? null;

        require __DIR__ . '/../views/master/profil.php';
    }

    // 8. Proses Profil, Alamat, & Ganti Password (POST /profil)
    public function prosesProfil() {
        cekLogin();

        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            exit;
        }

        $userId = (int) $_SESSION['user']['id'];
        $action = $_POST['action'] ?? '';

        if ($action === 'add_alamat') {
            $alamat = trim($_POST['alamat_lengkap'] ?? '');
            if ($alamat !== '' && $this->alamatModel->tambah($userId, $alamat)) {
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Alamat berhasil ditambahkan.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Gagal menambah alamat.'];
            }
        } elseif ($action === 'delete_alamat') {
            $alamatId = (int) ($_POST['alamat_id'] ?? 0);
            if ($this->alamatModel->hapusLunak($alamatId, $userId)) {
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Alamat berhasil dihapus.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Alamat tidak dapat dihapus.'];
            }
        } elseif ($action === 'update_profile') {
            $nama   = trim($_POST['nama'] ?? '');
            $email  = trim($_POST['email'] ?? '');
            $noTelp = trim($_POST['no_telp'] ?? '');

            // Cek apakah ada upload foto_profil baru
            $namaFileFoto = null;
            if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
                $folderProfil = __DIR__ . '/../../public/uploads/profil';
                $hasil = uploadGambarAman($_FILES['foto_profil'], $folderProfil);
                if (!$hasil['sukses']) {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => $hasil['pesan']];
                    header('Location: /aas-shop/public/profil');
                    exit;
                }
                $namaFileFoto = '/aas-shop/public/uploads/profil/' . $hasil['nama_file'];
            }

            if ($namaFileFoto !== null) {
                $stmt = $this->conn->prepare("UPDATE pengguna SET nama = ?, email = ?, no_telp = ?, foto_profil = ? WHERE id = ?");
                $stmt->bind_param("ssssi", $nama, $email, $noTelp, $namaFileFoto, $userId);
                $_SESSION['user']['foto_profil'] = $namaFileFoto;
            } else {
                $stmt = $this->conn->prepare("UPDATE pengguna SET nama = ?, email = ?, no_telp = ? WHERE id = ?");
                $stmt->bind_param("sssi", $nama, $email, $noTelp, $userId);
            }

            $stmt->execute();
            $stmt->close();
            $_SESSION['user']['nama'] = $nama;
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Profil berhasil diperbarui.'];
        } elseif ($action === 'change_password') {
            $pwLama = $_POST['current_password'] ?? '';
            $pwBaru = $_POST['new_password'] ?? '';
            $pwKonf = $_POST['confirm_password'] ?? '';

            $stmt = $this->conn->prepare("SELECT password FROM pengguna WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row || !password_verify($pwLama, $row['password'])) {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Password lama salah.'];
            } elseif (strlen($pwBaru) < 8 || $pwBaru !== $pwKonf) {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Password baru minimal 8 karakter dan harus cocok.'];
            } else {
                $hashBaru = password_hash($pwBaru, PASSWORD_DEFAULT);
                $stmtUp = $this->conn->prepare("UPDATE pengguna SET password = ? WHERE id = ?");
                $stmtUp->bind_param("si", $hashBaru, $userId);
                $stmtUp->execute();
                $stmtUp->close();
                simpanLog($this->conn, 'UBAH_PASSWORD', 'pengguna', 'User mengubah password');
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Password berhasil diubah.'];
            }
        }

        header('Location: /aas-shop/public/profil');
        exit;
    }
}