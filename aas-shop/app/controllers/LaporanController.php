<?php
use Dompdf\Dompdf;

class LaporanController {
    private $conn;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    public function cetakPdf() {
        cekRoleUser(['admin', 'penjual']);

        $role   = $_SESSION['user']['role'];
        $userId = (int) $_SESSION['user']['id'];

        try {
            if ($role === 'admin') {
                $sql = "SELECT t.nomor_nota, t.tanggal_beli, t.total_bayar, t.status_pembayaran, p.nama AS nama_pembeli
                        FROM transaksi t
                        INNER JOIN pengguna p ON t.pengguna_id = p.id
                        WHERE t.status_pembayaran = 'lunas'
                        ORDER BY t.tanggal_beli DESC";
                $stmt = $this->conn->prepare($sql);
            } else {
                // Penjual hanya boleh mencetak transaksi yang melibatkan tokonya
                $sql = "SELECT DISTINCT t.nomor_nota, t.tanggal_beli, t.total_bayar, t.status_pembayaran, p.nama AS nama_pembeli
                        FROM transaksi t
                        INNER JOIN pengguna p ON t.pengguna_id = p.id
                        INNER JOIN detail_transaksi dt ON t.id = dt.transaksi_id
                        INNER JOIN barang b ON dt.barang_id = b.id
                        INNER JOIN toko tk ON b.toko_id = tk.id
                        WHERE tk.pemilik_toko_id = ? AND t.status_pembayaran = 'lunas'
                        ORDER BY t.tanggal_beli DESC";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("i", $userId);
            }

            $stmt->execute();
            $dataLaporan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            error_log("Error cetakPdf: " . $e->getMessage());
            echo 'Gagal memuat data laporan.';
            exit;
        }

        // Susun HTML dan wajib escape semua data dari DB menggunakan san()
        $html = '<h2>Laporan Penjualan</h2>';
        $html .= '<table border="1" cellpadding="6" cellspacing="0" width="100%">';
        $html .= '<tr><th>No. Nota</th><th>Tanggal</th><th>Pembeli</th><th>Total</th></tr>';

        foreach ($dataLaporan as $row) {
            $html .= '<tr>';
            $html .= '<td>' . san($row['nomor_nota']) . '</td>';
            $html .= '<td>' . san($row['tanggal_beli']) . '</td>';
            $html .= '<td>' . san($row['nama_pembeli']) . '</td>';
            $html .= '<td>Rp ' . number_format((int) $row['total_bayar'], 0, ',', '.') . '</td>';
            $html .= '</tr>';
        }
        $html .= '</table>';

        simpanLog($this->conn, 'CETAK_LAPORAN', 'transaksi', 'Cetak laporan penjualan PDF');

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('laporan-penjualan.pdf', ['Attachment' => true]);
        exit;
    }
}