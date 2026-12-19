<?php
/**
 * NS Prime Sports - Super Admin Order Details & Status Manager
 */
$pageTitle = "Order Details";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/email.php';
require_once __DIR__ . '/../includes/shipmarket.php';

$db = getDB();
$orderId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT o.*, i.invoice_number, p.transaction_id, p.payment_mode, p.payment_gateway
    FROM orders o
    LEFT JOIN invoices i ON o.id = i.order_id
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.id = :id LIMIT 1
");
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    echo "<div class='alert alert-warning'>Order not found. <a href='" . base_url('admin/orders.php') . "'>Return to Orders</a></div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Handle ShipMarket Sync / AWB Generation Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sync_shipmarket'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Session expired. Please try again.');
    } else {
        $shipRes = ShipMarketService::createShipment($orderId);
        if ($shipRes['success']) {
            setFlash('success', 'ShipMarket Delivery Synced! AWB Generated: ' . $shipRes['awb_code']);
        } else {
            setFlash('danger', 'ShipMarket Error: ' . $shipRes['message']);
        }
        header("Location: " . base_url('admin/order-details.php?id=' . $orderId));
        exit;
    }
}

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Session expired. Please try again.');
    } else {
        $newOrderStatus = $_POST['order_status'] ?? $order['order_status'];
        $newPaymentStatus = $_POST['payment_status'] ?? $order['payment_status'];
        $awbCode = trim($_POST['awb_code'] ?? ($order['awb_code'] ?? ''));
        $courierName = trim($_POST['courier_name'] ?? ($order['courier_name'] ?? 'ShipMarket Express'));
        $notes = trim($_POST['notes'] ?? '');

        $stmtUp = $db->prepare("
            UPDATE orders 
            SET order_status = :ostat, payment_status = :pstat, awb_code = :awb, courier_name = :courier, notes = :notes, updated_at = NOW()
            WHERE id = :id
        ");
        $stmtUp->execute([
            'ostat'   => $newOrderStatus,
            'pstat'   => $newPaymentStatus,
            'awb'     => $awbCode,
            'courier' => $courierName,
            'notes'   => $notes,
            'id'      => $orderId
        ]);

        // Also update payment record if present
        $db->prepare("UPDATE payments SET payment_status = :stat WHERE order_id = :oid")
           ->execute(['stat' => $newPaymentStatus === 'paid' ? 'success' : $newPaymentStatus, 'oid' => $orderId]);

        // Send Email notification if status changed
        if ($newOrderStatus !== $order['order_status']) {
            $msg = "<p>Dear " . e($order['customer_name']) . ",</p>
                    <p>Your order <strong>" . e($order['order_number']) . "</strong> has been updated to: <strong>" . strtoupper(str_replace('_', ' ', $newOrderStatus)) . "</strong>.</p>
                    <p>You can track the live progress anytime using your Order ID on our website.</p>";
            sendNotificationEmail(
                $order['customer_email'],
                "Order Status Update: " . $order['order_number'] . " is now " . ucfirst(str_replace('_', ' ', $newOrderStatus)),
                $msg,
                'order_status_emails',
                $order['user_id']
            );
        }

        setFlash('success', 'Order status updated successfully.');
        header("Location: " . base_url('admin/order-details.php?id=' . $orderId));
        exit;
    }
}

// Fetch Items
$stmtItems = $db->prepare("SELECT * FROM order_items WHERE order_id = :oid");
$stmtItems->execute(['oid' => $orderId]);
$items = $stmtItems->fetchAll();

