<?php
class AlamatModel {
    private $conn;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    public function ambilByUser($userId) {
        try {
            $sql = "SELECT id, alamat_lengkap
                    FROM alamat
                    WHERE pengguna_id = ? AND is_deleted = 0
                    ORDER BY id DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $data;
        } catch (mysqli_sql_exception $e) {
            error_log("Error ambilByUser alamat: " . $e->getMessage());
            return [];
        }
    }

    public function tambah($userId, $alamatLengkap) {
        try {
            $sql = "INSERT INTO alamat (alamat_lengkap, is_deleted, pengguna_id) VALUES (?, 0, ?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("si", $alamatLengkap, $userId);
            $stmt->execute();
            $berhasil = ($stmt->affected_rows === 1);
            $stmt->close();
            return $berhasil;
        } catch (mysqli_sql_exception $e) {
            error_log("Error tambah alamat: " . $e->getMessage());
            return false;
        }
    }

    // Soft delete + Anti-IDOR
    public function hapusLunak($alamatId, $userId) {
        try {
            $sql = "UPDATE alamat SET is_deleted = 1 WHERE id = ? AND pengguna_id = ? AND is_deleted = 0";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ii", $alamatId, $userId);
            $stmt->execute();
            $berhasil = ($stmt->affected_rows === 1);
            $stmt->close();
            return $berhasil;
        } catch (mysqli_sql_exception $e) {
            error_log("Error hapusLunak alamat: " . $e->getMessage());
            return false;
        }
    }
}