<?php
$currentUser = Auth::user();
$pageTitle = $pageTitle ?? 'Dashboard';
$currentPage = $currentPage ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
</head>
<body>

<div class="app-wrapper">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
            <div class="brand-text">
                <span class="brand-title">Inventaris</span>
                <span class="brand-sub">Management System</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <span class="nav-heading">Menu Utama</span>
            <a href="dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i> <span>Dashboard</span>
            </a>

            <span class="nav-heading">Master Data</span>
            <a href="kategori.php" class="nav-link <?= $currentPage === 'kategori' ? 'active' : '' ?>">
                <i class="fa-solid fa-tags"></i> <span>Kategori</span>
            </a>
            <a href="supplier.php" class="nav-link <?= $currentPage === 'supplier' ? 'active' : '' ?>">
                <i class="fa-solid fa-truck-field"></i> <span>Supplier</span>
            </a>
            <a href="barang.php" class="nav-link <?= $currentPage === 'barang' ? 'active' : '' ?>">
                <i class="fa-solid fa-box-open"></i> <span>Barang</span>
            </a>

            <span class="nav-heading">Transaksi</span>
            <a href="barang_masuk.php" class="nav-link <?= $currentPage === 'barang_masuk' ? 'active' : '' ?>">
                <i class="fa-solid fa-download"></i> <span>Barang Masuk</span>
            </a>
            <a href="barang_keluar.php" class="nav-link <?= $currentPage === 'barang_keluar' ? 'active' : '' ?>">
                <i class="fa-solid fa-upload"></i> <span>Barang Keluar</span>
            </a>

            <?php if (Auth::isAdmin()): ?>
            <span class="nav-heading">Administrasi</span>
            <a href="users.php" class="nav-link <?= $currentPage === 'users' ? 'active' : '' ?>">
                <i class="fa-solid fa-users-gear"></i> <span>Pengguna</span>
            </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="../logout.php" class="nav-link logout-link" onclick="return confirm('Yakin ingin logout?')">
                <i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main content -->
    <div class="main-content">
        <header class="topbar">
            <button class="btn-toggle" id="sidebarToggle"><i class="fa-solid fa-bars"></i></button>
            <h1 class="page-title"><?= e($pageTitle) ?></h1>
            <div class="topbar-user">
                <div class="user-role-badge role-<?= strtolower(e($currentUser['role'] ?? '')) ?>">
                    <?= e($currentUser['role'] ?? '') ?>
                </div>
                <div class="user-avatar"><?= e(mb_substr($currentUser['nama'] ?? 'U', 0, 1)) ?></div>
                <div class="user-info">
                    <span class="user-name"><?= e($currentUser['nama'] ?? '') ?></span>
                    <span class="user-username">@<?= e($currentUser['username'] ?? '') ?></span>
                </div>
            </div>
        </header>

        <main class="page-content">
            <?php $flash = getFlash(); ?>
            <?php if ($flash): ?>
                <div class="alert-toast alert-<?= e($flash['type']) ?>">
                    <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i>
                    <?= e($flash['message']) ?>
                    <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
                </div>
            <?php endif; ?>
