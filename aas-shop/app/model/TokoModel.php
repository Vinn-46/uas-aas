<?php
class TokoModel {
    private $conn;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    public function ambilByPemilik($userId) {
        try {
            $sql = "SELECT id, nama_toko, pemilik_toko_id FROM toko WHERE pemilik_toko_id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $data;
        } catch (mysqli_sql_exception $e) {
            error_log("Error ambilByPemilik toko: " . $e->getMessage());
            return [];
        }
    }

    // Anti-IDOR: pastikan toko benar-benar milik user yang login
    public function cekPemilikToko($tokoId, $userId) {
        try {
            $sql = "SELECT id FROM toko WHERE id = ? AND pemilik_toko_id = ? LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ii", $tokoId, $userId);
            $stmt->execute();
            $ketemu = ($stmt->get_result()->num_rows === 1);
            $stmt->close();
            return $ketemu;
        } catch (mysqli_sql_exception $e) {
            error_log("Error cekPemilikToko: " . $e->getMessage());
            return false; // Fail-closed
        }
    }

    public function tambah($namaToko, $pemilikId) {
        try {
            $sql = "INSERT INTO toko (nama_toko, pemilik_toko_id) VALUES (?, ?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("si", $namaToko, $pemilikId);
            $stmt->execute();
            $idBaru = $this->conn->insert_id;
            $stmt->close();
            return $idBaru;
        } catch (mysqli_sql_exception $e) {
            error_log("Error tambah toko: " . $e->getMessage());
            return false;
        }
    }
}