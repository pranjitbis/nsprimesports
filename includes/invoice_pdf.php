<?php
/**
 * NS Prime Sports - Official GST Tax Invoice PDF Generator (FPDF)
 * Generates raw PDF binary bytes for browser download and SMTP email attachments.
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/fpdf/fpdf.php';

if (!function_exists('nsPdfSafeText')) {
    function nsPdfSafeText(?string $text): string {
        $str = trim((string)($text ?? ''));
        if ($str === '') {
            return '';
        }
        $str = str_replace('₹', 'INR ', $str);
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $str);
            if ($converted !== false) {
                return $converted;
            }
        }
        return preg_replace('/[^\x20-\x7E]/', '', $str) ?? $str;
    }
}

if (!class_exists('NS_PDF_Tax_Invoice')) {
    class NS_PDF_Tax_Invoice extends FPDF {
        function Header() {
            $logo = getBrandLogoPath(true);
            if (file_exists($logo)) {
                $this->Image($logo, 92, 10, 26);
            }
        }

        function Footer() {
            $this->SetY(-18);
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(120, 120, 120);
            $this->Cell(0, 4, 'This is an authentic computer-generated GST tax invoice from NS Prime Sports.', 0, 1, 'C');
            $this->Cell(0, 4, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'C');
        }
    }
}

/**
 * Generate full GST Tax Invoice PDF bytes for an existing order ID.
 */
