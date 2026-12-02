<?php
class TransaksiModel {
    private $conn;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    // $items berisi array: [['barang_id' => 1, 'jumlah' => 2], ...]
    public function buatTransaksi($userId, $alamatId, $jenisTransaksi, $items) {
        if (empty($items)) {
            return false;
        }

        $this->conn->begin_transaction();

        try {
            // 1. Pastikan alamat benar-benar milik user dan belum dihapus (Anti-IDOR)
            $stmtAlamat = $this->conn->prepare(
                "SELECT id FROM alamat WHERE id = ? AND pengguna_id = ? AND is_deleted = 0 LIMIT 1"
            );
            $stmtAlamat->bind_param("ii", $alamatId, $userId);
            $stmtAlamat->execute();
            if ($stmtAlamat->get_result()->num_rows !== 1) {
                $stmtAlamat->close();
                throw new RuntimeException("Alamat tidak valid.");
            }
            $stmtAlamat->close();

            // 2. Hitung total & siapkan detail berdasarkan harga asli di DB
            $totalBayar = 0;
            $detailSiap = [];

            foreach ($items as $item) {
                $barangId = (int) $item['barang_id'];
                $jumlah = (int) $item['jumlah'];

                if ($jumlah <= 0) {
                    throw new RuntimeException("Jumlah barang harus lebih dari 0.");
                }

                $stmtBarang = $this->conn->prepare(
                    "SELECT harga_jual, stok, is_preorder FROM barang WHERE id = ? LIMIT 1"
                );
                $stmtBarang->bind_param("i", $barangId);
                $stmtBarang->execute();
                $barang = $stmtBarang->get_result()->fetch_assoc();
                $stmtBarang->close();

                if (!$barang) {
                    throw new RuntimeException("Barang tidak ditemukan.");
                }

                // Jika bukan PO, kurangi stok secara atomik
                if ((int) $barang['is_preorder'] === 0) {
                    $stmtStok = $this->conn->prepare(
                        "UPDATE barang SET stok = stok - ? WHERE id = ? AND stok >= ?"
                    );
                    $stmtStok->bind_param("iii", $jumlah, $barangId, $jumlah);
                    $stmtStok->execute();

                    if ($stmtStok->affected_rows !== 1) {
                        $stmtStok->close();
                        throw new RuntimeException("Stok barang tidak mencukupi.");
                    }
                    $stmtStok->close();
                }

                $hargaSatuan = (int) $barang['harga_jual'];
                $subtotal = $hargaSatuan * $jumlah;
                $totalBayar += $subtotal;

                $detailSiap[] = [
                    'barang_id'    => $barangId,
                    'jumlah'       => $jumlah,
                    'harga_satuan' => $hargaSatuan,
                    'subtotal'     => $subtotal,
                ];
            }

            // 3. Simpan header transaksi
            $nomorNota = 'INV-' . date('YmdHis') . '-' . random_int(100, 999);
            $tanggal = date('Y-m-d H:i:s');
            $statusPesanan = 'menunggu_bayar';
            $statusBayar = 'pending';

            $stmtTrx = $this->conn->prepare(
                "INSERT INTO transaksi
                 (nomor_nota, tanggal_beli, status_pesanan, status_pembayaran, total_bayar, jenis_transaksi, pengguna_id, alamat_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmtTrx->bind_param(
                "ssssisii",
                $nomorNota,
                $tanggal,
                $statusPesanan,
                $statusBayar,
                $totalBayar,
                $jenisTransaksi,
                $userId,
                $alamatId
            );
            $stmtTrx->execute();
            $transaksiId = $this->conn->insert_id;
            $stmtTrx->close();

            // 4. Simpan detail_transaksi
            $stmtDetail = $this->conn->prepare(
                "INSERT INTO detail_transaksi (transaksi_id, barang_id, jumlah, harga_satuan, subtotal)
                 VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($detailSiap as $d) {
                $stmtDetail->bind_param(
                    "iiiii",
                    $transaksiId,
                    $d['barang_id'],
                    $d['jumlah'],
                    $d['harga_satuan'],
                    $d['subtotal']
                );
                $stmtDetail->execute();
            }
            $stmtDetail->close();

            // 5. Semua berhasil -> simpan permanen
            $this->conn->commit();
            return $transaksiId;

        } catch (Throwable $e) {
            $this->conn->rollback(); // Fail-closed: batalkan semua
            error_log("Gagal buatTransaksi: " . $e->getMessage());
            return false;
        }
    }

    public function bayarDenganSaldo($transaksiId, $userId) {
    $this->conn->begin_transaction();

    try {
        // 1. Ambil total_bayar langsung dari DB (pastikan milik user & belum lunas)
        $stmtCek = $this->conn->prepare(
            "SELECT total_bayar FROM transaksi
             WHERE id = ? AND pengguna_id = ? AND status_pembayaran = 'belum_bayar'
             LIMIT 1"
        );
        $stmtCek->bind_param("ii", $transaksiId, $userId);
        $stmtCek->execute();
        $trx = $stmtCek->get_result()->fetch_assoc();
        $stmtCek->close();

        if (!$trx) {
            throw new RuntimeException('Transaksi tidak ditemukan atau sudah dibayar.');
        }

        $totalBayar = (int) $trx['total_bayar'];

        // 2. Potong saldo user secara atomik
        $stmtSaldo = $this->conn->prepare(
            "UPDATE pengguna SET saldo = saldo - ? WHERE id = ? AND saldo >= ?"
        );
        $stmtSaldo->bind_param("iii", $totalBayar, $userId, $totalBayar);
        $stmtSaldo->execute();

        if ($stmtSaldo->affected_rows !== 1) {
            $stmtSaldo->close();
            throw new RuntimeException('Saldo tidak mencukupi.');
        }
        $stmtSaldo->close();

        // 3. Ubah status pembayaran menjadi lunas
        $stmtUpdate = $this->conn->prepare(
            "UPDATE transaksi
             SET status_pembayaran = 'lunas', status_pesanan = 'diproses'
             WHERE id = ? AND pengguna_id = ? AND status_pembayaran = 'belum_bayar'"
        );
        $stmtUpdate->bind_param("ii", $transaksiId, $userId);
        $stmtUpdate->execute();

        if ($stmtUpdate->affected_rows !== 1) {
            $stmtUpdate->close();
            throw new RuntimeException('Gagal memperbarui status pembayaran.');
        }
        $stmtUpdate->close();

        $this->conn->commit();
        return true;

    } catch (Throwable $e) {
        $this->conn->rollback(); // Fail-closed
        error_log("Gagal bayarDenganSaldo: " . $e->getMessage());
        return false;
    }
}
}