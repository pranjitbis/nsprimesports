<?php
/**
 * NS Prime Sports - Super Admin Dashboard
 */
$pageTitle = "Dashboard Overview";
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// 1. Analytics Cards Data
$totalRevenueStmt = $db->query("SELECT COALESCE(SUM(grand_total), 0) as rev FROM orders WHERE payment_status = 'paid'");
$totalRevenue = (float)$totalRevenueStmt->fetch()['rev'];

$totalOrders = (int)$db->query("SELECT COUNT(*) as cnt FROM orders")->fetch()['cnt'];
$totalCustomers = (int)$db->query("SELECT COUNT(*) as cnt FROM users")->fetch()['cnt'];
$totalProducts = (int)$db->query("SELECT COUNT(*) as cnt FROM products")->fetch()['cnt'];

$pendingOrders = (int)$db->query("SELECT COUNT(*) as cnt FROM orders WHERE order_status IN ('placed', 'confirmed', 'processing', 'shipped', 'out_for_delivery')")->fetch()['cnt'];
$deliveredOrders = (int)$db->query("SELECT COUNT(*) as cnt FROM orders WHERE order_status = 'delivered'")->fetch()['cnt'];
$cancelledOrders = (int)$db->query("SELECT COUNT(*) as cnt FROM orders WHERE order_status = 'cancelled'")->fetch()['cnt'];
$totalCouponUsage = (int)$db->query("SELECT COUNT(*) as cnt FROM coupon_usage")->fetch()['cnt'];

// 2. Recent Orders
$recentOrdersStmt = $db->query("
    SELECT o.*, i.invoice_number
    FROM orders o
    LEFT JOIN invoices i ON o.id = i.order_id
    ORDER BY o.id DESC LIMIT 6
");
$recentOrders = $recentOrdersStmt->fetchAll();

// 3. Best Selling Products
$topProductsStmt = $db->query("
    SELECT p.name, COALESCE(SUM(oi.quantity), 0) as total_sold, COALESCE(SUM(oi.total_price), 0) as sales_val
    FROM products p
    JOIN order_items oi ON p.id = oi.product_id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.payment_status = 'paid'
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 5
");
$topProducts = $topProductsStmt->fetchAll();

// 4. Monthly Orders & Revenue Data for Last 6 Months
$monthsData = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    
    $stmtM = $db->prepare("
        SELECT 
            COUNT(*) as order_count,
            COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN grand_total ELSE 0 END), 0) as revenue
        FROM orders 
        WHERE DATE_FORMAT(created_at, '%Y-%m') = :m
    ");
    $stmtM->execute(['m' => $m]);
    $res = $stmtM->fetch();
    
    $monthsData[] = [
        'month'   => $label,
        'orders'  => (int)$res['order_count'],
        'revenue' => (float)$res['revenue']
    ];
}

$chartLabels = json_encode(array_column($monthsData, 'month'));
$chartRevenue = json_encode(array_column($monthsData, 'revenue'));
$chartOrders = json_encode(array_column($monthsData, 'orders'));

$topProdNames = json_encode(array_map(function($p) {
    $n = $p['name'] ?? '';
    return mb_strlen($n) > 22 ? mb_substr($n, 0, 20) . '...' : $n;
}, $topProducts));
$topProdSales = json_encode(array_column($topProducts, 'total_sold'));
$curSymDash = trim(getSetting('currency_symbol', '₹')) ?: '₹';
$curCodeDash = strtoupper(trim(getSetting('currency_code', 'INR')) ?: 'INR');
?>

<style>
.ns-dash-stat-link {
    text-decoration: none;
    display: block;
    transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
}
.ns-dash-stat-link:hover {
    transform: translateY(-2px);
}
.ns-dash-stat-link:hover .ns-dash-stat-card {
    border-color: rgba(229, 9, 20, 0.55) !important;
    box-shadow: 0 8px 22px rgba(0, 0, 0, 0.45);
}
</style>

