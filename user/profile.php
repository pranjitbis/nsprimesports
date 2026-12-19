<?php
/**
 * NS Prime Sports - Customer Profile & Security
 */
$pageTitle = "My Profile";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

requireUserLogin();
$user = getLoggedInUser();
$db = getDB();

$error = '';
$passError = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');

        if (empty($fullName) || empty($email) || empty($mobile)) {
            $error = 'All profile fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check if email taken by someone else
            $stmtChk = $db->prepare("SELECT id FROM users WHERE email = :em AND id != :uid LIMIT 1");
            $stmtChk->execute(['em' => $email, 'uid' => $user['id']]);
            if ($stmtChk->fetch()) {
                $error = 'This email address is already in use by another account.';
            } else {
                $stmtUp = $db->prepare("UPDATE users SET full_name = :fn, email = :em, mobile = :mob WHERE id = :uid");
                $stmtUp->execute(['fn' => $fullName, 'em' => $email, 'mob' => $mobile, 'uid' => $user['id']]);
                $_SESSION['user_name'] = $fullName;
                $_SESSION['user_email'] = $email;
                setFlash('success', 'Profile details updated successfully.');
                header("Location: " . base_url('user/profile.php'));
                exit;
            }
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $passError = 'Session expired. Please try again.';
    } else {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        $stmtU = $db->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
        $stmtU->execute(['id' => $user['id']]);
        $row = $stmtU->fetch();

        if (!password_verify($currentPass, $row['password'])) {
            $passError = 'Current password is incorrect.';
        } elseif (strlen($newPass) < 6) {
            $passError = 'New password must be at least 6 characters.';
        } elseif ($newPass !== $confirmPass) {
            $passError = 'New password and confirmation do not match.';
        } else {
            $newHash = password_hash($newPass, PASSWORD_BCRYPT);
            $stmtUpP = $db->prepare("UPDATE users SET password = :pw WHERE id = :uid");
            $stmtUpP->execute(['pw' => $newHash, 'uid' => $user['id']]);
            setFlash('success', 'Your password has been changed securely.');
            header("Location: " . base_url('user/profile.php'));
            exit;
        }
    }
}
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('user/dashboard.php') ?>" class="text-secondary text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">My Profile</li>
            </ol>
        </nav>

        <?= displayFlash() ?>

        <div class="row g-4">
            <!-- Left Sidebar -->
            <div class="col-lg-3 col-xl-3 col-xxl-2">
                <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
            </div>

            <!-- Right Profile Content -->
            <div class="col-lg-9 col-xl-9 col-xxl-10">
                <!-- Profile Information Card -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                    <h5 class="text-white fw-bold mb-3 border-bottom border-ns-dark pb-2">
                        <i class="fas fa-id-card text-ns-red me-2"></i> Personal Information
                    </h5>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">Full Name</label>
                                <input type="text" name="full_name" class="form-control form-control-ns" value="<?= e($user['full_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">Email Address</label>
                                <input type="email" name="email" class="form-control form-control-ns" value="<?= e($user['email']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">Mobile Number</label>
                                <input type="tel" name="mobile" class="form-control form-control-ns" pattern="[0-9]{10}" value="<?= e($user['mobile']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">My Referral Code</label>
                                <input type="text" class="form-control form-control-ns bg-dark text-white fw-bold" value="<?= e($user['referral_code']) ?>" readonly>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top border-ns-dark text-end">
                            <button type="submit" name="update_profile" class="btn btn-ns-red px-4">
                                <i class="fas fa-floppy-disk me-1"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Change Password Card -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                    <h5 class="text-white fw-bold mb-3 border-bottom border-ns-dark pb-2">
                        <i class="fas fa-lock text-ns-red me-2"></i> Change Account Password
                    </h5>

                    <?php if ($passError): ?>
                        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($passError) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label text-secondary small fw-bold">Current Password</label>
                                <input type="password" name="current_password" class="form-control form-control-ns" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-secondary small fw-bold">New Password</label>
                                <input type="password" name="new_password" class="form-control form-control-ns" placeholder="Min. 6 characters" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-secondary small fw-bold">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control form-control-ns" placeholder="Re-type new password" required>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top border-ns-dark text-end">
                            <button type="submit" name="change_password" class="btn btn-outline-ns px-4">
                                <i class="fas fa-key me-1"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
