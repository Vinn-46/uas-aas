<?php
require_once __DIR__ . '/../model/TransaksiModel.php';
require_once __DIR__ . '/../model/BarangModel.php';
require_once __DIR__ . '/../model/AlamatModel.php';

class TransaksiController {
    private $conn;
    private $model;
    private $barangModel;
    private $alamatModel;

    public function __construct(mysqli $conn) {
        $this->conn        = $conn;
        $this->model       = new TransaksiModel($conn);
        $this->barangModel = new BarangModel($conn);
        $this->alamatModel = new AlamatModel($conn);
    }

    public function halamanCheckout() {
        cekLogin();
        global $baseUrl, $currentUser, $cartCount, $flash;

        // Hapus item dari keranjang jika ada ?remove=ID
        if (isset($_GET['remove'])) {
            $hapusId = (int) $_GET['remove'];
            unset($_SESSION['cart'][$hapusId]);
            header('Location: /aas-shop/public/transaksi/checkout');
            exit;
        }

        $userId = (int) $_SESSION['user']['id'];
        $semuaBarang = $this->barangModel->ambilKatalog();
        $alamatList  = $this->alamatModel->ambilByUser($userId);

        // Susun isi keranjang dari $_SESSION['cart'] untuk ditampilkan di checkout.php
        $cartItems = [];
        if (!empty($_SESSION['cart'])) {
            foreach ($semuaBarang as $brg) {
                $id = (int) $brg['id'];
                if (isset($_SESSION['cart'][$id])) {
                    $brg['qty'] = (int) $_SESSION['cart'][$id];
                    $cartItems[] = $brg;
                }
            }
        }

        $activeMenu = 'checkout';
        require __DIR__ . '/../views/transaksi/checkout.php';
    }

    public function prosesCheckout() {
        cekLogin();

        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            exit;
        }

        $userId = (int) $_SESSION['user']['id'];
        $action = $_POST['action'] ?? '';

        // 1. Tambah barang ke keranjang session
        if ($action === 'add_to_cart') {
            $barangId = (int) ($_POST['barang_id'] ?? 0);
            $qty      = (int) ($_POST['qty'] ?? 1);

            if ($barangId > 0 && $qty > 0) {
                if (!isset($_SESSION['cart'][$barangId])) {
                    $_SESSION['cart'][$barangId] = 0;
                }
                $_SESSION['cart'][$barangId] += $qty;
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Barang ditambahkan ke keranjang.'];
            }

            header('Location: /aas-shop/public/transaksi/checkout');
            exit;
        }

        // 2. Submit pesanan (checkout.php mengirim items[barang_id] => qty)
        if ($action === 'submit_order') {
            $alamatId = (int) ($_POST['alamat_id'] ?? 0);
            $jenis    = $_POST['jenis_transaksi'] ?? '';

            if (!in_array($jenis, ['reguler', 'po'], true)) {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Jenis transaksi tidak valid.'];
                header('Location: /aas-shop/public/transaksi/checkout');
                exit;
            }

            // Jika user mengisi alamat_baru (saat belum punya alamat)
            $alamatBaru = trim($_POST['alamat_baru'] ?? '');
            if ($alamatId === 0 && $alamatBaru !== '') {
                $this->alamatModel->tambah($userId, $alamatBaru);
                $alamatTerbaru = $this->alamatModel->ambilByUser($userId);
                if (!empty($alamatTerbaru)) {
                    $alamatId = (int) $alamatTerbaru[0]['id'];
                }
            }

            $items = [];
            $postItems = $_POST['items'] ?? [];
            if (is_array($postItems)) {
                foreach ($postItems as $barangId => $qty) {
                    $items[] = [
                        'barang_id' => (int) $barangId,
                        'jumlah'    => (int) $qty,
                    ];
                }
            }

            $transaksiId = $this->model->buatTransaksi($userId, $alamatId, $jenis, $items);

            if ($transaksiId === false) {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Checkout gagal. Periksa alamat atau stok barang.'];
                header('Location: /aas-shop/public/transaksi/checkout');
                exit;
            }

            unset($_SESSION['cart']);
            simpanLog($this->conn, 'CHECKOUT', 'transaksi', 'Membuat transaksi ID ' . $transaksiId);
            header('Location: /aas-shop/public/transaksi/nota?id=' . $transaksiId);
            exit;
        }

        header('Location: /aas-shop/public/transaksi/checkout');
        exit;
    }
}