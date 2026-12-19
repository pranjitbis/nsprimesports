<?php
/**
 * NS Prime Sports - Official Public Delivery Tracking Portal (ShipMarket Logistics)
 * Accessible by all guests & customers using Order Number or AWB Number
 */

require_once __DIR__ . '/includes/functions.php';
$pageTitle = "Track Your Order & Shipment";
$metaDescription = "Track your NS Prime Sports cricket gear order in real time using your Order Number or ShipMarket Air Waybill (AWB) tracking code.";
$seoBase = getSeoBaseUrl();
$jsonLdBlocks = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => 'Track Order & Shipment - NS Prime Sports',
        'url' => $seoBase . '/track-order.php',
        'description' => $metaDescription
    ],
    buildBreadcrumbSchema([
        ['name' => 'Home', 'url' => $seoBase . '/'],
        ['name' => 'Track Order', 'url' => $seoBase . '/track-order.php']
    ])
];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/shipmarket.php';

$searchQuery = trim($_GET['search'] ?? ($_GET['awb'] ?? ($_GET['order_id'] ?? '')));

// Auto-track default sample if none provided (or if user is logged in, their latest order)
if (empty($searchQuery)) {
    if (!empty($_SESSION['user_id'])) {
        $db = getDB();
        $uOrder = $db->prepare("SELECT order_number FROM orders WHERE user_id = :uid ORDER BY id DESC LIMIT 1");
        $uOrder->execute(['uid' => $_SESSION['user_id']]);
        $searchQuery = $uOrder->fetchColumn() ?: '';
    }
}

$trackingData = null;
$searched = false;

if (!empty($searchQuery)) {
    $searched = true;
    $trackingData = ShipMarketService::getTrackingInfo($searchQuery);
}
?>

