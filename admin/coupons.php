<?php
/**
 * NS Prime Sports - Super Admin Coupon Management
 */
$pageTitle = "Coupon Management";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

$db = getDB();

// Handle Top Announcement Bar Featured Coupon Setting (Set or Remove)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_topbar_coupon'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Security session expired. Please try again.');
    } else {
        $chosenCode = strtoupper(trim($_POST['topbar_promo_coupon'] ?? ''));
        if ($chosenCode === '' || $chosenCode === 'NONE') {
            updateSetting('topbar_promo_coupon', 'NONE');
            setFlash('success', 'Coupon removed from website top announcement bar.');
        } else {
            updateSetting('topbar_promo_coupon', $chosenCode);
            setFlash('success', 'Top announcement bar updated to display code: ' . $chosenCode);
        }
    }
    header("Location: " . base_url('admin/coupons.php'));
    exit;
}

// Handle Cart Quick Apply Coupons Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_cart_quick_coupons'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Security session expired. Please try again.');
    } else {
        $enabled = !empty($_POST['cart_quick_apply_coupons']) ? '1' : '0';
        updateSetting('cart_quick_apply_coupons', $enabled);
        setFlash('success', $enabled === '1'
            ? 'Quick Apply coupon buttons enabled in Shopping Cart & Checkout.'
            : 'Quick Apply coupon buttons disabled in Shopping Cart & Checkout.');
    }
    header("Location: " . base_url('admin/coupons.php'));
    exit;
}

$db = getDB();
ensureCouponScopeColumns();

