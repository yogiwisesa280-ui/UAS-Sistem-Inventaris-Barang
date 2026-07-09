<?php
/**
 * Class Database
 * Menghandle koneksi ke MySQL/MariaDB menggunakan PDO (Singleton Pattern)
 * PDO prepared statement dipakai di seluruh aplikasi -> mitigasi SQL Injection
 */
class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
        // Sengaja kosong, gunakan getInstance()
    }

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // gunakan native prepared statement
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                error_log('DB Connection Error: ' . $e->getMessage());
                die('Koneksi database gagal. Silakan hubungi administrator.');
            }
        }

        return self::$instance;
    }

    // Cegah cloning & unserialize instance (menjaga pola singleton)
    private function __clone() {}
    public function __wakeup()
    {
        throw new Exception('Cannot unserialize singleton');
    }
}
