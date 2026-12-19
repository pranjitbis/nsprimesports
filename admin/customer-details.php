<?php
/**
 * NS Prime Sports - Super Admin Customer 360 Activity Overview
 */
$pageTitle = "Customer Overview";
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$userId = (int)($_GET['id'] ?? 0);

// 1. Personal Info
$stmtUser = $db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmtUser->execute(['id' => $userId]);
$customer = $stmtUser->fetch();

if (!$customer) {
    echo "<div class='alert alert-warning'>Customer not found. <a href='" . base_url('admin/customers.php') . "'>Return to list</a></div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// 2. Order Statistics
$stmtStats = $db->prepare("
    SELECT 
        COUNT(*) as total_orders,
        COALESCE(SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END), 0) as delivered_orders,
        COALESCE(SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END), 0) as cancelled_orders,
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN grand_total ELSE 0 END), 0) as total_spent
    FROM orders 
    WHERE user_id = :uid
");
$stmtStats->execute(['uid' => $userId]);
$stats = $stmtStats->fetch();

// 3. All Purchased Products
$stmtPurchased = $db->prepare("
    SELECT oi.*, o.order_number, o.created_at as order_date
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.user_id = :uid
    ORDER BY oi.id DESC
");
$stmtPurchased->execute(['uid' => $userId]);
$purchasedProducts = $stmtPurchased->fetchAll();

// 4. Saved Addresses
$stmtAddr = $db->prepare("SELECT * FROM user_addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC");
$stmtAddr->execute(['uid' => $userId]);
$addresses = $stmtAddr->fetchAll();

// 5. Referral Information & Stats
$stmtRefClicks = $db->prepare("SELECT COUNT(*) as cnt FROM referral_clicks WHERE referrer_user_id = :uid");
$stmtRefClicks->execute(['uid' => $userId]);
$refClicks = (int)$stmtRefClicks->fetch()['cnt'];

$stmtRefOrders = $db->prepare("
    SELECT COUNT(*) as cnt, COALESCE(SUM(order_amount), 0) as val 
    FROM referral_conversions 
    WHERE referrer_user_id = :uid AND conversion_type = 'order'
");
$stmtRefOrders->execute(['uid' => $userId]);
$refOrderStats = $stmtRefOrders->fetch();

// 6. Product Reviews
$stmtRev = $db->prepare("
    SELECT pr.*, p.name as product_name, p.primary_image
    FROM product_reviews pr
    JOIN products p ON pr.product_id = p.id
    WHERE pr.user_id = :uid
    ORDER BY pr.id DESC
");
$stmtRev->execute(['uid' => $userId]);
$reviews = $stmtRev->fetchAll();

// 7. Support Tickets
$stmtTck = $db->prepare("SELECT * FROM support_tickets WHERE user_id = :uid ORDER BY id DESC");
$stmtTck->execute(['uid' => $userId]);
$tickets = $stmtTck->fetchAll();

// 8. Email Subscription Status (info@nsprimesports.in)
$stmtUnsub = $db->prepare("SELECT * FROM email_unsubscribes WHERE LOWER(email) = LOWER(:em) LIMIT 1");
$stmtUnsub->execute(['em' => $customer['email']]);
$unsubRow = $stmtUnsub->fetch();
$stmtPref = $db->prepare("SELECT promotional_emails FROM notification_preferences WHERE user_id = :uid LIMIT 1");
$stmtPref->execute(['uid' => $userId]);
$prefRow = $stmtPref->fetch();
$isCustomerUnsubscribed = !empty($unsubRow) || ($prefRow && !(bool)$prefRow['promotional_emails']);
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <!-- Top Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 border-bottom border-ns-dark pb-3 mb-4">
        <div>
            <span class="badge bg-ns-red mb-1">Customer ID: #<?= $customer['id'] ?></span>
            <h4 class="text-white fw-bold mb-1">
                <i class="fas fa-user-circle text-ns-red me-2"></i> <?= e($customer['full_name']) ?>
            </h4>
            <span class="text-secondary small">Registered since <?= formatDate($customer['created_at']) ?></span>
        </div>
        <a href="<?= base_url('admin/customers.php') ?>" class="btn btn-outline-ns btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Customer List
        </a>
    </div>

    <!-- 1. Personal Information & Order Statistics Row -->
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100">
                <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2 mb-3">
                    <i class="fas fa-id-card text-ns-red me-2"></i> Personal Information
                </h6>
                <div class="text-white small d-flex flex-column gap-2">
                    <div><span class="text-secondary">Full Name:</span> <strong><?= e($customer['full_name']) ?></strong></div>
                    <div><span class="text-secondary">Email:</span> <a href="mailto:<?= e($customer['email']) ?>" class="text-light text-decoration-none"><?= e($customer['email']) ?></a></div>
                    <div><span class="text-secondary">Mobile:</span> <a href="tel:<?= e($customer['mobile']) ?>" class="text-light text-decoration-none"><?= e($customer['mobile']) ?></a></div>
                    <div><span class="text-secondary">Account Status:</span> <span class="badge bg-success"><?= ucfirst($customer['status']) ?></span></div>
                    <div>
                        <span class="text-secondary">Promo Emails (info@):</span>
                        <?php if ($isCustomerUnsubscribed): ?>
                            <span class="badge bg-danger"><i class="fas fa-bell-slash me-1"></i> Unsubscribed<?= !empty($unsubRow['unsubscribed_at']) ? ' on ' . formatDate($unsubRow['unsubscribed_at'], 'd M Y') : '' ?></span>
                            <?php if (!empty($unsubRow['reason'])): ?>
                                <div class="text-secondary x-small mt-1">Reason: <?= e($unsubRow['reason']) ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge bg-success bg-opacity-75"><i class="fas fa-check me-1"></i> Subscribed</span>
                        <?php endif; ?>
                    </div>
                    <div><span class="text-secondary">Registered On:</span> <?= formatDate($customer['created_at']) ?></div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100">
                <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2 mb-3">
                    <i class="fas fa-chart-pie text-ns-red me-2"></i> Order & Spending Summary
                </h6>
                <div class="row g-2 text-center">
                    <div class="col-sm-3 col-6">
                        <div class="p-2 bg-ns-card border-ns-dark rounded">
                            <span class="text-secondary small text-uppercase">Total Orders</span>
                            <h4 class="text-white fw-bold mb-0 mt-1"><?= (int)$stats['total_orders'] ?></h4>
                        </div>
                    </div>
                    <div class="col-sm-3 col-6">
                        <div class="p-2 bg-ns-card border-ns-dark rounded">
                            <span class="text-secondary small text-uppercase">Delivered</span>
                            <h4 class="text-success fw-bold mb-0 mt-1"><?= (int)$stats['delivered_orders'] ?></h4>
                        </div>
                    </div>
                    <div class="col-sm-3 col-6">
                        <div class="p-2 bg-ns-card border-ns-dark rounded">
                            <span class="text-secondary small text-uppercase">Cancelled</span>
                            <h4 class="text-danger fw-bold mb-0 mt-1"><?= (int)$stats['cancelled_orders'] ?></h4>
                        </div>
                    </div>
                    <div class="col-sm-3 col-6">
                        <div class="p-2 bg-ns-card border-ns-dark rounded">
                            <span class="text-secondary small text-uppercase">Total Spend</span>
                            <h5 class="text-white fw-black mb-0 mt-1"><?= formatPrice($stats['total_spent']) ?></h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Referral Tracking Overview -->
    <div class="p-3 bg-dark border border-ns-dark rounded-3 mb-4">
        <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2 mb-3">
            <i class="fas fa-share-nodes text-ns-red me-2"></i> Referral Tracking Profile
        </h6>
        <div class="row g-3 small">
            <div class="col-md-3">
                <span class="text-secondary">Assigned Referral Code:</span>
                <div class="fw-bold text-ns-red fs-6"><?= e($customer['referral_code'] ?: 'N/A') ?></div>
            </div>
            <div class="col-md-3">
                <span class="text-secondary">Referred By Teammate:</span>
                <div class="fw-bold text-white"><?= e($customer['referred_by_code'] ?: 'None (Direct)') ?></div>
            </div>
            <div class="col-md-3">
                <span class="text-secondary">Total Referral Clicks:</span>
                <div class="fw-bold text-white fs-6"><?= $refClicks ?> Clicks</div>
            </div>
            <div class="col-md-3">
                <span class="text-secondary">Referred Orders & Value:</span>
                <div class="fw-bold text-success fs-6"><?= (int)$refOrderStats['cnt'] ?> Orders (<?= formatPrice($refOrderStats['val']) ?>)</div>
            </div>
        </div>
    </div>

    <!-- 3. Customer Addresses Snapshot -->
    <h5 class="text-white fw-bold mb-3 border-bottom border-ns-dark pb-2">
        <i class="fas fa-map-location-dot text-ns-red me-2"></i> Customer Delivery Addresses
    </h5>
    <div class="row g-3 mb-4">
        <?php if (!empty($addresses)): ?>
            <?php foreach ($addresses as $addr): ?>
                <div class="col-md-6">
                    <div class="p-3 bg-dark border border-ns-dark rounded-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong class="text-white"><?= e($addr['full_name']) ?></strong>
                            <div>
                                <span class="badge bg-secondary small"><?= ucfirst($addr['address_type']) ?></span>
                                <?php if ($addr['is_default']): ?>
                                    <span class="badge bg-ns-red small">Default</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-secondary small">
                            <?= e($addr['house_building']) ?>, <?= e($addr['street']) ?><br>
                            <?= e($addr['area']) ?><?= !empty($addr['landmark']) ? ', ' . e($addr['landmark']) : '' ?><br>
                            <?= e($addr['city']) ?>, <?= e($addr['state']) ?> - <strong><?= e($addr['pincode']) ?></strong><br>
                            Mobile: <span class="text-white"><?= e($addr['mobile']) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-dark border border-secondary text-secondary mb-0">
                    <i class="fas fa-circle-info me-2"></i> <strong>Address Not Added</strong> by customer yet.
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- 4. All Purchased Products -->
    <h5 class="text-white fw-bold mb-3 border-bottom border-ns-dark pb-2">
        <i class="fas fa-boxes-stacked text-ns-red me-2"></i> All Purchased Gear & Equipment
    </h5>
    <div class="table-responsive mb-4">
        <table class="table table-ns table-sm">
            <thead>
                <tr>
                    <th style="width: 50px;">Image</th>
                    <th>Product & SKU</th>
                    <th>Order Ref</th>
                    <th>Date</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Paid Price</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($purchasedProducts)): ?>
                    <?php foreach ($purchasedProducts as $pp): ?>
                        <tr>
                            <td>
                                <img src="<?= upload_url($pp['product_image']) ?>" alt="" class="rounded" style="width: 40px; height: 40px; object-fit: cover;">
                            </td>
                            <td>
                                <div class="text-white fw-semibold small"><?= e($pp['product_name']) ?></div>
                                <span class="badge bg-dark border border-secondary text-secondary small">SKU: <?= e($pp['product_sku']) ?></span>
                            </td>
                            <td><code class="text-ns-red"><?= e($pp['order_number']) ?></code></td>
                            <td class="small text-secondary"><?= formatDate($pp['order_date'], 'd M Y') ?></td>
                            <td class="text-center text-white small"><?= $pp['quantity'] ?></td>
                            <td class="text-end text-white fw-bold small"><?= formatPrice($pp['total_price']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center py-3 text-secondary">No products purchased yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 5. Product Reviews Submitted & Support Tickets Grid -->
    <div class="row g-4">
        <!-- Reviews -->
        <div class="col-md-6">
            <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2 mb-3">
                <i class="fas fa-star text-warning me-2"></i> Product Reviews (<?= count($reviews) ?>)
            </h6>
            <?php if (!empty($reviews)): ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($reviews as $rev): ?>
                        <div class="p-2 bg-dark rounded border border-ns-dark small">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="text-white"><?= e($rev['product_name']) ?></strong>
                                <span class="text-warning"><i class="fas fa-star"></i> <?= $rev['rating'] ?>/5</span>
                            </div>
                            <div class="text-secondary mt-1 fst-italic">"<?= e(substr($rev['review_text'], 0, 90)) ?>..."</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-secondary small">No product reviews submitted.</p>
            <?php endif; ?>
        </div>

        <!-- Support Tickets -->
        <div class="col-md-6">
            <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2 mb-3">
                <i class="fas fa-headset text-ns-red me-2"></i> Support Tickets (<?= count($tickets) ?>)
            </h6>
            <?php if (!empty($tickets)): ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($tickets as $tck): ?>
                        <div class="p-2 bg-dark rounded border border-ns-dark small d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-ns-red fw-bold"><?= e($tck['ticket_number']) ?></span> - 
                                <span class="text-white"><?= e($tck['subject']) ?></span>
                            </div>
                            <?= ticketStatusBadge($tck['status']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-secondary small">No support tickets created.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
