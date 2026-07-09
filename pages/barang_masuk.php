<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Validator.php';
require_once __DIR__ . '/../classes/BarangMasuk.php';
require_once __DIR__ . '/../classes/Barang.php';
require_once __DIR__ . '/../includes/functions.php';

Auth::requireLogin();
$masukModel = new BarangMasuk();
$barangModel = new Barang();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireRole(['Admin', 'Petugas']);

    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
        redirect('barang_masuk.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $idBarang = (int) ($_POST['id_barang'] ?? 0);
        $jumlah = $_POST['jumlah'] ?? '';
        $tanggal = Validator::sanitizeString($_POST['tanggal'] ?? '');

        $errors = [];
        if ($idBarang <= 0) $errors[] = 'Barang wajib dipilih.';
        if (!Validator::isInt($jumlah) || (int) $jumlah <= 0) $errors[] = 'Jumlah harus berupa angka > 0.';
        if (!Validator::required($tanggal) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $errors[] = 'Tanggal tidak valid.';

        if ($errors) {
            setFlash('danger', implode(' ', $errors));
            redirect('barang_masuk.php');
        }

        $ok = $masukModel->create($idBarang, (int) $jumlah, $tanggal, (int) Auth::user()['id']);
        setFlash($ok ? 'success' : 'danger', $ok ? 'Transaksi barang masuk berhasil dicatat.' : 'Gagal menyimpan transaksi.');
    } elseif ($action === 'delete') {
        Auth::requireRole(['Admin']);
        $id = (int) ($_POST['id_masuk'] ?? 0);
        $result = $masukModel->delete($id);
        setFlash($result['success'] ? 'success' : 'danger', $result['success'] ? 'Transaksi berhasil dihapus & stok dikembalikan.' : $result['message']);
    }

    redirect('barang_masuk.php');
}

$daftarTransaksi = $masukModel->getAll();
$daftarBarang = $barangModel->getAll();
$pageTitle = 'Barang Masuk';
$currentPage = 'barang_masuk';
include __DIR__ . '/../includes/header.php';
?>

<div class="card-modern">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="section-title mb-0"><i class="fa-solid fa-download" style="color:var(--success)"></i> Riwayat Barang Masuk</div>
        <?php if (Auth::canWrite()): ?>
        <button class="btn-primary-modern" data-bs-toggle="modal" data-bs-target="#modalMasuk">
            <i class="fa-solid fa-plus"></i> Catat Barang Masuk
        </button>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table-modern">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Tanggal</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Jumlah</th>
                    <th>Dicatat Oleh</th>
                    <?php if (Auth::isAdmin()): ?><th style="width:70px">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarTransaksi)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi barang masuk.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftarTransaksi as $i => $t): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= formatTanggal($t['tanggal']) ?></td>
                    <td><code><?= e($t['kode_barang']) ?></code></td>
                    <td><?= e($t['nama_barang']) ?></td>
                    <td><span class="badge-stok aman">+<?= (int) $t['jumlah'] ?></span></td>
                    <td><?= e($t['nama_user']) ?></td>
                    <?php if (Auth::isAdmin()): ?>
                    <td>
                        <form method="POST" action="barang_masuk.php" onsubmit="return confirmDelete('Hapus transaksi ini? Stok akan dikurangi kembali.')">
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id_masuk" value="<?= (int) $t['id_masuk'] ?>">
                            <button type="submit" class="btn-sm-icon delete"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalMasuk" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="barang_masuk.php" class="form-modern">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="action" value="create">
                <div class="modal-header">
                    <h5 class="modal-title">Catat Barang Masuk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Barang</label>
                        <select name="id_barang" class="form-select" required>
                            <option value="">-- Pilih Barang --</option>
                            <?php foreach ($daftarBarang as $b): ?>
                                <option value="<?= (int) $b['id_barang'] ?>"><?= e($b['nama_barang']) ?> (Stok: <?= (int) $b['stok'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Jumlah Masuk</label>
                        <input type="number" name="jumlah" class="form-control" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label>Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-primary-modern">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
