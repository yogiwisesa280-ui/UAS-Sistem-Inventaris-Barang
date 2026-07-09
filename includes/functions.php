<?php
/**
 * Kumpulan fungsi bantu global
 */

function e(?string $value): string
{
    return Validator::escape($value);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function formatRupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function formatTanggal(?string $tanggal): string
{
    if (!$tanggal) return '-';
    $bulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $ts = strtotime($tanggal);
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Ambil & validasi input POST dengan sanitasi dasar */
function postInput(string $key, string $default = ''): string
{
    return Validator::sanitizeString($_POST[$key] ?? $default);
}