// Handle Delete Coupon
if (isset($_GET['delete_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $delId = (int)$_GET['delete_id'];
    $db->prepare("DELETE FROM coupons WHERE id = :id")->execute(['id' => $delId]);
    setFlash('success', 'Coupon deleted.');
    header("Location: " . base_url('admin/coupons.php'));
    exit;
}

// Handle Status Toggle
if (isset($_GET['toggle_status_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $tId = (int)$_GET['toggle_status_id'];
    $db->prepare("UPDATE coupons SET status = IF(status='active', 'inactive', 'active') WHERE id = :id")->execute(['id' => $tId]);
    setFlash('success', 'Coupon status updated.');
    header("Location: " . base_url('admin/coupons.php'));
    exit;
}

$coupons = $db->query("
    SELECT c.*, 
           COUNT(cu.id) as times_redeemed, 
           COALESCE(SUM(cu.discount_amount), 0) as total_discount_granted
    FROM coupons c
    LEFT JOIN coupon_usage cu ON c.id = cu.coupon_id
    GROUP BY c.id
    ORDER BY c.id DESC
")->fetchAll();

$currentTopbarCoupon = strtoupper(trim(getSetting('topbar_promo_coupon', 'WELCOME10')));
$cartQuickCouponsEnabled = getSetting('cart_quick_apply_coupons', '0') === '1';
$activeCouponsList = array_filter($coupons, function ($c) {
    $today = date('Y-m-d');
    return $c['status'] === 'active' && $c['start_date'] <= $today && $c['expiry_date'] >= $today;
});

require_once __DIR__ . '/includes/header.php';
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="text-white fw-bold mb-1"><i class="fas fa-ticket text-ns-red me-2"></i> Promotional Coupons</h4>
            <span class="text-secondary small">Manage discount rules, percentage/fixed savings, and validity limits</span>
        </div>
        <a href="<?= base_url('admin/add-coupon.php') ?>" class="btn btn-ns-red">
            <i class="fas fa-plus me-1"></i> Create Coupon
        </a>
    </div>

    <!-- Top Announcement Bar & Cart Quick Apply Controllers -->
    <div class="p-3 bg-dark border border-ns-dark rounded-3 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-lg-5">
                <div class="fw-bold text-white small">
                    <i class="fas fa-bullhorn text-ns-red me-1"></i> Website Top Bar Coupon Display
                </div>
                <div class="text-secondary x-small">
                    Choose which active coupon appears in the header ("Use code ..."), or remove it completely.
                </div>
            </div>
            <div class="col-lg-7">
                <form method="POST" action="" class="d-flex flex-wrap align-items-center gap-2 justify-content-lg-end">
                    <?= csrf_field() ?>
                    <select name="topbar_promo_coupon" class="form-select form-select-sm form-select-ns" style="max-width: 280px;">
                        <option value="NONE" <?= ($currentTopbarCoupon === '' || $currentTopbarCoupon === 'NONE') ? 'selected' : '' ?>>
                            -- None (Hide / Remove from Top Bar) --
                        </option>
                        <?php foreach ($activeCouponsList as $ac): ?>
                            <option value="<?= e($ac['code']) ?>" <?= strtoupper($ac['code']) === $currentTopbarCoupon ? 'selected' : '' ?>>
                                <?= e($ac['code']) ?> (<?= $ac['discount_type'] === 'percentage' ? (float)$ac['discount_value'] . '% OFF' : '₹' . (float)$ac['discount_value'] . ' OFF' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="save_topbar_coupon" class="btn btn-sm btn-ns-red px-3">
                        <i class="fas fa-floppy-disk me-1"></i> Update Top Bar
                    </button>
                </form>
            </div>
        </div>

        <hr class="border-ns-dark my-3">

        <div class="row g-3 align-items-center">
            <div class="col-lg-7">
                <div class="fw-bold text-white small">
                    <i class="fas fa-cart-shopping text-ns-red me-1"></i> Shopping Cart &ldquo;Quick Apply&rdquo; Coupons
                    <?php if ($cartQuickCouponsEnabled): ?>
                        <span class="badge bg-success ms-2">ENABLED</span>
                    <?php else: ?>
                        <span class="badge bg-secondary ms-2">DISABLED</span>
                    <?php endif; ?>
                </div>
                <div class="text-secondary x-small">
                    Control whether suggested coupon chips (Quick Apply) are visible in Your Shopping Cart &amp; Checkout Summary. Customers can always manually type a coupon code.
                </div>
            </div>
            <div class="col-lg-5">
                <form method="POST" action="" class="d-flex flex-wrap align-items-center gap-3 justify-content-lg-end">
                    <?= csrf_field() ?>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="cart_quick_apply_coupons" id="chkAdminCartQuickCoupons" value="1" <?= $cartQuickCouponsEnabled ? 'checked' : '' ?>>
                        <label class="form-check-label text-white small fw-semibold" for="chkAdminCartQuickCoupons">
                            Show in Cart
                        </label>
                    </div>
                    <button type="submit" name="save_cart_quick_coupons" class="btn btn-sm btn-ns-red px-3">
                        <i class="fas fa-floppy-disk me-1"></i> Save Cart Mode
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-ns">
            <thead>
                <tr>
                    <th>Code & Description</th>
                    <th>Discount Rule</th>
                    <th>Min Order</th>
                    <th>Max Discount</th>
                    <th>Usage / Limit</th>
                    <th>Validity Period</th>
                    <th>Total Saved</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($coupons)): ?>
                    <?php foreach ($coupons as $cp): ?>
                        <tr>
                            <td>
                                <strong class="text-white fs-6"><?= e($cp['code']) ?></strong>
                                <div class="text-secondary small"><?= e($cp['description'] ?: 'Promotional offer') ?></div>
                            </td>
                            <td>
                                <?php if ($cp['discount_type'] === 'percentage'): ?>
                                    <span class="badge bg-ns-red"><?= (float)$cp['discount_value'] ?>% OFF</span>
                                <?php else: ?>
                                    <span class="badge bg-success">₹<?= (float)$cp['discount_value'] ?> OFF</span>
                                <?php endif; ?>
                                <?php
                                    $cpScope = $cp['applicable_scope'] ?? 'all';
                                    if ($cpScope === 'categories') {
                                        $cntC = count(json_decode((string)($cp['applicable_category_ids'] ?? '[]'), true) ?: []);
                                        echo '<div class="mt-1"><span class="badge bg-dark border border-secondary text-light" style="font-size:10px;"><i class="fas fa-layer-group text-ns-red me-1"></i>' . $cntC . ' Category</span></div>';
                                    } elseif ($cpScope === 'products') {
                                        $cntP = count(json_decode((string)($cp['applicable_product_ids'] ?? '[]'), true) ?: []);
                                        echo '<div class="mt-1"><span class="badge bg-dark border border-secondary text-light" style="font-size:10px;"><i class="fas fa-box-open text-ns-red me-1"></i>' . $cntP . ' Product</span></div>';
                                    } else {
                                        echo '<div class="mt-1"><span class="text-secondary" style="font-size:11px;">All Store</span></div>';
                                    }
                                ?>
                            </td>
                            <td class="small text-white"><?= formatPrice($cp['min_order_amount']) ?></td>
                            <td class="small text-secondary"><?= $cp['max_discount'] > 0 ? formatPrice($cp['max_discount']) : 'No Cap' ?></td>
                            <td class="small">
                                <strong class="text-white"><?= (int)$cp['used_count'] ?></strong> / 
                                <span class="text-secondary"><?= $cp['usage_limit'] !== null ? $cp['usage_limit'] : 'Unlimited' ?></span>
                                <div class="text-secondary" style="font-size: 11px;">Max <?= $cp['per_customer_limit'] ?> / user</div>
                            </td>
                            <td class="small text-secondary">
                                <?= date('d M y', strtotime($cp['start_date'])) ?> &rarr; <?= date('d M y', strtotime($cp['expiry_date'])) ?>
                            </td>
                            <td class="fw-bold text-success small"><?= formatPrice($cp['total_discount_granted']) ?></td>
                            <td class="text-center">
                                <a href="<?= base_url('admin/coupons.php?toggle_status_id=' . $cp['id'] . '&csrf_token=' . csrf_token()) ?>" class="badge <?= $cp['status'] === 'active' ? 'bg-success' : 'bg-danger' ?> text-decoration-none">
                                    <?= ucfirst($cp['status']) ?>
                                </a>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= base_url('admin/edit-coupon.php?id=' . $cp['id']) ?>" class="btn btn-outline-warning" title="Edit">
                                        <i class="fas fa-pencil"></i>
                                    </a>
                                    <a href="<?= base_url('admin/coupons.php?delete_id=' . $cp['id'] . '&csrf_token=' . csrf_token()) ?>" class="btn btn-outline-danger" onclick="return confirm('Delete this coupon?');" title="Delete">
                                        <i class="fas fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="text-center py-4 text-secondary">No coupons created yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
