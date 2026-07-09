<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Validator.php';
require_once __DIR__ . '/../classes/Barang.php';
require_once __DIR__ . '/../classes/Kategori.php';
require_once __DIR__ . '/../classes/Supplier.php';
require_once __DIR__ . '/../classes/Upload.php';
require_once __DIR__ . '/../includes/functions.php';

Auth::requireLogin();
$barangModel = new Barang();
$kategoriModel = new Kategori();
$supplierModel = new Supplier();
$uploader = new Upload();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireRole(['Admin', 'Petugas']);

    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
        redirect('barang.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $kode = Validator::sanitizeString($_POST['kode_barang'] ?? '');
        $nama = Validator::sanitizeString($_POST['nama_barang'] ?? '');
        $idKategori = (int) ($_POST['id_kategori'] ?? 0);
        $idSupplier = (int) ($_POST['id_supplier'] ?? 0);
        $stok = $_POST['stok'] ?? '';
        $harga = $_POST['harga'] ?? '';
        $id = (int) ($_POST['id_barang'] ?? 0);

        $errors = [];
        if (!Validator::required($kode) || !Validator::isValidCode($kode)) $errors[] = 'Kode barang wajib diisi (huruf/angka/-/_).';
        if (!Validator::required($nama) || !Validator::maxLength($nama, 100)) $errors[] = 'Nama barang wajib diisi (maks 100 karakter).';
        if ($idKategori <= 0) $errors[] = 'Kategori wajib dipilih.';
        if ($idSupplier <= 0) $errors[] = 'Supplier wajib dipilih.';
        if (!Validator::isInt($stok) || (int) $stok < 0) $errors[] = 'Stok harus berupa angka >= 0.';
        if (!Validator::isFloat($harga) || (float) $harga < 0) $errors[] = 'Harga harus berupa angka >= 0.';
        if ($barangModel->kodeExists($kode, $action === 'update' ? $id : null)) $errors[] = 'Kode barang sudah digunakan.';

        if ($errors) {
            setFlash('danger', implode(' ', $errors));
            redirect('barang.php');
        }

        $fotoName = null;
        if ($action === 'update') {
            $existing = $barangModel->getById($id);
            $fotoName = $existing['foto'] ?? null;
        }

        if (!empty($_FILES['foto']['name'])) {
            $uploadResult = $uploader->handle($_FILES['foto']);
            if (!$uploadResult['success']) {
                setFlash('danger', $uploadResult['message']);
                redirect('barang.php');
            }
            if ($action === 'update' && $fotoName) {
                $uploader->delete($fotoName);
            }
            $fotoName = $uploadResult['filename'];
        }

        $data = [
            'kode_barang' => $kode, 'nama_barang' => $nama,
            'id_kategori' => $idKategori, 'id_supplier' => $idSupplier,
            'stok' => (int) $stok, 'harga' => (float) $harga, 'foto' => $fotoName,
        ];

        if ($action === 'create') {
            $barangModel->create($data);
            setFlash('success', 'Barang berhasil ditambahkan.');
        } else {
            $barangModel->update($id, $data);
            setFlash('success', 'Barang berhasil diperbarui.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id_barang'] ?? 0);
        $existing = $barangModel->getById($id);
        $result = $barangModel->delete($id);
        if ($result['success'] && !empty($existing['foto'])) {
            $uploader->delete($existing['foto']);
        }
        setFlash($result['success'] ? 'success' : 'danger', $result['success'] ? 'Barang berhasil dihapus.' : $result['message']);
    }

    redirect('barang.php');
}

$daftarBarang = $barangModel->getAll();
$daftarKategori = $kategoriModel->getAll();
$daftarSupplier = $supplierModel->getAll();
$pageTitle = 'Data Barang';
$currentPage = 'barang';
include __DIR__ . '/../includes/header.php';
?>

