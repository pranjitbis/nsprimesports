<?php
/**
 * NS Prime Sports - Super Admin Referral Tracking System
 */
$pageTitle = "Referral Tracking";
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// Handle Global Referral Discount Update (0 - 100%)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_referral_config'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Security session expired. Please refresh and try again.');
    } else {
        $enabled = !empty($_POST['referral_discount_enabled']) ? '1' : '0';
        $pct = max(0.0, min(100.0, round((float)($_POST['referral_discount_percent'] ?? 0), 2)));
        updateSetting('referral_discount_enabled', $enabled);
        updateSetting('referral_discount_percent', (string)$pct);
        setFlash('success', 'Global referral discount updated to ' . $pct . '% (' . ($enabled === '1' ? 'Active' : 'Paused') . ').');
    }
    header("Location: " . base_url('admin/referrals.php'));
    exit;
}

// Handle Per-Product Referral Discount Update (0 - 100% or Global Default)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product_ref_discount'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Security session expired. Please refresh and try again.');
    } else {
        $prodId = (int)($_POST['product_id'] ?? 0);
        $rawPct = trim($_POST['product_referral_percent'] ?? '');
        $val = ($rawPct === '') ? null : max(0.0, min(100.0, round((float)$rawPct, 2)));
        if ($prodId > 0) {
            $stmtUp = $db->prepare("UPDATE products SET referral_discount_percent = :val WHERE id = :id");
            $stmtUp->execute(['val' => $val, 'id' => $prodId]);
            setFlash('success', $val === null ? 'Product reset to Global Referral Discount.' : 'Product referral discount updated to ' . $val . '%.');
        }
    }
    header("Location: " . base_url('admin/referrals.php'));
    exit;
}

$refDiscountEnabled = getSetting('referral_discount_enabled', '1') === '1';
$globalRefDiscount = max(0.0, min(100.0, (float)getSetting('referral_discount_percent', '10')));