<!-- 8 Analytics Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <a href="<?= base_url('admin/reports.php') ?>" class="ns-dash-stat-link">
            <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 ns-dash-stat-card">
                <div class="rounded-circle bg-dark text-success p-3 fs-4 fw-bold d-flex align-items-center justify-content-center" style="width: 54px; height: 54px; border: 1px solid rgba(25, 135, 84, 0.3);">
                    <?= e($curSymDash) ?>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-bold">Total Paid Revenue</span>
                    <h4 class="text-white fw-black mb-0"><?= formatPrice($totalRevenue) ?></h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="<?= base_url('admin/orders.php') ?>" class="ns-dash-stat-link">
            <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 ns-dash-stat-card">
                <div class="rounded-circle bg-dark text-ns-red p-3 fs-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px; border: 1px solid rgba(229, 9, 20, 0.3);">
                    <i class="fas fa-cart-shopping"></i>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-bold">Total Orders</span>
                    <h4 class="text-white fw-black mb-0"><?= $totalOrders ?></h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="<?= base_url('admin/customers.php') ?>" class="ns-dash-stat-link">
            <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 ns-dash-stat-card">
                <div class="rounded-circle bg-dark text-info p-3 fs-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px; border: 1px solid rgba(13, 202, 240, 0.3);">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-bold">Total Customers</span>
                    <h4 class="text-white fw-black mb-0"><?= $totalCustomers ?></h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="<?= base_url('admin/products.php') ?>" class="ns-dash-stat-link">
            <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 ns-dash-stat-card">
                <div class="rounded-circle bg-dark text-warning p-3 fs-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px; border: 1px solid rgba(255, 193, 7, 0.3);">
                    <i class="fas fa-cubes"></i>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-bold">Live Equipment</span>
                    <h4 class="text-white fw-black mb-0"><?= $totalProducts ?></h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="<?= base_url('admin/orders.php?status=pending') ?>" class="ns-dash-stat-link">
            <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 ns-dash-stat-card">
                <div class="rounded-circle bg-dark text-warning p-3 fs-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                    <i class="fas fa-hourglass-start"></i>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-bold">Pending Delivery</span>
                    <h4 class="text-white fw-black mb-0"><?= $pendingOrders ?></h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="<?= base_url('admin/orders.php?status=delivered') ?>" class="ns-dash-stat-link">
            <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 ns-dash-stat-card">
                <div class="rounded-circle bg-dark text-success p-3 fs-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                    <i class="fas fa-check-double"></i>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-bold">Delivered Orders</span>
                    <h4 class="text-white fw-black mb-0"><?= $deliveredOrders ?></h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="<?= base_url('admin/orders.php?status=cancelled') ?>" class="ns-dash-stat-link">
            <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 ns-dash-stat-card">
                <div class="rounded-circle bg-dark text-danger p-3 fs-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                    <i class="fas fa-ban"></i>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-bold">Cancelled Orders</span>
                    <h4 class="text-white fw-black mb-0"><?= $cancelledOrders ?></h4>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="<?= base_url('admin/coupons.php') ?>" class="ns-dash-stat-link">
            <div class="p-3 bg-ns-card border-ns-dark rounded-3 d-flex align-items-center gap-3 ns-dash-stat-card">
                <div class="rounded-circle bg-dark text-light p-3 fs-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                    <i class="fas fa-ticket text-ns-red"></i>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-bold">Coupons Redeemed</span>
                    <h4 class="text-white fw-black mb-0"><?= $totalCouponUsage ?></h4>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-4 mb-4">
    <!-- Monthly Revenue Chart -->
    <div class="col-lg-8">
        <div class="bg-ns-card border-ns-dark rounded-3 p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-white fw-bold mb-0"><i class="fas fa-chart-area text-ns-red me-2"></i> Monthly Revenue Trend</h5>
                <span class="small text-secondary"><?= e($curCodeDash) ?> (<?= e($curSymDash) ?>)</span>
            </div>
            <div style="height: 280px;">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Monthly Orders Count Chart -->
    <div class="col-lg-4">
        <div class="bg-ns-card border-ns-dark rounded-3 p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-white fw-bold mb-0"><i class="fas fa-chart-column text-ns-red me-2"></i> Monthly Orders</h5>
                <span class="small text-secondary">Volume</span>
            </div>
            <div style="height: 280px;">
                <canvas id="ordersChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Best Selling Products & Recent Orders Grid -->
