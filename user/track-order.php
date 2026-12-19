<?php
/**
 * NS Prime Sports - Visual Order Tracking Timeline
 */
$pageTitle = "Track Order";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
require_once __DIR__ . '/../includes/shipmarket.php';

$db = getDB();
$userId = $_SESSION['user_id'] ?? null;

$orderId = (int)($_GET['order_id'] ?? 0);
$searchOrderNum = trim($_GET['order_number'] ?? '');

$order = null;
if ($orderId > 0) {
    $stmt = $db->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch();
} elseif (!empty($searchOrderNum)) {
    $stmt = $db->prepare("SELECT * FROM orders WHERE order_number = :onum LIMIT 1");
    $stmt->execute(['onum' => $searchOrderNum]);
    $order = $stmt->fetch();
} elseif ($userId) {
    // Default to most recent order of user
    $stmt = $db->prepare("SELECT * FROM orders WHERE user_id = :uid ORDER BY id DESC LIMIT 1");
    $stmt->execute(['uid' => $userId]);
    $order = $stmt->fetch();
}

$items = [];
$shippingAddr = [];
if ($order) {
    if (empty($order['awb_code'])) {
        ShipMarketService::createShipment($order['id']);
        $stmtRe = $db->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
        $stmtRe->execute(['id' => $order['id']]);
        $order = $stmtRe->fetch();
    }
    $stmtItems = $db->prepare("SELECT * FROM order_items WHERE order_id = :oid");
    $stmtItems->execute(['oid' => $order['id']]);
    $items = $stmtItems->fetchAll();
    $shippingAddr = json_decode($order['shipping_address'], true) ?: [];
}

// 6-stage Order Progression Matrix
$stages = [
    'placed'           => ['step' => 1, 'label' => 'Order Placed', 'icon' => 'fas fa-clipboard-check', 'desc' => 'Order received and logged in system.'],
    'confirmed'        => ['step' => 2, 'label' => 'Order Confirmed', 'icon' => 'fas fa-badge-check', 'desc' => 'Payment & stock verified by warehouse.'],
    'processing'       => ['step' => 3, 'label' => 'Processing', 'icon' => 'fas fa-box-open', 'desc' => 'Gear inspected, bat oiled/knocked & packaged.'],
    'shipped'          => ['step' => 4, 'label' => 'Shipped', 'icon' => 'fas fa-truck-moving', 'desc' => 'Handed over to express courier partner.'],
    'out_for_delivery' => ['step' => 5, 'label' => 'Out for Delivery', 'icon' => 'fas fa-shipping-fast', 'desc' => 'Courier agent is on the way to your address.'],
    'delivered'        => ['step' => 6, 'label' => 'Delivered', 'icon' => 'fas fa-circle-check', 'desc' => 'Package handed over to recipient successfully.']
];

