<?php
/**
 * NS Prime Sports - Customer My Referrals Dashboard
 */
$pageTitle = "My Referrals";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireUserLogin();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$user = getLoggedInUser();
$db = getDB();

$myRefCode = $user['referral_code'];
$refLink = base_url('?ref=' . urlencode($myRefCode));
$refEnabled = getSetting('referral_discount_enabled', '1') === '1';
$globalRefPct = (float)getSetting('referral_discount_percent', '10');

// Active products for Product-Specific Referral Link Builder
$allProductsForRef = $db->query("
    SELECT id, name, sale_price, referral_discount_percent 
    FROM products 
    WHERE status = 'active' 
    ORDER BY name ASC
")->fetchAll();

// 1. Fetch Referral Clicks Count
$stmtClicks = $db->prepare("SELECT COUNT(*) as total FROM referral_clicks WHERE referrer_user_id = :uid");
$stmtClicks->execute(['uid' => $user['id']]);
$totalClicks = (int)($stmtClicks->fetch()['total'] ?? 0);

// 2. Fetch Total Registrations
$stmtRegs = $db->prepare("SELECT COUNT(*) as total FROM referral_conversions WHERE referrer_user_id = :uid AND conversion_type = 'signup'");
$stmtRegs->execute(['uid' => $user['id']]);
$totalSignups = (int)($stmtRegs->fetch()['total'] ?? 0);

// 3. Fetch Total Orders & Value
$stmtOrders = $db->prepare("
    SELECT COUNT(*) as total_orders, COALESCE(SUM(order_amount), 0) as total_value
    FROM referral_conversions 
    WHERE referrer_user_id = :uid AND conversion_type = 'order'
");
$stmtOrders->execute(['uid' => $user['id']]);
$orderStats = $stmtOrders->fetch();
$totalOrders = (int)($orderStats['total_orders'] ?? 0);
$totalValue = (float)($orderStats['total_value'] ?? 0.0);

// 4. Conversion History
$stmtHistory = $db->prepare("
    SELECT rc.*, u.full_name as referred_name, u.email as referred_email
    FROM referral_conversions rc
    JOIN users u ON rc.referred_user_id = u.id
    WHERE rc.referrer_user_id = :uid
    ORDER BY rc.id DESC
");
$stmtHistory->execute(['uid' => $user['id']]);
$conversions = $stmtHistory->fetchAll();
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('user/dashboard.php') ?>" class="text-secondary text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">My Referrals</li>
            </ol>
        </nav>

        <?= displayFlash() ?>

        <div class="row g-4">
            <!-- Left Sidebar -->
            <div class="col-lg-3 col-xl-3 col-xxl-2">
                <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
            </div>

            <!-- Right Referral Content -->
            <div class="col-lg-9 col-xl-9 col-xxl-10">
                <!-- Referral Share Hero Card -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-8">
                            <span class="badge bg-ns-red mb-2 text-uppercase fw-bold"><i class="fas fa-users me-1"></i> Teammate Referral Program</span>
                            <h4 class="text-white fw-bold mb-2">Invite Players & Track Gear Performance</h4>
                            <p class="text-secondary small mb-3">
                                Share your personal referral link with your cricket club and teammates. All referral clicks, registrations, and tournament equipment purchases are tracked in real-time below.
                            </p>

                            <!-- Copy Link Group -->
                            <div class="input-group mb-3">
                                <input type="text" id="referralLinkInput" class="form-control form-control-ns text-white" value="<?= e($refLink) ?>" readonly>
                                <button class="btn btn-ns-red" type="button" onclick="navigator.clipboard.writeText('<?= e($refLink) ?>'); showToast('Referral link copied to clipboard!', 'success');">
                                    <i class="fas fa-copy me-1"></i> Copy Link
                                </button>
                            </div>

                            <!-- Social Share Shortcuts -->
                            <div class="d-flex align-items-center gap-2">
                                <span class="small text-secondary fw-semibold">Share via:</span>
                                <a href="https://api.whatsapp.com/send?text=<?= urlencode("Check out authentic cricket and sports gear at NS Prime Sports! " . $refLink) ?>" target="_blank" class="btn btn-sm btn-outline-success">
                                    <i class="fab fa-whatsapp me-1"></i> WhatsApp
                                </a>
                                <a href="https://t.me/share/url?url=<?= urlencode($refLink) ?>&text=<?= urlencode("Equip yourself with NS Prime Sports!") ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                    <i class="fab fa-telegram me-1"></i> Telegram
                                </a>
                            </div>
                        </div>

                        <div class="col-lg-4 text-center">
                            <div class="p-3 bg-dark border border-ns-dark rounded-3">
                                <span class="text-secondary small text-uppercase fw-bold d-block mb-1">Your Referral Code</span>
                                <div class="fs-4 fw-black text-ns-red letter-spacing-1"><?= e($myRefCode) ?></div>
                                <?php if ($refEnabled): ?>
                                    <span class="badge bg-info text-dark small mt-2">Default Friend Discount: <?= rtrim(rtrim(number_format($globalRefPct, 2), '0'), '.') ?>% OFF</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary small mt-2">Active Tracker</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Product-Specific Referral Link Generator -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                    <h5 class="text-white fw-bold mb-1"><i class="fas fa-box-open text-ns-red me-2"></i> Refer a Specific Product</h5>
                    <p class="text-secondary small mb-3">Choose any product below to generate a direct referral link with its live referral discount.</p>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label text-secondary small fw-bold">Select Product</label>
                            <select id="refProdSelect" class="form-select form-select-ns">
                                <?php foreach ($allProductsForRef as $rp): ?>
                                    <?php
                                        $pPct = getProductReferralDiscountPercent($rp['referral_discount_percent'] !== null ? (float)$rp['referral_discount_percent'] : null);
                                        $pUrl = base_url('product-details.php?id=' . $rp['id'] . '&ref=' . urlencode($myRefCode));
                                    ?>
                                    <option value="<?= e($pUrl) ?>" data-pct="<?= rtrim(rtrim(number_format($pPct, 2), '0'), '.') ?>">
                                        <?= e($rp['name']) ?> (<?= rtrim(rtrim(number_format($pPct, 2), '0'), '.') ?>% Referral Off)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label text-secondary small fw-bold">Generated Product Referral Link</label>
                            <div class="input-group">
                                <input type="text" id="refProdLinkOutput" class="form-control form-control-ns text-light" readonly>
                                <button type="button" class="btn btn-ns-red" onclick="navigator.clipboard.writeText(document.getElementById('refProdLinkOutput').value); showToast('Product referral link copied!', 'success');">
                                    <i class="fas fa-copy me-1"></i> Copy
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <script>
                (function() {
                    const sel = document.getElementById('refProdSelect');
                    const out = document.getElementById('refProdLinkOutput');
                    if (sel && out) {
                        const sync = () => { out.value = sel.value || ''; };
                        sel.addEventListener('change', sync);
                        sync();
                    }
                })();
                </script>

                <!-- 4 Referral Stat Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 bg-ns-card border-ns-dark rounded-3 text-center">
                            <span class="text-secondary small text-uppercase fw-bold">Link Clicks</span>
                            <h3 class="text-white fw-black mb-0 mt-1"><?= $totalClicks ?></h3>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 bg-ns-card border-ns-dark rounded-3 text-center">
                            <span class="text-secondary small text-uppercase fw-bold">Teammates Joined</span>
                            <h3 class="text-white fw-black mb-0 mt-1"><?= $totalSignups ?></h3>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 bg-ns-card border-ns-dark rounded-3 text-center">
                            <span class="text-secondary small text-uppercase fw-bold">Orders Placed</span>
                            <h3 class="text-white fw-black mb-0 mt-1"><?= $totalOrders ?></h3>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 bg-ns-card border-ns-dark rounded-3 text-center">
                            <span class="text-secondary small text-uppercase fw-bold">Total Order Value</span>
                            <h3 class="text-white fw-black mb-0 mt-1" style="font-size: 20px;"><?= formatPrice($totalValue) ?></h3>
                        </div>
                    </div>
                </div>

                <!-- Referral Activity Table -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                    <h5 class="text-white fw-bold mb-3"><i class="fas fa-list-check text-ns-red me-2"></i> Referral Tracking Log</h5>

                    <?php if (!empty($conversions)): ?>
                        <div class="table-responsive">
                            <table class="table table-ns">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Teammate Name</th>
                                        <th>Activity Type</th>
                                        <th class="text-end">Gear Order Value</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($conversions as $conv): ?>
                                        <tr>
                                            <td class="small text-secondary"><?= formatDate($conv['created_at']) ?></td>
                                            <td class="text-white fw-semibold"><?= e($conv['referred_name']) ?></td>
                                            <td>
                                                <?php if ($conv['conversion_type'] === 'order'): ?>
                                                    <span class="badge bg-success"><i class="fas fa-bag-shopping me-1"></i> Order Placed</span>
                                                <?php else: ?>
                                                    <span class="badge bg-info text-dark"><i class="fas fa-user-check me-1"></i> New Registration</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end text-white fw-bold">
                                                <?= $conv['conversion_type'] === 'order' ? formatPrice($conv['order_amount']) : '-' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-secondary">
                            <i class="fas fa-share-nodes fs-1 mb-2 opacity-50"></i>
                            <p class="mb-0">No referral activity recorded yet. Share your link with teammates to start tracking!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
