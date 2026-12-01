<?php
require_once __DIR__ . '/../model/KategoriModel.php';
require_once __DIR__ . '/../model/TokoModel.php';
require_once __DIR__ . '/../model/BarangModel.php';

class MasterController {
    private $conn;
    private $kategoriModel;
    private $tokoModel;
    private $barangModel;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
        $this->kategoriModel = new KategoriModel($conn);
        $this->tokoModel     = new TokoModel($conn);
        $this->barangModel   = new BarangModel($conn);
    }

    // Khusus Admin
    public function simpanKategori() {
        cekRoleUser('admin');

        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            echo 'Token keamanan tidak valid.';
            exit;
        }

        $nama = trim($_POST['nama_kategori'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if ($nama === '') {
            echo 'Nama kategori wajib diisi.';
            exit;
        }

        if ($this->kategoriModel->tambah($nama, $deskripsi)) {
            simpanLog($this->conn, 'TAMBAH_KATEGORI', 'kategori', 'Kategori: ' . $nama);
            header('Location: /aas-shop/public/master/kategori');
            exit;
        }

        echo 'Gagal menyimpan kategori.';
    }

    // Khusus Penjual / Admin
    public function simpanBarang() {
        cekRoleUser(['penjual', 'admin']);

        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            echo 'Token keamanan tidak valid.';
            exit;
        }

        $userId     = (int) $_SESSION['user']['id'];
        $tokoId     = (int) ($_POST['toko_id'] ?? 0);
        $kategoriId = (int) ($_POST['kategori_id'] ?? 0);
        $nama       = trim($_POST['nama_barang'] ?? '');
        $deskripsi  = trim($_POST['deskripsi'] ?? '');
        $hargaBeli  = (int) ($_POST['harga_beli'] ?? -1);
        $hargaJual  = (int) ($_POST['harga_jual'] ?? -1);
        $stok       = (int) ($_POST['stok'] ?? -1);
        $isPo       = isset($_POST['is_preorder']) ? 1 : 0;
        $estimasiPo = (int) ($_POST['estimasi_po'] ?? 0);

        // Anti-IDOR: penjual hanya boleh menambah barang ke tokonya sendiri
        if ($_SESSION['user']['role'] === 'penjual') {
            if (!$this->tokoModel->cekPemilikToko($tokoId, $userId)) {
                http_response_code(403);
                echo 'Anda tidak berhak menambah barang ke toko ini.';
                exit;
            }
        }

        if ($nama === '' || $hargaBeli < 0 || $hargaJual < 0 || $stok < 0) {
            echo 'Data barang atau harga/stok tidak valid.';
            exit;
        }

        // Upload gambar barang secara aman
        $folderBarang = __DIR__ . '/../../public/uploads/barang';
        $hasilUpload = uploadGambarAman($_FILES['gambar_barang'] ?? [], $folderBarang);

        if (!$hasilUpload['sukses']) {
            echo $hasilUpload['pesan'];
            exit;
        }

        $idBarang = $this->barangModel->tambah(
            $kategoriId,
            $tokoId,
            $nama,
            $deskripsi,
            $hargaBeli,
            $hargaJual,
            $stok,
            $hasilUpload['nama_file'],
            $isPo,
            $estimasiPo
        );

        if ($idBarang === false) {
            echo 'Gagal menyimpan barang.';
            exit;
        }

        simpanLog($this->conn, 'TAMBAH_BARANG', 'barang', 'Barang ID ' . $idBarang);
        header('Location: /aas-shop/public/master/barang');
        exit;
    }
}