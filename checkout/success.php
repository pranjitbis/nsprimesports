<?php
/**
 * NS Prime Sports - Order Success Confirmation
 */
$pageTitle = "Order Confirmed - NS Prime Sports";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$orderId = (int)($_GET['order_id'] ?? 0);
$db = getDB();

$stmt = $db->prepare("
    SELECT o.*, i.invoice_number, p.transaction_id, p.payment_gateway, p.payment_mode
    FROM orders o 
    LEFT JOIN invoices i ON o.id = i.order_id 
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.id = :id LIMIT 1
");
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    echo "<main class='container py-5 text-center'><div class='alert alert-warning my-5'><h4>Order Not Found</h4><p>We could not find the requested order.</p><a href='" . base_url() . "' class='btn btn-ns-red'>Go to Homepage</a></div></main>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$stmtItems = $db->prepare("SELECT * FROM order_items WHERE order_id = :oid");
$stmtItems->execute(['oid' => $orderId]);
$items = $stmtItems->fetchAll();

$shippingAddr = json_decode($order['shipping_address'], true) ?: [];

$subtotal = (float)$order['subtotal'];
$discount = (float)$order['discount_amount'];
$taxable  = max(0.0, $subtotal - $discount);
if ((float)($order['tax_amount'] ?? 0) > 0) {
    $totalTax = (float)$order['tax_amount'];
    $cgstAmt  = round($totalTax / 2, 2);
    $sgstAmt  = round($totalTax - $cgstAmt, 2);
} else {
    $cgstAmt = round($taxable * 0.06, 2);
    $sgstAmt = round($taxable * 0.06, 2);
}
$totalQty = 0;
foreach ($items as $it) {
    $totalQty += (int)$it['quantity'];
}
?>

<main class="py-4 py-md-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <!-- Success Header Card -->
                <div class="bg-ns-card border border-ns-dark rounded-4 p-4 p-md-5 text-center mb-4 position-relative overflow-hidden" style="box-shadow: 0 18px 45px rgba(0, 0, 0, 0.45);">
                    <div class="mb-3">
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fs-3"
                              style="width: 68px; height: 68px; background: linear-gradient(135deg, #16a34a, #22c55e); box-shadow: 0 0 0 8px rgba(34, 197, 94, 0.14);">
                            <i class="fas fa-check"></i>
                        </span>
                    </div>
                    <h1 class="h2 text-white fw-black mb-2">Order Confirmed!</h1>
                    <p class="text-secondary mb-4 mx-auto" style="max-width: 560px;">
                        Thank you for gearing up with NS Prime Sports. Your order has been placed successfully and is being prepared for dispatch.
                    </p>

                    <div class="d-flex flex-wrap justify-content-center gap-3 mb-3">
                        <div class="d-inline-flex align-items-center gap-2 p-2 px-3 rounded-3" style="background: #111216; border: 1px solid #2b2d36;">
                            <span class="text-secondary small fw-semibold">Order ID:</span>
                            <strong class="text-ns-red fs-6 font-monospace notranslate" id="copyOrderIdText"><?= e($order['order_number']) ?></strong>
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary py-1 px-2"
                                    onclick="nsCopyText('<?= e($order['order_number']) ?>', this)"
                                    title="Copy Order ID">
                                <i class="fas fa-copy me-1"></i><span>Copy</span>
                            </button>
                        </div>

                        <?php if (!empty($order['awb_code'])): ?>
                            <div class="d-inline-flex align-items-center gap-2 p-2 px-3 rounded-3" style="background: #111216; border: 1px solid #2b2d36;">
                                <span class="text-secondary small fw-semibold">Tracking / AWB ID:</span>
                                <strong class="text-white fs-6 font-monospace notranslate" id="copyAwbText"><?= e($order['awb_code']) ?></strong>
                                <button type="button"
                                        class="btn btn-sm btn-outline-ns py-1 px-2"
                                        onclick="nsCopyText('<?= e($order['awb_code']) ?>', this)"
                                        title="Copy Tracking / AWB ID">
                                    <i class="fas fa-copy me-1"></i><span>Copy AWB</span>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center align-items-center gap-2 small text-secondary">
                        <span>Order Status: <?= orderStatusBadge($order['order_status']) ?></span>
                        <span class="opacity-50">|</span>
                        <span>Payment: <?= paymentStatusBadge($order['payment_status']) ?></span>
                    </div>

                    <!-- Direct Action Buttons -->
                    <div class="d-flex flex-wrap justify-content-center gap-3 mt-4 pt-2">
                        <a href="<?= base_url('invoice.php?order_id=' . $order['id']) ?>" class="btn btn-ns-red px-4" target="_blank">
                            <i class="fas fa-file-pdf me-2"></i> Download Invoice PDF
                        </a>
                        <a href="<?= base_url('user/track-order.php?order_id=' . $order['id']) ?>" class="btn btn-outline-ns px-4">
                            <i class="fas fa-truck-fast me-2"></i> Track Order Live
                        </a>
                        <a href="<?= base_url('products.php') ?>" class="btn btn-outline-ns px-4">
                            <i class="fas fa-shopping-bag me-2"></i> Continue Shopping
                        </a>
                    </div>
                </div>

                <!-- Order Details & Receipt Breakdown Card -->
                <div class="bg-ns-card border border-ns-dark rounded-4 p-3 p-md-4" id="nsOrderSummaryCard" style="box-shadow: 0 18px 45px rgba(0, 0, 0, 0.35);">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom border-ns-dark pb-3 mb-4">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: rgba(229, 9, 20, 0.14); color: #E50914;">
                                <i class="fas fa-receipt"></i>
                            </span>
                            <div>
                                <h2 class="h5 text-white fw-bold mb-0">Order Summary &amp; Items</h2>
                                <span class="text-secondary" style="font-size: 12px;"><?= count($items) ?> Product<?= count($items) === 1 ? '' : 's' ?> &bull; <?= $totalQty ?> Unit<?= $totalQty === 1 ? '' : 's' ?></span>
                            </div>
                        </div>
                        <span class="badge bg-dark border border-ns-dark text-light px-3 py-2 font-monospace">
                            <i class="fas fa-file-invoice text-ns-red me-1"></i> <?= e($order['invoice_number'] ?? 'N/A') ?>
                        </span>
                    </div>

                    <!-- Two Balanced Detail Sub-Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 h-100" style="background: #111216; border: 1px solid #262830;">
                                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-ns-dark">
                                    <span class="text-secondary small fw-bold text-uppercase" style="letter-spacing: 0.6px;">
                                        <i class="fas fa-location-dot text-ns-red me-1"></i> Shipping Destination
                                    </span>
                                    <span class="badge bg-secondary bg-opacity-25 text-light border border-secondary border-opacity-25" style="font-size: 10px;">
                                        <?= strtoupper(e($shippingAddr['address_type'] ?? 'HOME')) ?>
                                    </span>
                                </div>
                                <div class="text-white fw-bold fs-6 mb-1"><?= e($shippingAddr['full_name'] ?? $order['customer_name']) ?></div>
                                <div class="small text-secondary" style="line-height: 1.6;">
                                    <?= e($shippingAddr['house_building'] ?? '') ?><?= !empty($shippingAddr['street']) ? ', ' . e($shippingAddr['street']) : '' ?><br>
                                    <?php if (!empty($shippingAddr['area']) || !empty($shippingAddr['landmark'])): ?>
                                        <?= e($shippingAddr['area'] ?? '') ?><?= (!empty($shippingAddr['area']) && !empty($shippingAddr['landmark'])) ? ', ' : '' ?><?= e($shippingAddr['landmark'] ?? '') ?><br>
                                    <?php endif; ?>
                                    <span class="text-light"><?= e($shippingAddr['city'] ?? '') ?>, <?= e($shippingAddr['state'] ?? '') ?> &mdash; <strong class="font-monospace"><?= e($shippingAddr['pincode'] ?? '') ?></strong></span>
                                </div>
                                <div class="mt-2 pt-2 border-top border-ns-dark small text-light">
                                    <i class="fas fa-phone text-ns-red me-1"></i>
                                    <span class="font-monospace"><?= e($shippingAddr['mobile'] ?? $order['customer_mobile']) ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 rounded-3 h-100" style="background: #111216; border: 1px solid #262830;">
                                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-ns-dark">
                                    <span class="text-secondary small fw-bold text-uppercase" style="letter-spacing: 0.6px;">
                                        <i class="fas fa-credit-card text-ns-red me-1"></i> Payment &amp; Billing Info
                                    </span>
                                    <span class="badge <?= $order['payment_status'] === 'paid' ? 'bg-success' : 'bg-warning text-dark' ?>" style="font-size: 10px;">
                                        <?= strtoupper(e($order['payment_status'])) ?>
                                    </span>
                                </div>
                                <div class="d-flex flex-column gap-2 small">
                                    <div class="d-flex justify-content-between gap-2">
                                        <span class="text-secondary">Payment Method</span>
                                        <span class="text-white fw-semibold text-end">
                                            <?= strtoupper(str_replace('_', ' ', $order['payment_method'])) ?>
                                            <?php if (!empty($order['payment_mode']) && $order['payment_mode'] !== $order['payment_method']): ?>
                                                <span class="badge bg-info text-dark ms-1"><?= strtoupper(e($order['payment_mode'])) ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <?php if (!empty($order['transaction_id'])): ?>
                                        <div class="d-flex justify-content-between gap-2 align-items-center">
                                            <span class="text-secondary flex-shrink-0">Transaction ID</span>
                                            <code class="text-ns-red bg-dark px-2 py-1 rounded text-truncate" style="max-width: 220px;" title="<?= e($order['transaction_id']) ?>"><?= e($order['transaction_id']) ?></code>
                                        </div>
                                    <?php endif; ?>
                                    <div class="d-flex justify-content-between gap-2">
                                        <span class="text-secondary">Invoice Number</span>
                                        <span class="text-white fw-semibold font-monospace"><?= e($order['invoice_number'] ?? 'N/A') ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between gap-2">
                                        <span class="text-secondary">Placed On</span>
                                        <span class="text-light"><?= formatDate($order['created_at']) ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between gap-2">
                                        <span class="text-secondary">Coupon Applied</span>
                                        <span><?= !empty($order['coupon_code']) ? '<span class="badge bg-success">' . e($order['coupon_code']) . '</span>' : '<span class="text-secondary">None</span>' ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Clean Items Table -->
                    <div class="d-flex d-md-none justify-content-end align-items-center gap-1 text-secondary mb-2" style="font-size: 11px;">
                        <i class="fas fa-arrows-left-right text-ns-red"></i>
                        <span>Swipe right to view full price &amp; total</span>
                    </div>
                    <div class="table-responsive rounded-3 border border-ns-dark mb-4">
                        <table class="table table-ns mb-0">
                            <thead>
                                <tr>
                                    <th>Item Details</th>
                                    <th class="text-end">Unit Price</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="rounded-2 bg-white p-1 flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                                                    <img src="<?= upload_url($item['product_image']) ?>" alt="<?= e($item['product_name']) ?>" class="img-fluid" style="max-height: 44px; object-fit: contain;">
                                                </div>
                                                <div>
                                                    <div class="text-white fw-semibold small mb-1"><?= e($item['product_name']) ?></div>
                                                    <span class="badge bg-dark border border-ns-dark text-secondary font-monospace" style="font-size: 10.5px;">SKU: <?= e($item['product_sku']) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-end text-light small font-monospace" style="font-variant-numeric: tabular-nums;"><?= formatPrice($item['price']) ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-dark border border-ns-dark text-white px-2 py-1"><?= (int)$item['quantity'] ?></span>
                                        </td>
                                        <td class="text-end text-white fw-bold small font-monospace" style="font-variant-numeric: tabular-nums;"><?= formatPrice($item['total_price']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Bottom Assurance + Clean GST Tax Breakdown Grid -->
                    <div class="row g-3 align-items-stretch">
                        <div class="col-md-6 order-2 order-md-1">
                            <div class="p-3 rounded-3 h-100 d-flex flex-column justify-content-between" style="background: #111216; border: 1px solid #262830;">
                                <div>
                                    <div class="text-secondary small fw-bold text-uppercase mb-2" style="letter-spacing: 0.6px;">
                                        <i class="fas fa-shield-halved text-ns-red me-1"></i> Fulfillment &amp; Tax Assurance
                                    </div>
                                    <ul class="list-unstyled small text-secondary mb-0 d-flex flex-column gap-2">
                                        <li><i class="fas fa-circle-check text-success me-2"></i>100% Authentic NS Prime Tournament Gear</li>
                                        <li><i class="fas fa-envelope-circle-check text-info me-2"></i>Official GST Tax Invoice PDF emailed to you</li>
                                        <li><i class="fas fa-rotate-left text-warning me-2"></i>10-Day Replacement Only (No Returns &bull; Bats: Handle Repair)</li>
                                        <li><i class="fas fa-building text-ns-red me-2"></i>Seller GSTIN: <span class="text-light font-monospace">09AIZPG1519P2ZF</span></li>
                                    </ul>
                                </div>
                                <?php if (!empty($order['courier_name']) || !empty($order['estimated_delivery_date'])): ?>
                                    <div class="mt-3 pt-2 border-top border-ns-dark small text-secondary">
                                        Courier: <strong class="text-white"><?= e($order['courier_name'] ?: 'ShipMarket Express') ?></strong>
                                        <?php if (!empty($order['estimated_delivery_date'])): ?>
                                            &bull; Est. Delivery: <strong class="text-success"><?= e($order['estimated_delivery_date']) ?></strong>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-6 order-1 order-md-2">
                            <div class="p-3 rounded-3 h-100" style="background: #111216; border: 1px solid #262830;">
                                <div class="text-secondary small fw-bold text-uppercase mb-3 pb-2 border-bottom border-ns-dark" style="letter-spacing: 0.6px;">
                                    <i class="fas fa-calculator text-ns-red me-1"></i> Price &amp; GST Breakdown
                                </div>
                                <div class="d-flex flex-column gap-2 small">
                                    <div class="d-flex justify-content-between text-secondary">
                                        <span>Items Subtotal</span>
                                        <span class="text-white fw-semibold font-monospace"><?= formatPrice($subtotal) ?></span>
                                    </div>
                                    <?php if ($discount > 0): ?>
                                        <div class="d-flex justify-content-between text-success">
                                            <span>Discount Applied</span>
                                            <span class="fw-semibold font-monospace">- <?= formatPrice($discount) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="d-flex justify-content-between text-secondary">
                                        <span>CGST (6%)</span>
                                        <span class="text-light font-monospace"><?= formatPrice($cgstAmt) ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between text-secondary">
                                        <span>SGST (6%)</span>
                                        <span class="text-light font-monospace"><?= formatPrice($sgstAmt) ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between text-secondary">
                                        <span>Shipping Charges</span>
                                        <span class="text-white fw-semibold">
                                            <?= $order['shipping_charge'] == 0 ? '<span class="badge bg-success">FREE</span>' : '<span class="font-monospace">' . formatPrice($order['shipping_charge']) . '</span>' ?>
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-2 pt-3 border-top border-ns-dark">
                                        <div>
                                            <div class="text-white fw-bold fs-6 mb-0">Grand Total</div>
                                            <div class="text-secondary" style="font-size: 11px;">Inclusive of CGST &amp; SGST (12%)</div>
                                        </div>
                                        <div class="text-ns-red fw-black fs-4 font-monospace" style="font-variant-numeric: tabular-nums;">
                                            <?= formatPrice($order['grand_total']) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function nsCopyText(text, btn) {
    const labelSpan = btn ? btn.querySelector('span') : null;
    const iconEl = btn ? btn.querySelector('i') : null;
    const originalText = labelSpan ? labelSpan.textContent : '';

    const showCopied = function () {
        if (labelSpan) labelSpan.textContent = 'Copied!';
        if (iconEl) iconEl.className = 'fas fa-check text-success me-1';
        setTimeout(function () {
            if (labelSpan) labelSpan.textContent = originalText;
            if (iconEl) iconEl.className = 'fas fa-copy me-1';
        }, 1800);
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(showCopied).catch(function () {
            fallbackCopy(text, showCopied);
        });
    } else {
        fallbackCopy(text, showCopied);
    }
}

function fallbackCopy(text, cb) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); } catch (_) {}
    document.body.removeChild(ta);
    if (cb) cb();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
