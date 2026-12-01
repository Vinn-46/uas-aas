<?php
require_once __DIR__ . '/../model/PenggunaModel.php';

class AuthController {
    private $conn;
    private $penggunaModel;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
        $this->penggunaModel = new PenggunaModel($conn);
    }

    public function halamanLogin() {
        require __DIR__ . '/../views/auth/login.php';
    }

    public function prosesLogin() {
        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            echo 'Token keamanan tidak valid.';
            exit;
        }

        if (!cekBatasLogin()) {
            echo 'Terlalu banyak percobaan login gagal. Coba lagi 15 menit lagi.';
            exit;
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = $this->penggunaModel->cariUntukLogin($username);

        // Pesan error disamakan agar tidak membocorkan username mana yang terdaftar
        if ($user === null || !password_verify($password, $user['password'])) {
            catatLoginGagal();
            simpanLog($this->conn, 'LOGIN_GAGAL', 'pengguna', 'Username: ' . $username);
            echo 'Username atau password salah.';
            exit;
        }

        // Login sukses: cegah Session Fixation & reset hitungan gagal
        resetLoginGagal();
        session_regenerate_id(true);
        resetTokenCsrf();

        $_SESSION['user'] = [
            'id'       => (int) $user['id'],
            'nama'     => $user['nama'],
            'username' => $user['username'],
            'role'     => $user['role'],
        ];
        $_SESSION['last_activity'] = time();

        simpanLog($this->conn, 'LOGIN_SUKSES', 'pengguna', 'Login berhasil');
        header('Location: /aas-shop/public/katalog');
        exit;
    }

    public function prosesRegister() {
        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            echo 'Token keamanan tidak valid.';
            exit;
        }

        $nama     = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $noTelp   = trim($_POST['no_telp'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($nama === '' || $username === '' || strlen($password) < 8) {
            echo 'Data tidak lengkap atau password kurang dari 8 karakter.';
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo 'Format email tidak valid.';
            exit;
        }

        $idBaru = $this->penggunaModel->register($nama, $username, $email, $noTelp, $password);
        if ($idBaru === false) {
            echo 'Registrasi gagal. Username atau email mungkin sudah digunakan.';
            exit;
        }

        simpanLog($this->conn, 'REGISTER', 'pengguna', 'User baru terdaftar', $idBaru);
        header('Location: /aas-shop/public/login');
        exit;
    }

    public function prosesLogout() {
        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            echo 'Token keamanan tidak valid.';
            exit;
        }

        simpanLog($this->conn, 'LOGOUT', 'pengguna', 'User logout');
        $_SESSION = [];
        session_destroy();
        header('Location: /aas-shop/public/login');
        exit;
    }
}