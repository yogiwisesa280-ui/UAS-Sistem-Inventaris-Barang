<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Validator.php';
require_once __DIR__ . '/../classes/Barang.php';
require_once __DIR__ . '/../classes/Kategori.php';
require_once __DIR__ . '/../classes/Supplier.php';
require_once __DIR__ . '/../classes/BarangMasuk.php';
require_once __DIR__ . '/../classes/BarangKeluar.php';
require_once __DIR__ . '/../includes/functions.php';

Auth::requireLogin();

$barangModel = new Barang();
$kategoriModel = new Kategori();
$supplierModel = new Supplier();
$masukModel = new BarangMasuk();
$keluarModel = new BarangKeluar();

$totalBarang = $barangModel->count();
$totalStok = $barangModel->totalStok();
$nilaiStok = $barangModel->totalNilaiStok();
$totalKategori = $kategoriModel->count();
$totalSupplier = $supplierModel->count();
$stokRendah = $barangModel->stokRendah(10);
$stokPerKategori = $barangModel->stokPerKategori();
$rekapMasuk = $masukModel->rekapBulanan();
$rekapKeluar = $keluarModel->rekapBulanan();
$semuaBarang = $barangModel->getAll();

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-box"></i></div>
        <div>
            <div class="stat-value"><?= number_format($totalBarang) ?></div>
            <div class="stat-label">Total Jenis Barang</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-cubes"></i></div>
        <div>
            <div class="stat-value"><?= number_format($totalStok) ?></div>
            <div class="stat-label">Total Unit Stok</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-sack-dollar"></i></div>
        <div>
            <div class="stat-value" style="font-size:18px"><?= formatRupiah($nilaiStok) ?></div>
            <div class="stat-label">Estimasi Nilai Stok</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fa-solid fa-truck-field"></i></div>
        <div>
            <div class="stat-value"><?= number_format($totalKategori) ?> / <?= number_format($totalSupplier) ?></div>
            <div class="stat-label">Kategori / Supplier</div>
        </div>
    </div>
</div>

<div class="dash-grid">
    <div class="card-modern">
        <div class="section-title"><i class="fa-solid fa-chart-column"></i> Arus Barang Masuk vs Keluar (6 Bulan Terakhir)</div>
        <canvas id="chartArus" height="110"></canvas>
    </div>
    <div class="card-modern">
        <div class="section-title"><i class="fa-solid fa-chart-pie"></i> Stok per Kategori</div>
        <canvas id="chartKategori" height="110"></canvas>
    </div>
</div>

<div class="dash-grid" style="grid-template-columns: 1.4fr 1fr;">
    <div class="card-modern">
        <div class="section-title"><i class="fa-solid fa-image"></i> Galeri Stok Barang</div>
        <div class="row g-3">
            <?php if (empty($semuaBarang)): ?>
                <p class="text-muted">Belum ada data barang.</p>
            <?php endif; ?>
            <?php foreach (array_slice($semuaBarang, 0, 8) as $b): ?>
                <?php
                    $statusClass = $b['stok'] <= 0 ? 'habis' : ($b['stok'] <= 10 ? 'rendah' : 'aman');
                    $statusText = $b['stok'] <= 0 ? 'Habis' : ($b['stok'] <= 10 ? 'Rendah' : 'Aman');
                ?>
                <div class="col-6 col-md-3">
                    <div style="border:1px solid var(--border-color);border-radius:12px;overflow:hidden">
                        <?php if (!empty($b['foto']) && is_file(UPLOAD_PATH . $b['foto'])): ?>
                            <img src="../<?= UPLOAD_URL . e($b['foto']) ?>" style="width:100%;height:90px;object-fit:cover" alt="<?= e($b['nama_barang']) ?>">
                        <?php else: ?>
                            <div style="width:100%;height:90px;background:var(--primary-light);display:flex;align-items:center;justify-content:center;color:var(--primary)">
                                <i class="fa-solid fa-image fa-lg"></i>
                            </div>
                        <?php endif; ?>
                        <div style="padding:8px 10px">
                            <div style="font-size:12.5px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($b['nama_barang']) ?></div>
                            <span class="badge-stok <?= $statusClass ?>" style="font-size:10.5px"><?= $statusText ?>: <?= (int)$b['stok'] ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card-modern">
        <div class="section-title"><i class="fa-solid fa-triangle-exclamation" style="color:var(--warning)"></i> Peringatan Stok Rendah</div>
        <?php if (empty($stokRendah)): ?>
            <p class="text-muted" style="font-size:14px">Semua stok barang dalam kondisi aman.</p>
        <?php else: ?>
            <?php foreach ($stokRendah as $s): ?>
                <div class="d-flex justify-content-between align-items-center mb-2" style="padding:10px 0;border-bottom:1px solid #f1f2f6">
                    <div>
                        <div style="font-weight:600;font-size:13.5px"><?= e($s['nama_barang']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted)"><?= e($s['kode_barang']) ?></div>
                    </div>
                    <span class="badge-stok <?= $s['stok'] <= 0 ? 'habis' : 'rendah' ?>"><?= (int)$s['stok'] ?> unit</span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
const bulanLabels = <?= json_encode(array_column($rekapMasuk, 'bulan')) ?>.length
    ? <?= json_encode(array_column($rekapMasuk, 'bulan')) ?>
    : <?= json_encode(array_column($rekapKeluar, 'bulan')) ?>;

new Chart(document.getElementById('chartArus'), {
    type: 'bar',
    data: {
        labels: bulanLabels,
        datasets: [
            {
                label: 'Barang Masuk',
                data: <?= json_encode(array_column($rekapMasuk, 'total')) ?>,
                backgroundColor: '#6366f1',
                borderRadius: 6,
            },
            {
                label: 'Barang Keluar',
                data: <?= json_encode(array_column($rekapKeluar, 'total')) ?>,
                backgroundColor: '#f59e0b',
                borderRadius: 6,
            }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } },
        scales: { y: { beginAtZero: true } }
    }
});

new Chart(document.getElementById('chartKategori'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($stokPerKategori, 'nama_kategori')) ?>,
        datasets: [{
            data: <?= json_encode(array_column($stokPerKategori, 'total_stok')) ?>,
            backgroundColor: ['#6366f1','#06b6d4','#f59e0b','#10b981','#a855f7','#ef4444','#ec4899','#14b8a6'],
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
