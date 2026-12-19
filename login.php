<?php
/**
 * NS Prime Sports - Customer Login Page
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (isUserLoggedIn()) {
    header("Location: " . base_url('user/dashboard.php'));
    exit;
}

$error = '';
$redirect = $_GET['redirect'] ?? $_SESSION['intended_url'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both your email address and password.';
        } else {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] !== 'active') {
                    $error = 'Your customer account is currently ' . htmlspecialchars($user['status']) . '. Please contact support.';
                } else {
                    // Login success
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_email'] = $user['email'];

                    // Associate any guest cart items with this user
                    $cartId = getCartId();

                    setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');

                    $target = !empty($redirect) ? $redirect : base_url('user/dashboard.php');
                    unset($_SESSION['intended_url']);
                    header("Location: " . $target);
                    exit;
                }
            } else {
                $error = 'Invalid email address or password. Please verify and try again.';
            }
        }
    }
}

$pageTitle = "Customer Login";
$metaRobots = "noindex, nofollow";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 p-md-5">
                    <div class="text-center mb-4">
                        <img src="<?= e(getBrandLogoUrl()) ?>" alt="NS Prime Sports" style="height: 55px; max-width: 160px; object-fit: contain;" class="mb-3">
                        <h4 class="text-white fw-bold mb-1">Customer Sign In</h4>
                        <p class="text-secondary small mb-0">Access your gear orders, address book, and support</p>
                    </div>

                    <?= displayFlash() ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-envelope"></i></span>
                                <input type="email" name="email" class="form-control form-control-ns" placeholder="name@example.com" value="<?= e($_POST['email'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <label class="form-label text-secondary small fw-bold">Password</label>
                                <a href="<?= base_url('forgot-password.php') ?>" class="text-ns-red small text-decoration-none">Forgot password?</a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-lock"></i></span>
                                <input type="password" name="password" id="loginPass" class="form-control form-control-ns" placeholder="Enter your password" required>
                                <button type="button" class="btn btn-dark border-ns-dark text-secondary" onclick="togglePass('loginPass', this)"><i class="fas fa-eye"></i></button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-ns-red w-100 py-2 fw-bold mt-2">
                            Sign In to Account <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </form>

                    <div class="p-3 bg-dark border border-ns-dark rounded mt-4 text-center small text-secondary">
                        <strong>Demo Customer Login:</strong><br>
                        Email: <code class="text-white">rahul.sharma@example.com</code><br>
                        Password: <code class="text-white">User@123456</code>
                    </div>

                    <div class="text-center mt-4 text-secondary small">
                        Don't have an account yet? <a href="<?= base_url('register.php') ?>" class="text-ns-red fw-bold text-decoration-none">Create Account</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
