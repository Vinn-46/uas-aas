<?php
class BarangModel {
    private $conn;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    public function ambilKatalog() {
        try {
            $sql = "SELECT b.*, k.nama_kategori, t.nama_toko
                    FROM barang b
                    INNER JOIN kategori k ON b.kategori_id = k.id
                    INNER JOIN toko t ON b.toko_id = t.id
                    ORDER BY b.id DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $data;
        } catch (mysqli_sql_exception $e) {
            error_log("Error ambilKatalog: " . $e->getMessage());
            return [];
        }
    }

    public function tambah($kategoriId, $tokoId, $nama, $deskripsi, $hargaBeli, $hargaJual, $stok, $gambar, $isPo, $estimasiPo) {
        try {
            $sql = "INSERT INTO barang
                    (kategori_id, toko_id, nama_barang, deskripsi, harga_beli, harga_jual, stok, gambar_barang, is_preorder, estimasi_po)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param(
                "iissiiisii",
                $kategoriId,
                $tokoId,
                $nama,
                $deskripsi,
                $hargaBeli,
                $hargaJual,
                $stok,
                $gambar,
                $isPo,
                $estimasiPo
            );
            $stmt->execute();
            $idBaru = $this->conn->insert_id;
            $stmt->close();
            return $idBaru;
        } catch (mysqli_sql_exception $e) {
            error_log("Error tambah barang: " . $e->getMessage());
            return false;
        }
    }

    // Anti-IDOR: hapus hanya jika barang berada di toko milik userId
    public function hapusMilikPenjual($barangId, $userId) {
        try {
            $sql = "DELETE b FROM barang b
                    INNER JOIN toko t ON b.toko_id = t.id
                    WHERE b.id = ? AND t.pemilik_toko_id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ii", $barangId, $userId);
            $stmt->execute();
            $berhasil = ($stmt->affected_rows === 1);
            $stmt->close();
            return $berhasil;
        } catch (mysqli_sql_exception $e) {
            error_log("Error hapus barang: " . $e->getMessage());
            return false;
        }
    }
}