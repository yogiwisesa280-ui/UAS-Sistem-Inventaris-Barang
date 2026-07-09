# SIM Inventaris Barang (PHP + MySQL/MariaDB)

Aplikasi manajemen inventaris barang berbasis web dengan PHP native (OOP) dan
MySQL/MariaDB. Mendukung multi-entitas, RBAC (role-based access control),
CRUD penuh, upload foto barang, dashboard statistik, dan berbagai lapisan
keamanan dasar.

## 1. Kebutuhan Sistem
- PHP 8.0+ (disarankan 8.1/8.2) dengan ekstensi `pdo_mysql`, `fileinfo`, `gd`
- MySQL 5.7+ atau MariaDB 10.4+
- Web server: Apache (XAMPP/Laragon) atau Nginx
- Browser modern

## 2. Instalasi
1. Salin folder `inventaris/` ke folder web server Anda, misalnya:
   - XAMPP: `C:\xampp\htdocs\inventaris`
   - Laragon: `C:\laragon\www\inventaris`
2. Buat database dengan mengimpor `inventory_db.sql` melalui phpMyAdmin
   atau CLI:
   ```
   mysql -u root -p < inventory_db.sql
   ```
   File ini akan membuat database `inventory_db`, seluruh tabel, relasi
   (foreign key), serta beberapa data contoh (kategori, supplier, barang).
3. Sesuaikan kredensial database di `config/config.php` bila perlu
   (default: host `localhost`, user `root`, password kosong).
4. Pastikan folder `assets/uploads/barang/` dapat ditulis oleh web server
   (permission 755/775).
5. Akses aplikasi melalui browser: `http://localhost/inventaris/`

## 3. Login Awal & Reset Password Admin
Password admin pada `inventory_db.sql` sudah di-hash (bcrypt) sehingga
password aslinya tidak diketahui. **Sebelum login pertama kali**, buka:

```
http://localhost/inventaris/reset_admin_password.php
```

Masukkan password baru untuk akun `admin`, lalu **hapus file
`reset_admin_password.php` dari server** setelah selesai (langkah keamanan
wajib). Setelah itu Anda bisa login dengan:
- Username: `admin`
- Password: (sesuai yang baru saja Anda set)

Untuk membuat akun **Petugas** atau **Viewer**, login sebagai Admin lalu
buka menu **Pengguna** dan tambahkan user baru dengan role yang sesuai.

## 4. Struktur Basis Data & Relasi (7 Tabel)
| Tabel | Fungsi | Relasi |
|---|---|---|
| `roles` | Master role (Admin, Petugas, Viewer) | 1 role → banyak `users` |
| `users` | Akun pengguna & autentikasi | `id_role` → `roles`; direferensikan oleh `barang_masuk` & `barang_keluar` |
| `kategori` | Kategori barang | 1 kategori → banyak `barang` |
| `supplier` | Data pemasok barang | 1 supplier → banyak `barang` |
| `barang` | Master data barang (stok, harga, foto) | `id_kategori` → `kategori`, `id_supplier` → `supplier` |
| `barang_masuk` | Transaksi stok masuk | `id_barang` → `barang`, `id_user` → `users` |
| `barang_keluar` | Transaksi stok keluar | `id_barang` → `barang`, `id_user` → `users` |

Dashboard menampilkan agregasi dari relasi di atas: total stok, nilai stok,
grafik arus masuk/keluar per bulan, dan distribusi stok per kategori.
Semua foreign key menggunakan `ON DELETE RESTRICT`, sehingga aplikasi juga
melakukan pengecekan di level kode sebelum mengizinkan penghapusan data
master yang masih direferensikan (mencegah error SQL sekaligus memberi
pesan yang jelas ke pengguna).

## 5. Role & Hak Akses (RBAC)
| Role | Dashboard | Kategori/Supplier/Barang | Barang Masuk/Keluar | Hapus Transaksi | Manajemen Pengguna |
|---|---|---|---|---|---|
| **Admin** | ✅ | CRUD penuh | CRUD penuh | ✅ | ✅ |
| **Petugas** | ✅ | CRUD penuh | Tambah transaksi | ❌ | ❌ |
| **Viewer** | ✅ (lihat saja) | Lihat saja | Lihat saja | ❌ | ❌ |

