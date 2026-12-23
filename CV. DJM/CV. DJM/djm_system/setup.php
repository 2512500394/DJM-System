<?php
/**
 * DJM System - Setup Script
 *
 * This script sets the correct bcrypt-hashed passwords for all 5 system users.
 * Run it ONCE immediately after importing djm_system.sql into MySQL.
 *
 * Access via browser: http://localhost/djm_system/setup.php
 *
 * !! DELETE THIS FILE after running it !!
 */

// -----------------------------------------------------------------------
// Bootstrap
// -----------------------------------------------------------------------
require_once __DIR__ . '/config/database.php';

// -----------------------------------------------------------------------
// User password map  [ username => plaintext_password ]
// -----------------------------------------------------------------------
$userPasswords = [
    'admin'     => 'Admin123!',
    'gudang'    => 'Gudang123!',
    'sici'      => 'Sici123!',
    'melati'    => 'Melati123!',
    'nusantara' => 'Nusantara123!',
    'owner'     => 'Owner123!',
];

// -----------------------------------------------------------------------
// Update passwords
// -----------------------------------------------------------------------
$results  = [];
$allOk    = true;

try {
    $pdo  = getDB();
    $stmt = $pdo->prepare('UPDATE `users` SET `password` = :hash WHERE `username` = :username');

    foreach ($userPasswords as $username => $plain) {
        $hash    = password_hash($plain, PASSWORD_BCRYPT);
        $success = $stmt->execute([':hash' => $hash, ':username' => $username]);
        $rows    = $stmt->rowCount();

        $results[] = [
            'username' => $username,
            'password' => $plain,
            'rows'     => $rows,
            'ok'       => ($success && $rows > 0),
        ];

        if (!$success || $rows === 0) {
            $allOk = false;
        }
    }
} catch (RuntimeException | PDOException $e) {
    $fatalError = $e->getMessage();
}

// -----------------------------------------------------------------------
// HTML Output
// -----------------------------------------------------------------------
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DJM System – Setup</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Segoe UI', Tahoma, sans-serif;
      background: #f0f4f8;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 24px;
    }
    .card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 4px 24px rgba(0,0,0,.1);
      max-width: 640px;
      width: 100%;
      padding: 36px 40px;
    }
    h1 { font-size: 1.6rem; color: #1e3a5f; margin-bottom: 6px; }
    .subtitle { color: #6b7280; font-size: .9rem; margin-bottom: 28px; }

    .alert {
      border-radius: 8px;
      padding: 14px 18px;
      margin-bottom: 24px;
      font-weight: 600;
    }
    .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
    .alert-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

    table { width: 100%; border-collapse: collapse; font-size: .9rem; }
    thead th {
      background: #1e3a5f;
      color: #fff;
      padding: 10px 14px;
      text-align: left;
      font-weight: 600;
    }
    tbody tr:nth-child(even) { background: #f9fafb; }
    tbody td { padding: 10px 14px; border-bottom: 1px solid #e5e7eb; }
    .badge {
      display: inline-block;
      border-radius: 999px;
      padding: 2px 10px;
      font-size: .78rem;
      font-weight: 700;
    }
    .badge-ok  { background: #d1fae5; color: #065f46; }
    .badge-err { background: #fee2e2; color: #991b1b; }

    .warning {
      margin-top: 28px;
      border: 2px dashed #f59e0b;
      border-radius: 8px;
      padding: 14px 18px;
      background: #fffbeb;
      color: #92400e;
      font-size: .88rem;
    }
    .warning strong { display: block; margin-bottom: 4px; font-size: .95rem; }
    code {
      background: #f3f4f6;
      padding: 2px 6px;
      border-radius: 4px;
      font-size: .85rem;
    }
  </style>
</head>
<body>
<div class="card">
  <h1>🔧 DJM System – Setup</h1>
  <p class="subtitle">Menetapkan password yang benar untuk semua akun pengguna.</p>

  <?php if (isset($fatalError)): ?>
    <div class="alert alert-error">
      ❌ Koneksi database gagal:<br>
      <code><?= htmlspecialchars($fatalError) ?></code>
    </div>

  <?php else: ?>

    <div class="alert <?= $allOk ? 'alert-success' : 'alert-error' ?>">
      <?= $allOk
            ? '✅ Semua password berhasil diperbarui!'
            : '⚠️ Beberapa password gagal diperbarui. Periksa tabel di bawah.' ?>
    </div>

    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Username</th>
          <th>Password</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($results as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong><?= htmlspecialchars($r['username']) ?></strong></td>
          <td><code><?= htmlspecialchars($r['password']) ?></code></td>
          <td>
            <span class="badge <?= $r['ok'] ? 'badge-ok' : 'badge-err' ?>">
              <?= $r['ok'] ? '✓ OK' : '✗ GAGAL' ?>
            </span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  <?php endif; ?>

  <div class="warning">
    <strong>⚠️ Penting – Hapus file ini setelah setup selesai!</strong>
    Jalankan perintah berikut di terminal, atau hapus manual via File Explorer:<br><br>
    <code>del "<?= htmlspecialchars(__FILE__) ?>"</code>
  </div>
</div>
</body>
</html>
