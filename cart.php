<?php
/**
 * NS Prime Sports - Shopping Cart Page
 */
$pageTitle = "Shopping Cart";
$metaRobots = "noindex, nofollow";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$summary = getCartSummary();
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">Shopping Cart</li>
            </ol>
        </nav>

        <h3 class="text-white fw-bold mb-4">
            <i class="fas fa-shopping-bag text-ns-red me-2"></i> Your Shopping Cart 
            <span class="fs-6 text-secondary fw-normal">(<?= $summary['item_count'] ?> items)</span>
        </h3>

        <?= displayFlash() ?>

        <?php if (!empty($summary['items'])): ?>
            <div class="row g-4">
                <!-- Left: Cart Items List -->
                <div class="col-lg-8">
                    <div class="bg-ns-card border-ns-dark rounded-3 p-3 p-md-4">
                        <div class="table-responsive">
                            <table class="table table-ns align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="min-width: 280px;">Product</th>
                                        <th class="text-center">Price</th>
                                        <th class="text-center" style="min-width: 130px;">Quantity</th>
                                        <th class="text-end">Subtotal</th>
                                        <th class="text-center" style="width: 50px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($summary['items'] as $item): ?>
                                        <?php $lineTotal = (float)$item['sale_price'] * (int)$item['quantity']; ?>
                                        <tr id="cartRow-<?= $item['item_id'] ?>">
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img src="<?= upload_url($item['primary_image']) ?>" alt="<?= e($item['name']) ?>" class="rounded border border-secondary" style="width: 65px; height: 65px; object-fit: cover;">
                                                    <div>
                                                        <a href="<?= base_url('product-details.php?id=' . $item['product_id']) ?>" class="text-white text-decoration-none fw-semibold d-block">
                                                            <?= e($item['name']) ?>
                                                        </a>
                                                        <span class="text-secondary small">SKU: <?= e($item['sku']) ?></span>
                                                        <?php
                                                            $itemRefPct = getProductReferralDiscountPercent($item['referral_discount_percent'] !== null ? (float)$item['referral_discount_percent'] : null);
                                                            if (!empty($summary['referral_code']) && $itemRefPct > 0):
                                                        ?>
                                                            <div class="mt-1">
                                                                <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-50" style="font-size: 10px;">
                                                                    <i class="fas fa-share-nodes me-1"></i> <?= rtrim(rtrim(number_format($itemRefPct, 2), '0'), '.') ?>% Referral Discount
                                                                </span>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center fw-semibold text-white">
                                                <?= formatPrice($item['sale_price']) ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="ns-qty-group mx-auto">
                                                    <button type="button" class="ns-qty-btn cart-qty-btn" data-action="decrease" data-item-id="<?= $item['item_id'] ?>"><i class="fas fa-minus"></i></button>
                                                    <input type="number" class="ns-qty-input cart-qty-input" data-item-id="<?= $item['item_id'] ?>" value="<?= $item['quantity'] ?>" min="1" max="<?= (int)$item['stock_quantity'] ?>" readonly>
                                                    <button type="button" class="ns-qty-btn cart-qty-btn" data-action="increase" data-item-id="<?= $item['item_id'] ?>"><i class="fas fa-plus"></i></button>
                                                </div>
                                            </td>
                                            <td class="text-end fw-bold text-white" id="lineTotal-<?= $item['item_id'] ?>">
                                                <?= formatPrice($lineTotal) ?>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm text-danger btn-remove-item" data-item-id="<?= $item['item_id'] ?>" title="Remove item">
                                                    <i class="fas fa-trash-can"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top border-ns-dark flex-wrap gap-2">
                            <a href="<?= base_url('products.php') ?>" class="btn btn-outline-ns btn-sm">
                                <i class="fas fa-arrow-left me-1"></i> Continue Shopping
                            </a>
                            <button type="button" id="btnClearCart" class="btn btn-sm btn-outline-danger">
                                <i class="fas fa-trash-can me-1"></i> Clear Cart
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right: Summary & Coupon Application -->
                <div class="col-lg-4">
                    <!-- Coupon Card -->
                    <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                        <h5 class="text-white fw-bold mb-3"><i class="fas fa-ticket text-ns-red me-2"></i> Apply Coupon</h5>
                        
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
                                $showQuickCoupons = getSetting('cart_quick_apply_coupons', '0') === '1';
                                $quickCoupons = [];
                                if ($showQuickCoupons) {
                                    $dbCartCp = getDB();
                                    $quickCoupons = $dbCartCp->query("SELECT code FROM coupons WHERE status = 'active' AND start_date <= CURDATE() AND expiry_date >= CURDATE() ORDER BY id ASC LIMIT 3")->fetchAll();
                                }
                            ?>
                            <div class="input-group">
                                <input type="text" id="couponCodeInput" class="form-control form-control-ns text-uppercase" placeholder="<?= ($showQuickCoupons && !empty($quickCoupons)) ? 'e.g. ' . e($quickCoupons[0]['code']) : 'Enter coupon code' ?>">
                                <button class="btn btn-ns-red" type="button" id="btnApplyCoupon">Apply</button>
                            </div>
                            <?php if ($showQuickCoupons && !empty($quickCoupons)): ?>
                                <div class="d-flex flex-wrap gap-2 mt-2 align-items-center" id="quickApplyCouponsWrap">
                                    <span class="small text-secondary">Quick Apply:</span>
                                    <?php foreach ($quickCoupons as $idx => $qc): ?>
                                        <button type="button" class="badge bg-dark border border-secondary text-light py-1 px-2 notranslate" onclick="document.getElementById('couponCodeInput').value='<?= e($qc['code']) ?>'; document.getElementById('btnApplyCoupon').click();">
                                            <i class="fas <?= $idx === 0 ? 'fa-tag' : 'fa-fire' ?> text-ns-red me-1"></i> <?= e($qc['code']) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <?php if (getSetting('referral_discount_enabled', '1') === '1'): ?>
                        <!-- Referral Code Card -->
                        <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                            <h5 class="text-white fw-bold mb-2"><i class="fas fa-share-nodes text-ns-red me-2"></i> Friend Referral Code</h5>
                            <p class="small text-secondary mb-3">
                                Have a teammate's referral code or link? Apply it to unlock product referral discounts!
                            </p>

                            <?php if (!empty($summary['referral_code'])): ?>
                                <div class="p-3 rounded-3 d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, rgba(14, 165, 233, 0.14) 0%, rgba(20, 22, 26, 0.95) 100%); border: 1px solid rgba(14, 165, 233, 0.35);">
                                    <div>
                                        <div class="fw-bold text-white font-monospace d-flex align-items-center gap-2">
                                            <span><?= e($summary['referral_code']) ?></span>
                                            <span class="badge bg-info text-dark" style="font-size: 0.65rem;">REFERRAL ACTIVE</span>
                                        </div>
                                        <div class="small text-secondary mt-1">Referral Savings: <span class="text-info fw-bold"><?= formatPrice($summary['referral_discount']) ?></span></div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-circle d-flex align-items-center justify-content-center p-0" style="width: 28px; height: 28px;" id="btnRemoveReferral" title="Remove referral code">
                                        <i class="fas fa-times small"></i>
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="input-group">
                                    <input type="text" id="referralCodeInput" class="form-control form-control-ns text-uppercase" placeholder="e.g. NSP12345">
                                    <button class="btn btn-outline-ns" type="button" id="btnApplyReferral">Apply</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Order Summary Card -->
                    <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                        <h5 class="text-white fw-bold mb-3">Order Summary</h5>

                        <div class="d-flex justify-content-between mb-2 text-secondary">
                            <span>Subtotal</span>
                            <span class="text-white fw-semibold" id="sumSubtotal"><?= formatPrice($summary['subtotal']) ?></span>
                        </div>

                        <?php if ($summary['coupon_discount'] > 0): ?>
                            <div class="d-flex justify-content-between mb-2 text-success" id="sumDiscountRow">
                                <span>Coupon Discount</span>
                                <span class="fw-semibold" id="sumDiscount">- <?= formatPrice($summary['coupon_discount']) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($summary['referral_discount'] > 0): ?>
                            <div class="d-flex justify-content-between mb-2 text-info" id="sumReferralRow">
                                <span>Referral Discount (<?= e($summary['referral_code']) ?>)</span>
                                <span class="fw-semibold">- <?= formatPrice($summary['referral_discount']) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between mb-2 text-secondary">
                            <span>CGST (6%)</span>
                            <span class="text-white fw-semibold" id="sumCGST"><?= formatPrice($summary['cgst_amount']) ?></span>
                        </div>

                        <div class="d-flex justify-content-between mb-2 text-secondary">
                            <span>SGST (6%)</span>
                            <span class="text-white fw-semibold" id="sumSGST"><?= formatPrice($summary['sgst_amount']) ?></span>
                        </div>

                        <div class="d-flex justify-content-between mb-2 text-secondary">
                            <span>Estimated Shipping</span>
                            <span class="text-white fw-semibold" id="sumShipping">
                                <?= $summary['shipping'] == 0 ? '<span class="badge bg-success">FREE</span>' : formatPrice($summary['shipping']) ?>
                            </span>
                        </div>

                        <?php if (($summary['shipping_type'] ?? 'paid_threshold') === 'free'): ?>
                            <div class="p-2 px-3 rounded-2 small mb-3 d-flex align-items-center gap-2" style="background: rgba(34, 197, 94, 0.1); border: 1px solid rgba(34, 197, 94, 0.3); color: #4ade80;">
                                <i class="fas fa-circle-check text-success"></i>
                                <span>100% <strong>FREE Express Pan-India Delivery</strong> on all orders!</span>
                            </div>
                        <?php elseif (($summary['shipping_type'] ?? 'paid_threshold') === 'paid_flat'): ?>
                            <div class="p-2 px-3 rounded-2 small mb-3 d-flex align-items-center gap-2 text-secondary" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08);">
                                <i class="fas fa-truck-fast text-ns-red"></i>
                                <span>Express Pan-India Shipping: <strong class="text-white"><?= formatPrice($summary['shipping']) ?></strong></span>
                            </div>
                        <?php else: ?>
                            <?php if ($summary['subtotal'] < $summary['free_shipping_at']): ?>
                                <?php $shipProgress = min(100, round(($summary['subtotal'] / $summary['free_shipping_at']) * 100)); ?>
                                <div class="p-3 bg-dark border border-ns-dark rounded-3 mb-3">
                                    <div class="d-flex justify-content-between text-secondary small mb-1">
                                        <span><i class="fas fa-truck-fast text-ns-red me-1"></i> Free Express Shipping</span>
                                        <span class="text-white fw-bold"><?= $shipProgress ?>%</span>
                                    </div>
                                    <div class="progress mb-2" style="height: 6px; background-color: #27272a;">
                                        <div class="progress-bar bg-ns-red" role="progressbar" style="width: <?= $shipProgress ?>%;"></div>
                                    </div>
                                    <div class="small text-secondary">
                                        Add <strong class="text-white"><?= formatPrice($summary['free_shipping_at'] - $summary['subtotal']) ?></strong> more to unlock FREE Delivery!
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="p-2 px-3 rounded-2 small mb-3 d-flex align-items-center gap-2" style="background: rgba(34, 197, 94, 0.1); border: 1px solid rgba(34, 197, 94, 0.3); color: #4ade80;">
                                    <i class="fas fa-circle-check text-success"></i>
                                    <span>You have unlocked <strong>FREE Express Pan-India Delivery!</strong></span>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <hr class="border-ns-dark my-3">

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <span class="fs-5 fw-bold text-white">Grand Total</span>
                            <span class="fs-4 fw-black text-white" id="sumGrandTotal"><?= formatPrice($summary['grand_total']) ?></span>
                        </div>

                        <a href="<?= base_url('checkout/address.php') ?>" class="btn btn-ns-red btn-lg w-100 fw-bold">
                            Proceed to Checkout <i class="fas fa-arrow-right ms-2"></i>
                        </a>

                        <div class="text-center mt-3 text-secondary small">
                            <i class="fas fa-lock me-1 text-success"></i> 256-Bit Bank-Grade Secure Checkout
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Empty Cart State -->
            <div class="bg-ns-card border-ns-dark rounded-3 text-center py-5 px-3">
                <div class="mb-3">
                    <i class="fas fa-cart-shopping fs-1 text-secondary opacity-50"></i>
                </div>
                <h4 class="text-white fw-bold mb-2">Your Shopping Cart is Empty</h4>
                <p class="text-secondary mb-4">Explore our wide selection of tournament English Willow bats, protective gear, and accessories.</p>
                <a href="<?= base_url('products.php') ?>" class="btn btn-ns-red px-4 py-2">
                    <i class="fas fa-boxes-stacked me-2"></i> Start Shopping
                </a>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Cart Quantity Buttons
    document.querySelectorAll('.cart-qty-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const itemId = this.getAttribute('data-item-id');
            const action = this.getAttribute('data-action');
            const input = document.querySelector(`.cart-qty-input[data-item-id="${itemId}"]`);
            if (!input) return;

            let qty = parseInt(input.value) || 1;
            const max = parseInt(input.getAttribute('max')) || 99;

            if (action === 'increase') {
                if (qty < max) {
                    qty++;
                } else {
                    showToast('Max available stock reached: ' + max, 'warning');
                    return;
                }
            } else if (action === 'decrease') {
                if (qty > 1) {
                    qty--;
                } else {
                    return;
                }
            }

            input.value = qty;
            updateCartItem(itemId, qty);
        });
    });

    // Remove Item
    document.querySelectorAll('.btn-remove-item').forEach(btn => {
        btn.addEventListener('click', function () {
            const itemId = this.getAttribute('data-item-id');
            if (confirm('Are you sure you want to remove this item from your cart?')) {
                fetch(window.NS_BASE_URL + 'api/cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ action: 'remove', item_id: itemId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        showToast(data.message, 'danger');
                    }
                });
            }
        });
    });

    // Clear Cart
    const btnClear = document.getElementById('btnClearCart');
    if (btnClear) {
        btnClear.addEventListener('click', function () {
            if (confirm('Are you sure you want to empty your entire shopping cart?')) {
                fetch(window.NS_BASE_URL + 'api/cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ action: 'clear' })
                })
                .then(res => res.json())
                .then(() => location.reload());
            }
        });
    }

    // Apply Coupon
    const btnApplyCoupon = document.getElementById('btnApplyCoupon');
    if (btnApplyCoupon) {
        btnApplyCoupon.addEventListener('click', function () {
            const input = document.getElementById('couponCodeInput');
            const code = input ? input.value.trim() : '';
            if (!code) {
                showToast('Please enter a coupon code.', 'warning');
                return;
            }

            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            fetch(window.NS_BASE_URL + 'api/coupon.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'apply', coupon_code: code })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'success');
                    setTimeout(() => location.reload(), 800);
                } else {
                    this.disabled = false;
                    this.innerHTML = 'Apply';
                    showToast(data.message, 'danger');
                }
            })
            .catch(() => {
                this.disabled = false;
                this.innerHTML = 'Apply';
                showToast('Failed to apply coupon.', 'danger');
            });
        });
    }

    // Remove Coupon
    const btnRemoveCoupon = document.getElementById('btnRemoveCoupon');
    if (btnRemoveCoupon) {
        btnRemoveCoupon.addEventListener('click', function () {
            fetch(window.NS_BASE_URL + 'api/coupon.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'remove' })
            })
            .then(res => res.json())
            .then(() => location.reload());
        });
    }

    // Apply Referral Code
    const btnApplyReferral = document.getElementById('btnApplyReferral');
    if (btnApplyReferral) {
        btnApplyReferral.addEventListener('click', function () {
            const input = document.getElementById('referralCodeInput');
            const code = input ? input.value.trim() : '';
            if (!code) {
                showToast('Please enter a referral code.', 'warning');
                return;
            }
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            fetch(window.NS_BASE_URL + 'api/cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'apply_referral', referral_code: code })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'success');
                    setTimeout(() => location.reload(), 700);
                } else {
                    this.disabled = false;
                    this.innerHTML = 'Apply';
                    showToast(data.message, 'danger');
                }
            })
            .catch(() => {
                this.disabled = false;
                this.innerHTML = 'Apply';
                showToast('Failed to apply referral code.', 'danger');
            });
        });
    }

    // Remove Referral Code
    const btnRemoveReferral = document.getElementById('btnRemoveReferral');
    if (btnRemoveReferral) {
        btnRemoveReferral.addEventListener('click', function () {
            fetch(window.NS_BASE_URL + 'api/cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'remove_referral' })
            })
            .then(res => res.json())
            .then(() => location.reload());
        });
    }

    function updateCartItem(itemId, qty) {
        fetch(window.NS_BASE_URL + 'api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'update', item_id: itemId, quantity: qty })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                showToast(data.message, 'danger');
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
