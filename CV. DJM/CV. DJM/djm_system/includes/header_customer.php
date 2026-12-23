<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireRole(['pelanggan']);

$pageTitle = $pageTitle ?? 'Portal Pelanggan';
$flash     = getFlashMessage();
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — DJM Pelanggan</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/djm_system/assets/css/style.css">
</head>
<body style="background: var(--bg);">

<!-- Customer Navbar -->
<nav class="navbar navbar-expand-md navbar-dark shadow-sm" style="background: var(--dark); padding: 12px 24px;">
    <div class="container-fluid">
        <a class="navbar-brand fw-700 d-flex align-items-center gap-2" href="/djm_system/customer/dashboard.php">
            <i class="bi bi-layers text-primary fs-4"></i>
            <span>CV. Dadi Jaya Mandiri</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#customerNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="customerNav">
            <ul class="navbar-nav me-auto gap-1 ms-md-3">
                <li class="nav-item">
                    <a class="nav-link<?= str_contains($currentUri, '/customer/dashboard') ? ' active text-white fw-bold' : '' ?>"
                       href="/djm_system/customer/dashboard.php">
                        <i class="bi bi-grid me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= str_contains($currentUri, '/customer/tagihan') ? ' active text-white fw-bold' : '' ?>"
                       href="/djm_system/customer/tagihan.php">
                        <i class="bi bi-receipt me-1"></i>Tagihan Saya
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= str_contains($currentUri, '/customer/riwayat') ? ' active text-white fw-bold' : '' ?>"
                       href="/djm_system/customer/riwayat.php">
                        <i class="bi bi-clock-history me-1"></i>Riwayat Pembayaran
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto gap-1">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 text-white" href="#"
                       role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle fs-5 text-primary"></i>
                        <span><?= htmlspecialchars(getUserName()) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><a class="dropdown-item" href="/djm_system/customer/profile.php"><i class="bi bi-person me-2"></i>Profil Toko</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="/djm_system/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4">
    <?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
