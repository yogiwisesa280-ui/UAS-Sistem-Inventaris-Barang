<?php
/**
 * Konfigurasi dasar aplikasi
 */

// Pengaturan cookie sesi yang lebih aman
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konstanta path (didefinisikan lebih dulu agar bisa dipakai di bawah)
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/assets/uploads/barang/');
define('UPLOAD_URL', 'assets/uploads/barang/');

// Auto logout setelah tidak aktif 30 menit (mitigasi session hijacking)
define('SESSION_TIMEOUT', 1800);
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > SESSION_TIMEOUT)) {
    $_SESSION = [];
    session_unset();
    session_destroy();
}
$_SESSION['LAST_ACTIVITY'] = time();

// Regenerasi ID sesi secara berkala untuk mencegah session fixation
if (!isset($_SESSION['CREATED'])) {
    $_SESSION['CREATED'] = time();
} elseif (time() - $_SESSION['CREATED'] > 900) {
    session_regenerate_id(true);
    $_SESSION['CREATED'] = time();
}

// Kredensial database - SESUAIKAN dengan environment Anda (mis. XAMPP/Laragon)
define('DB_HOST', 'localhost');
define('DB_NAME', 'inventory_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'SIM Inventaris Barang');

// Error reporting (matikan display_errors di production!)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

date_default_timezone_set('Asia/Jakarta');
