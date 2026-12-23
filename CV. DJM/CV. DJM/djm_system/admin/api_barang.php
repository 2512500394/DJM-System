<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';

$id  = (int)($_GET['id'] ?? 0);
$pdo = getDB();

$stmt = $pdo->prepare(
    'SELECT id, kode_kain, nama_kain, satuan, harga_satuan, stok_saat_ini
     FROM barang WHERE id = ? AND status = "aktif"'
);
$stmt->execute([$id]);
$barang = $stmt->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($barang ?: []);
