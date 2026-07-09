<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Validator.php';
require_once __DIR__ . '/../classes/Kategori.php';
require_once __DIR__ . '/../includes/functions.php';

Auth::requireLogin();
$kategoriModel = new Kategori();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireRole(['Admin', 'Petugas']);

    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
        redirect('kategori.php');
    }

    $action = $_POST['action'] ?? '';
    $nama = Validator::sanitizeString($_POST['nama_kategori'] ?? '');

    if ($action === 'create' || $action === 'update') {
        if (!Validator::required($nama) || !Validator::maxLength($nama, 100)) {
            setFlash('danger', 'Nama kategori wajib diisi (maks 100 karakter).');
            redirect('kategori.php');
        }

        if ($action === 'create') {
            $kategoriModel->create($nama);
            setFlash('success', 'Kategori berhasil ditambahkan.');
        } else {
            $id = (int) ($_POST['id_kategori'] ?? 0);
            $kategoriModel->update($id, $nama);
            setFlash('success', 'Kategori berhasil diperbarui.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id_kategori'] ?? 0);
        $result = $kategoriModel->delete($id);
        setFlash($result['success'] ? 'success' : 'danger', $result['success'] ? 'Kategori berhasil dihapus.' : $result['message']);
    }

    redirect('kategori.php');
}

$daftarKategori = $kategoriModel->getAll();
$pageTitle = 'Kategori Barang';
$currentPage = 'kategori';
include __DIR__ . '/../includes/header.php';
?>

<div class="card-modern">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="section-title mb-0"><i class="fa-solid fa-tags"></i> Daftar Kategori</div>
        <?php if (Auth::canWrite()): ?>
        <button class="btn-primary-modern" data-bs-toggle="modal" data-bs-target="#modalKategori" onclick="openCreate()">
            <i class="fa-solid fa-plus"></i> Tambah Kategori
        </button>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table-modern">
            <thead>
                <tr>
                    <th style="width:60px">No</th>
                    <th>Nama Kategori</th>
                    <?php if (Auth::canWrite()): ?><th style="width:120px">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarKategori)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-4">Belum ada data kategori.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftarKategori as $i => $k): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($k['nama_kategori']) ?></td>
                    <?php if (Auth::canWrite()): ?>
                    <td>
                        <div class="d-flex gap-2">
                            <button class="btn-sm-icon edit" data-bs-toggle="modal" data-bs-target="#modalKategori"
                                onclick='openEdit(<?= json_encode($k) ?>)'><i class="fa-solid fa-pen"></i></button>
                            <form method="POST" action="kategori.php" onsubmit="return confirmDelete('Hapus kategori ini?')" class="d-inline">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id_kategori" value="<?= (int) $k['id_kategori'] ?>">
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

<!-- Modal Tambah/Edit -->
<div class="modal fade" id="modalKategori" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="kategori.php" class="form-modern">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id_kategori" id="formId" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label>Nama Kategori</label>
                    <input type="text" name="nama_kategori" id="inputNama" class="form-control" maxlength="100" required>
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
function openCreate() {
    document.getElementById('modalTitle').innerText = 'Tambah Kategori';
    document.getElementById('formAction').value = 'create';
    document.getElementById('formId').value = '';
    document.getElementById('inputNama').value = '';
}
function openEdit(data) {
    document.getElementById('modalTitle').innerText = 'Edit Kategori';
    document.getElementById('formAction').value = 'update';
    document.getElementById('formId').value = data.id_kategori;
    document.getElementById('inputNama').value = data.nama_kategori;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
