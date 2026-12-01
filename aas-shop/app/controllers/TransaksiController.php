<?php
require_once __DIR__ . '/../model/TransaksiModel.php';

class TransaksiController {
    private $conn;
    private $model;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
        $this->model = new TransaksiModel($conn);
    }

    public function prosesCheckout() {
        cekLogin();

        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            echo 'Token keamanan tidak valid.';
            exit;
        }

        $userId   = (int) $_SESSION['user']['id'];
        $alamatId = (int) ($_POST['alamat_id'] ?? 0);
        $jenis    = $_POST['jenis_transaksi'] ?? '';

        if (!in_array($jenis, ['reguler', 'po'], true)) {
            echo 'Jenis transaksi tidak valid.';
            exit;
        }

        $items = [];
        $daftarBarang = $_POST['barang_id'] ?? [];
        $daftarJumlah = $_POST['jumlah'] ?? [];

        if (is_array($daftarBarang) && is_array($daftarJumlah)) {
            foreach ($daftarBarang as $index => $idBarang) {
                $items[] = [
                    'barang_id' => (int) $idBarang,
                    'jumlah'    => (int) ($daftarJumlah[$index] ?? 0),
                ];
            }
        }

        $transaksiId = $this->model->buatTransaksi($userId, $alamatId, $jenis, $items);

        if ($transaksiId === false) {
            echo 'Checkout gagal. Periksa alamat atau stok barang.';
            exit;
        }

        simpanLog($this->conn, 'CHECKOUT', 'transaksi', 'Membuat transaksi ID ' . $transaksiId);
        header('Location: /aas-shop/public/detail-nota?id=' . $transaksiId);
        exit;
    }

    public function prosesBayar() {
        cekLogin();

        if (!cekCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            echo 'Token keamanan tidak valid.';
            exit;
        }

        $userId      = (int) $_SESSION['user']['id'];
        $transaksiId = (int) ($_POST['transaksi_id'] ?? 0);

        $berhasil = $this->model->bayarDenganSaldo($transaksiId, $userId);

        if (!$berhasil) {
            echo 'Pembayaran gagal. Saldo tidak cukup atau transaksi tidak valid.';
            exit;
        }

        simpanLog($this->conn, 'PEMBAYARAN', 'transaksi', 'Bayar transaksi ID ' . $transaksiId);
        header('Location: /aas-shop/public/detail-nota?id=' . $transaksiId);
        exit;
    }
}