<?php
/**
 * NS Prime Sports - Checkout Step 2 & 3: Order Summary & Review
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$summary = getCartSummary();
if (empty($summary['items'])) {
    header("Location: " . base_url('cart.php'));
    exit;
}

if (empty($_SESSION['checkout_address'])) {
    header("Location: " . base_url('checkout/address.php'));
    exit;
}

$addr = $_SESSION['checkout_address'];

$pageTitle = "Checkout - Order Summary";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="py-4">
    <div class="container">
        <!-- Checkout Steps Progress Bar -->
        <?php $checkoutStep = 2; require __DIR__ . '/_stepper.php'; ?>

        <div class="row g-4 justify-content-center">
            <!-- Left: Order Items & Selected Address -->
            <div class="col-lg-7">
                <!-- Delivery Address Card -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="text-white fw-bold mb-0">
                            <i class="fas fa-location-dot text-ns-red me-2"></i> Shipping Destination
                        </h5>
                        <a href="<?= base_url('checkout/address.php') ?>" class="btn btn-outline-ns btn-sm">
                            <i class="fas fa-pencil me-1"></i> Edit Address
                        </a>
                    </div>
                    <div class="text-secondary small mt-3">
                        <div class="fw-bold text-white fs-6 mb-1"><?= e($addr['full_name']) ?> <span class="badge bg-secondary text-light small"><?= ucfirst($addr['address_type'] ?? 'Home') ?></span></div>
                        <div><?= e($addr['house_building']) ?>, <?= e($addr['street']) ?></div>
                        <div><?= e($addr['area']) ?><?= !empty($addr['landmark']) ? ', Near ' . e($addr['landmark']) : '' ?></div>
                        <div><?= e($addr['city']) ?>, <?= e($addr['state']) ?> - <strong><?= e($addr['pincode']) ?></strong></div>
                        <div class="mt-2 text-white"><i class="fas fa-phone text-ns-red me-1"></i> <?= e($addr['mobile']) ?></div>
                    </div>
                </div>

                <!-- Purchased Products List -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                    <h5 class="text-white fw-bold mb-3">
                        <i class="fas fa-box-archive text-ns-red me-2"></i> Review Purchased Gear (<?= $summary['item_count'] ?> items)
                    </h5>

                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($summary['items'] as $item): ?>
                            <?php $lineTotal = (float)$item['sale_price'] * (int)$item['quantity']; ?>
                            <div class="d-flex align-items-center justify-content-between p-2 bg-dark rounded border border-ns-dark">
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= upload_url($item['primary_image']) ?>" alt="<?= e($item['name']) ?>" class="rounded" style="width: 60px; height: 60px; object-fit: cover;">
                                    <div>
                                        <div class="fw-semibold text-white small"><?= e($item['name']) ?></div>
                                        <div class="text-secondary small">Qty: <strong><?= $item['quantity'] ?></strong> &times; <?= formatPrice($item['sale_price']) ?></div>
                                    </div>
                                </div>
                                <div class="text-end fw-bold text-white">
                                    <?= formatPrice($lineTotal) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Right: Coupon & Payable Summary -->
            <div class="col-lg-5">
                <!-- Coupon Apply Box -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                    <h6 class="text-white fw-bold mb-3"><i class="fas fa-ticket text-ns-red me-2"></i> Promotional Coupon</h6>
                    <?php if ($summary['coupon_code']): ?>
                        <div class="ns-applied-coupon-card p-3 rounded-3 d-flex justify-content-between align-items-center mb-0" style="background: linear-gradient(135deg, rgba(34, 197, 94, 0.12) 0%, rgba(20, 22, 26, 0.95) 100%); border: 1px solid rgba(34, 197, 94, 0.35); box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: rgba(34, 197, 94, 0.2); color: #22c55e;">
                                    <i class="fas fa-tag"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-white font-monospace d-flex align-items-center gap-2">
                                        <span><?= e($summary['coupon_code']) ?></span>
                                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50" style="font-size: 0.65rem; font-weight: 700; letter-spacing: 0.5px;">APPLIED</span>
                                    </div>
                                    <div class="small text-secondary mt-1">Discount: <span class="text-success fw-bold"><?= formatPrice($summary['discount']) ?></span></div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-circle d-flex align-items-center justify-content-center p-0" style="width: 28px; height: 28px; border-color: rgba(239, 68, 68, 0.4);" id="btnRemoveCoupon" title="Remove coupon">
                                <i class="fas fa-times small"></i>
                            </button>
                        </div>
                    <?php else: ?>
                        <?php
                            $showSummaryCpHint = getSetting('cart_quick_apply_coupons', '0') === '1';
                            $sumFeaturedCp = null;
                            if ($showSummaryCpHint) {
                                $dbSumCp = getDB();
                                $sumFeaturedCp = $dbSumCp->query("SELECT code, discount_type, discount_value FROM coupons WHERE status = 'active' AND start_date <= CURDATE() AND expiry_date >= CURDATE() ORDER BY id ASC LIMIT 1")->fetch();
                            }
                        ?>
                        <div class="input-group">
                            <input type="text" id="couponCodeInput" class="form-control form-control-ns text-uppercase" placeholder="Enter coupon code">
                            <button class="btn btn-ns-red" type="button" id="btnApplyCoupon">Apply</button>
                        </div>
                        <?php if ($showSummaryCpHint && $sumFeaturedCp): ?>
                            <div class="small text-secondary mt-2">Available: <span class="text-white fw-bold notranslate"><?= e($sumFeaturedCp['code']) ?></span> (<?= $sumFeaturedCp['discount_type'] === 'percentage' ? (float)$sumFeaturedCp['discount_value'] . '% off' : '₹' . (float)$sumFeaturedCp['discount_value'] . ' off' ?>)</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- Price Breakdown -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                    <h5 class="text-white fw-bold mb-3">Billing Summary</h5>

                    <div class="d-flex justify-content-between mb-2 text-secondary">
                        <span>Items Subtotal</span>
                        <span class="text-white fw-semibold"><?= formatPrice($summary['subtotal']) ?></span>
                    </div>

                    <?php if (($summary['coupon_discount'] ?? 0) > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span>Coupon Savings (<?= e($summary['coupon_code']) ?>)</span>
                            <span class="fw-semibold">- <?= formatPrice($summary['coupon_discount']) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (($summary['referral_discount'] ?? 0) > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-info">
                            <span>Referral Discount (<?= e($summary['referral_code']) ?>)</span>
                            <span class="fw-semibold">- <?= formatPrice($summary['referral_discount']) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between mb-2 text-secondary">
                        <span>CGST (6%)</span>
                        <span class="text-white fw-semibold"><?= formatPrice($summary['cgst_amount']) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2 text-secondary">
                        <span>SGST (6%)</span>
                        <span class="text-white fw-semibold"><?= formatPrice($summary['sgst_amount']) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2 text-secondary">
                        <span>Delivery Fee</span>
                        <span class="text-white fw-semibold">
                            <?= $summary['shipping'] == 0 ? '<span class="badge bg-success">FREE</span>' : formatPrice($summary['shipping']) ?>
                        </span>
                    </div>

                    <?php if (($summary['shipping_type'] ?? 'paid_threshold') === 'free'): ?>
                        <div class="p-2 rounded small mb-2 d-flex align-items-center gap-2" style="background: rgba(34, 197, 94, 0.1); border: 1px solid rgba(34, 197, 94, 0.25); color: #4ade80;">
                            <i class="fas fa-circle-check text-success"></i>
                            <span>100% Free Pan-India Delivery on all orders</span>
                        </div>
                    <?php elseif ($summary['shipping'] == 0): ?>
                        <div class="p-2 rounded small mb-2 d-flex align-items-center gap-2" style="background: rgba(34, 197, 94, 0.1); border: 1px solid rgba(34, 197, 94, 0.25); color: #4ade80;">
                            <i class="fas fa-circle-check text-success"></i>
                            <span>Free Express Delivery Unlocked!</span>
                        </div>
                    <?php endif; ?>

                    <hr class="border-ns-dark my-3">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fs-5 fw-bold text-white">Total Payable</span>
                        <span class="fs-3 fw-black text-white"><?= formatPrice($summary['grand_total']) ?></span>
                    </div>

                    <a href="<?= base_url('checkout/payment.php') ?>" class="btn btn-ns-red btn-lg w-100 fw-bold">
                        Proceed to Payment <i class="fas fa-arrow-right ms-2"></i>
                    </a>

                    <div class="text-center mt-3 text-secondary small">
                        <i class="fas fa-shield-halved me-1 text-success"></i> Authentic NS Prime Warranty Guaranteed
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnApply = document.getElementById('btnApplyCoupon');
    if (btnApply) {
        btnApply.addEventListener('click', function () {
            const input = document.getElementById('couponCodeInput');
            const code = input ? input.value.trim() : '';
            if (!code) return;
            this.disabled = true;
            fetch(window.NS_BASE_URL + 'api/coupon.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'apply', coupon_code: code })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    this.disabled = false;
                    showToast(data.message, 'danger');
                }
            });
        });
    }

    const btnRemove = document.getElementById('btnRemoveCoupon');
    if (btnRemove) {
        btnRemove.addEventListener('click', function () {
            fetch(window.NS_BASE_URL + 'api/coupon.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'remove' })
            })
            .then(res => res.json())
            .then(() => location.reload());
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
