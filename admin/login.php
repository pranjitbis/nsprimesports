<?php
/**
 * NS Prime Sports - Super Admin Login
 */
$pageTitle = "Super Admin Login";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (isAdminLoggedIn()) {
    header("Location: " . base_url('admin/dashboard.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh.';
    } else {
        $usernameOrEmail = trim($_POST['username_or_email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($usernameOrEmail) || empty($password)) {
            $error = 'Please enter your username/email and password.';
        } else {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM admins WHERE (username = :u1 OR email = :u2) LIMIT 1");
            $stmt->execute(['u1' => $usernameOrEmail, 'u2' => $usernameOrEmail]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                if ($admin['status'] !== 'active') {
                    $error = 'Admin account is currently disabled.';
                } else {
                    // Update last login
                    $db->prepare("UPDATE admins SET last_login = NOW() WHERE id = :id")->execute(['id' => $admin['id']]);

                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int)$admin['id'];
                    $_SESSION['admin_user'] = $admin['username'];
                    $_SESSION['admin_name'] = $admin['full_name'];
                    $_SESSION['admin_role'] = $admin['role'];

                    setFlash('success', 'Authenticated as Super Admin.');
                    header("Location: " . base_url('admin/dashboard.php'));
                    exit;
                }
            } else {
                $error = 'Invalid credentials. Access restricted to authorized personnel.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Login | NS Prime Sports</title>
    <link rel="icon" type="image/png" href="<?= e(getBrandLogoUrl()) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= asset_url('css/style.css') ?>">
</head>
<body class="bg-dark d-flex align-items-center justify-content-center min-vh-100 p-3" style="background: radial-gradient(circle, #1a1a1a 0%, #050505 100%) !important;">

    <div class="card bg-ns-card border-ns-dark text-white p-4 p-md-5 rounded-3 shadow-lg" style="max-width: 440px; width: 100%;">
        <div class="text-center mb-4">
            <img src="<?= e(getBrandLogoUrl()) ?>" alt="NS Prime Sports" style="height: 64px; max-width: 180px; object-fit: contain;" class="mb-3">
            <h4 class="fw-black mb-1">SUPER ADMIN PORTAL</h4>
            <span class="badge bg-ns-red text-uppercase px-3 py-1">Authorized Access Only</span>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger small"><i class="fas fa-triangle-exclamation me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label text-secondary small fw-bold">Admin Username or Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-user-shield"></i></span>
                    <input type="text" name="username_or_email" class="form-control form-control-ns" placeholder="admin@nsprimesports.com" value="<?= e($_POST['username_or_email'] ?? '') ?>" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label text-secondary small fw-bold">Master Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-lock"></i></span>
                    <input type="password" name="password" id="adminPassInput" class="form-control form-control-ns" placeholder="Enter password" required>
                    <button type="button" class="btn btn-dark border-ns-dark text-secondary" onclick="togglePass('adminPassInput', this)"><i class="fas fa-eye"></i></button>
                </div>
            </div>

            <button type="submit" class="btn btn-ns-red w-100 py-2 fw-bold fs-6">
                <i class="fas fa-right-to-bracket me-2"></i> Login to Dashboard
            </button>
        </form>

        <div class="p-3 bg-dark border border-ns-dark rounded mt-4 text-center small text-secondary">
            <strong>Default Super Admin Credentials:</strong><br>
            Email: <code class="text-white">admin@nsprimesports.com</code><br>
            Password: <code class="text-white">Admin@123456</code>
        </div>

        <div class="text-center mt-4">
            <a href="<?= base_url() ?>" class="text-secondary small text-decoration-none">
                <i class="fas fa-arrow-left me-1"></i> Return to Live Storefront
            </a>
        </div>
    </div>

    <script>
    function togglePass(id, btn) {
        const input = document.getElementById(id);
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerHTML = '<i class="fas fa-eye-slash"></i>';
        } else {
            input.type = 'password';
            btn.innerHTML = '<i class="fas fa-eye"></i>';
        }
    }
    </script>
</body>
</html>
