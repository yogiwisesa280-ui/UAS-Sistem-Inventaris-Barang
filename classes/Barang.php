<?php
require_once __DIR__ . '/../config/Database.php';

/**
 * Class Barang - CRUD tabel barang, termasuk relasi ke kategori & supplier
 */
class Barang
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Ambil semua barang beserta nama kategori & supplier (JOIN) */
    public function getAll(): array
    {
        $sql = 'SELECT b.*, k.nama_kategori, s.nama_supplier
                FROM barang b
                JOIN kategori k ON b.id_kategori = k.id_kategori
                JOIN supplier s ON b.id_supplier = s.id_supplier
                ORDER BY b.nama_barang ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, k.nama_kategori, s.nama_supplier
             FROM barang b
             JOIN kategori k ON b.id_kategori = k.id_kategori
             JOIN supplier s ON b.id_supplier = s.id_supplier
             WHERE b.id_barang = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function kodeExists(string $kode, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM barang WHERE kode_barang = :kode';
        $params = ['kode' => $kode];
        if ($excludeId) {
            $sql .= ' AND id_barang != :id';
            $params['id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO barang (kode_barang, nama_barang, id_kategori, id_supplier, stok, harga, foto)
             VALUES (:kode_barang, :nama_barang, :id_kategori, :id_supplier, :stok, :harga, :foto)'
        );
        return $stmt->execute($data);
    }

    public function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE barang SET kode_barang = :kode_barang, nama_barang = :nama_barang,
             id_kategori = :id_kategori, id_supplier = :id_supplier,
             stok = :stok, harga = :harga, foto = :foto
             WHERE id_barang = :id'
        );
        return $stmt->execute($data);
    }

    public function delete(int $id): array
    {
        foreach (['barang_masuk', 'barang_keluar'] as $table) {
            $check = $this->db->prepare("SELECT COUNT(*) FROM {$table} WHERE id_barang = :id");
            $check->execute(['id' => $id]);
            if ($check->fetchColumn() > 0) {
                return ['success' => false, 'message' => 'Barang memiliki riwayat transaksi dan tidak dapat dihapus.'];
            }
        }
        $stmt = $this->db->prepare('DELETE FROM barang WHERE id_barang = :id');
        $stmt->execute(['id' => $id]);
        return ['success' => true];
    }

    public function updateStok(int $id, int $stok): bool
    {
        $stmt = $this->db->prepare('UPDATE barang SET stok = :stok WHERE id_barang = :id');
        return $stmt->execute(['stok' => $stok, 'id' => $id]);
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM barang')->fetchColumn();
    }

    public function totalStok(): int
    {
        return (int) $this->db->query('SELECT COALESCE(SUM(stok),0) FROM barang')->fetchColumn();
    }

    public function totalNilaiStok(): float
    {
        return (float) $this->db->query('SELECT COALESCE(SUM(stok*harga),0) FROM barang')->fetchColumn();
    }

    /** Barang dengan stok rendah (<= threshold) untuk peringatan dashboard */
    public function stokRendah(int $threshold = 10): array
    {
        $stmt = $this->db->prepare('SELECT * FROM barang WHERE stok <= :t ORDER BY stok ASC LIMIT 5');
        $stmt->execute(['t' => $threshold]);
        return $stmt->fetchAll();
    }

    /** Data untuk chart statistik stok per kategori */
    public function stokPerKategori(): array
    {
        $sql = 'SELECT k.nama_kategori, COALESCE(SUM(b.stok),0) AS total_stok
                FROM kategori k
                LEFT JOIN barang b ON b.id_kategori = k.id_kategori
                GROUP BY k.id_kategori, k.nama_kategori
                ORDER BY k.nama_kategori';
        return $this->db->query($sql)->fetchAll();
    }
}
