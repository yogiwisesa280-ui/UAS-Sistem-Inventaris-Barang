<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Validator.php';
require_once __DIR__ . '/../classes/Supplier.php';
require_once __DIR__ . '/../includes/functions.php';

Auth::requireLogin();
$supplierModel = new Supplier();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireRole(['Admin', 'Petugas']);

    if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
        redirect('supplier.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $data = [
            'nama_supplier' => Validator::sanitizeString($_POST['nama_supplier'] ?? ''),
            'alamat'        => Validator::sanitizeString($_POST['alamat'] ?? ''),
            'telepon'       => Validator::sanitizeString($_POST['telepon'] ?? ''),
            'email'         => Validator::sanitizeString($_POST['email'] ?? ''),
        ];

        $errors = [];
        if (!Validator::required($data['nama_supplier'])) $errors[] = 'Nama supplier wajib diisi.';
        if ($data['email'] !== '' && !Validator::isEmail($data['email'])) $errors[] = 'Format email tidak valid.';
        if ($data['telepon'] !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $data['telepon'])) $errors[] = 'Format telepon tidak valid.';

        if ($errors) {
            setFlash('danger', implode(' ', $errors));
            redirect('supplier.php');
        }

        if ($action === 'create') {
            $supplierModel->create($data);
            setFlash('success', 'Supplier berhasil ditambahkan.');
        } else {
            $id = (int) ($_POST['id_supplier'] ?? 0);
            $supplierModel->update($id, $data);
            setFlash('success', 'Supplier berhasil diperbarui.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id_supplier'] ?? 0);
        $result = $supplierModel->delete($id);
        setFlash($result['success'] ? 'success' : 'danger', $result['success'] ? 'Supplier berhasil dihapus.' : $result['message']);
    }

    redirect('supplier.php');
}

$daftarSupplier = $supplierModel->getAll();
$pageTitle = 'Supplier';
$currentPage = 'supplier';
include __DIR__ . '/../includes/header.php';
?>

<div class="card-modern">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="section-title mb-0"><i class="fa-solid fa-truck-field"></i> Daftar Supplier</div>
        <?php if (Auth::canWrite()): ?>
        <button class="btn-primary-modern" data-bs-toggle="modal" data-bs-target="#modalSupplier" onclick="openCreate()">
            <i class="fa-solid fa-plus"></i> Tambah Supplier
        </button>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table-modern">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Nama Supplier</th>
                    <th>Alamat</th>
                    <th>Telepon</th>
                    <th>Email</th>
                    <?php if (Auth::canWrite()): ?><th style="width:120px">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarSupplier)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data supplier.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftarSupplier as $i => $s): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($s['nama_supplier']) ?></td>
                    <td><?= e($s['alamat']) ?: '-' ?></td>
                    <td><?= e($s['telepon']) ?: '-' ?></td>
                    <td><?= e($s['email']) ?: '-' ?></td>
                    <?php if (Auth::canWrite()): ?>
                    <td>
                        <div class="d-flex gap-2">
                            <button class="btn-sm-icon edit" data-bs-toggle="modal" data-bs-target="#modalSupplier"
                                onclick='openEdit(<?= json_encode($s) ?>)'><i class="fa-solid fa-pen"></i></button>
                            <form method="POST" action="supplier.php" onsubmit="return confirmDelete('Hapus supplier ini?')" class="d-inline">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id_supplier" value="<?= (int) $s['id_supplier'] ?>">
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

<div class="modal fade" id="modalSupplier" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="supplier.php" class="form-modern">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id_supplier" id="formId" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Nama Supplier</label>
                        <input type="text" name="nama_supplier" id="inputNama" class="form-control" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label>Alamat</label>
                        <textarea name="alamat" id="inputAlamat" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Telepon</label>
                        <input type="text" name="telepon" id="inputTelepon" class="form-control" maxlength="20" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label>Email</label>
                        <input type="email" name="email" id="inputEmail" class="form-control" maxlength="100">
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
function openCreate() {
    document.getElementById('modalTitle').innerText = 'Tambah Supplier';
    document.getElementById('formAction').value = 'create';
    document.getElementById('formId').value = '';
    ['Nama','Alamat','Telepon','Email'].forEach(f => document.getElementById('input'+f).value = '');
}
function openEdit(data) {
    document.getElementById('modalTitle').innerText = 'Edit Supplier';
    document.getElementById('formAction').value = 'update';
    document.getElementById('formId').value = data.id_supplier;
    document.getElementById('inputNama').value = data.nama_supplier;
    document.getElementById('inputAlamat').value = data.alamat || '';
    document.getElementById('inputTelepon').value = data.telepon || '';
    document.getElementById('inputEmail').value = data.email || '';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
