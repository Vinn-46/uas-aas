<?php
require_once __DIR__ . '/../model/PenggunaModel.php';
require_once __DIR__ . '/../model/TokoModel.php';

class AuthController {
    private $conn;
    private $penggunaModel;
    private $tokoModel;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
        $this->penggunaModel = new PenggunaModel($conn);
        $this->tokoModel     = new TokoModel($conn);
    }

    public function halamanLogin() {
        cekSudahLogin();
        global $baseUrl, $currentUser, $cartCount, $flash;
        require __DIR__ . '/../views/auth/login.php';
    }

    public function prosesLogin() {
        global $baseUrl, $currentUser, $cartCount, $flash;

        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            exit;
        }

        if (!cekBatasLogin()) {
            $error = 'Terlalu banyak percobaan login gagal. Coba lagi dalam 15 menit.';
            $oldInput = ['username' => $_POST['username'] ?? ''];
            require __DIR__ . '/../views/auth/login.php';
            exit;
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = $this->penggunaModel->cariUntukLogin($username);

        if ($user === null || !password_verify($password, $user['password'])) {
            catatLoginGagal();
            simpanLog($this->conn, 'LOGIN_GAGAL', 'pengguna', 'Username: ' . $username);
            $error = 'Username atau password salah.';
            $oldInput = ['username' => $username];
            require __DIR__ . '/../views/auth/login.php';
            exit;
        }

        resetLoginGagal();
        session_regenerate_id(true);
        resetTokenCsrf();

        $_SESSION['user'] = [
            'id'          => (int) $user['id'],
            'nama'        => $user['nama'],
            'username'    => $user['username'],
            'role'        => $user['role'],
            'saldo'       => (int) $user['saldo'],
            'foto_profil' => $user['foto_profil'] ?? '',
        ];
        $_SESSION['last_activity'] = time();

        simpanLog($this->conn, 'LOGIN_SUKSES', 'pengguna', 'Login berhasil');
        header('Location: /aas-shop/public/dashboard');
        exit;
    }

    public function halamanRegister() {
        cekSudahLogin();
        global $baseUrl, $currentUser, $cartCount, $flash;
        require __DIR__ . '/../views/auth/register.php';
    }

    public function prosesRegister() {
        global $baseUrl, $currentUser, $cartCount, $flash;

        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            exit;
        }

        $nama            = trim($_POST['nama'] ?? '');
        $username        = trim($_POST['username'] ?? '');
        $email           = trim($_POST['email'] ?? '');
        $noTelp          = trim($_POST['no_telp'] ?? '');
        $roleInput       = $_POST['role'] ?? 'customer';
        $namaToko        = trim($_POST['nama_toko'] ?? '');
        $password        = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        // Petakan role dari form register.php ke ENUM database (pembeli / penjual)
        $roleDb = 'pembeli';
        if ($roleInput === 'pegawai') {
            $roleDb = 'penjual';
        }

        $errors = [];
        if ($nama === '' || $username === '') {
            $errors[] = 'Nama dan username wajib diisi.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }
        if ($roleDb === 'penjual' && $namaToko === '') {
            $errors[] = 'Nama toko wajib diisi untuk penjual.';
        }

        if (!empty($errors)) {
            $oldInput = $_POST;
            require __DIR__ . '/../views/auth/register.php';
            exit;
        }

        $idBaru = $this->penggunaModel->registerDenganRole(
            $nama,
            $username,
            $email,
            $noTelp,
            $password,
            $roleDb
        );

        if ($idBaru === false) {
            $errors[] = 'Registrasi gagal. Username atau email mungkin sudah digunakan.';
            $oldInput = $_POST;
            require __DIR__ . '/../views/auth/register.php';
            exit;
        }

        // Jika daftar sebagai penjual, otomatis buatkan toko
        if ($roleDb === 'penjual') {
            $this->tokoModel->tambah($namaToko, $idBaru);
        }

        simpanLog($this->conn, 'REGISTER', 'pengguna', 'User baru terdaftar', $idBaru);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Pendaftaran berhasil. Silakan masuk.'];
        header('Location: /aas-shop/public/login');
        exit;
    }

    public function prosesLogout() {
        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            exit;
        }

        simpanLog($this->conn, 'LOGOUT', 'pengguna', 'User logout');
        $_SESSION = [];
        session_destroy();
        header('Location: /aas-shop/public/login');
        exit;
    }

    public function halamanLupaPassword() {
        global $baseUrl, $currentUser, $cartCount, $flash;
        require __DIR__ . '/../views/auth/forgot_password.php';
    }
}