$currentStatus = $order['order_status'] ?? 'placed';
$isCancelled = ($currentStatus === 'cancelled');
$currentStep = $stages[$currentStatus]['step'] ?? 1;
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('user/dashboard.php') ?>" class="text-secondary text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">Track Order</li>
            </ol>
        </nav>

        <?= displayFlash() ?>

        <div class="row g-4">
            <!-- Left Sidebar if Logged In -->
            <?php if ($userId): ?>
                <div class="col-lg-3 col-xl-3 col-xxl-2">
                    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
                </div>
            <?php endif; ?>

            <!-- Tracking Area -->
            <div class="<?= $userId ? 'col-lg-9' : 'col-lg-10 mx-auto' ?>">
                <!-- Search Box for Any Order -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                    <form method="GET" action="" class="row g-2 align-items-center">
                        <div class="col-md-8">
                            <label class="form-label text-secondary small fw-bold">Track Any Order by ID:</label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-barcode"></i></span>
                                <input type="text" name="order_number" class="form-control form-control-ns text-uppercase" placeholder="e.g. NS-202611-1001" value="<?= e($order['order_number'] ?? $searchOrderNum) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-ns-red w-100">
                                <i class="fas fa-magnifying-glass me-1"></i> Track Status
                            </button>
                        </div>
                    </form>
                </div>

                <?php if ($order): ?>
                    <!-- Active Order Summary Card -->
                    <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 border-bottom border-ns-dark pb-3 mb-4">
                            <div>
                                <span class="badge bg-danger-subtle border border-danger text-ns-red px-2 py-1 small fw-bold mb-1">
                                    <i class="fas fa-boxes-packing me-1"></i> AWB: <?= e($order['awb_code']) ?>
                                </span>
                                <h4 class="text-white fw-black mb-1"><?= e($order['order_number']) ?></h4>
                                <span class="small text-secondary">Courier: <strong class="text-white"><?= e($order['courier_name'] ?: 'ShipMarket Express') ?></strong> · Placed on <?= formatDate($order['created_at']) ?></span>
                            </div>
                            <div class="text-md-end">
                                <div class="mb-1"><?= orderStatusBadge($order['order_status']) ?></div>
                                <span class="small text-secondary">Payment: <?= paymentStatusBadge($order['payment_status']) ?></span>
                            </div>
                        </div>

                        <?php if ($isCancelled): ?>
                            <!-- Cancelled Notice -->
                            <div class="alert alert-danger p-4 text-center">
                                <i class="fas fa-ban fs-1 mb-2"></i>
                                <h5 class="fw-bold">This Order Has Been Cancelled</h5>
                                <p class="mb-0 small">If payment was deducted, any refund will be processed back to original source according to banking guidelines.</p>
                            </div>
                        <?php else: ?>
                            <!-- 6-Stage Visual Order Timeline -->
                            <div class="ns-track-timeline">
                                <?php foreach ($stages as $stKey => $stData): ?>
                                    <?php 
                                        $isCompleted = ($stData['step'] < $currentStep);
                                        $isActive = ($stData['step'] === $currentStep);
                                        $stepClass = $isCompleted ? 'completed' : ($isActive ? 'active' : '');
                                    ?>
                                    <div class="ns-track-step <?= $stepClass ?>">
                                        <div class="ns-track-circle">
                                            <i class="<?= $stData['icon'] ?>"></i>
                                        </div>
                                        <div>
                                            <div class="ns-track-label"><?= $stData['label'] ?></div>
                                            <div class="small text-secondary d-none d-md-block" style="font-size: 11px; max-width: 140px;">
                                                <?= $stData['desc'] ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="alert alert-dark border border-secondary text-secondary small mt-4 mb-0">
                                <i class="fas fa-circle-info text-ns-red me-2"></i>
                                <strong>Status Update:</strong> <?= $stages[$currentStatus]['desc'] ?? 'Order in transit.' ?>
                                Last updated: <strong><?= formatDate($order['updated_at']) ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Details Row: Items & Delivery Address -->
                    <div class="row g-4">
                        <div class="col-md-7">
                            <div class="bg-ns-card border-ns-dark rounded-3 p-4 h-100">
                                <h5 class="text-white fw-bold mb-3 border-bottom border-ns-dark pb-2">
                                    <i class="fas fa-boxes-stacked text-ns-red me-2"></i> Package Contents
                                </h5>
                                <div class="d-flex flex-column gap-3">
                                    <?php foreach ($items as $item): ?>
                                        <div class="d-flex align-items-center justify-content-between p-2 bg-dark rounded border border-ns-dark">
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= upload_url($item['product_image']) ?>" alt="<?= e($item['product_name']) ?>" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                                <div>
                                                    <div class="text-white fw-semibold small"><?= e($item['product_name']) ?></div>
                                                    <div class="text-secondary small">Qty: <strong><?= $item['quantity'] ?></strong> | SKU: <?= e($item['product_sku']) ?></div>
                                                </div>
                                            </div>
                                            <div class="text-end fw-bold text-white small">
                                                <?= formatPrice($item['total_price']) ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="bg-ns-card border-ns-dark rounded-3 p-4 h-100">
                                <h5 class="text-white fw-bold mb-3 border-bottom border-ns-dark pb-2">
                                    <i class="fas fa-map-pin text-ns-red me-2"></i> Destination Address
                                </h5>
                                <div class="text-white small">
                                    <strong><?= e($shippingAddr['full_name'] ?? $order['customer_name']) ?></strong><br>
                                    <?= e($shippingAddr['house_building'] ?? '') ?>, <?= e($shippingAddr['street'] ?? '') ?><br>
                                    <?= e($shippingAddr['area'] ?? '') ?><?= !empty($shippingAddr['landmark']) ? ', ' . e($shippingAddr['landmark']) : '' ?><br>
                                    <?= e($shippingAddr['city'] ?? '') ?>, <?= e($shippingAddr['state'] ?? '') ?> - <strong><?= e($shippingAddr['pincode'] ?? '') ?></strong><br>
                                    <i class="fas fa-phone text-ns-red me-1 mt-2"></i> <?= e($shippingAddr['mobile'] ?? $order['customer_mobile']) ?>
                                </div>

                                <hr class="border-ns-dark my-3">
                                <a href="<?= base_url('invoice.php?order_id=' . $order['id']) ?>" class="btn btn-sm btn-outline-ns w-100" target="_blank">
                                    <i class="fas fa-file-pdf me-1"></i> Download Tax Invoice
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="bg-ns-card border-ns-dark rounded-3 p-5 text-center">
                        <i class="fas fa-location-crosshairs fs-1 text-secondary opacity-50 mb-3"></i>
                        <h4 class="text-white fw-bold">Enter Your Order ID to Track</h4>
                        <p class="text-secondary mb-0">Please enter your 16-character Order Number above (found in your order confirmation email or invoice).</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