$productsList = $db->query("
    SELECT id, name, sku, sale_price, referral_discount_percent, status 
    FROM products 
    ORDER BY id DESC
")->fetchAll();

$referrers = $db->query("
    SELECT 
        u.id as user_id,
        u.full_name as referrer_name,
        u.email as referrer_email,
        u.referral_code,
        u.status as user_status,
        COUNT(DISTINCT rc.id) as total_clicks,
        COUNT(DISTINCT CASE WHEN rconv.conversion_type = 'signup' THEN rconv.id END) as total_signups,
        COUNT(DISTINCT CASE WHEN rconv.conversion_type = 'order' THEN rconv.id END) as total_orders,
        COALESCE(SUM(CASE WHEN rconv.conversion_type = 'order' THEN rconv.order_amount ELSE 0 END), 0) as referral_order_value
    FROM users u
    LEFT JOIN referral_clicks rc ON u.id = rc.referrer_user_id
    LEFT JOIN referral_conversions rconv ON u.id = rconv.referrer_user_id
    WHERE u.referral_code IS NOT NULL
    GROUP BY u.id
    ORDER BY total_orders DESC, total_clicks DESC
")->fetchAll();

$totalAllClicks = (int)$db->query("SELECT COUNT(*) as c FROM referral_clicks")->fetch()['c'];
$totalAllSignups = (int)$db->query("SELECT COUNT(*) as c FROM referral_conversions WHERE conversion_type = 'signup'")->fetch()['c'];
$totalAllOrders = (int)$db->query("SELECT COUNT(*) as c FROM referral_conversions WHERE conversion_type = 'order'")->fetch()['c'];
$totalAllValue = (float)$db->query("SELECT COALESCE(SUM(order_amount), 0) as v FROM referral_conversions WHERE conversion_type = 'order'")->fetch()['v'];
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="text-white fw-bold mb-1"><i class="fas fa-share-nodes text-ns-red me-2"></i> Referral Tracking Dashboard</h4>
            <span class="text-secondary small">Real-time tracking of athlete referral links, clicks, player signups, and equipment sales</span>
        </div>
    </div>

    <!-- 4 Program Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 text-center">
                <span class="text-secondary small text-uppercase fw-bold">Total Referral Clicks</span>
                <h3 class="text-white fw-black mb-0 mt-1"><?= $totalAllClicks ?></h3>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 text-center">
                <span class="text-secondary small text-uppercase fw-bold">Referred Signups</span>
                <h3 class="text-info fw-black mb-0 mt-1"><?= $totalAllSignups ?></h3>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 text-center">
                <span class="text-secondary small text-uppercase fw-bold">Referred Orders</span>
                <h3 class="text-success fw-black mb-0 mt-1"><?= $totalAllOrders ?></h3>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 text-center">
                <span class="text-secondary small text-uppercase fw-bold">Referral Sales Value</span>
                <h3 class="text-white fw-black mb-0 mt-1" style="font-size: 20px;"><?= formatPrice($totalAllValue) ?></h3>
            </div>
        </div>
    </div>

    <!-- Global Referral Discount Controller (0 - 100%) -->
    <div class="p-3 p-md-4 bg-dark border border-ns-dark rounded-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 border-bottom border-ns-dark pb-2">
            <div>
                <h5 class="text-white fw-bold mb-0"><i class="fas fa-percent text-ns-red me-2"></i> Global Referral Discount Manager (0% – 100%)</h5>
                <span class="text-secondary small">Control the default discount customers receive when purchasing via a friend's product referral link.</span>
            </div>
            <span class="badge <?= $refDiscountEnabled ? 'bg-success' : 'bg-secondary' ?> px-3 py-2">
                <?= $refDiscountEnabled ? 'Program Active (' . rtrim(rtrim(number_format($globalRefDiscount, 2), '0'), '.') . '% OFF)' : 'Program Paused' ?>
            </span>
        </div>

        <form method="POST" action="" class="row g-3 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-4">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="referral_discount_enabled" id="chkRefEnabled" value="1" <?= $refDiscountEnabled ? 'checked' : '' ?>>
                    <label class="form-check-label text-white fw-bold small" for="chkRefEnabled">
                        Enable Product Referral Discounts
                    </label>
                </div>
                <div class="text-secondary x-small">When disabled, referral tracking continues but 0% discount is applied at checkout.</div>
            </div>

            <div class="col-md-5">
                <label class="form-label text-secondary small fw-bold d-flex justify-content-between">
                    <span>Default Referral Discount (%)</span>
                    <span class="text-info fw-bold" id="globalRefPctBadge"><?= rtrim(rtrim(number_format($globalRefDiscount, 2), '0'), '.') ?>%</span>
                </label>
                <div class="d-flex align-items-center gap-3">
                    <input type="range" class="form-range flex-grow-1" id="globalRefRange" min="0" max="100" step="1" value="<?= (int)round($globalRefDiscount) ?>">
                    <div class="input-group input-group-sm" style="width: 120px;">
                        <input type="number" step="0.01" min="0" max="100" name="referral_discount_percent" id="globalRefNumber" class="form-control form-control-ns text-center fw-bold" value="<?= e($globalRefDiscount) ?>" required>
                        <span class="input-group-text bg-ns-card border-ns-dark text-white">%</span>
                    </div>
                </div>
            </div>

            <div class="col-md-3 text-md-end">
                <button type="submit" name="save_referral_config" class="btn btn-ns-red w-100 fw-bold">
                    <i class="fas fa-floppy-disk me-1"></i> Save Discount (0-100%)
                </button>
            </div>
        </form>
    </div>

    <!-- Per-Product Referral Discount Overrides (0 - 100%) -->
    <div class="p-3 p-md-4 bg-dark border border-ns-dark rounded-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="text-white fw-bold mb-0"><i class="fas fa-boxes-stacked text-ns-red me-2"></i> Per-Product Referral Discount Settings (0% – 100%)</h5>
                <span class="text-secondary small">Set custom referral discount (0–100%) per product, or leave blank to use Global Default (<?= rtrim(rtrim(number_format($globalRefDiscount, 2), '0'), '.') ?>%).</span>
            </div>
            <input type="search" id="refProdSearch" class="form-control form-control-sm form-control-ns" placeholder="Search product or SKU..." style="max-width: 240px;">
        </div>

        <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
            <table class="table table-ns align-middle mb-0" id="refProductsTable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Sale Price</th>
                        <th>Effective Referral %</th>
                        <th style="min-width: 250px;">Set Custom % (0 - 100)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productsList as $prod): ?>
                        <?php
                            $hasCustom = ($prod['referral_discount_percent'] !== null && $prod['referral_discount_percent'] !== '');
                            $effPct = $hasCustom ? (float)$prod['referral_discount_percent'] : $globalRefDiscount;
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-white small"><?= e($prod['name']) ?></div>
                                <div class="text-secondary x-small">SKU: <?= e($prod['sku']) ?></div>
                            </td>
                            <td class="text-white fw-bold small"><?= formatPrice($prod['sale_price']) ?></td>
                            <td>
                                <?php if (!$refDiscountEnabled): ?>
                                    <span class="badge bg-secondary">0% (Paused)</span>
                                <?php elseif ($hasCustom): ?>
                                    <span class="badge bg-info text-dark fw-bold"><?= rtrim(rtrim(number_format($effPct, 2), '0'), '.') ?>% (Custom)</span>
                                <?php else: ?>
                                    <span class="badge bg-dark border border-secondary text-light"><?= rtrim(rtrim(number_format($effPct, 2), '0'), '.') ?>% (Global)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" action="" class="d-flex align-items-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= $prod['id'] ?>">
                                    <div class="input-group input-group-sm" style="max-width: 150px;">
                                        <input type="number" step="0.01" min="0" max="100" name="product_referral_percent" class="form-control form-control-ns text-center" placeholder="Global (<?= rtrim(rtrim(number_format($globalRefDiscount, 2), '0'), '.') ?>%)" value="<?= $hasCustom ? e($prod['referral_discount_percent']) : '' ?>">
                                        <span class="input-group-text bg-ns-card border-ns-dark text-secondary">%</span>
                                    </div>
                                    <button type="submit" name="update_product_ref_discount" class="btn btn-sm btn-outline-ns">
                                        Save
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function() {
        const range = document.getElementById('globalRefRange');
        const num = document.getElementById('globalRefNumber');
        const badge = document.getElementById('globalRefPctBadge');
        if (range && num && badge) {
            range.addEventListener('input', () => {
                num.value = range.value;
                badge.textContent = range.value + '%';
            });
            num.addEventListener('input', () => {
                let v = Math.max(0, Math.min(100, parseFloat(num.value) || 0));
                range.value = Math.round(v);
                badge.textContent = v + '%';
            });
        }
        const search = document.getElementById('refProdSearch');
        const table = document.getElementById('refProductsTable');
        if (search && table) {
            search.addEventListener('input', () => {
                const q = search.value.toLowerCase();
                table.querySelectorAll('tbody tr').forEach(tr => {
                    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
                });
            });
        }
    })();
    </script>

    <!-- Referrers Table -->
    <div class="table-responsive">
        <table class="table table-ns">
            <thead>
                <tr>
                    <th>Referrer Player</th>
                    <th>Referral Code</th>
                    <th>Shareable Link</th>
                    <th class="text-center">Clicks</th>
                    <th class="text-center">Registrations</th>
                    <th class="text-center">Orders</th>
                    <th>Referral Order Value</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Customer Profile</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($referrers)): ?>
                    <?php foreach ($referrers as $r): ?>
                        <?php $link = base_url('?ref=' . urlencode($r['referral_code'])); ?>
                        <tr>
                            <td>
                                <strong class="text-white"><?= e($r['referrer_name']) ?></strong>
                                <div class="text-secondary small"><?= e($r['referrer_email']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-dark border border-secondary text-ns-red fw-bold fs-6">
                                    <?= e($r['referral_code']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="input-group input-group-sm" style="max-width: 200px;">
                                    <input type="text" class="form-control form-control-ns small text-truncate" value="<?= e($link) ?>" readonly>
                                    <button class="btn btn-outline-ns" type="button" onclick="navigator.clipboard.writeText('<?= e($link) ?>'); showToast('Link copied!', 'success');" title="Copy">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="text-center fw-bold text-white"><?= (int)$r['total_clicks'] ?></td>
                            <td class="text-center fw-bold text-info"><?= (int)$r['total_signups'] ?></td>
                            <td class="text-center fw-bold text-success"><?= (int)$r['total_orders'] ?></td>
                            <td class="fw-bold text-white"><?= formatPrice($r['referral_order_value']) ?></td>
                            <td class="text-center">
                                <span class="badge <?= $r['user_status'] === 'active' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= ucfirst($r['user_status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="<?= base_url('admin/customer-details.php?id=' . $r['user_id']) ?>" class="btn btn-sm btn-outline-ns">
                                    <i class="fas fa-eye me-1"></i> View 360
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="text-center py-4 text-secondary">No referrers active yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
