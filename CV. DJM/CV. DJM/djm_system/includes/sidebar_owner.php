<?php
$currentUri = $_SERVER['REQUEST_URI'] ?? '';

function ownerSidebarActive(string $path, string $uri): bool {
    return str_contains($uri, $path);
}
?>
<nav class="sidebar" id="sidebar">
    <!-- Brand -->
    <div class="nav-brand">
        <i class="bi bi-layers me-2"></i>DJM System
        <div class="small fw-normal mt-1 text-warning" style="font-size:0.75rem;">
            <i class="bi bi-shield-lock me-1"></i>Owner / Pimpinan
        </div>
    </div>

    <ul class="nav flex-column px-2 mt-2 gap-1">

        <!-- Dashboard (UC-12) -->
        <li class="nav-item">
            <a href="/djm_system/owner/dashboard.php"
               class="nav-link<?= ownerSidebarActive('/owner/dashboard', $currentUri) ? ' active' : '' ?>">
                <i class="bi bi-grid me-2"></i>Dashboard Ringkasan
            </a>
        </li>

        <li class="nav-item mt-2">
            <div class="text-uppercase text-muted px-3 mb-1" style="font-size: 0.68rem; letter-spacing: 0.5px; opacity: 0.7;">
                Laporan Eksekutif
            </div>
        </li>

        <!-- Laporan Keuangan Bahan (UC-13) -->
        <li class="nav-item">
            <a href="/djm_system/owner/laporan_keuangan_bahan.php"
               class="nav-link<?= ownerSidebarActive('/owner/laporan_keuangan_bahan', $currentUri) ? ' active' : '' ?>">
                <i class="bi bi-file-earmark-bar-graph me-2"></i>Lap. Keuangan Bahan
            </a>
        </li>

        <!-- Laporan Kas Masuk/Keluar (UC-14) -->
        <li class="nav-item">
            <a href="/djm_system/owner/laporan_kas.php"
               class="nav-link<?= ownerSidebarActive('/owner/laporan_kas', $currentUri) ? ' active' : '' ?>">
                <i class="bi bi-cash-stack me-2"></i>Lap. Kas Masuk / Keluar
            </a>
        </li>

        <!-- Laporan Nilai Stok Barang (UC-15) -->
        <li class="nav-item">
            <a href="/djm_system/owner/laporan_stok.php"
               class="nav-link<?= ownerSidebarActive('/owner/laporan_stok', $currentUri) ? ' active' : '' ?>">
                <i class="bi bi-pie-chart me-2"></i>Lap. Nilai Stok Barang
            </a>
        </li>

        <li class="nav-item mt-2">
            <div class="text-uppercase text-muted px-3 mb-1" style="font-size: 0.68rem; letter-spacing: 0.5px; opacity: 0.7;">
                Pengaturan
            </div>
        </li>

        <!-- Manage Akun Pengguna (UC-16) -->
        <li class="nav-item">
            <a href="/djm_system/owner/pengguna.php"
               class="nav-link<?= ownerSidebarActive('/owner/pengguna', $currentUri) ? ' active' : '' ?>">
                <i class="bi bi-people me-2"></i>Manajemen Akun
            </a>
        </li>

    </ul>

    <!-- Quick Info Bottom -->
    <div class="p-3 mt-auto border-top border-secondary border-opacity-25 text-white-50 small">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-info-circle text-info"></i>
            <span style="font-size: 0.75rem;">Hak Akses: Pengawasan &amp; Laporan</span>
        </div>
    </div>
</nav>
