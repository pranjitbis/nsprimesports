<?php
/**
 * NS Prime Sports - Super Admin Add Coupon
 */
$pageTitle = "Create Coupon";
require_once __DIR__ . '/includes/header.php';

$db = getDB();
ensureCouponScopeColumns();
require_once __DIR__ . '/includes/coupon_scope_fields.php';
$error = '';

$couponScopeVal = $_POST['applicable_scope'] ?? 'all';
$selectedCatIds = array_map('intval', (array)($_POST['applicable_category_ids'] ?? []));
$selectedProdIds = array_map('intval', (array)($_POST['applicable_product_ids'] ?? []));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $description = trim($_POST['description'] ?? '');
        $discountType = $_POST['discount_type'] ?? 'percentage';
        $discountValue = (float)($_POST['discount_value'] ?? 0);
        $minOrder = (float)($_POST['min_order_amount'] ?? 0);
        $maxDiscount = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : null;
        $usageLimit = !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : null;
        $perCustomerLimit = max(1, (int)($_POST['per_customer_limit'] ?? 1));
        $startDate = $_POST['start_date'] ?? date('Y-m-d');
        $expiryDate = $_POST['expiry_date'] ?? date('Y-m-d', strtotime('+1 year'));
        $status = $_POST['status'] ?? 'active';
        $scopeParsed = parseCouponScopeFromPost($_POST);
        $couponScopeVal = $scopeParsed['scope'];
        $selectedCatIds = $scopeParsed['selected_cats'];
        $selectedProdIds = $scopeParsed['selected_prods'];

        if (empty($code) || $discountValue <= 0) {
            $error = 'Please enter a valid coupon code and discount value.';
        } elseif ($scopeParsed['error']) {
            $error = $scopeParsed['error'];
        } else {
            // Check code uniqueness
            $stmtChk = $db->prepare("SELECT id FROM coupons WHERE code = :c LIMIT 1");
            $stmtChk->execute(['c' => $code]);
            if ($stmtChk->fetch()) {
                $error = 'A coupon with this code already exists.';
            } else {
                $stmtIns = $db->prepare("
                    INSERT INTO coupons (code, description, discount_type, discount_value, min_order_amount, max_discount, usage_limit, per_customer_limit, start_date, expiry_date, status, applicable_scope, applicable_category_ids, applicable_product_ids)
                    VALUES (:c, :d, :dt, :dv, :min, :max, :ul, :pcl, :sd, :ed, :stat, :ascope, :acats, :aprods)
                ");
                $stmtIns->execute([
                    'c'      => $code,
                    'd'      => $description,
                    'dt'     => $discountType,
                    'dv'     => $discountValue,
                    'min'    => $minOrder,
                    'max'    => $maxDiscount,
                    'ul'     => $usageLimit,
                    'pcl'    => $perCustomerLimit,
                    'sd'     => $startDate,
                    'ed'     => $expiryDate,
                    'stat'   => $status,
                    'ascope' => $scopeParsed['scope'],
                    'acats'  => $scopeParsed['category_ids'],
                    'aprods' => $scopeParsed['product_ids']
                ]);

                setFlash('success', 'Coupon ' . $code . ' created successfully.');
                header("Location: " . base_url('admin/coupons.php'));
                exit;
            }
        }
    }
}
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom border-ns-dark pb-3">
        <h4 class="text-white fw-bold mb-0">
            <i class="fas fa-plus text-ns-red me-2"></i> Create Promotional Coupon
        </h4>
        <a href="<?= base_url('admin/coupons.php') ?>" class="btn btn-outline-ns btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Coupons
        </a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Coupon Code (Uppercase) *</label>
                <input type="text" name="code" class="form-control form-control-ns text-uppercase fw-bold" placeholder="e.g. MONSOON25" required>
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Discount Type *</label>
                <select name="discount_type" class="form-select form-select-ns">
                    <option value="percentage">Percentage Discount (%)</option>
                    <option value="fixed">Fixed Amount Discount (₹)</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Discount Value (% or ₹) *</label>
                <input type="number" step="0.01" name="discount_value" class="form-control form-control-ns" placeholder="e.g. 15 or 500" required>
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Minimum Order Amount (₹)</label>
                <input type="number" step="0.01" name="min_order_amount" class="form-control form-control-ns" value="0.00">
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Maximum Discount Cap (₹)</label>
                <input type="number" step="0.01" name="max_discount" class="form-control form-control-ns" placeholder="Leave empty for uncapped">
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Per Customer Usage Limit</label>
                <input type="number" name="per_customer_limit" class="form-control form-control-ns" value="1" min="1">
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Total Max Global Usages</label>
                <input type="number" name="usage_limit" class="form-control form-control-ns" placeholder="Leave empty for unlimited">
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Start Date</label>
                <input type="date" name="start_date" class="form-control form-control-ns" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Expiry Date</label>
                <input type="date" name="expiry_date" class="form-control form-control-ns" value="<?= date('Y-m-d', strtotime('+6 months')) ?>" required>
            </div>

            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Status</label>
                <select name="status" class="form-select form-select-ns">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Description / Terms</label>
                <input type="text" name="description" class="form-control form-control-ns" placeholder="e.g. 15% discount for academy players" value="<?= e($_POST['description'] ?? '') ?>">
            </div>

            <?php renderCouponScopeFields($db, $couponScopeVal, $selectedCatIds, $selectedProdIds); ?>
        </div>

        <div class="mt-4 pt-3 border-top border-ns-dark text-end">
            <a href="<?= base_url('admin/coupons.php') ?>" class="btn btn-outline-ns me-2">Cancel</a>
            <button type="submit" class="btn btn-ns-red px-4">
                <i class="fas fa-floppy-disk me-1"></i> Save Coupon
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