$shippingAddr = json_decode($order['shipping_address'], true) ?: [];
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 border-bottom border-ns-dark pb-3 mb-4">
        <div>
            <span class="badge bg-secondary mb-1">Invoice: <?= e($order['invoice_number'] ?: 'N/A') ?></span>
            <h4 class="text-white fw-bold mb-1">
                <i class="fas fa-cart-shopping text-ns-red me-2"></i> Order: <?= e($order['order_number']) ?>
            </h4>
            <span class="text-secondary small">Placed on <?= formatDate($order['created_at']) ?></span>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('invoice.php?order_id=' . $order['id']) ?>" class="btn btn-ns-red btn-sm" target="_blank">
                <i class="fas fa-file-pdf me-1"></i> Download Invoice PDF
            </a>
            <a href="<?= base_url('admin/orders.php') ?>" class="btn btn-outline-ns btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to Orders
            </a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Customer & Shipping Card -->
        <div class="col-md-6">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100">
                <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2 mb-2">
                    <i class="fas fa-user text-ns-red me-2"></i> Customer & Delivery Destination
                </h6>
                <div class="text-white small">
                    <strong><?= e($shippingAddr['full_name'] ?? $order['customer_name']) ?></strong><br>
                    <?= e($shippingAddr['house_building'] ?? '') ?>, <?= e($shippingAddr['street'] ?? '') ?><br>
                    <?= e($shippingAddr['area'] ?? '') ?><?= !empty($shippingAddr['landmark']) ? ', ' . e($shippingAddr['landmark']) : '' ?><br>
                    <?= e($shippingAddr['city'] ?? '') ?>, <?= e($shippingAddr['state'] ?? '') ?> - <strong><?= e($shippingAddr['pincode'] ?? '') ?></strong><br>
                    <i class="fas fa-phone text-ns-red me-1 mt-2"></i> <?= e($shippingAddr['mobile'] ?? $order['customer_mobile']) ?><br>
                    <i class="fas fa-envelope text-ns-red me-1"></i> <?= e($order['customer_email']) ?>
                </div>
            </div>
        </div>

        <!-- Order Management Form Card -->
        <div class="col-md-6">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100">
                <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2 mb-3">
                    <i class="fas fa-sliders text-ns-red me-2"></i> Update Order & Payment Status
                </h6>
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label text-secondary small fw-bold">Delivery Status</label>
                            <select name="order_status" class="form-select form-select-ns">
                                <option value="placed" <?= $order['order_status'] === 'placed' ? 'selected' : '' ?>>Placed</option>
                                <option value="confirmed" <?= $order['order_status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                <option value="processing" <?= $order['order_status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                                <option value="shipped" <?= $order['order_status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                <option value="out_for_delivery" <?= $order['order_status'] === 'out_for_delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                                <option value="delivered" <?= $order['order_status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                <option value="cancelled" <?= $order['order_status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label text-secondary small fw-bold">Payment Status</label>
                            <select name="payment_status" class="form-select form-select-ns">
                                <option value="pending" <?= $order['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="paid" <?= $order['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
                                <option value="failed" <?= $order['payment_status'] === 'failed' ? 'selected' : '' ?>>Failed</option>
                                <option value="refunded" <?= $order['payment_status'] === 'refunded' ? 'selected' : '' ?>>Refunded</option>
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label text-secondary small fw-bold">AWB / Tracking Number</label>
                            <input type="text" name="awb_code" class="form-control form-control-ns font-monospace" placeholder="e.g. SMP-202611-1001" value="<?= e($order['awb_code'] ?? '') ?>">
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label text-secondary small fw-bold">Courier Partner</label>
                            <input type="text" name="courier_name" class="form-control form-control-ns" placeholder="e.g. ShipMarket Express" value="<?= e($order['courier_name'] ?? 'ShipMarket Express') ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label text-secondary small fw-bold">Internal Admin Notes</label>
                            <input type="text" name="notes" class="form-control form-control-ns" value="<?= e($order['notes']) ?>">
                        </div>

                        <div class="col-12 text-end">
                            <button type="submit" name="update_order_status" class="btn btn-ns-red btn-sm px-3">
                                <i class="fas fa-check me-1"></i> Update Status & Notify Customer
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ShipMarket Delivery Management & AWB Card -->
    <div class="p-3 p-md-4 rounded-3 mb-4" style="background: linear-gradient(180deg, #14161E 0%, #11131A 100%); border: 1px solid rgba(255, 255, 255, 0.10);">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 border-bottom border-ns-dark pb-3 mb-3">
            <div>
                <span class="badge bg-danger-subtle border border-danger text-ns-red px-2 py-1 small fw-bold mb-1">
                    <i class="fas fa-boxes-packing me-1"></i> ShipMarket Delivery Gateway
                </span>
                <h5 class="text-white fw-bold mb-1">
                    Logistics & Air Waybill (AWB) Management
                </h5>
                <span class="text-secondary small">Real-time order synchronization with ShipMarket delivery API &amp; live tracking</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form method="POST" action="" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" name="sync_shipmarket" class="btn btn-sm btn-ns-red fw-bold shadow-sm">
                        <i class="fas fa-rotate me-1"></i> Sync with ShipMarket API / Generate AWB
                    </button>
                </form>
                <?php if (!empty($order['awb_code'])): ?>
                    <a href="<?= base_url('track-order.php?search=' . urlencode($order['awb_code'])) ?>" class="btn btn-sm btn-outline-ns" target="_blank">
                        <i class="fas fa-location-arrow me-1"></i> View Live Tracking Page
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php
            $tStatus = trim((string)($order['tracking_status'] ?: 'Order Placed'));
            $tLower = strtolower($tStatus);
            if (str_contains($tLower, 'deliver')) {
                $tBg = 'rgba(34, 197, 94, 0.14)'; $tBorder = 'rgba(34, 197, 94, 0.42)'; $tColor = '#4ADE80'; $tDot = '#22C55E';
            } elseif (str_contains($tLower, 'cancel') || str_contains($tLower, 'fail') || str_contains($tLower, 'rto')) {
                $tBg = 'rgba(229, 9, 20, 0.16)'; $tBorder = 'rgba(229, 9, 20, 0.45)'; $tColor = '#FCA5A5'; $tDot = '#E50914';
            } else {
                $tBg = 'rgba(245, 158, 11, 0.14)'; $tBorder = 'rgba(245, 158, 11, 0.42)'; $tColor = '#FCD34D'; $tDot = '#F59E0B';
            }
            $tileStyle = 'background: linear-gradient(145deg, #1E222E 0%, #171A24 100%); border: 1px solid rgba(255, 255, 255, 0.10); border-radius: 10px; box-shadow: 0 4px 14px rgba(0, 0, 0, 0.22);';
        ?>
        <div class="row g-3" id="adminShipmarketMetrics">
            <div class="col-md-6 col-xl-3">
                <div class="p-3 h-100 d-flex align-items-start gap-2" style="<?= $tileStyle ?>">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width: 30px; height: 30px; background: rgba(229, 9, 20, 0.14); color: #FF4D57;">
                        <i class="fas fa-barcode"></i>
                    </span>
                    <div class="min-w-0">
                        <span class="text-secondary x-small text-uppercase fw-bold d-block" style="letter-spacing: 0.5px;">Air Waybill (AWB) No.</span>
                        <strong class="text-white font-monospace d-block text-break mt-1" style="font-size: 13.5px;"><?= e($order['awb_code'] ?: 'Not Generated Yet') ?></strong>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="p-3 h-100 d-flex align-items-start gap-2" style="<?= $tileStyle ?>">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width: 30px; height: 30px; background: rgba(229, 9, 20, 0.14); color: #FF4D57;">
                        <i class="fas fa-truck-fast"></i>
                    </span>
                    <div class="min-w-0">
                        <span class="text-secondary x-small text-uppercase fw-bold d-block" style="letter-spacing: 0.5px;">Assigned Courier</span>
                        <strong class="text-white d-block mt-1" style="font-size: 14px;"><?= e($order['courier_name'] ?: 'ShipMarket Express') ?></strong>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="p-3 h-100 d-flex align-items-start gap-2" style="<?= $tileStyle ?>">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width: 30px; height: 30px; background: rgba(229, 9, 20, 0.14); color: #FF4D57;">
                        <i class="fas fa-satellite-dish"></i>
                    </span>
                    <div class="min-w-0">
                        <span class="text-secondary x-small text-uppercase fw-bold d-block" style="letter-spacing: 0.5px;">Current Tracking Status</span>
                        <span class="badge d-inline-flex align-items-center gap-2 mt-1 px-2 py-1 fw-semibold" style="background: <?= $tBg ?>; border: 1px solid <?= $tBorder ?>; color: <?= $tColor ?>; font-size: 12px; white-space: normal; text-align: left;">
                            <span style="width: 7px; height: 7px; border-radius: 50%; background: <?= $tDot ?>; flex-shrink: 0;"></span>
                            <?= e($tStatus) ?>
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="p-3 h-100 d-flex align-items-start gap-2" style="<?= $tileStyle ?>">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width: 30px; height: 30px; background: rgba(229, 9, 20, 0.14); color: #FF4D57;">
                        <i class="fas fa-clock-rotate-left"></i>
                    </span>
                    <div class="min-w-0">
                        <span class="text-secondary x-small text-uppercase fw-bold d-block" style="letter-spacing: 0.5px;">API Last Synced At</span>
                        <strong class="text-light small d-block mt-1"><?= !empty($order['shipping_synced_at']) ? formatDate($order['shipping_synced_at']) : 'Pending Dispatch Sync' ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Purchased Gear Table -->
    <h5 class="text-white fw-bold mb-3 border-bottom border-ns-dark pb-2">
        <i class="fas fa-boxes-stacked text-ns-red me-2"></i> Purchased Items
    </h5>
    <div class="table-responsive mb-4">
        <table class="table table-ns">
            <thead>
                <tr>
                    <th style="width: 60px;">Image</th>
                    <th>Product & SKU</th>
                    <th class="text-center">Unit Price</th>
                    <th class="text-center">Quantity</th>
                    <th class="text-end">Total Price</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <img src="<?= upload_url($item['product_image']) ?>" alt="<?= e($item['product_name']) ?>" class="rounded border border-secondary" style="width: 45px; height: 45px; object-fit: cover;">
                        </td>
                        <td>
                            <div class="text-white fw-semibold small"><?= e($item['product_name']) ?></div>
                            <span class="badge bg-dark border border-secondary text-secondary small">SKU: <?= e($item['product_sku']) ?></span>
                        </td>
                        <td class="text-center text-white small"><?= formatPrice($item['price']) ?></td>
                        <td class="text-center text-white small fw-bold"><?= $item['quantity'] ?></td>
                        <td class="text-end text-white fw-bold small"><?= formatPrice($item['total_price']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-end text-secondary">Subtotal:</td>
                    <td class="text-end text-white fw-semibold"><?= formatPrice($order['subtotal']) ?></td>
                </tr>
                <?php if ($order['discount_amount'] > 0): ?>
                    <tr>
                        <td colspan="4" class="text-end text-success">Coupon Discount (<?= e($order['coupon_code']) ?>):</td>
                        <td class="text-end text-success fw-semibold">- <?= formatPrice($order['discount_amount']) ?></td>
                    </tr>
                <?php endif; ?>
                <?php 
                    $taxable = max(0, (float)$order['subtotal'] - (float)$order['discount_amount']);
                    $cgst = (float)$order['tax_amount'] > 0 ? round((float)$order['tax_amount'] / 2, 2) : round($taxable * 0.06, 2);
                    $sgst = (float)$order['tax_amount'] > 0 ? ((float)$order['tax_amount'] - $cgst) : round($taxable * 0.06, 2);
                ?>
                <tr>
                    <td colspan="4" class="text-end text-secondary">CGST (6%):</td>
                    <td class="text-end text-white fw-semibold"><?= formatPrice($cgst) ?></td>
                </tr>
                <tr>
                    <td colspan="4" class="text-end text-secondary">SGST (6%):</td>
                    <td class="text-end text-white fw-semibold"><?= formatPrice($sgst) ?></td>
                </tr>
                <tr>
                    <td colspan="4" class="text-end text-secondary">Shipping Charges:</td>
                    <td class="text-end text-white fw-semibold">
                        <?= $order['shipping_charge'] == 0 ? '<span class="badge bg-success">FREE</span>' : formatPrice($order['shipping_charge']) ?>
                    </td>
                </tr>
                <tr>
                    <td colspan="4" class="text-end text-white fw-bold fs-6">Grand Total:</td>
                    <td class="text-end text-white fw-black fs-5"><?= formatPrice($order['grand_total']) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