function generateOrderInvoicePdfData(int $orderId): array {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT o.*, i.invoice_number, i.invoice_date, p.payment_mode, p.transaction_id
        FROM orders o
        LEFT JOIN invoices i ON o.id = i.order_id
        LEFT JOIN payments p ON o.id = p.order_id
        WHERE o.id = :id
        LIMIT 1
    ");
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        return ['success' => false, 'error' => 'Order not found.'];
    }

    $awbCode = $order['awb_code'] ?: ('SMP-' . date('Ymd') . '-' . str_pad((string)$order['id'], 4, '0', STR_PAD_LEFT));
    $courierName = $order['courier_name'] ?: 'ShipMarket Express';

    $invoiceNumber = $order['invoice_number'];
    $invoiceDate = $order['invoice_date']
        ? date('d M Y', strtotime($order['invoice_date']))
        : date('d M Y', strtotime($order['created_at']));

    if (empty($invoiceNumber)) {
        $invoiceNumber = 'INV-' . date('Ym') . '-' . str_pad((string)$order['id'], 5, '0', STR_PAD_LEFT);
        $db->prepare("
            INSERT INTO invoices (order_id, invoice_number, invoice_date)
            VALUES (:oid, :inv, :idate)
            ON DUPLICATE KEY UPDATE invoice_number = :inv2
        ")->execute([
            'oid'   => $order['id'],
            'inv'   => $invoiceNumber,
            'idate' => date('Y-m-d', strtotime($order['created_at'])),
            'inv2'  => $invoiceNumber,
        ]);
    }

    $stmtItems = $db->prepare("SELECT * FROM order_items WHERE order_id = :oid ORDER BY id ASC");
    $stmtItems->execute(['oid' => $orderId]);
    $items = $stmtItems->fetchAll();

    $shipping = json_decode($order['shipping_address'] ?? '{}', true) ?: [];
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
    $state = $shipping['state'] ?? 'Uttar Pradesh';
    $gstinCustomer = $shipping['gstin'] ?? 'URP (Unregistered Person)';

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
    }

    $shippingCharge = (float)$order['shipping_charge'];
    $grandTotal = (float)$order['grand_total'];

    $pdf = new NS_PDF_Tax_Invoice('P', 'mm', 'A4');
    $pdf->AliasNbPages();
    $pdf->AddPage();
    $pdf->SetMargins(12, 12, 12);

    // Company Info (Left)
    $pdf->SetXY(12, 12);
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetTextColor(8, 8, 8);
    $pdf->Cell(80, 6, 'NS Prime Sports', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 7.5);
    $pdf->SetTextColor(70, 70, 70);
    $pdf->MultiCell(75, 3.8, "F9/2, EWS FLATS, MADHUBAN BAPUDHAM,\nGOVINDPURAM OPOSSITE, CUT,\nMatiyala, Ghaziabad, Uttar Pradesh 201002\nGSTIN: 09AIZPG1519P2ZF\nPhone: 9899872515 | 7678331905", 0, 'L');

    // Invoice Meta (Right)
    $pdf->SetXY(125, 12);
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetTextColor(229, 9, 20);
    $pdf->Cell(73, 6, 'TAX INVOICE', 0, 1, 'R');
    $pdf->SetFont('Arial', '', 8.5);
    $pdf->SetTextColor(50, 50, 50);
    $pdf->SetX(125); $pdf->Cell(38, 4.5, 'Invoice No:', 0, 0, 'R'); $pdf->SetFont('Arial', 'B', 8.5); $pdf->Cell(35, 4.5, nsPdfSafeText($invoiceNumber), 0, 1, 'R');
    $pdf->SetFont('Arial', '', 8.5); $pdf->SetX(125); $pdf->Cell(38, 4.5, 'Date:', 0, 0, 'R'); $pdf->Cell(35, 4.5, nsPdfSafeText($invoiceDate), 0, 1, 'R');
    $pdf->SetX(125); $pdf->Cell(38, 4.5, 'Customer Order No:', 0, 0, 'R'); $pdf->SetFont('Arial', 'B', 8.5); $pdf->Cell(35, 4.5, nsPdfSafeText($order['order_number']), 0, 1, 'R');
    $pdf->SetFont('Arial', '', 8.5); $pdf->SetX(125); $pdf->Cell(38, 4.5, 'AWB / Tracking No:', 0, 0, 'R'); $pdf->SetFont('Arial', 'B', 8.5); $pdf->Cell(35, 4.5, nsPdfSafeText($awbCode), 0, 1, 'R');
    $pdf->SetFont('Arial', '', 8.5); $pdf->SetX(125); $pdf->Cell(38, 4.5, 'Courier Partner:', 0, 0, 'R'); $pdf->SetFont('Arial', 'B', 8.5); $pdf->Cell(35, 4.5, nsPdfSafeText($courierName), 0, 1, 'R');
    $pdf->SetFont('Arial', '', 8.5); $pdf->SetX(125); $pdf->Cell(38, 4.5, 'Terms:', 0, 0, 'R'); $pdf->Cell(35, 4.5, 'Net 30', 0, 1, 'R');

    // Bill To
    $pdf->SetY(44);
    $pdf->SetFont('Arial', 'B', 9.5);
    $pdf->SetTextColor(8, 8, 8);
    $pdf->Cell(0, 5, 'BILL TO:', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 8.5);
    $pdf->SetTextColor(60, 60, 60);
    $pdf->Cell(18, 4.5, 'Name:', 0, 0, 'L'); $pdf->SetFont('Arial', 'B', 8.5); $pdf->Cell(90, 4.5, nsPdfSafeText($custName), 0, 0, 'L');
    $pdf->SetFont('Arial', '', 8.5); $pdf->Cell(0, 4.5, 'Mobile: ' . nsPdfSafeText($custMobile), 0, 1, 'R');
    $pdf->Cell(18, 4.5, 'Email:', 0, 0, 'L'); $pdf->Cell(0, 4.5, nsPdfSafeText($custEmail), 0, 1, 'L');
    $pdf->Cell(18, 4.5, 'Address:', 0, 0, 'L'); $pdf->MultiCell(0, 4.5, nsPdfSafeText($fullAddress), 0, 'L');
    $pdf->Cell(18, 4.5, 'State:', 0, 0, 'L'); $pdf->Cell(0, 4.5, nsPdfSafeText($state . ' | GSTIN/UIN: ' . $gstinCustomer), 0, 1, 'L');

    // Items Table
    $tableStartY = max(72, $pdf->GetY() + 4);
    $pdf->SetY($tableStartY);
    $pdf->SetFillColor(245, 245, 245);
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->SetTextColor(20, 20, 20);
    $pdf->Cell(12, 7, 'Sr No.', 1, 0, 'C', true);
    $pdf->Cell(94, 7, 'Item Description', 1, 0, 'L', true);
    $pdf->Cell(20, 7, 'HSN/SAC', 1, 0, 'C', true);
    $pdf->Cell(16, 7, 'Quantity', 1, 0, 'C', true);
    $pdf->Cell(22, 7, 'Unit Price', 1, 0, 'R', true);
    $pdf->Cell(22, 7, 'Total', 1, 1, 'R', true);

    $pdf->SetFont('Arial', '', 8);
    $idx = 1;
    foreach ($items as $item) {
        $descLabel = $item['product_name'] . (!empty($item['product_sku']) ? ' (' . $item['product_sku'] . ')' : '');
        $pdf->Cell(12, 6.5, (string)$idx++, 1, 0, 'C');
        $pdf->Cell(94, 6.5, nsPdfSafeText(substr($descLabel, 0, 54)), 1, 0, 'L');
        $pdf->Cell(20, 6.5, '950699', 1, 0, 'C');
        $pdf->Cell(16, 6.5, (string)$item['quantity'], 1, 0, 'C');
        $pdf->Cell(22, 6.5, number_format((float)$item['price'], 2), 1, 0, 'R');
        $pdf->Cell(22, 6.5, number_format((float)$item['total_price'], 2), 1, 1, 'R');
    }

    if ($shippingCharge > 0) {
        $pdf->Cell(12, 6.5, (string)$idx++, 1, 0, 'C');
        $pdf->Cell(94, 6.5, 'Shipping (Express Pan-India Delivery)', 1, 0, 'L');
        $pdf->Cell(20, 6.5, '996511', 1, 0, 'C');
        $pdf->Cell(16, 6.5, '1', 1, 0, 'C');
        $pdf->Cell(22, 6.5, number_format($shippingCharge, 2), 1, 0, 'R');
        $pdf->Cell(22, 6.5, number_format($shippingCharge, 2), 1, 1, 'R');
    }

    // Totals Breakdown
    $pdf->Ln(3);
    $pdf->SetFont('Arial', '', 8.5);
    $pdf->Cell(142, 5.5, 'Subtotal:', 0, 0, 'R');
    $pdf->Cell(44, 5.5, 'INR ' . number_format($subtotal, 2), 0, 1, 'R');

    if ($couponDiscount > 0) {
        $pdf->Cell(142, 5.5, nsPdfSafeText('Coupon Discount (' . ($order['coupon_code'] ?: 'COUPON') . '):'), 0, 0, 'R');
        $pdf->Cell(44, 5.5, '- INR ' . number_format($couponDiscount, 2), 0, 1, 'R');
    }

    if ($referralDiscount > 0) {
        $pdf->Cell(142, 5.5, nsPdfSafeText('Referral Discount (' . ($order['referral_code'] ?: 'REF') . '):'), 0, 0, 'R');
        $pdf->Cell(44, 5.5, '- INR ' . number_format($referralDiscount, 2), 0, 1, 'R');
    }

    $pdf->Cell(142, 5.5, 'CGST (6%):', 0, 0, 'R');
    $pdf->Cell(44, 5.5, 'INR ' . number_format($cgstAmount, 2), 0, 1, 'R');

    $pdf->Cell(142, 5.5, 'SGST (6%):', 0, 0, 'R');
    $pdf->Cell(44, 5.5, 'INR ' . number_format($sgstAmount, 2), 0, 1, 'R');

    $pdf->Cell(142, 5.5, 'Shipping:', 0, 0, 'R');
    $pdf->Cell(44, 5.5, $shippingCharge > 0 ? ('INR ' . number_format($shippingCharge, 2)) : 'FREE', 0, 1, 'R');

    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(8, 8, 8);
    $pdf->Cell(142, 7, 'TOTAL AMOUNT:', 0, 0, 'R');
    $pdf->Cell(44, 7, 'INR ' . number_format($grandTotal, 2), 0, 1, 'R');

    // Bottom Notes
    $notesY = max(215, $pdf->GetY() + 10);
    if ($notesY > 255) {
        $pdf->AddPage();
        $notesY = 30;
    }
    $pdf->SetY($notesY);
    $pdf->SetFont('Arial', 'B', 8.5);
    $payLabel = strtoupper(str_replace('_', ' ', (string)$order['payment_method'])) . ' - ' . strtoupper((string)$order['payment_status']);
    if (!empty($order['transaction_id'])) {
        $payLabel .= ' (' . $order['transaction_id'] . ')';
    }
    $pdf->Cell(0, 4.5, 'Payment: ' . nsPdfSafeText($payLabel), 0, 1, 'L');
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->Cell(0, 4.5, 'Notes', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(80, 80, 80);
    $pdf->Cell(0, 4, 'Thank you for your purchase!', 0, 1, 'L');
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->SetTextColor(8, 8, 8);
    $pdf->Cell(0, 4.5, 'Terms & Conditions', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 7.8);
    $pdf->SetTextColor(80, 80, 80);
    $pdf->MultiCell(115, 3.8, "No returns or refunds. Replacement only within 10 days in original unused packaging.\nFor cricket bats, only bat handle repair/replacement applies.", 0, 'L');

    $pdf->SetXY(135, $notesY + 15);
    $pdf->SetFont('Arial', '', 8.5);
    $pdf->SetTextColor(8, 8, 8);
    $pdf->Cell(50, 4, 'Authorized Signature', 'T', 1, 'C');

    $pdfBinary = $pdf->Output('S');
    $safeInvFile = preg_replace('/[^A-Za-z0-9_-]/', '_', $invoiceNumber);

    return [
        'success'        => true,
        'filename'       => 'Tax_Invoice_' . $safeInvFile . '.pdf',
        'content'        => $pdfBinary,
        'invoice_number' => $invoiceNumber,
        'awb_code'       => $awbCode,
        'courier_name'   => $courierName,
    ];
}
