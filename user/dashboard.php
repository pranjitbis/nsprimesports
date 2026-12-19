<?php
/**
 * NS Prime Sports - Customer Dashboard Overview
 */
$pageTitle = "Customer Dashboard";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireUserLogin();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$user = getLoggedInUser();
$db = getDB();

// 1. Fetch Order Statistics for this User
$stmtStats = $db->prepare("
    SELECT 
        COUNT(*) as total_orders,
        COALESCE(SUM(CASE WHEN order_status IN ('placed', 'confirmed', 'processing', 'shipped', 'out_for_delivery') THEN 1 ELSE 0 END), 0) as pending_orders,
        COALESCE(SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END), 0) as delivered_orders,
        COALESCE(SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END), 0) as cancelled_orders,
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN grand_total ELSE 0 END), 0) as total_spent
    FROM orders 
    WHERE user_id = :uid
");
$stmtStats->execute(['uid' => $user['id']]);
$stats = $stmtStats->fetch();

// 2. Fetch Recent Orders
$stmtRecent = $db->prepare("
    SELECT o.*, i.invoice_number
    FROM orders o
    LEFT JOIN invoices i ON o.id = i.order_id
    WHERE o.user_id = :uid
    ORDER BY o.id DESC
    LIMIT 5
");
$stmtRecent->execute(['uid' => $user['id']]);
$recentOrders = $stmtRecent->fetchAll();
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">Dashboard</li>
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
                <!-- Welcome Banner -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h4 class="text-white fw-bold mb-1">Welcome back, <?= e($user['full_name']) ?>!</h4>
                        <p class="text-secondary small mb-0">Track your tournament gear orders and account activity here.</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="small text-secondary">Referral Code:</span>
                        <div class="input-group input-group-sm" style="max-width: 200px;">
                            <input type="text" id="myRefCode" class="form-control form-control-ns text-uppercase fw-bold text-ns-red" value="<?= e($user['referral_code']) ?>" readonly>
                            <button class="btn btn-outline-ns" type="button" onclick="navigator.clipboard.writeText('<?= base_url('?ref=' . $user['referral_code']) ?>'); showToast('Referral link copied to clipboard!', 'success');" title="Copy Referral Link">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 5 Stat Cards (Total, Pending, Delivered, Cancelled, Total Spent) -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-xl-4">
                        <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 h-100 shadow-sm">
                            <div class="rounded-3 bg-dark text-ns-red d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; font-size: 22px; border: 1px solid rgba(229,9,20,0.3);">
                                <i class="fas fa-box-archive"></i>
                            </div>
                            <div>
                                <span class="text-secondary small text-uppercase fw-bold letter-spacing-1">Total Orders</span>
                                <h3 class="text-white fw-black mb-0 font-display fs-2"><?= (int)$stats['total_orders'] ?></h3>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-4">
                        <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 h-100 shadow-sm">
                            <div class="rounded-3 bg-dark text-warning d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; font-size: 22px; border: 1px solid rgba(245,158,11,0.3);">
                                <i class="fas fa-hourglass-half"></i>
                            </div>
                            <div>
                                <span class="text-secondary small text-uppercase fw-bold letter-spacing-1">Pending Orders</span>
                                <h3 class="text-white fw-black mb-0 font-display fs-2"><?= (int)$stats['pending_orders'] ?></h3>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-4">
                        <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 h-100 shadow-sm">
                            <div class="rounded-3 bg-dark text-success d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; font-size: 22px; border: 1px solid rgba(34,197,94,0.3);">
                                <i class="fas fa-check-double"></i>
                            </div>
                            <div>
                                <span class="text-secondary small text-uppercase fw-bold letter-spacing-1">Delivered</span>
                                <h3 class="text-white fw-black mb-0 font-display fs-2"><?= (int)$stats['delivered_orders'] ?></h3>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-4">
                        <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 h-100 shadow-sm">
                            <div class="rounded-3 bg-dark text-danger d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; font-size: 22px; border: 1px solid rgba(239,68,68,0.3);">
                                <i class="fas fa-ban"></i>
                            </div>
                            <div>
                                <span class="text-secondary small text-uppercase fw-bold letter-spacing-1">Cancelled</span>
                                <h3 class="text-white fw-black mb-0 font-display fs-2"><?= (int)$stats['cancelled_orders'] ?></h3>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-12 col-xl-8">
                        <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 h-100 shadow-sm" style="border-left: 3px solid var(--ns-secondary) !important;">
                            <div class="rounded-3 bg-dark text-white d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; font-size: 22px; border: 1px solid var(--ns-secondary);">
                                <i class="fas fa-indian-rupee-sign text-ns-red"></i>
                            </div>
                            <div>
                                <span class="text-secondary small text-uppercase fw-bold letter-spacing-1">Total Amount Spent (Delivered & Paid)</span>
                                <h3 class="text-white fw-black mb-0 font-display fs-2"><?= formatPrice($stats['total_spent']) ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders Table -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="text-white fw-bold mb-0"><i class="fas fa-clock-rotate-left text-ns-red me-2"></i> Recent Orders</h5>
                        <a href="<?= base_url('user/orders.php') ?>" class="small text-ns-red text-decoration-none fw-semibold">View All Orders</a>
                    </div>

                    <?php if (!empty($recentOrders)): ?>
                        <div class="table-responsive">
                            <table class="table table-ns">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Payment</th>
                                        <th>Delivery Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentOrders as $ro): ?>
                                        <tr>
                                            <td class="fw-bold text-white"><?= e($ro['order_number']) ?></td>
                                            <td class="small text-secondary"><?= formatDate($ro['created_at'], 'd M Y') ?></td>
                                            <td class="fw-semibold text-white"><?= formatPrice($ro['grand_total']) ?></td>
                                            <td><?= paymentStatusBadge($ro['payment_status']) ?></td>
                                            <td><?= orderStatusBadge($ro['order_status']) ?></td>
                                            <td class="text-end">
                                                <div class="btn-group btn-group-sm">
                                                    <a href="<?= base_url('user/track-order.php?order_id=' . $ro['id']) ?>" class="btn btn-outline-ns" title="Track Order">
                                                        <i class="fas fa-location-dot"></i>
                                                    </a>
                                                    <a href="<?= base_url('invoice.php?order_id=' . $ro['id']) ?>" class="btn btn-outline-ns" target="_blank" title="Download Invoice">
                                                        <i class="fas fa-file-pdf"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-secondary">
                            <i class="fas fa-bag-shopping fs-2 mb-2 opacity-50"></i>
                            <p class="mb-0">You have not placed any gear orders yet.</p>
                            <a href="<?= base_url('products.php') ?>" class="btn btn-sm btn-ns-red mt-3">Start Shopping</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
