<?php
class PenggunaModel {
    private $conn;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    public function register($nama, $username, $email, $noTelp, $passwordPolos) {
        $passwordHash = password_hash($passwordPolos, PASSWORD_DEFAULT);
        $roleDefault = 'pembeli'; // Dipaksa di server agar tidak bisa dimanipulasi
        $saldoAwal = 0;

        try {
            $sql = "INSERT INTO pengguna (nama, username, password, saldo, no_telp, email, role)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("sssisss", $nama, $username, $passwordHash, $saldoAwal, $noTelp, $email, $roleDefault);
            $stmt->execute();
            $idBaru = $this->conn->insert_id;
            $stmt->close();

            return $idBaru;
        } catch (mysqli_sql_exception $e) {
            error_log("Register gagal: " . $e->getMessage());
            return false; // Fail-closed
        }
    }

    public function cariUntukLogin($username) {
        try {
            $sql = "SELECT id, nama, username, password, role, saldo
                    FROM pengguna
                    WHERE username = ?
                    LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $hasil = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($hasil) {
                return $hasil;
            }
            return null;
        } catch (mysqli_sql_exception $e) {
            error_log("Login query error: " . $e->getMessage());
            return null; // Fail-closed
        }
    }

        public function registerDenganRole($nama, $username, $email, $noTelp, $passwordPolos, $role = 'pembeli') {
        // Whitelist: hanya boleh 'pembeli' atau 'penjual'
        if ($role !== 'penjual') {
            $role = 'pembeli';
        }

        $passwordHash = password_hash($passwordPolos, PASSWORD_DEFAULT);
        $saldoAwal = 0;

        try {
            $sql = "INSERT INTO pengguna (nama, username, password, saldo, no_telp, email, role)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("sssisss", $nama, $username, $passwordHash, $saldoAwal, $noTelp, $email, $role);
            $stmt->execute();
            $idBaru = $this->conn->insert_id;
            $stmt->close();

            return $idBaru;
        } catch (mysqli_sql_exception $e) {
            error_log("Register gagal: " . $e->getMessage());
            return false; // Fail-closed
        }
    }   
}