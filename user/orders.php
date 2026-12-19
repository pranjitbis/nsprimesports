<?php
/**
 * NS Prime Sports - Customer My Orders
 */
$pageTitle = "My Orders";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

requireUserLogin();
$user = getLoggedInUser();
$db = getDB();

$filterStatus = trim($_GET['status'] ?? '');

$sql = "
    SELECT o.*, i.invoice_number,
           (SELECT GROUP_CONCAT(product_name SEPARATOR ', ') FROM order_items WHERE order_id = o.id) as item_names
    FROM orders o
    LEFT JOIN invoices i ON o.id = i.order_id
    WHERE o.user_id = :uid
";
$params = ['uid' => $user['id']];

if (!empty($filterStatus)) {
    $sql .= " AND o.order_status = :stat";
    $params['stat'] = $filterStatus;
}
$sql .= " ORDER BY o.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('user/dashboard.php') ?>" class="text-secondary text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">My Orders</li>
            </ol>
        </nav>

        <?= displayFlash() ?>

        <div class="row g-4">
            <!-- Left Sidebar -->
            <div class="col-lg-3 col-xl-3 col-xxl-2">
                <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
            </div>

            <!-- Right Orders Content -->
            <div class="col-lg-9 col-xl-9 col-xxl-10">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                        <div>
                            <h4 class="text-white fw-bold mb-1"><i class="fas fa-box-archive text-ns-red me-2"></i> My Gear Orders</h4>
                            <span class="text-secondary small">Total <?= count($orders) ?> orders placed</span>
                        </div>

                        <!-- Status Filter -->
                        <form method="GET" class="d-flex align-items-center gap-2">
                            <label class="small text-secondary text-nowrap">Filter Status:</label>
                            <select name="status" class="form-select form-select-sm form-select-ns" onchange="this.form.submit()">
                                <option value="" <?= empty($filterStatus) ? 'selected' : '' ?>>All Statuses</option>
                                <option value="placed" <?= $filterStatus === 'placed' ? 'selected' : '' ?>>Placed</option>
                                <option value="confirmed" <?= $filterStatus === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                <option value="processing" <?= $filterStatus === 'processing' ? 'selected' : '' ?>>Processing</option>
                                <option value="shipped" <?= $filterStatus === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                <option value="out_for_delivery" <?= $filterStatus === 'out_for_delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                                <option value="delivered" <?= $filterStatus === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                <option value="cancelled" <?= $filterStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </form>
                    </div>

                    <?php if (!empty($orders)): ?>
                        <div class="table-responsive">
                            <table class="table table-ns">
                                <thead>
                                    <tr>
                                        <th>Order ID & Date</th>
                                        <th style="min-width: 220px;">Products</th>
                                        <th>Amount</th>
                                        <th>Payment</th>
                                        <th>Delivery</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $o): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-white"><?= e($o['order_number']) ?></div>
                                                <div class="small text-secondary"><?= formatDate($o['created_at']) ?></div>
                                            </td>
                                            <td>
                                                <div class="text-truncate text-white small" style="max-width: 260px;" title="<?= e($o['item_names']) ?>">
                                                    <?= e($o['item_names'] ?: 'Equipment order') ?>
                                                </div>
                                            </td>
                                            <td class="fw-bold text-white"><?= formatPrice($o['grand_total']) ?></td>
                                            <td><?= paymentStatusBadge($o['payment_status']) ?></td>
                                            <td><?= orderStatusBadge($o['order_status']) ?></td>
                                            <td class="text-end">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <a href="<?= base_url('user/track-order.php?order_id=' . $o['id']) ?>" class="btn btn-sm btn-outline-ns" title="Track Live">
                                                        <i class="fas fa-location-dot me-1"></i> Track
                                                    </a>
                                                    <a href="<?= base_url('invoice.php?order_id=' . $o['id']) ?>" class="btn btn-sm btn-ns-red" target="_blank" title="Download Invoice">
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
                        <div class="text-center py-5 text-secondary">
                            <i class="fas fa-box-open fs-1 mb-3 opacity-50"></i>
                            <h5 class="text-white fw-bold">No Orders Found</h5>
                            <p class="mb-4">No sports gear orders matching your criteria were found.</p>
                            <a href="<?= base_url('products.php') ?>" class="btn btn-ns-red">Explore Products</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
