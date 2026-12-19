<?php
/**
 * NS Prime Sports - Super Admin Reports & CSV Export
 */
$pageTitle = "Reports & Analytics";
require_once __DIR__ . '/includes/header.php';

$db = getDB();

$startDate = $_GET['start_date'] ?? date('Y-m-01', strtotime('-5 months'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Handle CSV Export
if (isset($_GET['export_csv']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $stmtExp = $db->prepare("
        SELECT o.order_number, o.created_at, o.customer_name, o.customer_email, o.customer_mobile,
               o.subtotal, o.discount_amount, o.coupon_code, o.shipping_charge, o.grand_total,
               o.payment_method, o.payment_status, o.order_status, o.referral_code
        FROM orders o
        WHERE DATE(o.created_at) BETWEEN :sd AND :ed
        ORDER BY o.id DESC
    ");
    $stmtExp->execute(['sd' => $startDate, 'ed' => $endDate]);
    $exportRows = $stmtExp->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=NS_Prime_Sports_Report_' . date('Ymd_His') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, [
        'Order Number', 'Date', 'Customer Name', 'Email', 'Mobile', 
        'Subtotal (INR)', 'Discount (INR)', 'Coupon Code', 'Shipping (INR)', 
        'Grand Total (INR)', 'Payment Method', 'Payment Status', 'Delivery Status', 'Referral Code'
    ]);

    foreach ($exportRows as $row) {
        fputcsv($output, [
            $row['order_number'], $row['created_at'], $row['customer_name'], $row['customer_email'],
            $row['customer_mobile'], $row['subtotal'], $row['discount_amount'], $row['coupon_code'],
            $row['shipping_charge'], $row['grand_total'], $row['payment_method'],
            $row['payment_status'], $row['order_status'], $row['referral_code']
        ]);
    }
    fclose($output);
    exit;
}

// 1. Period Performance Metrics
$stmtPeriod = $db->prepare("
    SELECT 
        COUNT(*) as period_orders,
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN grand_total ELSE 0 END), 0) as period_revenue,
        COALESCE(SUM(discount_amount), 0) as period_discount
    FROM orders 
    WHERE DATE(created_at) BETWEEN :sd AND :ed
");
$stmtPeriod->execute(['sd' => $startDate, 'ed' => $endDate]);
$periodData = $stmtPeriod->fetch();

// 2. Best Selling Products in Range
$stmtTopProd = $db->prepare("
    SELECT p.name, p.sku, COALESCE(SUM(oi.quantity), 0) as units_sold, COALESCE(SUM(oi.total_price), 0) as revenue
    FROM products p
    JOIN order_items oi ON p.id = oi.product_id
    JOIN orders o ON oi.order_id = o.id
    WHERE DATE(o.created_at) BETWEEN :sd AND :ed AND o.payment_status = 'paid'
    GROUP BY p.id
    ORDER BY units_sold DESC
    LIMIT 6
");
$stmtTopProd->execute(['sd' => $startDate, 'ed' => $endDate]);
$topEquipment = $stmtTopProd->fetchAll();

// 3. Customer Growth in Range
$stmtCustGrowth = $db->prepare("
    SELECT COUNT(*) as new_players
    FROM users
    WHERE DATE(created_at) BETWEEN :sd AND :ed
");
$stmtCustGrowth->execute(['sd' => $startDate, 'ed' => $endDate]);
$newCustomersCount = (int)$stmtCustGrowth->fetch()['new_players'];

// 4. Monthly Trend for period
$stmtMonthly = $db->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%b %Y') as month_label,
        COUNT(*) as orders_count,
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN grand_total ELSE 0 END), 0) as revenue
    FROM orders
    WHERE DATE(created_at) BETWEEN :sd AND :ed
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY MIN(created_at) ASC
");
$stmtMonthly->execute(['sd' => $startDate, 'ed' => $endDate]);
$monthlyTrend = $stmtMonthly->fetchAll();
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="text-white fw-bold mb-1"><i class="fas fa-chart-line text-ns-red me-2"></i> Reports & Commercial Analytics</h4>
            <span class="text-secondary small">Comprehensive sales, gear volumes, customer growth, and CSV export</span>
        </div>
        <a href="<?= base_url('admin/reports.php?export_csv=1&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate) . '&csrf_token=' . csrf_token()) ?>" class="btn btn-success">
            <i class="fas fa-file-csv me-1"></i> Export Report to CSV
        </a>
    </div>

    <!-- Date Range Filter -->
    <div class="p-3 bg-dark border border-ns-dark rounded-3 mb-4">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">From Date</label>
                <input type="date" name="start_date" class="form-control form-control-ns" value="<?= e($startDate) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">To Date</label>
                <input type="date" name="end_date" class="form-control form-control-ns" value="<?= e($endDate) ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-ns-red w-100">
                    <i class="fas fa-filter me-1"></i> Apply Date Filter
                </button>
            </div>
        </form>
    </div>

    <!-- 4 Period Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 text-center">
                <span class="text-secondary small text-uppercase fw-bold">Period Paid Revenue</span>
                <h3 class="text-white fw-black mb-0 mt-1" style="font-size: 20px;"><?= formatPrice($periodData['period_revenue']) ?></h3>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 text-center">
                <span class="text-secondary small text-uppercase fw-bold">Orders Volume</span>
                <h3 class="text-white fw-black mb-0 mt-1"><?= (int)$periodData['period_orders'] ?></h3>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 text-center">
                <span class="text-secondary small text-uppercase fw-bold">Discounts Granted</span>
                <h3 class="text-warning fw-black mb-0 mt-1"><?= formatPrice($periodData['period_discount']) ?></h3>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 text-center">
                <span class="text-secondary small text-uppercase fw-bold">New Players Joined</span>
                <h3 class="text-info fw-black mb-0 mt-1"><?= $newCustomersCount ?></h3>
            </div>
        </div>
    </div>

    <!-- Best Selling Table & Monthly Breakdown -->
    <div class="row g-4">
        <!-- Best Sellers -->
        <div class="col-lg-7">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100">
                <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2 mb-3">
                    <i class="fas fa-trophy text-warning me-2"></i> Top Performing Equipment (By Quantity Sold)
                </h6>
                <div class="table-responsive">
                    <table class="table table-ns table-sm">
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th>SKU</th>
                                <th class="text-center">Units Sold</th>
                                <th class="text-end">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($topEquipment)): ?>
                                <?php foreach ($topEquipment as $te): ?>
                                    <tr>
                                        <td class="text-white fw-semibold small"><?= e($te['name']) ?></td>
                                        <td class="small text-secondary"><?= e($te['sku']) ?></td>
                                        <td class="text-center fw-bold text-white small"><?= $te['units_sold'] ?></td>
                                        <td class="text-end fw-bold text-white small"><?= formatPrice($te['revenue']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-3 text-secondary">No equipment sales in this date range.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Monthly Breakdown -->
        <div class="col-lg-5">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100">
                <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2 mb-3">
                    <i class="fas fa-calendar-days text-ns-red me-2"></i> Monthly Sales Breakdown
                </h6>
                <div class="table-responsive">
                    <table class="table table-ns table-sm">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th class="text-center">Orders</th>
                                <th class="text-end">Paid Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($monthlyTrend)): ?>
                                <?php foreach ($monthlyTrend as $mt): ?>
                                    <tr>
                                        <td class="text-white small fw-bold"><?= e($mt['month_label']) ?></td>
                                        <td class="text-center text-white small"><?= $mt['orders_count'] ?></td>
                                        <td class="text-end fw-bold text-white small"><?= formatPrice($mt['revenue']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="text-center py-3 text-secondary">No monthly data in range.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
