<?php
/**
 * NS Prime Sports - Customer Email Notification Preferences
 */
$pageTitle = "Email Notification Preferences";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

requireUserLogin();
$user = getLoggedInUser();
$db = getDB();

// Handle Preferences Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Session expired. Please try again.');
    } else {
        $orderEmails = !empty($_POST['order_emails']) ? 1 : 0;
        $orderStatusEmails = !empty($_POST['order_status_emails']) ? 1 : 0;
        $promoEmails = !empty($_POST['promotional_emails']) ? 1 : 0;
        $couponEmails = !empty($_POST['coupon_emails']) ? 1 : 0;

        $stmtUp = $db->prepare("
            INSERT INTO notification_preferences (user_id, order_emails, order_status_emails, promotional_emails, coupon_emails)
            VALUES (:uid, :oe, :ose, :pe, :ce)
            ON DUPLICATE KEY UPDATE 
                order_emails = :oe2, order_status_emails = :ose2, promotional_emails = :pe2, coupon_emails = :ce2
        ");
        $stmtUp->execute([
            'uid' => $user['id'], 'oe' => $orderEmails, 'ose' => $orderStatusEmails, 'pe' => $promoEmails, 'ce' => $couponEmails,
            'oe2' => $orderEmails, 'ose2' => $orderStatusEmails, 'pe2' => $promoEmails, 'ce2' => $couponEmails
        ]);

        // Keep email_unsubscribes synced with user promotional preference
        if ($promoEmails === 0) {
            $db->prepare("INSERT INTO email_unsubscribes (user_id, email, unsubscribed_from, reason) VALUES (:uid, :em, 'info@nsprimesports.in', 'Opted out in dashboard') ON DUPLICATE KEY UPDATE unsubscribed_at = NOW()")
               ->execute(['uid' => $user['id'], 'em' => strtolower($user['email'])]);
        } else {
            $db->prepare("DELETE FROM email_unsubscribes WHERE LOWER(email) = LOWER(:em)")
               ->execute(['em' => $user['email']]);
        }

        setFlash('success', 'Your email notification preferences have been saved successfully.');
        header("Location: " . base_url('user/notifications.php'));
        exit;
    }
}

// Fetch current preferences
$stmt = $db->prepare("SELECT * FROM notification_preferences WHERE user_id = :uid LIMIT 1");
$stmt->execute(['uid' => $user['id']]);
$prefs = $stmt->fetch() ?: [
    'order_emails' => 1,
    'order_status_emails' => 1,
    'promotional_emails' => 1,
    'coupon_emails' => 1
];
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('user/dashboard.php') ?>" class="text-secondary text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">Email Notifications</li>
            </ol>
        </nav>

        <?= displayFlash() ?>

        <div class="row g-4">
            <!-- Left Sidebar -->
            <div class="col-lg-3 col-xl-3 col-xxl-2">
                <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
            </div>

            <!-- Right Content -->
            <div class="col-lg-9 col-xl-9 col-xxl-10">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                    <h4 class="text-white fw-bold mb-1"><i class="fas fa-envelope-open-text text-ns-red me-2"></i> Email Notification Preferences</h4>
                    <p class="text-secondary small mb-4">Choose which communications you would like to receive at <strong><?= e($user['email']) ?></strong>.</p>

                    <form method="POST" action="">
                        <?= csrf_field() ?>

                        <div class="d-flex flex-column gap-3">
                            <!-- 1. Order Confirmation -->
                            <div class="p-3 bg-dark border border-ns-dark rounded-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-white fw-bold mb-1">Order Confirmation Emails</h6>
                                    <p class="text-secondary small mb-0">Receive instant receipts, order snapshots, and downloadable PDF invoices upon purchase.</p>
                                </div>
                                <div class="form-check form-switch fs-4">
                                    <input class="form-check-input" type="checkbox" name="order_emails" value="1" <?= $prefs['order_emails'] ? 'checked' : '' ?>>
                                </div>
                            </div>

                            <!-- 2. Order Status Updates -->
                            <div class="p-3 bg-dark border border-ns-dark rounded-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-white fw-bold mb-1">Order Status Updates</h6>
                                    <p class="text-secondary small mb-0">Get notified when your cricket gear is verified, processed, dispatched, and out for delivery.</p>
                                </div>
                                <div class="form-check form-switch fs-4">
                                    <input class="form-check-input" type="checkbox" name="order_status_emails" value="1" <?= $prefs['order_status_emails'] ? 'checked' : '' ?>>
                                </div>
                            </div>

                            <!-- 3. Promotional Emails -->
                            <div class="p-3 bg-dark border border-ns-dark rounded-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-white fw-bold mb-1">Promotional & New Gear Alerts</h6>
                                    <p class="text-secondary small mb-0">Stay informed on new season Grade 1+ English Willow cleft drops and exclusive athlete gear.</p>
                                </div>
                                <div class="form-check form-switch fs-4">
                                    <input class="form-check-input" type="checkbox" name="promotional_emails" value="1" <?= $prefs['promotional_emails'] ? 'checked' : '' ?>>
                                </div>
                            </div>

                            <!-- 4. Coupon & Discount Emails -->
                            <div class="p-3 bg-dark border border-ns-dark rounded-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-white fw-bold mb-1">Coupons & Discount Offers</h6>
                                    <p class="text-secondary small mb-0">Personalized discount coupons, tournament deals, and seasonal clearance promo codes.</p>
                                </div>
                                <div class="form-check form-switch fs-4">
                                    <input class="form-check-input" type="checkbox" name="coupon_emails" value="1" <?= $prefs['coupon_emails'] ? 'checked' : '' ?>>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top border-ns-dark text-end">
                            <button type="submit" class="btn btn-ns-red px-4">
                                <i class="fas fa-floppy-disk me-1"></i> Save Preferences
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
