<?php
require_once __DIR__ . '/../model/AlamatModel.php';

class AlamatController {
    private $conn;
    private $alamatModel;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
        $this->alamatModel = new AlamatModel($conn);
    }

    public function tambahAlamat() {
        cekLogin();

        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            echo 'Token keamanan tidak valid.';
            exit;
        }

        $userId = (int) $_SESSION['user']['id'];
        $alamat = trim($_POST['alamat_lengkap'] ?? '');

        if ($alamat === '') {
            echo 'Alamat tidak boleh kosong.';
            exit;
        }

        if ($this->alamatModel->tambah($userId, $alamat)) {
            simpanLog($this->conn, 'TAMBAH_ALAMAT', 'alamat', 'Tambah alamat baru');
            header('Location: /aas-shop/public/alamat');
            exit;
        }

        echo 'Gagal menambah alamat.';
    }

    public function hapusAlamat() {
        cekLogin();

        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            echo 'Token keamanan tidak valid.';
            exit;
        }

        $userId   = (int) $_SESSION['user']['id'];
        $alamatId = (int) ($_POST['alamat_id'] ?? 0);

        if ($this->alamatModel->hapusLunak($alamatId, $userId)) {
            simpanLog($this->conn, 'HAPUS_ALAMAT', 'alamat', 'Hapus alamat ID ' . $alamatId);
            header('Location: /aas-shop/public/alamat');
            exit;
        }

        echo 'Alamat tidak ditemukan atau tidak berhak dihapus.';
    }
}