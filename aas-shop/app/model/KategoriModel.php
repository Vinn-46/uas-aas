<?php
class KategoriModel {
    private $conn;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    public function ambilSemua() {
        try {
            $sql = "SELECT id, nama_kategori, deskripsi FROM kategori ORDER BY nama_kategori ASC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $data;
        } catch (mysqli_sql_exception $e) {
            error_log("Error ambilSemua kategori: " . $e->getMessage());
            return [];
        }
    }

    public function tambah($namaKategori, $deskripsi) {
        try {
            $sql = "INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ss", $namaKategori, $deskripsi);
            $stmt->execute();
            $berhasil = ($stmt->affected_rows === 1);
            $stmt->close();
            return $berhasil;
        } catch (mysqli_sql_exception $e) {
            error_log("Error tambah kategori: " . $e->getMessage());
            return false;
        }
    }

    public function hapus($id) {
        try {
            $sql = "DELETE FROM kategori WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $berhasil = ($stmt->affected_rows === 1);
            $stmt->close();
            return $berhasil;
        } catch (mysqli_sql_exception $e) {
            // Gagal jika masih dipakai oleh tabel barang (foreign key)
            error_log("Error hapus kategori: " . $e->getMessage());
            return false;
        }
    }
}