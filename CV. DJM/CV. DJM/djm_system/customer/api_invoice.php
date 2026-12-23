<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('pelanggan');
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$pdo = getDB();
$userId = getUserId();

$stmtP = $pdo->prepare('SELECT id FROM pelanggan WHERE user_id = ? AND status="aktif"');
$stmtP->execute([$userId]);
$pelanggan_id = $stmtP->fetchColumn();

if (!$pelanggan_id) {
    echo json_encode(['error' => 'Pelanggan tidak valid']);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT id, nomor_invoice, tanggal, total, total_terbayar, sisa_tagihan, status_bayar FROM invoice WHERE id = ? AND pelanggan_id = ?');
$stmt->execute([$id, $pelanggan_id]);
$invoice = $stmt->fetch();

echo json_encode($invoice ?: ['error' => 'Invoice tidak ditemukan']);
