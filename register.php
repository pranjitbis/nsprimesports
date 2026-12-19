<?php
/**
 * NS Prime Sports - Customer Registration with 6-Digit Email OTP (verify@nsprimesports.in)
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/email.php';

if (isUserLoggedIn()) {
    header("Location: " . base_url('user/dashboard.php'));
    exit;
}

$error = '';
$infoMsg = '';
$referralCode = $_GET['ref'] ?? $_SESSION['active_referral_code'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit']) && $_GET['edit'] === '1') {
    unset($_SESSION['pending_registration']);
    header("Location: " . base_url('register.php'));
    exit;
}

$pending = $_SESSION['pending_registration'] ?? null;
$step = (!empty($pending['email'])) ? 'verify_otp' : 'details';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $postAction = $_POST['reg_action'] ?? 'send_otp';

        if ($postAction === 'resend_otp') {
            if (empty($pending['email'])) {
                $step = 'details';
                $error = 'Registration session expired. Please enter your details again.';
            } else {
                $otpRes = createAndSendOtp($pending['email'], 'register', $pending['full_name'] ?? '');
                if (!empty($otpRes['otp_sent'])) {
                    $infoMsg = 'We have sent';
                } else {
                    $error = 'Could not deliver OTP email right now. Please verify your email address or try again.';
                }
                $step = 'verify_otp';
            }
        } elseif ($postAction === 'verify_otp') {
            if (empty($pending['email'])) {
                $step = 'details';
                $error = 'Registration session expired. Please submit your details again.';
            } else {
                $otpInput = trim($_POST['otp_code'] ?? '');
                if (!verifyStoredOtp($pending['email'], 'register', $otpInput)) {
                    $error = 'Invalid or expired 6-digit OTP code. Please check your inbox or click Resend OTP.';
                    $step = 'verify_otp';
                } else {
                    $db = getDB();

                    // Re-check duplicate email just in case
                    $stmtChk = $db->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1");
                    $stmtChk->execute(['email' => $pending['email']]);
                    if ($stmtChk->fetch()) {
                        unset($_SESSION['pending_registration']);
                        $step = 'details';
                        $error = 'An account with this email already exists. Please log in.';
                    } else {
                        $fullName = $pending['full_name'];
                        $email = $pending['email'];
                        $mobile = $pending['mobile'];
                        $hash = $pending['password_hash'];
                        $referredBy = $pending['referred_by'] ?? null;

                        $cleanName = preg_replace('/[^A-Za-z]/', '', strtoupper($fullName));
                        $prefix = substr($cleanName, 0, 4) ?: 'USER';
                        $myReferralCode = 'NS-' . $prefix . rand(100, 999);

                        $stmtRefChk = $db->prepare("SELECT id FROM users WHERE referral_code = :rc");
                        $stmtRefChk->execute(['rc' => $myReferralCode]);
                        if ($stmtRefChk->fetch()) {
                            $myReferralCode = 'NS-' . $prefix . rand(1000, 9999);
                        }

                        $stmtIns = $db->prepare("
                            INSERT INTO users (full_name, email, mobile, password, referral_code, referred_by_code, status)
                            VALUES (:fn, :em, :mob, :pw, :rc, :rb, 'active')
                        ");
                        $stmtIns->execute([
                            'fn'  => $fullName,
                            'em'  => $email,
                            'mob' => $mobile,
                            'pw'  => $hash,
                            'rc'  => $myReferralCode,
                            'rb'  => $referredBy
                        ]);
                        $newUserId = (int)$db->lastInsertId();

                        $db->prepare("INSERT INTO referral_codes (user_id, code) VALUES (:uid, :rc)")
                           ->execute(['uid' => $newUserId, 'rc' => $myReferralCode]);

                        $db->prepare("INSERT INTO notification_preferences (user_id, order_emails, order_status_emails, promotional_emails, coupon_emails) VALUES (:uid, 1, 1, 1, 1)")
                           ->execute(['uid' => $newUserId]);

                        if (!empty($referredBy)) {
                            $stmtFindRef = $db->prepare("SELECT user_id FROM referral_codes WHERE code = :c LIMIT 1");
                            $stmtFindRef->execute(['c' => $referredBy]);
                            $referrerUser = $stmtFindRef->fetch();
                            if ($referrerUser && (int)$referrerUser['user_id'] !== $newUserId) {
                                $db->prepare("
                                    INSERT INTO referral_conversions (referral_code, referrer_user_id, referred_user_id, order_id, conversion_type, order_amount)
                                    VALUES (:c, :rid, :nuid, NULL, 'signup', 0.00)
                                ")->execute([
                                    'c'    => $referredBy,
                                    'rid'  => $referrerUser['user_id'],
                                    'nuid' => $newUserId
                                ]);
                            }
                        }

                        unset($_SESSION['pending_registration']);
                        $_SESSION['user_id'] = $newUserId;
                        $_SESSION['user_name'] = $fullName;
                        $_SESSION['user_email'] = $email;

                        setFlash('success', 'Email verified & your NS Prime Sports account has been created successfully!');
                        header("Location: " . base_url('user/dashboard.php'));
                        exit;
                    }
                }
            }
        } else {
            // Step 1: Validate Registration Details & Send 6-Digit OTP via verify@nsprimesports.in
            $fullName = trim($_POST['full_name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $mobile = trim($_POST['mobile'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $refInput = trim($_POST['referral_code'] ?? '');

            if (empty($fullName) || empty($email) || empty($mobile) || empty($password)) {
                $error = 'Please fill in all required registration fields.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters long.';
            } elseif ($password !== $confirmPassword) {
                $error = 'Passwords do not match. Please re-enter.';
            } else {
                $db = getDB();
                $stmtChk = $db->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1");
                $stmtChk->execute(['email' => $email]);
                if ($stmtChk->fetch()) {
                    $error = 'An account with this email address already exists. Please log in.';
                } else {
                    $_SESSION['pending_registration'] = [
                        'full_name'     => $fullName,
                        'email'         => $email,
                        'mobile'        => $mobile,
                        'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                        'referred_by'   => !empty($refInput) ? $refInput : (!empty($referralCode) ? $referralCode : null),
                    ];
                    $pending = $_SESSION['pending_registration'];
                    $otpRes = createAndSendOtp($email, 'register', $fullName);
                    if (!empty($otpRes['otp_sent'])) {
                        $infoMsg = 'We have sent';
                        $step = 'verify_otp';
                    } else {
                        $error = 'Unable to send OTP email to ' . $email . '. Please check your email address and try again.';
                    }
                }
            }
        }
    }
}

$pageTitle = "Create Customer Account";
$metaRobots = "noindex, nofollow";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 p-md-5">
                    <div class="text-center mb-4">
                        <img src="<?= e(getBrandLogoUrl()) ?>" alt="NS Prime Sports" style="height: 55px; max-width: 160px; object-fit: contain;" class="mb-3">
                        <h4 class="text-white fw-bold mb-1">
                            <?= $step === 'verify_otp' ? 'Verify Your Email (6-Digit OTP)' : 'Create Customer Account' ?>
                        </h4>
                        <p class="text-secondary small mb-0">
                            <?= $step === 'verify_otp'
                                ? 'Sent via verify@nsprimesports.in — valid for 10 minutes'
                                : 'Join NS Prime Sports for exclusive player deals and order tracking' ?>
                        </p>
                    </div>

                    <?php if ($infoMsg): ?>
                        <div id="nsOtpSentAlert"
                             class="rounded-3 px-3 py-2 mb-3 d-flex align-items-center gap-2 text-white small fw-semibold"
                             style="background: linear-gradient(135deg, rgba(229, 9, 20, 0.16), rgba(20, 20, 24, 0.96)); border: 1px solid rgba(229, 9, 20, 0.45); transition: opacity 0.45s ease, transform 0.45s ease;">
                            <i class="fas fa-envelope-circle-check text-ns-red"></i>
                            <span><?= e($infoMsg) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div>
                    <?php endif; ?>

                    <?php if ($step === 'verify_otp' && !empty($pending)): ?>
                        <div class="p-3 bg-dark border border-ns-dark rounded-3 mb-4 small text-secondary">
                            Verifying account for <strong class="text-white"><?= e($pending['full_name']) ?></strong>
                            (<span class="text-white"><?= e($pending['email']) ?></span>).
                            <a href="<?= base_url('register.php?edit=1') ?>" class="text-ns-red ms-2 text-decoration-none fw-semibold">Edit Details</a>
                        </div>

                        <form method="POST" action="<?= base_url('register.php') ?>" class="ns-otp-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="reg_action" value="verify_otp">

                            <div class="mb-4">
                                <label class="form-label text-secondary small fw-bold">Enter 6-Digit Verification OTP *</label>
                                <input type="text" name="otp_code" maxlength="12" autocomplete="one-time-code" inputmode="numeric"
                                       class="form-control form-control-ns text-center fs-3 fw-bold notranslate ns-otp-digits-input"
                                       style="letter-spacing: 10px;" placeholder="000000" autofocus required>
                            </div>

                            <button type="submit" class="btn btn-ns-red w-100 py-2 fw-bold">
                                Verify OTP &amp; Create Account <i class="fas fa-check-circle ms-2"></i>
                            </button>
                        </form>

                        <form method="POST" action="<?= base_url('register.php') ?>" class="text-center mt-3 ns-otp-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="reg_action" value="resend_otp">
                            <span class="text-secondary small">Didn't receive the OTP?</span>
                            <button type="submit" class="btn btn-link btn-sm text-ns-red fw-bold text-decoration-none p-0 ms-1">
                                Resend OTP
                            </button>
                        </form>
                    <?php else: ?>
                        <form method="POST" action="<?= base_url('register.php') ?>" class="ns-otp-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="reg_action" value="send_otp">

                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label text-secondary small fw-bold">Full Name *</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-user"></i></span>
                                        <input type="text" name="full_name" class="form-control form-control-ns" placeholder="e.g. Rahul Sharma" value="<?= e($_POST['full_name'] ?? '') ?>" required>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">Email Address *</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-envelope"></i></span>
                                        <input type="email" name="email" class="form-control form-control-ns" placeholder="name@example.com" value="<?= e($_POST['email'] ?? '') ?>" required>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">Mobile Number *</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-phone"></i></span>
                                        <input type="tel" name="mobile" class="form-control form-control-ns" placeholder="10-digit mobile" pattern="[0-9]{10}" value="<?= e($_POST['mobile'] ?? '') ?>" required>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">Password *</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-lock"></i></span>
                                        <input type="password" name="password" class="form-control form-control-ns" placeholder="Min. 6 characters" required>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">Confirm Password *</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-lock"></i></span>
                                        <input type="password" name="confirm_password" class="form-control form-control-ns" placeholder="Re-type password" required>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label text-secondary small fw-bold">Referral Code (Optional)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-share-nodes"></i></span>
                                        <input type="text" name="referral_code" class="form-control form-control-ns text-uppercase" placeholder="e.g. NS-RAHUL01" value="<?= e($referralCode) ?>">
                                    </div>
                                    <?php if (!empty($referralCode)): ?>
                                        <div class="small text-success mt-1"><i class="fas fa-check-circle me-1"></i> Teammate referral code applied: <strong><?= e($referralCode) ?></strong></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-ns-red w-100 py-2 fw-bold mt-4">
                                Send Verification OTP <i class="fas fa-shield-halved ms-2"></i>
                            </button>
                        </form>
                    <?php endif; ?>

                    <div class="text-center mt-4 text-secondary small">
                        Already have an account? <a href="<?= base_url('login.php') ?>" class="text-ns-red fw-bold text-decoration-none">Sign In Here</a>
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
