<?php
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
function gudangSidebarActive(string $path, string $uri): bool {
    return str_contains($uri, $path);
}
?>
<nav class="sidebar" id="sidebar">
    <div class="nav-brand">
        <i class="bi bi-layers me-2"></i>DJM System
        <div class="small fw-normal mt-1 opacity-50" style="font-size:0.75rem;">Kepala Gudang</div>
    </div>

    <ul class="nav flex-column px-2 mt-2 gap-1">

        <!-- Dashboard -->
        <li class="nav-item">
            <a href="/djm_system/warehouse/dashboard.php"
               class="nav-link<?= gudangSidebarActive('/warehouse/dashboard', $currentUri) ? ' active' : '' ?>">
                <i class="bi bi-grid me-2"></i>Dashboard
            </a>
        </li>

        <!-- Persediaan -->
        <li class="nav-item">
            <a href="/djm_system/warehouse/stok.php"
               class="nav-link<?= gudangSidebarActive('/warehouse/stok', $currentUri) ? ' active' : '' ?>">
                <i class="bi bi-box-seam me-2"></i>Stok Masuk / Keluar
            </a>
        </li>

        <!-- Penjualan / Surat Jalan -->
        <li class="nav-item">
            <a href="/djm_system/warehouse/surat_jalan.php"
               class="nav-link<?= gudangSidebarActive('/warehouse/surat_jalan', $currentUri) ? ' active' : '' ?>">
                <i class="bi bi-truck me-2"></i>Surat Jalan
            </a>
        </li>

    </ul>
</nav>