<div class="row g-4 mb-4">
    <!-- Best Selling Horizontal Chart -->
    <div class="col-lg-5">
        <div class="bg-ns-card border-ns-dark rounded-3 p-4 h-100">
            <h5 class="text-white fw-bold mb-3"><i class="fas fa-trophy text-warning me-2"></i> Best Selling Equipment</h5>
            <?php if (!empty($topProducts)): ?>
                <div style="height: 260px;">
                    <canvas id="topProductsChart"></canvas>
                </div>
            <?php else: ?>
                <p class="text-secondary small">No product sales recorded yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Orders Table -->
    <div class="col-lg-7">
        <div class="bg-ns-card border-ns-dark rounded-3 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-white fw-bold mb-0"><i class="fas fa-clock-rotate-left text-ns-red me-2"></i> Recent Orders</h5>
                <a href="<?= base_url('admin/orders.php') ?>" class="small text-ns-red text-decoration-none fw-semibold">View All Orders</a>
            </div>

            <div class="table-responsive">
                <table class="table table-ns table-sm">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th class="text-end">Manage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $ro): ?>
                            <tr>
                                <td class="fw-bold text-white"><?= e($ro['order_number']) ?></td>
                                <td class="small text-secondary"><?= e($ro['customer_name']) ?></td>
                                <td class="fw-semibold text-white small"><?= formatPrice($ro['grand_total']) ?></td>
                                <td><?= orderStatusBadge($ro['order_status']) ?></td>
                                <td class="text-end">
                                    <a href="<?= base_url('admin/order-details.php?id=' . $ro['id']) ?>" class="btn btn-sm btn-outline-ns py-0 px-2" title="Manage">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Render Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const labels = <?= $chartLabels ?>;
    const revData = <?= $chartRevenue ?>;
    const ordData = <?= $chartOrders ?>;

    // 1. Revenue Chart
    const ctxRev = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctxRev, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Paid Revenue (<?= e($curSymDash) ?>)',
                data: revData,
                borderColor: '#E50914',
                backgroundColor: 'rgba(229, 9, 20, 0.15)',
                tension: 0.35,
                fill: true,
                pointBackgroundColor: '#E50914',
                pointRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { color: '#222' }, ticks: { color: '#888' } },
                y: { grid: { color: '#222' }, ticks: { color: '#888' } }
            }
        }
    });

    // 2. Orders Count Chart
    const ctxOrd = document.getElementById('ordersChart').getContext('2d');
    new Chart(ctxOrd, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Orders',
                data: ordData,
                backgroundColor: '#3f3f46',
                hoverBackgroundColor: '#E50914',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#888' } },
                y: { grid: { color: '#222' }, ticks: { color: '#888', precision: 0 } }
            }
        }
    });

    // 3. Top Products Chart
    const topCanvas = document.getElementById('topProductsChart');
    if (topCanvas) {
        const ctxTop = topCanvas.getContext('2d');
        new Chart(ctxTop, {
            type: 'bar',
            indexAxis: 'y',
            data: {
                labels: <?= $topProdNames ?>,
                datasets: [{
                    label: 'Units Sold',
                    data: <?= $topProdSales ?>,
                    backgroundColor: '#E50914',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: '#222' }, ticks: { color: '#888', precision: 0 } },
                    y: { grid: { display: false }, ticks: { color: '#ccc', font: { size: 11 } } }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
