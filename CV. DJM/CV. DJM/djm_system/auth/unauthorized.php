<?php
/**
 * 403 Unauthorized Access Screen
 */
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak — CV. Dadi Jaya Mandiri</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height: 100vh;">
<div class="card p-4 text-center border-0 shadow-sm" style="max-width: 420px;">
    <div class="text-danger mb-3">
        <i class="bi bi-shield-lock-fill" style="font-size: 3.5rem;"></i>
    </div>
    <h4 class="fw-bold text-dark">Akses Tidak Diizinkan</h4>
    <p class="text-muted small">Anda tidak memiliki hak akses (permission) untuk membuka halaman ini.</p>
    <div class="mt-3">
        <a href="/djm_system/index.php" class="btn btn-primary px-4">Kembali ke Halaman Utama</a>
    </div>
</div>
</body>
</html>
