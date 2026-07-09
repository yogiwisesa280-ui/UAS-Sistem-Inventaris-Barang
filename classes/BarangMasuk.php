<?php
require_once __DIR__ . '/../config/Database.php';

/**
 * Class BarangMasuk - transaksi barang masuk (stok bertambah)
 */
class BarangMasuk
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll(): array
    {
        $sql = 'SELECT bm.*, b.nama_barang, b.kode_barang, u.nama AS nama_user
                FROM barang_masuk bm
                JOIN barang b ON bm.id_barang = b.id_barang
                JOIN users u ON bm.id_user = u.id_user
                ORDER BY bm.tanggal DESC, bm.id_masuk DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM barang_masuk WHERE id_masuk = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Insert transaksi + update stok barang secara atomik (transaction) */
    public function create(int $idBarang, int $jumlah, string $tanggal, int $idUser): bool
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                'INSERT INTO barang_masuk (id_barang, jumlah, tanggal, id_user)
                 VALUES (:id_barang, :jumlah, :tanggal, :id_user)'
            );
            $stmt->execute([
                'id_barang' => $idBarang, 'jumlah' => $jumlah,
                'tanggal' => $tanggal, 'id_user' => $idUser,
            ]);

            $update = $this->db->prepare('UPDATE barang SET stok = stok + :jumlah WHERE id_barang = :id');
            $update->execute(['jumlah' => $jumlah, 'id' => $idBarang]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('BarangMasuk::create error: ' . $e->getMessage());
            return false;
        }
    }

    /** Hapus transaksi & kembalikan stok (rollback stok) */
    public function delete(int $id): array
    {
        $row = $this->getById($id);
        if (!$row) {
            return ['success' => false, 'message' => 'Data tidak ditemukan.'];
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare('DELETE FROM barang_masuk WHERE id_masuk = :id');
            $stmt->execute(['id' => $id]);

            $update = $this->db->prepare('UPDATE barang SET stok = GREATEST(stok - :jumlah, 0) WHERE id_barang = :id');
            $update->execute(['jumlah' => $row['jumlah'], 'id' => $row['id_barang']]);

            $this->db->commit();
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Gagal menghapus data.'];
        }
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM barang_masuk')->fetchColumn();
    }

    /** Total transaksi masuk per bulan (6 bulan terakhir) untuk chart */
    public function rekapBulanan(): array
    {
        $sql = "SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan, COALESCE(SUM(jumlah),0) AS total
                FROM barang_masuk
                WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY bulan ORDER BY bulan ASC";
        return $this->db->query($sql)->fetchAll();
    }
}
