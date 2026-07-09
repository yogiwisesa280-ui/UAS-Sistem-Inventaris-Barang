<?php
require_once __DIR__ . '/../config/Database.php';

/**
 * Class Kategori - CRUD tabel kategori
 */
class Kategori
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll(): array
    {
        return $this->db->query('SELECT * FROM kategori ORDER BY nama_kategori ASC')->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM kategori WHERE id_kategori = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $nama): bool
    {
        $stmt = $this->db->prepare('INSERT INTO kategori (nama_kategori) VALUES (:nama)');
        return $stmt->execute(['nama' => $nama]);
    }

    public function update(int $id, string $nama): bool
    {
        $stmt = $this->db->prepare('UPDATE kategori SET nama_kategori = :nama WHERE id_kategori = :id');
        return $stmt->execute(['nama' => $nama, 'id' => $id]);
    }

    public function delete(int $id): array
    {
        // Cegah hapus kategori yang masih dipakai barang (integritas relasi)
        $check = $this->db->prepare('SELECT COUNT(*) FROM barang WHERE id_kategori = :id');
        $check->execute(['id' => $id]);
        if ($check->fetchColumn() > 0) {
            return ['success' => false, 'message' => 'Kategori masih digunakan oleh data barang.'];
        }
        $stmt = $this->db->prepare('DELETE FROM kategori WHERE id_kategori = :id');
        $stmt->execute(['id' => $id]);
        return ['success' => true];
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM kategori')->fetchColumn();
    }
}
