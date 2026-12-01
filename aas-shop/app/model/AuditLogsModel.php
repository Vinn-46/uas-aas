<?php
class AuditLogModel {
    private $conn;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    public function ambilTerbaru($limit = 100) {
        try {
            $batas = (int) $limit;
            $sql = "SELECT a.id, a.aksi, a.target_table, a.keterangan, a.waktu, p.username
                    FROM audit_logs a
                    LEFT JOIN pengguna p ON a.pengguna_id = p.id
                    ORDER BY a.id DESC
                    LIMIT ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $batas);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            return $data;
        } catch (mysqli_sql_exception $e) {
            error_log("Error ambilTerbaru audit_logs: " . $e->getMessage());
            return [];
        }
    }
}