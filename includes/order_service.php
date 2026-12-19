<?php
/**
 * NS Prime Sports - Transactional Order Placement Service
 * Shared across Razorpay, COD, and Demo Online Checkout flows.
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/email.php';
require_once __DIR__ . '/shipmarket.php';
require_once __DIR__ . '/invoice_pdf.php';

/**
 * Create a complete order from the active shopping cart + session delivery address.
 *
 * @param array $paymentMeta Expected keys:
 *   - payment_method (string): 'razorpay' | 'cod' | 'demo_online'
 *   - payment_gateway (string)
 *   - payment_mode (string): 'upi' | 'card' | 'netbanking' | 'wallet' | 'cod'
 *   - transaction_id (string)
 *   - payment_status (string): 'paid' | 'pending'
 *   - order_status (string): 'confirmed' | 'placed'
 *   - customer_email (string)
 *   - notes (string)
 *   - raw_response (array|string)
 */
function createNsOrderFromCart(array $paymentMeta): array {
    $summary = getCartSummary();
    if (empty($summary['items'])) {
        return ['success' => false, 'error' => 'Your cart is empty.'];
    }

    $addr = $_SESSION['checkout_address'] ?? [];
    if (empty($addr) || empty($addr['full_name']) || empty($addr['mobile'])) {
        return ['success' => false, 'error' => 'Delivery address session expired. Please re-enter address.'];
    }

    $db = getDB();
    $user = getLoggedInUser();
    $userId = $user ? (int)$user['id'] : null;

    $paymentMethod  = trim((string)($paymentMeta['payment_method'] ?? 'razorpay'));
    $gatewayName    = trim((string)($paymentMeta['payment_gateway'] ?? $paymentMethod));
    $modeName       = trim((string)($paymentMeta['payment_mode'] ?? $paymentMethod));
    $paymentStatus  = ($paymentMeta['payment_status'] ?? 'pending') === 'paid' ? 'paid' : 'pending';
    $orderStatus    = trim((string)($paymentMeta['order_status'] ?? ($paymentStatus === 'paid' ? 'confirmed' : 'placed')));

    $txnId = trim((string)($paymentMeta['transaction_id'] ?? ''));
    if ($txnId === '') {
        $txnId = 'TXN-' . strtoupper($gatewayName) . '-' . date('YmdHis') . '-' . random_int(1000, 9999);
    }

    // Prevent duplicate order creation if the same verified transaction_id arrives twice
    $dupStmt = $db->prepare("SELECT order_id FROM payments WHERE transaction_id = :tx LIMIT 1");
    $dupStmt->execute(['tx' => $txnId]);
    $existingPay = $dupStmt->fetch();
    if ($existingPay && !empty($existingPay['order_id'])) {
        $ordRow = $db->prepare("SELECT id, order_number FROM orders WHERE id = :id LIMIT 1");
        $ordRow->execute(['id' => (int)$existingPay['order_id']]);
        $existingOrder = $ordRow->fetch();
        if ($existingOrder) {
            return [
                'success'      => true,
                'order_id'     => (int)$existingOrder['id'],
                'order_number' => $existingOrder['order_number'],
                'duplicate'    => true,
            ];
        }
    }

    $custEmail = trim((string)($paymentMeta['customer_email'] ?? ''));
    if (!filter_var($custEmail, FILTER_VALIDATE_EMAIL)) {
        $custEmail = ($user && filter_var($user['email'] ?? '', FILTER_VALIDATE_EMAIL))
            ? $user['email']
            : 'guest@nsprimesports.com';
    }

    $custName   = $addr['full_name'];
    $custMobile = $addr['mobile'];
    $addressJson = json_encode($addr, JSON_UNESCAPED_UNICODE);

    $referralCode        = $summary['referral_code'] ?? ($_SESSION['active_referral_code'] ?? null);
    $referralDiscountAmt = (float)($summary['referral_discount'] ?? 0);

    try {
        $db->beginTransaction();

        $orderNumber = 'NS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $stmtOrder = $db->prepare("
            INSERT INTO orders (
                order_number, user_id, customer_name, customer_email, customer_mobile,
                shipping_address, subtotal, discount_amount, referral_discount_amount, coupon_code,
                shipping_charge, tax_amount, grand_total, payment_method,
                payment_status, order_status, referral_code, notes
            ) VALUES (
                :onum, :uid, :cname, :cemail, :cmob,
                :addr, :sub, :disc, :rdisc, :coupon,
                :ship, :tax, :gt, :pmeth,
                :pstat, :ostat, :ref, :notes
            )
        ");
        $stmtOrder->execute([
            'onum'   => $orderNumber,
            'uid'    => $userId,
            'cname'  => $custName,
            'cemail' => $custEmail,
            'cmob'   => $custMobile,
            'addr'   => $addressJson,
            'sub'    => $summary['subtotal'],
            'disc'   => $summary['discount'],
            'rdisc'  => $referralDiscountAmt,
            'coupon' => $summary['coupon_code'],
            'ship'   => $summary['shipping'],
            'tax'    => $summary['tax_amount'],
            'gt'     => $summary['grand_total'],
            'pmeth'  => $paymentMethod,
            'pstat'  => $paymentStatus,
            'ostat'  => $orderStatus,
            'ref'    => $referralCode,
            'notes'  => trim((string)($paymentMeta['notes'] ?? ('Order placed via ' . strtoupper($gatewayName))))
        ]);
        $orderId = (int)$db->lastInsertId();

        $stmtItem = $db->prepare("
            INSERT INTO order_items (order_id, product_id, product_name, product_sku, price, quantity, total_price, product_image)
            VALUES (:oid, :pid, :pname, :sku, :price, :qty, :tot, :img)
        ");
        $stmtStock = $db->prepare("UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - :qty) WHERE id = :pid");

        foreach ($summary['items'] as $item) {
            $lineTot = (float)$item['sale_price'] * (int)$item['quantity'];
            $stmtItem->execute([
                'oid'   => $orderId,
                'pid'   => $item['product_id'],
                'pname' => $item['name'],
                'sku'   => $item['sku'],
                'price' => $item['sale_price'],
                'qty'   => $item['quantity'],
                'tot'   => $lineTot,
                'img'   => $item['primary_image']
            ]);
            $stmtStock->execute(['qty' => $item['quantity'], 'pid' => $item['product_id']]);
        }

        $rawPayload = $paymentMeta['raw_response'] ?? [
            'gateway'      => $gatewayName,
            'mode'         => $modeName,
            'status'       => $paymentStatus,
            'order_number' => $orderNumber,
            'timestamp'    => date('c'),
        ];
        $rawJson = is_string($rawPayload) ? $rawPayload : json_encode($rawPayload, JSON_UNESCAPED_UNICODE);

        $stmtPay = $db->prepare("
            INSERT INTO payments (order_id, transaction_id, payment_gateway, payment_mode, amount, currency, payment_status, raw_response)
            VALUES (:oid, :tx, :gw, :mode, :amt, :cur, :stat, :raw)
        ");
        $stmtPay->execute([
            'oid'  => $orderId,
            'tx'   => $txnId,
            'gw'   => $gatewayName,
            'mode' => $modeName,
            'amt'  => $summary['grand_total'],
            'cur'  => strtoupper(trim(getSetting('currency_code', 'INR'))) ?: 'INR',
            'stat' => $paymentStatus === 'paid' ? 'success' : 'pending',
            'raw'  => $rawJson,
        ]);

        $invoiceNumber = 'INV-' . date('Ym') . '-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT);
        $db->prepare("INSERT INTO invoices (invoice_number, order_id, invoice_date) VALUES (:inm, :oid, CURDATE())")
           ->execute(['inm' => $invoiceNumber, 'oid' => $orderId]);

        if (!empty($summary['coupon']) && $summary['discount'] > 0) {
            $couponId = (int)$summary['coupon']['id'];
            $db->prepare("INSERT INTO coupon_usage (coupon_id, order_id, user_id, discount_amount) VALUES (:cid, :oid, :uid, :disc)")
               ->execute(['cid' => $couponId, 'oid' => $orderId, 'uid' => $userId, 'disc' => $summary['discount']]);
            $db->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = :cid")->execute(['cid' => $couponId]);
        }

        if (!empty($referralCode) && !empty($_SESSION['active_referrer_id'])) {
            $referrerId = (int)$_SESSION['active_referrer_id'];
            if (!$userId || $userId !== $referrerId) {
                $db->prepare("
                    INSERT INTO referral_conversions (referral_code, referrer_user_id, referred_user_id, order_id, conversion_type, order_amount)
                    VALUES (:code, :refid, :uid, :oid, 'order', :amt)
                ")->execute([
                    'code'  => $referralCode,
                    'refid' => $referrerId,
                    'uid'   => $userId ?: $referrerId,
                    'oid'   => $orderId,
                    'amt'   => $summary['grand_total']
                ]);
            }
        }

        $db->commit();

        // Clear cart & checkout session after DB commit
        $cartId = getCartId();
        $db->prepare("DELETE FROM cart_items WHERE cart_id = :cid")->execute(['cid' => $cartId]);
        $db->prepare("UPDATE carts SET coupon_code = NULL WHERE id = :cid")->execute(['cid' => $cartId]);
        unset($_SESSION['checkout_address'], $_SESSION['razorpay_pending']);

        // Optional ShipMarket Auto-AWB generation
        $awbCode = '';
        $courierName = getSetting('shipping_default_courier', 'ShipMarket Express');
        if (getSetting('shipping_auto_awb', '1') === '1' && getSetting('shipping_api_enabled', '1') === '1') {
            try {
                $shipRes = ShipMarketService::createShipment($orderId);
                if (!empty($shipRes['awb_code'])) {
                    $awbCode = (string)$shipRes['awb_code'];
                }
                if (!empty($shipRes['courier_name'])) {
                    $courierName = (string)$shipRes['courier_name'];
                }
            } catch (Throwable $e) {
                error_log('Auto ShipMarket manifest error: ' . $e->getMessage());
            }
        }

        // Optional Customer Order Confirmation Email (Full Details + GST Invoice PDF Attachment, no download URL)
        if (getSetting('order_email_enabled', '1') === '1' && filter_var($custEmail, FILTER_VALIDATE_EMAIL) && $custEmail !== 'guest@nsprimesports.com') {
            try {
                $ordMetaStmt = $db->prepare("SELECT awb_code, courier_name, estimated_delivery_date FROM orders WHERE id = :id LIMIT 1");
                $ordMetaStmt->execute(['id' => $orderId]);
                $ordMeta = $ordMetaStmt->fetch() ?: [];
                $finalAwb = $awbCode ?: ($ordMeta['awb_code'] ?? '');
                $finalCourier = $ordMeta['courier_name'] ?? $courierName;
                $estDelivery = $ordMeta['estimated_delivery_date'] ?? '';

                $pdfAttachments = [];
                $pdfRes = generateOrderInvoicePdfData($orderId);
                if (!empty($pdfRes['success']) && !empty($pdfRes['content'])) {
                    $pdfAttachments[] = [
                        'filename' => $pdfRes['filename'],
                        'content'  => $pdfRes['content'],
                        'mime'     => 'application/pdf',
                    ];
                }

                $itemsRowsHtml = '';
                foreach ($summary['items'] as $item) {
                    $lineTot = (float)$item['sale_price'] * (int)$item['quantity'];
                    $itemsRowsHtml .= "<tr>"
                        . "<td style='padding:10px 8px;border-bottom:1px solid #e5e7eb;font-size:13px;color:#111827;'>"
                        . "<strong>" . e($item['name']) . "</strong><br>"
                        . "<span style='font-size:11px;color:#6b7280;'>SKU: " . e($item['sku']) . "</span>"
                        . "</td>"
                        . "<td style='padding:10px 8px;border-bottom:1px solid #e5e7eb;font-size:13px;color:#111827;text-align:center;'>" . (int)$item['quantity'] . "</td>"
                        . "<td style='padding:10px 8px;border-bottom:1px solid #e5e7eb;font-size:13px;color:#111827;text-align:right;'>" . e(formatPrice($item['sale_price'])) . "</td>"
                        . "<td style='padding:10px 8px;border-bottom:1px solid #e5e7eb;font-size:13px;color:#111827;font-weight:700;text-align:right;'>" . e(formatPrice($lineTot)) . "</td>"
                        . "</tr>";
                }

                $addrLines = array_filter([
                    $addr['house_building'] ?? '',
                    $addr['street'] ?? '',
                    $addr['landmark'] ?? '',
                    trim(($addr['city'] ?? '') . ', ' . ($addr['state'] ?? '') . ' - ' . ($addr['pincode'] ?? ''), ', -')
                ]);

                $payText = strtoupper(str_replace('_', ' ', $paymentMethod))
                    . ($paymentStatus === 'paid' ? ' (Paid &bull; TXN: ' . e($txnId) . ')' : ' (Pay on Delivery)');

                $emailBody = "<p style='margin:0 0 12px;'>Dear <strong>" . e($custName) . "</strong>,</p>"
                    . "<p style='margin:0 0 16px;'>Thank you for ordering from <strong>NS Prime Sports</strong>! Your order is confirmed and being prepared for dispatch.</p>"
                    . "<div style='background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:14px 16px;margin:0 0 18px;font-size:13px;line-height:1.7;'>"
                    . "<strong>Order ID:</strong> <span style='color:#E50914;font-weight:700;'>" . e($orderNumber) . "</span><br>"
                    . "<strong>Invoice No:</strong> " . e($invoiceNumber) . "<br>"
                    . "<strong>Tracking / AWB ID:</strong> " . ($finalAwb !== '' ? "<span style='font-family:monospace;font-weight:700;color:#111827;'>" . e($finalAwb) . "</span>" : 'Will be assigned shortly') . "<br>"
                    . "<strong>Courier Partner:</strong> " . e($finalCourier) . ($estDelivery !== '' ? " &bull; <strong>Est. Delivery:</strong> " . e($estDelivery) : '') . "<br>"
                    . "<strong>Payment:</strong> " . $payText
                    . "</div>"
                    . "<h3 style='margin:0 0 8px;font-size:14px;color:#111827;text-transform:uppercase;letter-spacing:0.4px;'>Items Ordered</h3>"
                    . "<table width='100%' cellpadding='0' cellspacing='0' style='border-collapse:collapse;border:1px solid #e5e7eb;margin-bottom:16px;'>"
                    . "<thead><tr style='background:#111827;color:#ffffff;'>"
                    . "<th style='padding:9px 8px;text-align:left;font-size:12px;'>Item</th>"
                    . "<th style='padding:9px 8px;text-align:center;font-size:12px;'>Qty</th>"
                    . "<th style='padding:9px 8px;text-align:right;font-size:12px;'>Price</th>"
                    . "<th style='padding:9px 8px;text-align:right;font-size:12px;'>Total</th>"
                    . "</tr></thead>"
                    . "<tbody>{$itemsRowsHtml}</tbody>"
                    . "</table>"
                    . "<table width='100%' cellpadding='0' cellspacing='0' style='border-collapse:collapse;font-size:13px;margin-bottom:18px;'>"
                    . "<tr><td style='padding:4px 0;color:#4b5563;'>Subtotal</td><td style='padding:4px 0;text-align:right;color:#111827;font-weight:600;'>" . e(formatPrice($summary['subtotal'])) . "</td></tr>"
                    . ($summary['discount'] > 0 ? "<tr><td style='padding:4px 0;color:#15803d;'>Discount" . (!empty($summary['coupon_code']) ? " (" . e($summary['coupon_code']) . ")" : '') . "</td><td style='padding:4px 0;text-align:right;color:#15803d;font-weight:600;'>- " . e(formatPrice($summary['discount'])) . "</td></tr>" : '')
                    . "<tr><td style='padding:4px 0;color:#4b5563;'>CGST (6%)</td><td style='padding:4px 0;text-align:right;color:#111827;'>" . e(formatPrice($summary['cgst_amount'])) . "</td></tr>"
                    . "<tr><td style='padding:4px 0;color:#4b5563;'>SGST (6%)</td><td style='padding:4px 0;text-align:right;color:#111827;'>" . e(formatPrice($summary['sgst_amount'])) . "</td></tr>"
                    . "<tr><td style='padding:4px 0;color:#4b5563;'>Shipping</td><td style='padding:4px 0;text-align:right;color:#111827;'>" . ($summary['shipping'] == 0 ? 'FREE' : e(formatPrice($summary['shipping']))) . "</td></tr>"
                    . "<tr style='border-top:2px solid #111827;'><td style='padding:8px 0 0;font-size:15px;font-weight:800;color:#111827;'>Grand Total</td><td style='padding:8px 0 0;text-align:right;font-size:16px;font-weight:800;color:#E50914;'>" . e(formatPrice($summary['grand_total'])) . "</td></tr>"
                    . "</table>"
                    . "<div style='background:#f9fafb;border-left:3px solid #E50914;padding:10px 14px;margin:0 0 14px;font-size:12.5px;color:#374151;'>"
                    . "<strong>Delivery To:</strong> " . e($custName) . " (" . e($custMobile) . ")<br>"
                    . e(implode(', ', $addrLines))
                    . "</div>"
                    . "<p style='margin:0 0 8px;font-size:13px;color:#374151;'><strong>GST Invoice Attached:</strong> Aapka official Tax Invoice PDF (<strong>" . e($invoiceNumber) . "</strong>) is email ke sath attached hai.</p>"
                    . "<p style='margin:0;font-size:11.5px;color:#6b7280;'><strong>Policy Note:</strong> No returns/refunds. Replacement only within 7 days in original unused packaging. For cricket bats, only bat handle repair/replacement applies.</p>";

                sendNotificationEmail(
                    $custEmail,
                    "Order Confirmed: {$orderNumber} | Invoice {$invoiceNumber} - NS Prime Sports",
                    $emailBody,
                    'order_emails',
                    $userId,
                    getSetting('smtp_support_email', 'support@nsprimesports.in'),
                    null,
                    null,
                    $pdfAttachments
                );
            } catch (Throwable $e) {
                error_log('Order confirmation email error: ' . $e->getMessage());
            }
        }

        return [
            'success'        => true,
            'order_id'       => $orderId,
            'order_number'   => $orderNumber,
            'invoice_number' => $invoiceNumber,
            'transaction_id' => $txnId,
        ];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log("Order placement error: " . $e->getMessage());
        return ['success' => false, 'error' => 'Failed to process order: ' . $e->getMessage()];
    }
}
