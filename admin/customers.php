<?php
/**
 * NS Prime Sports - Super Admin Customers List
 */
$pageTitle = "Customers Management";
require_once __DIR__ . '/includes/header.php';

$db = getDB();

$search = trim($_GET['search'] ?? '');
$emailFilter = trim($_GET['email_status'] ?? 'all');
$where = "1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (u.full_name LIKE :s1 OR u.email LIKE :s2 OR u.mobile LIKE :s3 OR u.referral_code LIKE :s4)";
    $sTerm = "%$search%";
    $params['s1'] = $sTerm;
    $params['s2'] = $sTerm;
    $params['s3'] = $sTerm;
    $params['s4'] = $sTerm;
}

if ($emailFilter === 'unsubscribed') {
    $where .= " AND (eu.id IS NOT NULL OR COALESCE(np.promotional_emails, 1) = 0)";
} elseif ($emailFilter === 'subscribed') {
    $where .= " AND eu.id IS NULL AND COALESCE(np.promotional_emails, 1) = 1";
}

$sql = "
    SELECT u.*,
           eu.unsubscribed_at,
           eu.reason AS unsub_reason,
           COALESCE(np.promotional_emails, 1) AS promo_opt_in,
           COUNT(DISTINCT o.id) as total_orders,
           COALESCE(SUM(CASE WHEN o.payment_status = 'paid' THEN o.grand_total ELSE 0 END), 0) as total_spent,
           COALESCE(SUM(CASE WHEN o.order_status = 'delivered' THEN 1 ELSE 0 END), 0) as delivered_orders,
           COALESCE(SUM(CASE WHEN o.order_status = 'cancelled' THEN 1 ELSE 0 END), 0) as cancelled_orders
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id
    LEFT JOIN email_unsubscribes eu ON LOWER(eu.email) = LOWER(u.email)
    LEFT JOIN notification_preferences np ON np.user_id = u.id
    WHERE $where
    GROUP BY u.id, eu.id, eu.unsubscribed_at, eu.reason, np.promotional_emails
    ORDER BY u.id DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

// Unsubscribe counts for Admin header
$totalUnsubCount = (int)$db->query("
    SELECT COUNT(DISTINCT u.id) FROM users u
    LEFT JOIN email_unsubscribes eu ON LOWER(eu.email) = LOWER(u.email)
    LEFT JOIN notification_preferences np ON np.user_id = u.id
    WHERE eu.id IS NOT NULL OR COALESCE(np.promotional_emails, 1) = 0
")->fetchColumn();
$guestUnsubs = $db->query("
    SELECT eu.* FROM email_unsubscribes eu
    LEFT JOIN users u ON LOWER(u.email) = LOWER(eu.email)
    WHERE u.id IS NULL
    ORDER BY eu.unsubscribed_at DESC LIMIT 25
")->fetchAll();
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="text-white fw-bold mb-1"><i class="fas fa-users text-ns-red me-2"></i> Registered Customers</h4>
            <span class="text-secondary small">Showing <?= count($customers) ?> customer(s) &bull; Track <code>info@nsprimesports.in</code> subscriptions</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('admin/customers.php') ?>" class="btn btn-sm <?= $emailFilter === 'all' ? 'btn-ns-red' : 'btn-outline-ns' ?>">All</a>
            <a href="<?= base_url('admin/customers.php?email_status=subscribed') ?>" class="btn btn-sm <?= $emailFilter === 'subscribed' ? 'btn-success' : 'btn-outline-ns' ?>">Subscribed</a>
            <a href="<?= base_url('admin/customers.php?email_status=unsubscribed') ?>" class="btn btn-sm <?= $emailFilter === 'unsubscribed' ? 'btn-danger' : 'btn-outline-danger' ?>">
                <i class="fas fa-bell-slash me-1"></i> Unsubscribed (<?= $totalUnsubCount + count($guestUnsubs) ?>)
            </a>
        </div>
    </div>

    <!-- Search Form -->
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-magnifying-glass"></i></span>
                <input type="text" name="search" class="form-control form-control-ns" placeholder="Search by name, email, mobile or referral code..." value="<?= e($search) ?>">
                <button type="submit" class="btn btn-outline-ns">Search</button>
            </div>
        </div>
        <?php if (!empty($search)): ?>
            <div class="col-md-2">
                <a href="<?= base_url('admin/customers.php') ?>" class="btn btn-outline-secondary"><i class="fas fa-rotate-left me-1"></i> Clear</a>
            </div>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table table-ns">
            <thead>
                <tr>
                    <th>Customer Name & Email</th>
                    <th>Mobile</th>
                    <th>Email Alert (info@)</th>
                    <th>Referral Code</th>
                    <th class="text-center">Orders</th>
                    <th class="text-center">Delivered</th>
                    <th class="text-center">Cancelled</th>
                    <th>Total Spend</th>
                    <th>Joined</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($customers)): ?>
                    <?php foreach ($customers as $c): ?>
                        <?php $isUnsub = !empty($c['unsubscribed_at']) || !(bool)$c['promo_opt_in']; ?>
                        <tr>
                            <td>
                                <a href="<?= base_url('admin/customer-details.php?id=' . $c['id']) ?>" class="fw-bold text-white text-decoration-none">
                                    <?= e($c['full_name']) ?>
                                </a>
                                <div class="text-secondary small"><?= e($c['email']) ?></div>
                            </td>
                            <td class="small text-white"><?= e($c['mobile']) ?></td>
                            <td>
                                <?php if ($isUnsub): ?>
                                    <span class="badge bg-danger bg-opacity-75 text-white" title="<?= e($c['unsub_reason'] ?: 'Opted out of info@nsprimesports.in alerts') ?>">
                                        <i class="fas fa-bell-slash me-1"></i> Unsubscribed
                                    </span>
                                    <?php if (!empty($c['unsubscribed_at'])): ?>
                                        <div class="text-secondary" style="font-size:11px;"><?= formatDate($c['unsubscribed_at'], 'd M Y') ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-success bg-opacity-75 text-white">
                                        <i class="fas fa-check me-1"></i> Subscribed
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-dark border border-secondary text-secondary"><?= e($c['referral_code']) ?></span></td>
                            <td class="text-center fw-bold text-white"><?= (int)$c['total_orders'] ?></td>
                            <td class="text-center text-success fw-bold"><?= (int)$c['delivered_orders'] ?></td>
                            <td class="text-center text-danger fw-bold"><?= (int)$c['cancelled_orders'] ?></td>
                            <td class="fw-bold text-white"><?= formatPrice($c['total_spent']) ?></td>
                            <td class="small text-secondary"><?= formatDate($c['created_at'], 'd M Y') ?></td>
                            <td class="text-end">
                                <a href="<?= base_url('admin/customer-details.php?id=' . $c['id']) ?>" class="btn btn-sm btn-ns-red px-3">
                                    <i class="fas fa-eye me-1"></i> VIEW
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="10" class="text-center py-4 text-secondary">No customer records found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($guestUnsubs)): ?>
        <div class="mt-4 p-3 bg-dark border border-danger border-opacity-25 rounded-3">
            <h6 class="text-white fw-bold mb-2"><i class="fas fa-bell-slash text-danger me-2"></i> Other Unsubscribed Email Addresses</h6>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($guestUnsubs as $gu): ?>
                    <span class="badge bg-ns-card border border-secondary text-light p-2">
                        <?= e($gu['email']) ?> <span class="text-secondary ms-1">(<?= formatDate($gu['unsubscribed_at'], 'd M Y') ?>)</span>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
