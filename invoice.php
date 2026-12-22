<?php
/**
 * NS Prime Sports - Official Tax Invoice System
 * Matches user specification: GSTIN 09AIZPG1519P2ZF, CGST 6% + SGST 6%, Ghaziabad UP address
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/shipmarket.php';

$orderId = (int)($_GET['order_id'] ?? ($_GET['id'] ?? 0));
$providedAwb = trim($_GET['awb'] ?? '');
$providedOrderNum = trim($_GET['order_number'] ?? '');

$db = getDB();

if ($orderId > 0) {
    $stmt = $db->prepare("
        SELECT o.*, i.invoice_number, i.invoice_date, p.payment_mode, p.transaction_id
        FROM orders o
        LEFT JOIN invoices i ON o.id = i.order_id
        LEFT JOIN payments p ON o.id = p.order_id
        WHERE o.id = :id LIMIT 1
    ");
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch();
} elseif (!empty($providedOrderNum) || !empty($providedAwb)) {
    $stmt = $db->prepare("
        SELECT o.*, i.invoice_number, i.invoice_date, p.payment_mode, p.transaction_id
        FROM orders o
        LEFT JOIN invoices i ON o.id = i.order_id
        LEFT JOIN payments p ON o.id = p.order_id
        WHERE o.order_number = :on OR o.awb_code = :awb LIMIT 1
    ");
    $stmt->execute(['on' => $providedOrderNum, 'awb' => $providedAwb]);
    $order = $stmt->fetch();
    if ($order) {
        $orderId = (int)$order['id'];
    }
} else {
    die("Invalid Order ID or Tracking Reference.");
}

if (!$order) {
    die("Order not found.");
}

// Auto-assign AWB & ShipMarket synchronization if missing
if (empty($order['awb_code'])) {
    ShipMarketService::createShipment($order['id']);
    $stmt = $db->prepare("
        SELECT o.*, i.invoice_number, i.invoice_date, p.payment_mode, p.transaction_id
        FROM orders o
        LEFT JOIN invoices i ON o.id = i.order_id
        LEFT JOIN payments p ON o.id = p.order_id
        WHERE o.id = :id LIMIT 1
    ");
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch();
}
$awbCode = $order['awb_code'] ?: ('SMP-' . date('Ymd') . '-' . str_pad((string)$order['id'], 4, '0', STR_PAD_LEFT));
$courierName = $order['courier_name'] ?: 'ShipMarket Express';

// Security Check: Allow admin, order owner, guest session, or matching AWB/Order Number token
$isAdmin = isAdminLoggedIn();
$currentUserId = $_SESSION['user_id'] ?? null;
$isAwbMatch = (!empty($providedAwb) && strcasecmp(trim($order['awb_code']), $providedAwb) === 0);
$isOrderNumMatch = (!empty($providedOrderNum) && strcasecmp(trim($order['order_number']), $providedOrderNum) === 0);

if (!$isAdmin && !$isAwbMatch && !$isOrderNumMatch && (!$currentUserId || (int)$order['user_id'] !== (int)$currentUserId)) {
    if (empty($_SESSION['guest_order_id']) || (int)$_SESSION['guest_order_id'] !== $orderId) {
        die("Access Denied: You are not authorized to view this invoice. Please log in or track your consignment via Order Number / AWB.");
    }
}

// Ensure invoice record exists
$invoiceNumber = $order['invoice_number'];
$invoiceDate = $order['invoice_date'] ? date('d M Y', strtotime($order['invoice_date'])) : date('d M Y', strtotime($order['created_at']));

if (empty($invoiceNumber)) {
    $invoiceNumber = 'INV-' . date('Y') . '-' . str_pad((string)$order['id'], 5, '0', STR_PAD_LEFT);
    $stmtInv = $db->prepare("INSERT INTO invoices (order_id, invoice_number, invoice_date) VALUES (:oid, :inv, :idate) ON DUPLICATE KEY UPDATE invoice_number = :inv2");
    $stmtInv->execute([
        'oid'   => $order['id'],
        'inv'   => $invoiceNumber,
        'idate' => date('Y-m-d', strtotime($order['created_at'])),
        'inv2'  => $invoiceNumber
    ]);
}

// Fetch Order Items
$stmtItems = $db->prepare("SELECT * FROM order_items WHERE order_id = :oid ORDER BY id ASC");
$stmtItems->execute(['oid' => $orderId]);
$items = $stmtItems->fetchAll();

$shipping = json_decode($order['shipping_address'] ?? '{}', true) ?: [];

// Customer details
$custName = $shipping['full_name'] ?? $order['customer_name'];
$custEmail = $order['customer_email'];
$custMobile = $shipping['mobile'] ?? $order['customer_mobile'];

$addrParts = array_filter([
    $shipping['house_building'] ?? '',
    $shipping['street'] ?? '',
    $shipping['area'] ?? '',
    $shipping['landmark'] ?? '',
    $shipping['city'] ?? '',
    $shipping['state'] ?? '',
    $shipping['pincode'] ?? ''
]);
$fullAddress = !empty($addrParts) ? implode(', ', $addrParts) : 'Address on file';
$city = $shipping['city'] ?? 'N/A';
$state = $shipping['state'] ?? 'Uttar Pradesh';
$gstinCustomer = $shipping['gstin'] ?? 'URP (Unregistered Person)';

// Tax Calculations (CGST 6% + SGST 6% = 12% GST model)
$subtotal = (float)$order['subtotal'];
$discount = (float)$order['discount_amount'];
$referralDiscount = (float)($order['referral_discount_amount'] ?? 0);
$couponDiscount = max(0.0, $discount - $referralDiscount);
$taxable = max(0.0, $subtotal - $discount);

if ((float)$order['tax_amount'] > 0) {
    $totalTax = (float)$order['tax_amount'];
    $cgstAmount = round($totalTax / 2, 2);
    $sgstAmount = round($totalTax - $cgstAmount, 2);
} else {
    $cgstAmount = round($taxable * 0.06, 2);
    $sgstAmount = round($taxable * 0.06, 2);
    $totalTax = $cgstAmount + $sgstAmount;
}

$shippingCharge = (float)$order['shipping_charge'];
$grandTotal = (float)$order['grand_total'];

// If FPDF download explicitly requested via ?format=pdf
if (isset($_GET['format']) && $_GET['format'] === 'pdf') {
    require_once __DIR__ . '/includes/invoice_pdf.php';
    $pdfRes = generateOrderInvoicePdfData((int)$order['id']);
    if (!empty($pdfRes['success']) && !empty($pdfRes['content'])) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $pdfRes['filename'] . '"');
        header('Content-Length: ' . strlen($pdfRes['content']));
        echo $pdfRes['content'];
        exit;
    }
    die('Unable to generate PDF invoice.');
}

// Display HTML Web Tax Invoice Layout (Matching Image 2 and Image 3)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TAX INVOICE: <?= e($invoiceNumber) ?> - NS Prime Sports</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --ns-red: #E50914;
            --ns-dark: #090909;
            --ns-bg: #111111;
            --ns-card: #1E2023;
            --ns-border: #303236;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #1a1c20;
            color: #1e293b;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .invoice-screen-nav {
            background-color: #0b0c0e;
            border-bottom: 1px solid #272a30;
            padding: 12px 24px;
        }

        .invoice-paper {
            background: #ffffff;
            color: #111827;
            max-width: 860px;
            margin: 30px auto;
            padding: 45px 50px;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            font-size: 13px;
            line-height: 1.5;
        }

        .invoice-brand-title {
            font-family: 'Montserrat', sans-serif;
            font-weight: 800;
            font-size: 20px;
            color: #090909;
            margin-bottom: 4px;
            letter-spacing: -0.3px;
        }

        .invoice-logo-container {
            width: 82px;
            height: 82px;
            border-radius: 50%;
            background: #000000;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            border: 2px solid #222;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .invoice-logo-container img {
            width: 60px;
            height: 60px;
            object-fit: contain;
        }

        .invoice-meta-label {
            font-weight: 600;
            color: #4b5563;
        }

        .invoice-meta-val {
            font-weight: 600;
            color: #111827;
        }

        .invoice-bill-to {
            border-top: 1px solid #e5e7eb;
            border-bottom: 1px solid #e5e7eb;
            padding: 14px 0;
            margin: 20px 0 24px 0;
        }

        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }

        .invoice-table th {
            background-color: #f9fafb;
            color: #374151;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 10px 12px;
            border: 1px solid #e5e7eb;
        }

        .invoice-table td {
            padding: 10px 12px;
            border: 1px solid #e5e7eb;
            color: #1f2937;
        }

        .invoice-total-card {
            width: 280px;
            margin-left: auto;
        }

        .invoice-total-row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            color: #4b5563;
        }

        .invoice-grand-total {
            border-top: 2px solid #111827;
            padding-top: 8px;
            margin-top: 6px;
            font-size: 16px;
            font-weight: 800;
            color: #090909;
        }

        .signature-box {
            text-align: center;
            width: 180px;
            margin-left: auto;
            margin-top: 40px;
            border-top: 1px dashed #6b7280;
            padding-top: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #374151;
        }

        /* Printable Mode Styling */
        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .invoice-screen-nav, .no-print {
                display: none !important;
            }
            .invoice-paper {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 15mm 15mm !important;
                max-width: 100% !important;
                width: 100% !important;
            }
            @page {
                size: A4 portrait;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>

    <!-- Screen Navigation Bar (Hidden during Print) -->
    <header class="invoice-screen-nav no-print">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <a href="<?= base_url() ?>" class="d-flex align-items-center gap-2 text-decoration-none">
                    <img src="<?= e(getBrandLogoUrl()) ?>" alt="NS Prime Sports" style="height: 34px; max-width: 90px; object-fit: contain;">
                    <span class="text-white fw-black tracking-wide" style="font-family: 'Montserrat', sans-serif;">NS PRIME SPORTS</span>
                </a>
                <span class="badge bg-dark border border-secondary text-light px-2 py-1 ms-2">
                    TAX INVOICE: <?= e($invoiceNumber) ?>
                </span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" onclick="window.print()" class="btn btn-danger btn-sm px-3 fw-bold shadow-sm">
                    <i class="fas fa-print me-1"></i> Print Invoice
                </button>
                <a href="<?= base_url('invoice.php?order_id=' . $order['id'] . '&format=pdf') ?>" class="btn btn-outline-light btn-sm px-3">
                    <i class="fas fa-download me-1"></i> Download PDF
                </a>
                <?php if ($isAdmin): ?>
                    <a href="<?= base_url('admin/order-details.php?id=' . $order['id']) ?>" class="btn btn-secondary btn-sm px-3">
                        <i class="fas fa-arrow-left me-1"></i> Back to Admin
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('user/orders.php') ?>" class="btn btn-secondary btn-sm px-3">
                        <i class="fas fa-arrow-left me-1"></i> Back to Orders
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Tax Invoice Sheet (Matches Mockup Image 2 & Image 3) -->
    <div class="container py-4">
        <div class="invoice-paper">
            
            <!-- Top Header Grid: Company Info | Central Logo | Invoice Meta -->
            <div class="row align-items-center g-3 mb-3">
                <!-- Left: Company Address & GSTIN -->
                <div class="col-5">
                    <div class="invoice-brand-title">NS Prime Sports</div>
                    <div class="text-muted" style="font-size: 11.5px; line-height: 1.45;">
                        F9/2, EWS FLATS, MADHUBAN BAPUDHAM,<br>
                        GOVINDPURAM OPOSSITE, CUT,<br>
                        Matiyala, Ghaziabad, Uttar Pradesh 201002<br>
                        <strong>GSTIN:</strong> 09AIZPG1519P2ZF<br>
                        <strong>Phone:</strong> 8799793537 | 7678331905
                    </div>
                </div>

                <!-- Center: NS Prime Sports Official Emblem -->
                <div class="col-2 text-center">
                    <div class="invoice-logo-container">
                        <img src="<?= e(getBrandLogoUrl()) ?>" alt="NS Logo" style="max-height: 60px; max-width: 100%; object-fit: contain;">
                    </div>
                </div>

                <!-- Right: Tax Invoice Details -->
                <div class="col-5 text-end">
                    <div class="d-flex justify-content-end align-items-center gap-2 mb-2 no-print">
                        <button onclick="window.print()" class="btn btn-sm btn-outline-dark py-1 px-2" style="font-size: 11px;">
                            <i class="fas fa-print me-1"></i> Print Invoice
                        </button>
                        <a href="<?= base_url('invoice.php?order_id=' . $order['id'] . '&format=pdf') ?>" class="btn btn-sm btn-outline-dark py-1 px-2" style="font-size: 11px;">
                            <i class="fas fa-download me-1"></i> Download PDF
                        </a>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mb-1">
                        <span class="invoice-meta-label">Invoice No:</span>
                        <span class="invoice-meta-val"><?= e($invoiceNumber) ?></span>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mb-1">
                        <span class="invoice-meta-label">Date:</span>
                        <span class="invoice-meta-val"><?= e($invoiceDate) ?></span>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mb-1">
                        <span class="invoice-meta-label">Customer Order No:</span>
                        <span class="invoice-meta-val"><?= e($order['order_number']) ?></span>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mb-1">
                        <span class="invoice-meta-label">AWB / Tracking No:</span>
                        <span class="invoice-meta-val fw-bold text-danger"><i class="fas fa-barcode me-1"></i><?= e($awbCode) ?></span>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mb-1">
                        <span class="invoice-meta-label">Courier Partner:</span>
                        <span class="invoice-meta-val text-dark fw-bold"><?= e($courierName) ?></span>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <span class="invoice-meta-label">Terms:</span>
                        <span class="invoice-meta-val">Net 30</span>
                    </div>
                </div>
            </div>

            <!-- Customer Details: BILL TO -->
            <div class="invoice-bill-to">
                <div class="fw-bold mb-1" style="font-size: 13px; color: #111827; letter-spacing: 0.3px;">BILL TO:</div>
                <div class="row g-2">
                    <div class="col-md-7">
                        <div><strong>Name:</strong> <?= e($custName) ?></div>
                        <div><strong>Email:</strong> <?= e($custEmail) ?></div>
                        <div><strong>Address:</strong> <?= e($fullAddress) ?></div>
                    </div>
                    <div class="col-md-5 text-md-end">
                        <div><strong>City:</strong> <?= e($city) ?></div>
                        <div><strong>State:</strong> <?= e($state) ?></div>
                        <div><strong>GSTIN/UIN:</strong> <?= e($gstinCustomer) ?></div>
                    </div>
                </div>
            </div>

            <!-- Products Table with HSN / SAC -->
            <div class="table-responsive">
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 55px;">Sr No.</th>
                            <th>Item Description</th>
                            <th class="text-center" style="width: 100px;">HSN/SAC</th>
                            <th class="text-center" style="width: 80px;">Quantity</th>
                            <th class="text-end" style="width: 115px;">Unit Price</th>
                            <th class="text-end" style="width: 115px;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $itemIndex = 1; ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td class="text-center"><?= $itemIndex++ ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($item['product_name']) ?></div>
                                    <div class="small text-muted" style="font-size: 11px;">SKU: <?= e($item['product_sku']) ?></div>
                                </td>
                                <td class="text-center font-monospace">950699</td>
                                <td class="text-center fw-bold"><?= (int)$item['quantity'] ?></td>
                                <td class="text-end"><?= formatPrice($item['price']) ?></td>
                                <td class="text-end fw-semibold"><?= formatPrice($item['total_price']) ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if ($shippingCharge > 0): ?>
                            <tr>
                                <td class="text-center"><?= $itemIndex++ ?></td>
                                <td>
                                    <div class="fw-semibold text-dark">Shipping & Freight (Express Pan-India Delivery)</div>
                                </td>
                                <td class="text-center font-monospace">996511</td>
                                <td class="text-center fw-bold">1</td>
                                <td class="text-end"><?= formatPrice($shippingCharge) ?></td>
                                <td class="text-end fw-semibold"><?= formatPrice($shippingCharge) ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Calculation Summary & GST Breakdown -->
            <div class="row mt-2">
                <div class="col-6">
                    <div class="mb-3">
                        <span class="fw-bold me-2">Payment Status:</span>
                        <?php if ($order['payment_status'] === 'paid'): ?>
                            <span class="badge bg-success px-2 py-1"><i class="fas fa-check-circle me-1"></i> Paid</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark px-2 py-1"><i class="fas fa-hourglass-half me-1"></i> <?= ucfirst($order['payment_status']) ?></span>
                        <?php endif; ?>
                        <span class="small text-muted ms-2">(<?= ucfirst(str_replace('_', ' ', $order['payment_method'])) ?>)</span>
                    </div>

                    <div class="mb-2">
                        <div class="fw-bold" style="font-size: 12.5px;">Notes</div>
                        <div class="text-muted" style="font-size: 11.5px;">Thank you for your purchase!</div>
                    </div>

                    <div>
                        <div class="fw-bold" style="font-size: 12.5px;">Terms & Conditions</div>
                        <div class="text-muted" style="font-size: 11.5px; line-height: 1.45;">
                            No return or refund policy. Replacement only within 10 days in original unused packaging.<br>
                            For cricket bats, only bat handle repair / replacement is applicable.
                        </div>
                    </div>
                </div>

                <div class="col-6">
                    <div class="invoice-total-card">
                        <div class="invoice-total-row">
                            <span>Subtotal:</span>
                            <span class="fw-semibold text-dark"><?= formatPrice($subtotal) ?></span>
                        </div>

                        <?php if ($couponDiscount > 0): ?>
                            <div class="invoice-total-row text-success">
                                <span>Coupon Discount:</span>
                                <span class="fw-semibold">- <?= formatPrice($couponDiscount) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($referralDiscount > 0): ?>
                            <div class="invoice-total-row text-primary">
                                <span>Referral Discount (<?= e($order['referral_code'] ?: 'REF') ?>):</span>
                                <span class="fw-semibold">- <?= formatPrice($referralDiscount) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="invoice-total-row">
                            <span>CGST (6%):</span>
                            <span class="fw-semibold text-dark"><?= formatPrice($cgstAmount) ?></span>
                        </div>

                        <div class="invoice-total-row">
                            <span>SGST (6%):</span>
                            <span class="fw-semibold text-dark"><?= formatPrice($sgstAmount) ?></span>
                        </div>

                        <div class="invoice-total-row invoice-grand-total">
                            <span>TOTAL AMOUNT:</span>
                            <span class="text-dark"><?= formatPrice($grandTotal) ?></span>
                        </div>
                    </div>

                    <!-- Authorized Signature -->
                    <div class="signature-box">
                        <div>Authorized Signature</div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</body>
</html>
