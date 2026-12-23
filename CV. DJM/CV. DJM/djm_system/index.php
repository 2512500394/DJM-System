<?php
/**
 * Main entry point - redirects based on login & role
 */
require_once __DIR__ . '/includes/auth.php';

if (!isLoggedIn()) {
    header('Location: /djm_system/auth/login.php');
    exit;
}

$role = getUserRole();
if ($role === 'admin') {
    header('Location: /djm_system/admin/dashboard.php');
} elseif ($role === 'owner') {
    header('Location: /djm_system/owner/dashboard.php');
} elseif ($role === 'kepala_gudang') {
    header('Location: /djm_system/warehouse/dashboard.php');
} elseif ($role === 'pelanggan') {
    header('Location: /djm_system/customer/dashboard.php');
} else {
    header('Location: /djm_system/auth/login.php');
}
exit;
