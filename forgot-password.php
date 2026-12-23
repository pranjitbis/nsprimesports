<?php
/**
 * NS Prime Sports - Forgot Password Recovery with 6-Digit Email OTP (verify@nsprimesports.in)
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/email.php';

if (isUserLoggedIn()) {
    header("Location: " . base_url('user/dashboard.php'));
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['change_email']) && $_GET['change_email'] === '1') {
    unset($_SESSION['reset_otp_email'], $_SESSION['reset_otp_verified_email'], $_SESSION['reset_otp_verified_at']);
    header("Location: " . base_url('forgot-password.php'));
    exit;
}

$resetEmail = $_SESSION['reset_otp_email'] ?? '';
$verifiedEmail = $_SESSION['reset_otp_verified_email'] ?? '';
$verifiedAt = (int)($_SESSION['reset_otp_verified_at'] ?? 0);
$isOtpVerified = !empty($resetEmail) && $verifiedEmail === $resetEmail && (time() - $verifiedAt) <= 900;

if (!empty($resetEmail) && !empty($verifiedEmail) && !$isOtpVerified) {
    unset($_SESSION['reset_otp_verified_email'], $_SESSION['reset_otp_verified_at']);
}

if (empty($resetEmail)) {
    $step = 'request_otp';
} elseif ($isOtpVerified) {
    $step = 'set_password';
} else {
    $step = 'verify_otp';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        $action = $_POST['forgot_action'] ?? 'request_otp';

        if ($action === 'resend_otp') {
            if (empty($resetEmail)) {
                $step = 'request_otp';
                $error = 'Please enter your registered email address first.';
            } else {
                unset($_SESSION['reset_otp_verified_email'], $_SESSION['reset_otp_verified_at']);
                $db = getDB();
                $uStmt = $db->prepare("SELECT full_name FROM users WHERE LOWER(email) = LOWER(:em) LIMIT 1");
                $uStmt->execute(['em' => $resetEmail]);
                $uRow = $uStmt->fetch();
                $otpRes = createAndSendOtp($resetEmail, 'forgot_password', $uRow['full_name'] ?? '');
                if (!empty($otpRes['otp_sent'])) {
                    $message = 'We have sent';
                } else {
                    $error = 'Unable to resend OTP right now. Please try again shortly.';
                }
                $step = 'verify_otp';
            }
        } elseif ($action === 'verify_otp') {
            if (empty($resetEmail)) {
                $step = 'request_otp';
                $error = 'Reset session expired. Please request a new OTP.';
            } else {
                $otpCode = trim($_POST['otp_code'] ?? '');
                if (!verifyStoredOtp($resetEmail, 'forgot_password', $otpCode)) {
                    $error = 'Invalid or expired 6-digit OTP code. Please verify from your email or resend.';
                    $step = 'verify_otp';
                } else {
                    $_SESSION['reset_otp_verified_email'] = $resetEmail;
                    $_SESSION['reset_otp_verified_at'] = time();
                    $message = 'OTP verified! Please enter your new password below.';
                    $step = 'set_password';
                }
            }
        } elseif ($action === 'set_password') {
            $verifiedEmail = $_SESSION['reset_otp_verified_email'] ?? '';
            $verifiedAt = (int)($_SESSION['reset_otp_verified_at'] ?? 0);
            if (empty($resetEmail) || $verifiedEmail !== $resetEmail || (time() - $verifiedAt) > 900) {
                unset($_SESSION['reset_otp_verified_email'], $_SESSION['reset_otp_verified_at']);
                $step = empty($resetEmail) ? 'request_otp' : 'verify_otp';
                $error = 'Please verify your 6-digit OTP first before setting a new password.';
            } else {
                $newPassword = $_POST['new_password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';

                if (strlen($newPassword) < 6) {
                    $error = 'New password must be at least 6 characters long.';
                    $step = 'set_password';
                } elseif ($newPassword !== $confirmPassword) {
                    $error = 'Passwords do not match. Please re-enter.';
                    $step = 'set_password';
                } else {
                    $db = getDB();
                    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
                    $db->prepare("UPDATE users SET password = :pw, reset_token = NULL, reset_token_expires_at = NULL WHERE LOWER(email) = LOWER(:em)")
                       ->execute(['pw' => $newHash, 'em' => $resetEmail]);

                    unset($_SESSION['reset_otp_email'], $_SESSION['reset_otp_verified_email'], $_SESSION['reset_otp_verified_at']);
                    setFlash('success', 'Your password has been reset successfully! You can now log in with your new password.');
                    header("Location: " . base_url('login.php'));
                    exit;
                }
            }
        } else {
            // Step 1: Request 6-digit OTP via verify@nsprimesports.in
            $email = strtolower(trim($_POST['email'] ?? ''));
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid registered email address.';
            } else {
                $db = getDB();
                $stmt = $db->prepare("SELECT id, full_name FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1");
                $stmt->execute(['email' => $email]);
                $user = $stmt->fetch();

                if ($user) {
                    unset($_SESSION['reset_otp_verified_email'], $_SESSION['reset_otp_verified_at']);
                    $otpRes = createAndSendOtp($email, 'forgot_password', $user['full_name']);
                    if (!empty($otpRes['otp_sent'])) {
                        $_SESSION['reset_otp_email'] = $email;
                        $resetEmail = $email;
                        $step = 'verify_otp';
                        $message = 'We have sent';
                    } else {
                        $error = 'Unable to send OTP email right now. Please try again or contact support@nsprimesports.in.';
                    }
                } else {
                    $error = 'No customer account found with that email address.';
                }
            }
        }
    }
}

$pageTitle = "Reset Password";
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
                        <i class="fas <?= $step === 'set_password' ? 'fa-lock-open' : ($step === 'verify_otp' ? 'fa-shield-halved' : 'fa-key') ?> text-ns-red fs-1 mb-3"></i>
                        <h4 class="text-white fw-bold mb-1">
                            <?php if ($step === 'set_password'): ?>
                                Set New Password
                            <?php elseif ($step === 'verify_otp'): ?>
                                Verify 6-Digit OTP
                            <?php else: ?>
                                Recover Password
                            <?php endif; ?>
                        </h4>
                        <p class="text-secondary small mb-0">
                            <?php if ($step === 'set_password'): ?>
                                OTP verified. Create your new account password.
                            <?php elseif ($step === 'verify_otp'): ?>
                                Enter the 6-digit OTP sent to your email to unlock password reset.
                            <?php else: ?>
                                Enter your registered email to receive a 6-digit reset OTP.
                            <?php endif; ?>
                        </p>
                    </div>

                    <?php if ($message): ?>
                        <div id="nsOtpSentAlert"
                             class="rounded-3 px-3 py-2 mb-3 d-flex align-items-center gap-2 text-white small fw-semibold"
                             style="background: linear-gradient(135deg, rgba(229, 9, 20, 0.16), rgba(20, 20, 24, 0.96)); border: 1px solid rgba(229, 9, 20, 0.45); transition: opacity 0.45s ease, transform 0.45s ease;">
                            <i class="fas fa-envelope-circle-check text-ns-red"></i>
                            <span><?= e($message) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div>
                    <?php endif; ?>

                    <?php if ($step === 'set_password'): ?>
                        <div class="p-3 bg-dark border border-success rounded-3 mb-3 small text-secondary d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <i class="fas fa-circle-check text-success me-1"></i>
                                Verified: <strong class="text-white"><?= e($resetEmail) ?></strong>
                            </div>
                            <a href="<?= base_url('forgot-password.php?change_email=1') ?>" class="text-ns-red text-decoration-none fw-semibold flex-shrink-0">Change</a>
                        </div>

                        <form method="POST" action="<?= base_url('forgot-password.php') ?>" class="ns-otp-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="forgot_action" value="set_password">

                            <div class="mb-3">
                                <label class="form-label text-secondary small fw-bold">New Password *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="new_password" id="nsNewPass" minlength="6" class="form-control form-control-ns" placeholder="Min. 6 characters" autofocus required>
                                    <button type="button" class="btn btn-dark border-ns-dark text-secondary ns-toggle-pass" data-target="nsNewPass"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label text-secondary small fw-bold">Confirm New Password *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="confirm_password" id="nsConfirmPass" minlength="6" class="form-control form-control-ns" placeholder="Re-type new password" required>
                                    <button type="button" class="btn btn-dark border-ns-dark text-secondary ns-toggle-pass" data-target="nsConfirmPass"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-ns-red w-100 py-2 fw-bold">
                                Save New Password <i class="fas fa-check-circle ms-2"></i>
                            </button>
                        </form>
                    <?php elseif ($step === 'verify_otp'): ?>
                        <div class="p-3 bg-dark border border-ns-dark rounded-3 mb-3 small text-secondary">
                            Resetting password for: <strong class="text-white"><?= e($resetEmail) ?></strong>
                            <a href="<?= base_url('forgot-password.php?change_email=1') ?>" class="text-ns-red ms-2 text-decoration-none fw-semibold">Change</a>
                        </div>

                        <form method="POST" action="<?= base_url('forgot-password.php') ?>" class="ns-otp-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="forgot_action" value="verify_otp">

                            <div class="mb-4">
                                <label class="form-label text-secondary small fw-bold">6-Digit OTP *</label>
                                <input type="text" name="otp_code" maxlength="6" autocomplete="one-time-code" inputmode="numeric"
                                       class="form-control form-control-ns text-center fs-4 fw-bold notranslate ns-otp-digits-input"
                                       style="letter-spacing: 8px;" placeholder="000000" autofocus required>
                            </div>

                            <button type="submit" class="btn btn-ns-red w-100 py-2 fw-bold">
                                Verify OTP <i class="fas fa-arrow-right ms-2"></i>
                            </button>
                        </form>

                        <form method="POST" action="<?= base_url('forgot-password.php') ?>" class="text-center mt-3 ns-otp-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="forgot_action" value="resend_otp">
                            <span class="text-secondary small">Didn't get the OTP?</span>
                            <button type="submit" class="btn btn-link btn-sm text-ns-red fw-bold text-decoration-none p-0 ms-1">
                                Resend OTP
                            </button>
                        </form>
                    <?php else: ?>
                        <form method="POST" action="<?= base_url('forgot-password.php') ?>" class="ns-otp-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="forgot_action" value="request_otp">
                            <div class="mb-3">
                                <label class="form-label text-secondary small fw-bold">Registered Email</label>
                                <input type="email" name="email" class="form-control form-control-ns" placeholder="name@example.com" value="<?= e($_POST['email'] ?? '') ?>" required>
                            </div>

                            <button type="submit" class="btn btn-ns-red w-100 py-2 fw-bold">
                                Send 6-Digit Reset OTP <i class="fas fa-paper-plane ms-2"></i>
                            </button>
                        </form>
                    <?php endif; ?>

                    <div class="text-center mt-4">
                        <a href="<?= base_url('login.php') ?>" class="text-secondary small text-decoration-none">
                            <i class="fas fa-arrow-left me-1"></i> Back to Login
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const otpAlert = document.getElementById('nsOtpSentAlert');
    if (otpAlert) {
        setTimeout(function () {
            otpAlert.style.opacity = '0';
            otpAlert.style.transform = 'translateY(-6px)';
            setTimeout(function () {
                otpAlert.remove();
            }, 450);
        }, 3500);
    }

    document.querySelectorAll('.ns-otp-digits-input').forEach(function (inp) {
        inp.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 6);
        });
    });

    document.querySelectorAll('.ns-toggle-pass').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = document.getElementById(this.dataset.target);
            if (!target) return;
            if (target.type === 'password') {
                target.type = 'text';
                this.innerHTML = '<i class="fas fa-eye-slash"></i>';
            } else {
                target.type = 'password';
                this.innerHTML = '<i class="fas fa-eye"></i>';
            }
        });
    });

    document.querySelectorAll('.ns-otp-form').forEach(function (frm) {
        frm.addEventListener('submit', function () {
            const btn = frm.querySelector('button[type="submit"]');
            if (btn && !btn.dataset.submitting) {
                btn.dataset.submitting = '1';
                setTimeout(function () { btn.disabled = true; }, 10);
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
