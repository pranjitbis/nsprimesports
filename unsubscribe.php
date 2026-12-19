<?php
/**
 * NS Prime Sports - Email Unsubscribe & Preferences Handler
 * Triggered from info@nsprimesports.in product & promotional emails.
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/email.php';

$email = strtolower(trim($_GET['email'] ?? $_POST['email'] ?? ''));
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

$validToken = verifyEmailUnsubscribeToken($email, $token);
$statusMsg = '';
$errorMsg  = '';
$isUnsubscribed = false;

if (!$validToken) {
    $errorMsg = 'Invalid or expired unsubscribe link. If you need help updating your email preferences, please contact support@nsprimesports.in.';
} else {
    // Support RFC 8058 One-Click POST or direct GET link click from inbox
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resubscribe'])) {
        if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
            resubscribeEmail($email);
            $isUnsubscribed = false;
            $statusMsg = 'Welcome back! ' . $email . ' has been re-subscribed to new product alerts from info@nsprimesports.in.';
        } else {
            $errorMsg = 'Session expired. Please refresh and try again.';
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_reason'])) {
        if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
            $reason = trim((string)($_POST['reason'] ?? ''));
            recordEmailUnsubscribe($email, $reason !== '' ? mb_substr($reason, 0, 240) : 'User clicked unsubscribe', 'info@nsprimesports.in');
            $isUnsubscribed = true;
            $statusMsg = 'Your feedback has been saved and ' . $email . ' remains unsubscribed.';
        }
    } else {
        // Immediate one-click unsubscribe upon clicking the link in the email
        recordEmailUnsubscribe($email, 'Unsubscribed via info@nsprimesports.in email link', 'info@nsprimesports.in');
        $isUnsubscribed = true;
        $statusMsg = $email . ' has been unsubscribed from NS Prime Sports product & promotional emails (info@nsprimesports.in).';
    }
}

$pageTitle = "Email Subscription Preferences";
$metaRobots = "noindex, nofollow";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 p-md-5 text-center">
                    <div class="mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:64px;height:64px;background:rgba(229,9,20,0.14);border:1px solid rgba(229,9,20,0.35);">
                            <i class="fas <?= $isUnsubscribed ? 'fa-bell-slash' : 'fa-envelope-circle-check' ?> text-ns-red fs-3"></i>
                        </span>
                    </div>

                    <h3 class="text-white fw-bold mb-2">
                        <?= $validToken ? ($isUnsubscribed ? 'You Have Unsubscribed' : 'Subscription Active') : 'Invalid Unsubscribe Link' ?>
                    </h3>

                    <?php if ($errorMsg): ?>
                        <div class="alert alert-danger text-start mt-3">
                            <i class="fas fa-circle-exclamation me-2"></i><?= e($errorMsg) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($statusMsg): ?>
                        <div class="alert alert-<?= $isUnsubscribed ? 'secondary' : 'success' ?> text-start mt-3">
                            <i class="fas <?= $isUnsubscribed ? 'fa-check-circle' : 'fa-envelope-open-text' ?> me-2"></i><?= e($statusMsg) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($validToken && $isUnsubscribed): ?>
                        <p class="text-secondary small mt-3">
                            Note: Important order confirmations and 6-digit security OTP emails (from <code>support@nsprimesports.in</code> &amp; <code>verify@nsprimesports.in</code>) will still work whenever you place an order or verify your account.
                        </p>

                        <form method="POST" action="" class="text-start mt-4 p-3 bg-dark border border-ns-dark rounded-3">
                            <?= csrf_field() ?>
                            <input type="hidden" name="email" value="<?= e($email) ?>">
                            <input type="hidden" name="token" value="<?= e($token) ?>">
                            <label class="form-label text-secondary small fw-bold">Optional: Let us know why you unsubscribed</label>
                            <div class="input-group input-group-sm mb-3">
                                <input type="text" name="reason" class="form-control form-control-ns" placeholder="e.g. Too many emails, already bought gear...">
                                <button type="submit" name="save_reason" value="1" class="btn btn-outline-ns">Save Feedback</button>
                            </div>
                        </form>

                        <form method="POST" action="" class="mt-3">
                            <?= csrf_field() ?>
                            <input type="hidden" name="email" value="<?= e($email) ?>">
                            <input type="hidden" name="token" value="<?= e($token) ?>">
                            <button type="submit" name="resubscribe" value="1" class="btn btn-ns-red px-4">
                                <i class="fas fa-rotate-left me-1"></i> Re-subscribe to Product Alerts
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="<?= base_url() ?>" class="btn btn-ns-red px-4 mt-3">
                            <i class="fas fa-home me-2"></i> Return to Storefront
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
