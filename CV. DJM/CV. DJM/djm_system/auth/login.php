<?php
/**
 * User Login Handler & View
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = getUserRole();
    if ($role === 'admin') header('Location: /djm_system/admin/dashboard.php');
    elseif ($role === 'owner') header('Location: /djm_system/owner/dashboard.php');
    elseif ($role === 'kepala_gudang') header('Location: /djm_system/warehouse/dashboard.php');
    else header('Location: /djm_system/customer/dashboard.php');
    exit;
}

$error = '';
$username_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $username_val = $username;

    if (empty($username) || empty($password)) {
        $error = 'Silakan masukkan username dan password.';
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();

            if ($user && $user['status'] === 'aktif' && password_verify($password, $user['password'])) {
                // Success: store session
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header('Location: /djm_system/admin/dashboard.php');
                } elseif ($user['role'] === 'owner') {
                    header('Location: /djm_system/owner/dashboard.php');
                } elseif ($user['role'] === 'kepala_gudang') {
                    header('Location: /djm_system/warehouse/dashboard.php');
                } else {
                    header('Location: /djm_system/customer/dashboard.php');
                }
                exit;
            } else {
                $error = 'Username atau password tidak sesuai, atau akun dinonaktifkan.';
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — CV. Dadi Jaya Mandiri</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/djm_system/assets/css/style.css">
    <style>
        body {
            background-color: #F8FAFC;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
        }
        .login-card {
            width: 100%;
            max-width: 440px;
            background: #FFFFFF;
            border-radius: 12px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -2px rgba(0,0,0,0.05);
            padding: 32px;
        }
        .brand-badge {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            background: #EFF6FF;
            color: #2563EB;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin: 0 auto 16px;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="text-center mb-4">
        <div class="brand-badge">
            <i class="bi bi-layers"></i>
        </div>
        <h4 class="fw-700 text-dark mb-1">CV. Dadi Jaya Mandiri</h4>
        <p class="text-muted small mb-0">Sistem Informasi Penjualan & Pengolahan Laporan</p>
    </div>

    <?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 px-3 small d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
        <div><?= htmlspecialchars($error) ?></div>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <label class="form-label small fw-600">Username atau Email</label>
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-person"></i></span>
                <input type="text" name="username" class="form-control border-start-0 ps-0"
                       placeholder="Masukkan username atau email" value="<?= htmlspecialchars($username_val) ?>" required autofocus>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label small fw-600">Kata Sandi</label>
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                <input type="password" name="password" id="passwordInput" class="form-control border-start-0 ps-0"
                       placeholder="Masukkan kata sandi" required>
                <button class="btn btn-outline-secondary border-start-0" type="button" onclick="togglePassword()">
                    <i class="bi bi-eye" id="eyeIcon"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-600 mb-3" style="background:#2563EB; border-color:#2563EB;">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
        </button>
    </form>

    <div class="border-top pt-3 text-center">
        <p class="text-muted small mb-1">Akun Demo Mahasiswa & Dosen:</p>
        <div class="d-flex flex-wrap gap-1 justify-content-center">
            <span class="badge bg-light text-dark border">admin / Admin123!</span>
            <span class="badge bg-light text-dark border">owner / Owner123!</span>
            <span class="badge bg-light text-dark border">gudang / Gudang123!</span>
            <span class="badge bg-light text-dark border">sici / Sici123!</span>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('passwordInput');
    const icon = document.getElementById('eyeIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    }
}
</script>

</body>
</html>
