<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /djm_system/auth/login.php');
        exit;
    }
}

function requireRole($roles) {
    requireLogin();
    if (!in_array($_SESSION['user_role'], (array)$roles)) {
        header('Location: /djm_system/auth/unauthorized.php');
        exit;
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

function getUserName() {
    return $_SESSION['user_name'] ?? null;
}

function isAdmin() {
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

function isKepalaGudang() {
    return ($_SESSION['user_role'] ?? '') === 'kepala_gudang';
}

function isPelanggan() {
    return ($_SESSION['user_role'] ?? '') === 'pelanggan';
}

function isOwner() {
    return ($_SESSION['user_role'] ?? '') === 'owner';
}