<div class="card-modern">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="section-title mb-0"><i class="fa-solid fa-box-open"></i> Daftar Barang</div>
        <?php if (Auth::canWrite()): ?>
        <button class="btn-primary-modern" data-bs-toggle="modal" data-bs-target="#modalBarang" onclick="openCreate()">
            <i class="fa-solid fa-plus"></i> Tambah Barang
        </button>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table-modern">
            <thead>
                <tr>
                    <th style="width:56px">Foto</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Supplier</th>
                    <th>Stok</th>
                    <th>Harga</th>
                    <?php if (Auth::canWrite()): ?><th style="width:120px">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarBarang)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data barang.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftarBarang as $b): ?>
                <?php
                    $statusClass = $b['stok'] <= 0 ? 'habis' : ($b['stok'] <= 10 ? 'rendah' : 'aman');
                ?>
                <tr>
                    <td>
                        <?php if (!empty($b['foto']) && is_file(UPLOAD_PATH . $b['foto'])): ?>
                            <img src="../<?= UPLOAD_URL . e($b['foto']) ?>" class="thumb-barang" alt="foto">
                        <?php else: ?>
                            <div class="thumb-placeholder"><i class="fa-solid fa-image"></i></div>
                        <?php endif; ?>
                    </td>
                    <td><code><?= e($b['kode_barang']) ?></code></td>
                    <td><?= e($b['nama_barang']) ?></td>
                    <td><?= e($b['nama_kategori']) ?></td>
                    <td><?= e($b['nama_supplier']) ?></td>
                    <td><span class="badge-stok <?= $statusClass ?>"><?= (int) $b['stok'] ?></span></td>
                    <td><?= formatRupiah($b['harga']) ?></td>
                    <?php if (Auth::canWrite()): ?>
                    <td>
                        <div class="d-flex gap-2">
                            <button class="btn-sm-icon edit" data-bs-toggle="modal" data-bs-target="#modalBarang"
                                onclick='openEdit(<?= json_encode($b) ?>)'><i class="fa-solid fa-pen"></i></button>
                            <form method="POST" action="barang.php" onsubmit="return confirmDelete('Hapus barang ini?')" class="d-inline">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id_barang" value="<?= (int) $b['id_barang'] ?>">
                                <button type="submit" class="btn-sm-icon delete"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalBarang" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="barang.php" class="form-modern" enctype="multipart/form-data">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id_barang" id="formId" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="mb-3">
                                <label>Kode Barang</label>
                                <input type="text" name="kode_barang" id="inputKode" class="form-control" maxlength="20" required>
                            </div>
                            <div class="mb-3">
                                <label>Nama Barang</label>
                                <input type="text" name="nama_barang" id="inputNama" class="form-control" maxlength="100" required>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label>Kategori</label>
                                    <select name="id_kategori" id="inputKategori" class="form-select" required>
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($daftarKategori as $k): ?>
                                            <option value="<?= (int) $k['id_kategori'] ?>"><?= e($k['nama_kategori']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label>Supplier</label>
                                    <select name="id_supplier" id="inputSupplier" class="form-select" required>
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($daftarSupplier as $s): ?>
                                            <option value="<?= (int) $s['id_supplier'] ?>"><?= e($s['nama_supplier']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-6">
                                    <label>Stok</label>
                                    <input type="number" name="stok" id="inputStok" class="form-control" min="0" required>
                                </div>
                                <div class="col-md-6">
                                    <label>Harga (Rp)</label>
                                    <input type="number" name="harga" id="inputHarga" class="form-control" min="0" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <label>Foto Barang</label>
                            <img src="https://placehold.co/300x160/eef2ff/6366f1?text=Foto+Barang" id="fotoPreview" class="foto-preview mb-2">
                            <input type="file" name="foto" id="fotoInput" class="form-control" accept="image/jpeg,image/png,image/webp">
                            <small class="text-muted">Format JPG/PNG/WEBP, maks 2MB.</small>
                        </div>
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

<script>
const defaultPreview = 'https://placehold.co/300x160/eef2ff/6366f1?text=Foto+Barang';
function openCreate() {
    document.getElementById('modalTitle').innerText = 'Tambah Barang';
    document.getElementById('formAction').value = 'create';
    document.getElementById('formId').value = '';
    ['Kode','Nama','Stok','Harga'].forEach(f => document.getElementById('input'+f).value = '');
    document.getElementById('inputKategori').value = '';
    document.getElementById('inputSupplier').value = '';
    document.getElementById('fotoPreview').src = defaultPreview;
    document.getElementById('fotoInput').value = '';
}
function openEdit(data) {
    document.getElementById('modalTitle').innerText = 'Edit Barang';
    document.getElementById('formAction').value = 'update';
    document.getElementById('formId').value = data.id_barang;
    document.getElementById('inputKode').value = data.kode_barang;
    document.getElementById('inputNama').value = data.nama_barang;
    document.getElementById('inputKategori').value = data.id_kategori;
    document.getElementById('inputSupplier').value = data.id_supplier;
    document.getElementById('inputStok').value = data.stok;
    document.getElementById('inputHarga').value = data.harga;
    document.getElementById('fotoInput').value = '';
    document.getElementById('fotoPreview').src = data.foto ? '../<?= UPLOAD_URL ?>' + data.foto : defaultPreview;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