Setiap halaman memvalidasi role melalui `Auth::requireRole()` baik untuk
akses halaman maupun aksi POST (create/update/delete), sehingga permintaan
yang dikirim langsung lewat luar UI (mis. curl) tetap ditolak jika role
tidak sesuai.

## 6. Fitur Keamanan yang Diterapkan
- **Session aman**: `httponly`, `samesite`, auto-logout 30 menit tidak
  aktif, regenerasi session ID berkala (mitigasi session fixation).
- **Autentikasi**: password di-hash dengan `password_hash()` (bcrypt),
  verifikasi dengan `password_verify()`, rate limiting percobaan login.
- **Otorisasi berbasis role (RBAC)**: kelas `Auth` mengatur akses per
  halaman & per aksi berdasarkan role dari tabel `roles`.
- **Validasi & sanitasi input**: kelas `Validator` (required, email,
  integer, float, panjang string, regex kode barang) diterapkan pada
  seluruh form sebelum data disimpan.
- **Mitigasi SQL Injection**: seluruh query menggunakan PDO **prepared
  statement** (`PDO::ATTR_EMULATE_PREPARES => false`), tidak ada
  concatenation string SQL dari input pengguna.
- **Mitigasi XSS**: seluruh output ke HTML melewati `htmlspecialchars()`
  lewat helper `e()` / `Validator::escape()`.
- **Proteksi CSRF**: token unik per sesi disisipkan di setiap form dan
  diverifikasi (`hash_equals`) sebelum memproses POST.
- **Upload file aman**: validasi ekstensi, MIME asli (`finfo`), validasi
  gambar (`getimagesize`), ukuran maksimal, penamaan file acak
  (`random_bytes`), serta folder upload diproteksi `.htaccess` agar file
  PHP tidak bisa dieksekusi di sana.
- **Proteksi folder sensitif**: `config/`, `classes/`, `includes/` memiliki
  `.htaccess` yang menolak akses langsung dari browser.
- **Enkripsi dasar**: password pengguna disimpan sebagai hash bcrypt
  (one-way hashing), tidak pernah disimpan/ditampilkan dalam bentuk plain
  text.

## 7. Struktur Folder
```
inventaris/
├── assets/
│   ├── css/style.css        # Tema visual modern (custom + Bootstrap 5)
│   ├── js/script.js         # Interaksi UI (sidebar toggle, preview foto)
│   └── uploads/barang/      # Lokasi penyimpanan foto barang
├── classes/                 # OOP: Auth, User, Kategori, Supplier, Barang,
│                             #      BarangMasuk, BarangKeluar, Upload, Validator
├── config/                  # Database.php (PDO singleton) & config.php
├── includes/                # header.php, footer.php, functions.php
├── pages/                   # Semua halaman aplikasi (setelah login)
├── inventory_db.sql         # Skema database + data contoh
├── login.php / logout.php / index.php
└── reset_admin_password.php # Skrip sekali pakai, hapus setelah dipakai
```

## 8. Library Eksternal yang Digunakan
- **Bootstrap 5** — kerangka UI responsif & komponen modal/form
- **Font Awesome 6** — ikon
- **Chart.js** — grafik statistik pada dashboard (bar chart arus barang,
  doughnut chart stok per kategori)
- **Google Fonts (Plus Jakarta Sans)** — tipografi

Semua library dimuat via CDN, jadi pastikan server memiliki akses internet
saat aplikasi dijalankan (atau unduh lokal bila lingkungan offline).

## 9. Tips Pengembangan Lanjutan
- Tambahkan fitur cetak laporan (PDF) untuk transaksi bulanan.
- Tambahkan pagination & pencarian di tabel data yang besar.
- Tambahkan log aktivitas (audit trail) per user.
- Aktifkan HTTPS di production dan set `session.cookie_secure = 1`.
