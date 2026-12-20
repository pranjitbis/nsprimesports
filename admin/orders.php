<?php
/**
 * NS Prime Sports - Super Admin Orders Management
 */
$pageTitle = "Orders Management";
require_once __DIR__ . '/includes/header.php';

$db = getDB();

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$paymentFilter = trim($_GET['payment_status'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(o.order_number LIKE :s1 OR o.customer_name LIKE :s2 OR o.customer_email LIKE :s3 OR o.customer_mobile LIKE :s4)";
    $sTerm = "%$search%";
    $params['s1'] = $sTerm;
    $params['s2'] = $sTerm;
    $params['s3'] = $sTerm;
    $params['s4'] = $sTerm;
}

if (!empty($statusFilter)) {
    if ($statusFilter === 'pending') {
        $where[] = "o.order_status IN ('placed', 'confirmed', 'processing', 'shipped', 'out_for_delivery')";
    } else {
        $where[] = "o.order_status = :stat";
        $params['stat'] = $statusFilter;
    }
}

if (!empty($paymentFilter)) {
    $where[] = "o.payment_status = :pstat";
    $params['pstat'] = $paymentFilter;
}

$sql = "
    SELECT o.*, i.invoice_number,
           (SELECT GROUP_CONCAT(product_name SEPARATOR ', ') FROM order_items WHERE order_id = o.id) as item_names
    FROM orders o
    LEFT JOIN invoices i ON o.id = i.order_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY o.id DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="text-white fw-bold mb-1"><i class="fas fa-cart-shopping text-ns-red me-2"></i> Orders Management</h4>
            <span class="text-secondary small">Total <?= count($orders) ?> orders recorded</span>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-magnifying-glass"></i></span>
                <input type="text" name="search" class="form-control form-control-ns" placeholder="Search order ID, name, email, phone..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-ns">
                <option value="">All Delivery Statuses</option>
                <option value="placed" <?= $statusFilter === 'placed' ? 'selected' : '' ?>>Placed</option>
                <option value="confirmed" <?= $statusFilter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                <option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>Processing</option>
                <option value="shipped" <?= $statusFilter === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                <option value="out_for_delivery" <?= $statusFilter === 'out_for_delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                <option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="payment_status" class="form-select form-select-ns">
                <option value="">All Payment Statuses</option>
                <option value="pending" <?= $paymentFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="paid" <?= $paymentFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
                <option value="failed" <?= $paymentFilter === 'failed' ? 'selected' : '' ?>>Failed</option>
                <option value="refunded" <?= $paymentFilter === 'refunded' ? 'selected' : '' ?>>Refunded</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-outline-ns flex-grow-1"><i class="fas fa-filter me-1"></i> Filter</button>
            <?php if (!empty($search) || !empty($statusFilter) || !empty($paymentFilter)): ?>
                <a href="<?= base_url('admin/orders.php') ?>" class="btn btn-outline-secondary"><i class="fas fa-rotate-left"></i></a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Orders Table -->
    <div class="table-responsive">
        <table class="table table-ns">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer Details</th>
                    <th>Products</th>
                    <th>Amount</th>
                    <th>Payment</th>
                    <th>Delivery Status</th>
                    <th>Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td>
                                <a href="<?= base_url('admin/order-details.php?id=' . $o['id']) ?>" class="fw-bold text-white text-decoration-none">
                                    <?= e($o['order_number']) ?>
                                </a>
                                <div class="text-secondary small"><?= e($o['invoice_number'] ?: 'N/A') ?></div>
                            </td>
                            <td>
                                <div class="text-white fw-semibold small"><?= e($o['customer_name']) ?></div>
                                <div class="text-secondary small"><i class="fas fa-phone text-ns-red me-1"></i><?= e($o['customer_mobile']) ?></div>
                            </td>
                            <td>
                                <div class="text-truncate text-secondary small" style="max-width: 220px;" title="<?= e($o['item_names']) ?>">
                                    <?= e($o['item_names'] ?: 'Gear items') ?>
                                </div>
                            </td>
                            <td class="fw-bold text-white"><?= formatPrice($o['grand_total']) ?></td>
                            <td>
                                <div><?= paymentStatusBadge($o['payment_status']) ?></div>
                                <span class="badge bg-dark border border-secondary text-secondary small text-uppercase" style="font-size: 10px;">
                                    <?= e($o['payment_method']) ?>
                                </span>
                            </td>
                            <td><?= orderStatusBadge($o['order_status']) ?></td>
                            <td class="small text-secondary"><?= formatDate($o['created_at'], 'd M Y') ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= base_url('admin/order-details.php?id=' . $o['id']) ?>" class="btn btn-outline-info" title="Manage Order">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="<?= base_url('invoice.php?order_id=' . $o['id']) ?>" class="btn btn-ns-red" target="_blank" title="Download Invoice">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center py-4 text-secondary">No orders found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
