<?php
// Determine active page for sidebar highlight
$currentUri = $_SERVER['REQUEST_URI'] ?? '';

function sidebarIsActive(string $path, string $uri): bool {
    return str_contains($uri, $path);
}
?>
<nav class="sidebar" id="sidebar">
    <!-- Brand -->
    <div class="nav-brand">
        <i class="bi bi-layers me-2"></i>DJM System
        <div class="small fw-normal mt-1 opacity-50" style="font-size:0.75rem;">Admin Panel</div>
    </div>

    <ul class="nav flex-column px-2 mt-2 gap-1">

        <!-- Dashboard -->
        <li class="nav-item">
            <a href="/djm_system/admin/dashboard.php"
               class="nav-link<?= sidebarIsActive('/admin/dashboard', $currentUri) ? ' active' : '' ?>">
                <i class="bi bi-grid me-2"></i>Dashboard
            </a>
        </li>

        <!-- Persediaan -->
        <li class="nav-item">
            <a href="#menuPersediaan" data-bs-toggle="collapse" role="button"
               aria-expanded="<?= sidebarIsActive('/admin/barang', $currentUri) || sidebarIsActive('/admin/stok', $currentUri) ? 'true' : 'false' ?>"
               class="nav-link d-flex justify-content-between align-items-center<?= sidebarIsActive('/admin/barang', $currentUri) || sidebarIsActive('/admin/stok', $currentUri) ? ' active' : '' ?>">
                <span><i class="bi bi-box-seam me-2"></i>Persediaan</span>
                <i class="bi bi-chevron-down small"></i>
            </a>
            <div class="collapse<?= sidebarIsActive('/admin/barang', $currentUri) || sidebarIsActive('/admin/stok', $currentUri) ? ' show' : '' ?>" id="menuPersediaan">
                <ul class="sub-nav nav flex-column">
                    <li class="nav-item">
                        <a href="/djm_system/admin/barang.php"
                           class="nav-link<?= sidebarIsActive('/admin/barang', $currentUri) ? ' active' : '' ?>">
                            <i class="bi bi-tags me-2"></i>Data Barang
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="/djm_system/admin/stok.php"
                           class="nav-link<?= sidebarIsActive('/admin/stok', $currentUri) ? ' active' : '' ?>">
                            <i class="bi bi-arrow-left-right me-2"></i>Stok Masuk / Keluar
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- Penjualan -->
        <li class="nav-item">
            <a href="#menuPenjualan" data-bs-toggle="collapse" role="button"
               aria-expanded="<?= sidebarIsActive('/admin/invoice', $currentUri) || sidebarIsActive('/admin/surat_jalan', $currentUri) ? 'true' : 'false' ?>"
               class="nav-link d-flex justify-content-between align-items-center<?= sidebarIsActive('/admin/invoice', $currentUri) || sidebarIsActive('/admin/surat_jalan', $currentUri) ? ' active' : '' ?>">
                <span><i class="bi bi-receipt me-2"></i>Penjualan</span>
                <i class="bi bi-chevron-down small"></i>
            </a>
            <div class="collapse<?= sidebarIsActive('/admin/invoice', $currentUri) || sidebarIsActive('/admin/surat_jalan', $currentUri) ? ' show' : '' ?>" id="menuPenjualan">
                <ul class="sub-nav nav flex-column">
                    <li class="nav-item">
                        <a href="/djm_system/admin/invoice.php"
                           class="nav-link<?= sidebarIsActive('/admin/invoice', $currentUri) ? ' active' : '' ?>">
                            <i class="bi bi-file-text me-2"></i>Invoice Penjualan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="/djm_system/admin/surat_jalan.php"
                           class="nav-link<?= sidebarIsActive('/admin/surat_jalan', $currentUri) ? ' active' : '' ?>">
                            <i class="bi bi-truck me-2"></i>Surat Jalan
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- Pelanggan -->
        <li class="nav-item">
            <a href="/djm_system/admin/pelanggan.php"
               class="nav-link<?= sidebarIsActive('/admin/pelanggan', $currentUri) ? ' active' : '' ?>">
                <i class="bi bi-people me-2"></i>Data Pelanggan
            </a>
        </li>

        <!-- Keuangan -->
        <li class="nav-item">
            <a href="#menuKeuangan" data-bs-toggle="collapse" role="button"
               aria-expanded="<?= sidebarIsActive('/admin/kas', $currentUri) || sidebarIsActive('/admin/biaya', $currentUri) ? 'true' : 'false' ?>"
               class="nav-link d-flex justify-content-between align-items-center<?= sidebarIsActive('/admin/kas', $currentUri) || sidebarIsActive('/admin/biaya', $currentUri) ? ' active' : '' ?>">
                <span><i class="bi bi-wallet2 me-2"></i>Keuangan</span>
                <i class="bi bi-chevron-down small"></i>
            </a>
            <div class="collapse<?= sidebarIsActive('/admin/kas', $currentUri) || sidebarIsActive('/admin/biaya', $currentUri) ? ' show' : '' ?>" id="menuKeuangan">
                <ul class="sub-nav nav flex-column">
                    <li class="nav-item">
                        <a href="/djm_system/admin/kas_masuk.php"
                           class="nav-link<?= sidebarIsActive('/admin/kas_masuk', $currentUri) ? ' active' : '' ?>">
                            <i class="bi bi-cash-coin me-2"></i>Kas Masuk
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="/djm_system/admin/kas_keluar.php"
                           class="nav-link<?= sidebarIsActive('/admin/kas_keluar', $currentUri) ? ' active' : '' ?>">
                            <i class="bi bi-cash-stack me-2"></i>Kas Keluar
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="/djm_system/admin/biaya_operasional.php"
                           class="nav-link<?= sidebarIsActive('/admin/biaya_operasional', $currentUri) ? ' active' : '' ?>">
                            <i class="bi bi-calculator me-2"></i>Biaya Operasional
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- Laporan -->
        <li class="nav-item">
            <a href="#menuLaporan" data-bs-toggle="collapse" role="button"
               aria-expanded="<?= sidebarIsActive('/admin/laporan', $currentUri) ? 'true' : 'false' ?>"
               class="nav-link d-flex justify-content-between align-items-center<?= sidebarIsActive('/admin/laporan', $currentUri) ? ' active' : '' ?>">
                <span><i class="bi bi-bar-chart me-2"></i>Laporan</span>
                <i class="bi bi-chevron-down small"></i>
            </a>
            <div class="collapse<?= sidebarIsActive('/admin/laporan', $currentUri) ? ' show' : '' ?>" id="menuLaporan">
                <ul class="sub-nav nav flex-column">
                    <li class="nav-item">
                        <a href="/djm_system/admin/laporan_keuangan_bahan.php"
                           class="nav-link<?= sidebarIsActive('/admin/laporan_keuangan_bahan', $currentUri) ? ' active' : '' ?>">
                            <i class="bi bi-graph-up me-2"></i>Lap. Keuangan Bahan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="/djm_system/admin/laporan_kas.php"
                           class="nav-link<?= sidebarIsActive('/admin/laporan_kas', $currentUri) ? ' active' : '' ?>">
                            <i class="bi bi-journal-text me-2"></i>Lap. Kas Masuk/Keluar
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="/djm_system/admin/laporan_stok.php"
                           class="nav-link<?= sidebarIsActive('/admin/laporan_stok', $currentUri) ? ' active' : '' ?>">
                            <i class="bi bi-clipboard-data me-2"></i>Lap. Nilai Stok
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- Pengaturan -->
        <li class="nav-item">
            <a href="/djm_system/admin/pengguna.php"
               class="nav-link<?= sidebarIsActive('/admin/pengguna', $currentUri) ? ' active' : '' ?>">
                <i class="bi bi-person-gear me-2"></i>Manajemen Akun
            </a>
        </li>

    </ul>
</nav>
