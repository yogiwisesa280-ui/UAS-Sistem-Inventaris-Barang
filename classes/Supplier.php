<?php
require_once __DIR__ . '/../config/Database.php';

/**
 * Class Supplier - CRUD tabel supplier
 */
class Supplier
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll(): array
    {
        return $this->db->query('SELECT * FROM supplier ORDER BY nama_supplier ASC')->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM supplier WHERE id_supplier = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO supplier (nama_supplier, alamat, telepon, email)
             VALUES (:nama_supplier, :alamat, :telepon, :email)'
        );
        return $stmt->execute($data);
    }

    public function update(int $id, array $data): bool
    {
        $data['id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE supplier SET nama_supplier = :nama_supplier, alamat = :alamat,
             telepon = :telepon, email = :email WHERE id_supplier = :id'
        );
        return $stmt->execute($data);
    }

    public function delete(int $id): array
    {
        $check = $this->db->prepare('SELECT COUNT(*) FROM barang WHERE id_supplier = :id');
        $check->execute(['id' => $id]);
        if ($check->fetchColumn() > 0) {
            return ['success' => false, 'message' => 'Supplier masih digunakan oleh data barang.'];
        }
        $stmt = $this->db->prepare('DELETE FROM supplier WHERE id_supplier = :id');
        $stmt->execute(['id' => $id]);
        return ['success' => true];
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM supplier')->fetchColumn();
    }
}