<main class="py-5 bg-ns-dark min-vh-100">
    <div class="container-fluid px-3 px-md-4 px-xl-5">

        <!-- Header Section -->
        <div class="text-center mb-5">
            <span class="badge bg-danger text-white px-3 py-1 text-uppercase fw-bold mb-2 shadow-sm" style="letter-spacing: 1px;">
                <i class="fas fa-satellite-dish me-1"></i> Live Logistics Dispatch Portal
            </span>
            <h1 class="text-white fw-black display-6 text-uppercase mb-2" style="font-family: 'Rajdhani', sans-serif;">
                Track Your <span class="text-ns-red">Consignment</span>
            </h1>
            <p class="text-secondary mx-auto" style="max-width: 620px;">
                Track the real-time shipping journey of your handcrafted cricket bats and tournament protective gear powered by <strong>ShipMarket Logistics Delivery Network</strong>.
            </p>
        </div>

        <!-- Search Form Card -->
        <div class="row justify-content-center mb-5">
            <div class="col-lg-8 col-xl-7">
                <div class="bg-ns-card border border-ns-dark rounded-4 p-4 shadow-lg position-relative overflow-hidden">
                    <form method="GET" action="" class="row g-2 align-items-center">
                        <div class="col-md-8">
                            <label class="form-label text-secondary small fw-bold mb-1">
                                <i class="fas fa-barcode text-ns-red me-1"></i> Enter Air Waybill (AWB) or Order ID:
                            </label>
                            <div class="input-group ns-search-group shadow-sm">
                                <span class="input-group-text bg-black border-ns-dark text-ns-red">
                                    <i class="fas fa-truck-fast"></i>
                                </span>
                                <input type="text" name="search" class="form-control ns-search-input text-uppercase font-monospace fw-bold py-2" placeholder="e.g. SMP-202611... or NS-202611-1001" value="<?= e($searchQuery) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-4 d-flex align-items-end pt-md-4">
                            <button type="submit" class="btn btn-ns-red w-100 py-2 fw-bold text-uppercase shadow-sm">
                                <i class="fas fa-location-arrow me-1"></i> Track Shipment
                            </button>
                        </div>
                    </form>

                    <!-- Helpful quick search hints -->
                    <div class="d-flex align-items-center gap-2 mt-3 pt-2 border-top border-ns-dark flex-wrap">
                        <span class="text-secondary x-small fw-bold">Recent Demo Orders:</span>
                        <a href="?search=NS-202611-1001" class="badge bg-dark border border-secondary text-secondary text-decoration-none small">NS-202611-1001 (Delivered)</a>
                        <a href="?search=NS-202611-1002" class="badge bg-dark border border-secondary text-secondary text-decoration-none small">NS-202611-1002 (In Transit)</a>
                        <a href="?search=NS-202611-1003" class="badge bg-dark border border-secondary text-secondary text-decoration-none small">NS-202611-1003 (Manifested)</a>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($searched && $trackingData): ?>
            <?php 
                $order = $trackingData['order'];
                $awb = $trackingData['awb_code'];
                $courier = $trackingData['courier_name'];
                $estDelivery = $trackingData['estimated_delivery'];
                $destAddr = $trackingData['shipping_address'];
                $events = $trackingData['events'];
            ?>
            <div class="row g-4 justify-content-center">
                <!-- Main Tracking Progress Card -->
                <div class="col-lg-10 col-xl-9">
                    <div class="bg-ns-card border border-ns-dark rounded-4 p-4 p-md-5 mb-4 shadow-lg">

                        <!-- Top Info Ribbon -->
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 border-bottom border-ns-dark pb-4 mb-4">
                            <div>
                                <span class="badge bg-danger-subtle border border-danger text-ns-red px-3 py-1 rounded-pill small fw-bold mb-2">
                                    <i class="fas fa-boxes-packing me-1"></i> DISPATCHED VIA <?= e($courier) ?>
                                </span>
                                <h3 class="text-white fw-black mb-1" style="font-family: 'Rajdhani', sans-serif;">
                                    AWB: <span class="text-ns-red font-monospace"><?= e($awb) ?></span>
                                </h3>
                                <div class="text-secondary small">
                                    Customer Order Ref: <strong class="text-white"><?= e($order['order_number']) ?></strong> · Booked on <?= formatDate($order['created_at']) ?>
                                </div>
                            </div>
                            <div class="text-md-end">
                                <span class="text-secondary small d-block mb-1">Estimated Delivery:</span>
                                <h4 class="text-success fw-bold mb-1">
                                    <i class="fas fa-calendar-check me-1"></i> <?= e($estDelivery) ?>
                                </h4>
                                <span class="badge bg-black border border-secondary text-secondary small">
                                    Payment: <?= strtoupper($order['payment_status']) ?> (<?= strtoupper($order['payment_method']) ?>)
                                </span>
                            </div>
                        </div>

                        <!-- 5-Stage Visual Progression Line -->
                        <div class="ns-track-timeline py-3 my-2">
                            <?php foreach ($events as $evt): ?>
                                <?php 
                                    $stepClass = $evt['completed'] ? 'completed' : ($evt['active'] ? 'active' : '');
                                ?>
                                <div class="ns-track-step <?= $stepClass ?>">
                                    <div class="ns-track-circle">
                                        <?php if ($evt['completed']): ?>
                                            <i class="fas fa-check"></i>
                                        <?php elseif ($evt['active']): ?>
                                            <i class="fas fa-truck-fast"></i>
                                        <?php else: ?>
                                            <span style="font-size: 11px;"><?= $evt['step'] ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="ns-track-label <?= $evt['completed'] || $evt['active'] ? 'text-white fw-bold' : 'text-secondary' ?>">
                                            <?= e($evt['title']) ?>
                                        </div>
                                        <div class="small text-secondary mt-1 d-none d-md-block" style="font-size: 11px; max-width: 150px; line-height: 1.35;">
                                            <?= e($evt['desc']) ?>
                                        </div>
                                        <div class="text-muted mt-1 small" style="font-size: 10px;">
                                            <?= e($evt['time']) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Shipment Milestone History Feed -->
                        <div class="mt-5 pt-3 border-top border-ns-dark">
                            <h5 class="text-white fw-bold mb-3">
                                <i class="fas fa-clock-rotate-left text-ns-red me-2"></i> Real-Time Dispatch Milestones
                            </h5>
                            <div class="list-group list-group-flush bg-transparent">
                                <?php foreach (array_reverse($events) as $revEvt): ?>
                                    <?php if ($revEvt['completed'] || $revEvt['active']): ?>
                                        <div class="list-group-item bg-transparent text-white border-ns-dark px-0 py-3 d-flex align-items-start gap-3">
                                            <div class="p-2 rounded-circle <?= $revEvt['active'] ? 'bg-danger text-white' : 'bg-dark text-secondary' ?> mt-1">
                                                <i class="fas fa-location-dot" style="font-size: 13px;"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <strong class="<?= $revEvt['active'] ? 'text-ns-red' : 'text-white' ?>"><?= e($revEvt['title']) ?></strong>
                                                    <span class="text-secondary small font-monospace"><?= e($revEvt['time']) ?></span>
                                                </div>
                                                <div class="text-secondary small mb-1"><?= e($revEvt['desc']) ?></div>
                                                <span class="badge bg-black border border-secondary text-secondary x-small">
                                                    <i class="fas fa-map-pin me-1"></i> <?= e($revEvt['location']) ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Package Contents & Destination Cards -->
                        <div class="row g-4 mt-2">
                            <!-- Left: Package Items -->
                            <div class="col-md-7">
                                <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100">
                                    <h6 class="text-white fw-bold mb-3 border-bottom border-ns-dark pb-2">
                                        <i class="fas fa-box text-ns-red me-2"></i> Package Contents
                                    </h6>
                                    <div class="d-flex flex-column gap-2">
                                        <?php foreach ($trackingData['items'] as $it): ?>
                                            <div class="d-flex align-items-center justify-content-between p-2 bg-black rounded border border-ns-dark">
                                                <div class="d-flex align-items-center gap-2">
                                                    <img src="<?= upload_url($it['product_image']) ?>" alt="<?= e($it['product_name']) ?>" class="rounded" style="width: 44px; height: 44px; object-fit: cover;">
                                                    <div>
                                                        <div class="text-white fw-semibold small text-truncate" style="max-width: 250px;"><?= e($it['product_name']) ?></div>
                                                        <span class="text-secondary small">Qty: <strong><?= $it['quantity'] ?></strong> · SKU: <?= e($it['product_sku'] ?: 'N/A') ?></span>
                                                    </div>
                                                </div>
                                                <div class="text-end fw-bold text-white small">
                                                    <?= formatPrice($it['total_price']) ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Delivery Destination & Actions -->
                            <div class="col-md-5">
                                <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <h6 class="text-white fw-bold mb-3 border-bottom border-ns-dark pb-2">
                                            <i class="fas fa-map-location-dot text-ns-red me-2"></i> Delivery Destination
                                        </h6>
                                        <div class="text-white small lh-base">
                                            <strong><?= e($destAddr['full_name'] ?? $order['customer_name']) ?></strong><br>
                                            <?= e($destAddr['house_building'] ?? '') ?>, <?= e($destAddr['street'] ?? '') ?><br>
                                            <?= e($destAddr['city'] ?? 'Ghaziabad') ?>, <?= e($destAddr['state'] ?? 'Uttar Pradesh') ?> - <strong><?= e($destAddr['pincode'] ?? '201002') ?></strong><br>
                                            <i class="fas fa-phone text-ns-red me-1 mt-2"></i> <?= e($destAddr['mobile'] ?? $order['customer_mobile']) ?>
                                        </div>
                                    </div>

                                    <div class="mt-4 pt-3 border-top border-ns-dark d-flex flex-column gap-2">
                                        <a href="<?= base_url('invoice.php?order_id=' . $order['id'] . '&awb=' . urlencode($awb)) ?>" class="btn btn-ns-red btn-sm w-100 fw-bold" target="_blank">
                                            <i class="fas fa-file-invoice me-1"></i> View Tax Invoice with AWB
                                        </a>
                                        <a href="tel:<?= e(getSetting('contact_phone', '+91 98765 43210')) ?>" class="btn btn-outline-ns btn-sm w-100">
                                            <i class="fas fa-headset me-1"></i> Contact Logistics Support
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        <?php elseif ($searched): ?>
            <!-- Not Found State -->
            <div class="row justify-content-center">
                <div class="col-md-7">
                    <div class="bg-ns-card border border-ns-dark rounded-4 p-5 text-center shadow-lg">
                        <i class="fas fa-circle-exclamation fs-1 text-warning mb-3"></i>
                        <h4 class="text-white fw-bold mb-2">No Shipment Found</h4>
                        <p class="text-secondary mb-4">
                            We could not locate any active shipment matching reference <strong>"<?= e($searchQuery) ?>"</strong>. Please verify your AWB or Order Number (found in your invoice or confirmation email) and try again.
                        </p>
                        <a href="<?= base_url('track-order.php') ?>" class="btn btn-outline-ns px-4">
                            <i class="fas fa-arrow-rotate-left me-1"></i> Clear & Try Another
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
