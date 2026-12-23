<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireRole(['admin', 'owner']);

$pageTitle = $pageTitle ?? 'Dashboard Pimpinan';
$flash     = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — DJM Owner Portal</title>

    <!-- Bootstrap 5.3 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons 1.11 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/djm_system/assets/css/style.css">
    <!-- Chart.js 4.x -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<?php require_once __DIR__ . '/sidebar_owner.php'; ?>

<div class="main-content">
    <!-- Topbar -->
    <div class="topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-sm btn-outline-secondary sidebar-toggle d-md-none" id="sidebarToggle">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h5 class="mb-0 fw-600"><?= htmlspecialchars($pageTitle) ?></h5>
        </div>

        <div class="d-flex align-items-center gap-3">
            <!-- Owner badge -->
            <span class="badge bg-dark px-3 py-2 text-white border d-none d-sm-inline-flex align-items-center gap-1">
                <i class="bi bi-shield-check text-warning"></i> Owner / Pimpinan
            </span>

            <!-- User dropdown -->
            <div class="dropdown">
                <button class="btn btn-sm d-flex align-items-center gap-2 border rounded-pill px-3 py-1"
                        type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle fs-5 text-dark"></i>
                    <span class="fw-500 small"><?= htmlspecialchars(getUserName()) ?></span>
                    <i class="bi bi-chevron-down small text-muted"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <span class="dropdown-item-text small text-muted">
                            Role: <strong>Owner / Pimpinan</strong>
                        </span>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item small" href="/djm_system/owner/profile.php">
                            <i class="bi bi-person me-2"></i>Profil Saya
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item small text-danger" href="/djm_system/auth/logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i>Keluar
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Page Content Container -->
    <div class="content-wrapper p-3 p-md-4">
        <?= renderFlash() ?>
