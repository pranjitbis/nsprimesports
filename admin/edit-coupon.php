<?php
/**
 * NS Prime Sports - Super Admin Edit Coupon
 */
$pageTitle = "Edit Coupon";
require_once __DIR__ . '/includes/header.php';

$db = getDB();
ensureCouponScopeColumns();
$couponId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM coupons WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $couponId]);
$coupon = $stmt->fetch();

if (!$coupon) {
    echo "<div class='alert alert-warning'>Coupon not found. <a href='" . base_url('admin/coupons.php') . "'>Return</a></div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

require_once __DIR__ . '/includes/coupon_scope_fields.php';
$error = '';
$couponScopeVal = $coupon['applicable_scope'] ?? 'all';
$selectedCatIds = array_map('intval', json_decode((string)($coupon['applicable_category_ids'] ?? '[]'), true) ?: []);
$selectedProdIds = array_map('intval', json_decode((string)($coupon['applicable_product_ids'] ?? '[]'), true) ?: []);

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
        $startDate = $_POST['start_date'] ?? $coupon['start_date'];
        $expiryDate = $_POST['expiry_date'] ?? $coupon['expiry_date'];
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
            // Check code uniqueness excluding this id
            $stmtChk = $db->prepare("SELECT id FROM coupons WHERE code = :c AND id != :id LIMIT 1");
            $stmtChk->execute(['c' => $code, 'id' => $couponId]);
            if ($stmtChk->fetch()) {
                $error = 'Another coupon already uses this code.';
            } else {
                $stmtUp = $db->prepare("
                    UPDATE coupons 
                    SET code = :c, description = :d, discount_type = :dt, discount_value = :dv,
                        min_order_amount = :min, max_discount = :max, usage_limit = :ul,
                        per_customer_limit = :pcl, start_date = :sd, expiry_date = :ed, status = :stat,
                        applicable_scope = :ascope, applicable_category_ids = :acats, applicable_product_ids = :aprods
                    WHERE id = :id
                ");
                $stmtUp->execute([
                    'c'      => $code, 'd'   => $description, 'dt'  => $discountType, 'dv'  => $discountValue,
                    'min'    => $minOrder, 'max' => $maxDiscount, 'ul'  => $usageLimit,
                    'pcl'    => $perCustomerLimit, 'sd'  => $startDate, 'ed'  => $expiryDate, 'stat'=> $status,
                    'ascope' => $scopeParsed['scope'], 'acats' => $scopeParsed['category_ids'], 'aprods' => $scopeParsed['product_ids'],
                    'id'     => $couponId
                ]);

                setFlash('success', 'Coupon ' . $code . ' updated successfully.');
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
            <i class="fas fa-pencil text-ns-red me-2"></i> Edit Coupon: <?= e($coupon['code']) ?>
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
                <label class="form-label text-secondary small fw-bold">Coupon Code *</label>
                <input type="text" name="code" class="form-control form-control-ns text-uppercase fw-bold" value="<?= e($coupon['code']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Discount Type *</label>
                <select name="discount_type" class="form-select form-select-ns">
                    <option value="percentage" <?= $coupon['discount_type'] === 'percentage' ? 'selected' : '' ?>>Percentage Discount (%)</option>
                    <option value="fixed" <?= $coupon['discount_type'] === 'fixed' ? 'selected' : '' ?>>Fixed Amount Discount (₹)</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Discount Value *</label>
                <input type="number" step="0.01" name="discount_value" class="form-control form-control-ns" value="<?= $coupon['discount_value'] ?>" required>
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Minimum Order Amount (₹)</label>
                <input type="number" step="0.01" name="min_order_amount" class="form-control form-control-ns" value="<?= $coupon['min_order_amount'] ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Maximum Discount Cap (₹)</label>
                <input type="number" step="0.01" name="max_discount" class="form-control form-control-ns" value="<?= $coupon['max_discount'] ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Per Customer Usage Limit</label>
                <input type="number" name="per_customer_limit" class="form-control form-control-ns" value="<?= $coupon['per_customer_limit'] ?>" min="1">
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Total Max Global Usages</label>
                <input type="number" name="usage_limit" class="form-control form-control-ns" value="<?= $coupon['usage_limit'] ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Start Date</label>
                <input type="date" name="start_date" class="form-control form-control-ns" value="<?= $coupon['start_date'] ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Expiry Date</label>
                <input type="date" name="expiry_date" class="form-control form-control-ns" value="<?= $coupon['expiry_date'] ?>" required>
            </div>

            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Status</label>
                <select name="status" class="form-select form-select-ns">
                    <option value="active" <?= $coupon['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $coupon['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Description / Terms</label>
                <input type="text" name="description" class="form-control form-control-ns" value="<?= e($coupon['description']) ?>">
            </div>

            <?php renderCouponScopeFields($db, $couponScopeVal, $selectedCatIds, $selectedProdIds); ?>
        </div>

        <div class="mt-4 pt-3 border-top border-ns-dark text-end">
            <a href="<?= base_url('admin/coupons.php') ?>" class="btn btn-outline-ns me-2">Cancel</a>
            <button type="submit" class="btn btn-ns-red px-4">
                <i class="fas fa-floppy-disk me-1"></i> Update Coupon
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
