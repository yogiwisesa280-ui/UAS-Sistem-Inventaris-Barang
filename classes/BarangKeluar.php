<?php
require_once __DIR__ . '/../config/Database.php';

/**
 * Class BarangKeluar - transaksi barang keluar (stok berkurang)
 */
class BarangKeluar
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll(): array
    {
        $sql = 'SELECT bk.*, b.nama_barang, b.kode_barang, u.nama AS nama_user
                FROM barang_keluar bk
                JOIN barang b ON bk.id_barang = b.id_barang
                JOIN users u ON bk.id_user = u.id_user
                ORDER BY bk.tanggal DESC, bk.id_keluar DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM barang_keluar WHERE id_keluar = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(int $idBarang, int $jumlah, string $tanggal, int $idUser): array
    {
        try {
            $this->db->beginTransaction();

            // Cek stok cukup
            $check = $this->db->prepare('SELECT stok FROM barang WHERE id_barang = :id FOR UPDATE');
            $check->execute(['id' => $idBarang]);
            $stokSekarang = (int) $check->fetchColumn();

            if ($stokSekarang < $jumlah) {
                $this->db->rollBack();
                return ['success' => false, 'message' => "Stok tidak mencukupi. Stok tersedia: {$stokSekarang}."];
            }

            $stmt = $this->db->prepare(
                'INSERT INTO barang_keluar (id_barang, jumlah, tanggal, id_user)
                 VALUES (:id_barang, :jumlah, :tanggal, :id_user)'
            );
            $stmt->execute([
                'id_barang' => $idBarang, 'jumlah' => $jumlah,
                'tanggal' => $tanggal, 'id_user' => $idUser,
            ]);

            $update = $this->db->prepare('UPDATE barang SET stok = stok - :jumlah WHERE id_barang = :id');
            $update->execute(['jumlah' => $jumlah, 'id' => $idBarang]);

            $this->db->commit();
            return ['success' => true];
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('BarangKeluar::create error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menyimpan transaksi.'];
        }
    }

    public function delete(int $id): array
    {
        $row = $this->getById($id);
        if (!$row) {
            return ['success' => false, 'message' => 'Data tidak ditemukan.'];
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare('DELETE FROM barang_keluar WHERE id_keluar = :id');
            $stmt->execute(['id' => $id]);

            $update = $this->db->prepare('UPDATE barang SET stok = stok + :jumlah WHERE id_barang = :id');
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
        return (int) $this->db->query('SELECT COUNT(*) FROM barang_keluar')->fetchColumn();
    }

    public function rekapBulanan(): array
    {
        $sql = "SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bulan, COALESCE(SUM(jumlah),0) AS total
                FROM barang_keluar
                WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY bulan ORDER BY bulan ASC";
        return $this->db->query($sql)->fetchAll();
    }
}
