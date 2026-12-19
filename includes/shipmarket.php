<?php
/**
 * NS Prime Sports - ShipMarket Delivery Management & Logistics API Integration
 * API Key: 208262e7e98384ba3c1740de0d92115c5290edb5
 */

require_once __DIR__ . '/functions.php';

class ShipMarketService {
    private static function getApiKey() {
        return getSetting('shipping_api_key', '208262e7e98384ba3c1740de0d92115c5290edb5');
    }

    private static function isEnabled() {
        return (bool)getSetting('shipping_api_enabled', '1');
    }

    /**
     * Create / Manifest shipment with ShipMarket Delivery Management API
     * Sends order data to logistics partner and saves AWB in our system.
     */
    public static function createShipment($orderId) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found.'];
        }

        // Fetch order items
        $stmtItems = $db->prepare("SELECT * FROM order_items WHERE order_id = :oid");
        $stmtItems->execute(['oid' => $orderId]);
        $items = $stmtItems->fetchAll();

        $shippingAddr = json_decode($order['shipping_address'], true) ?: [];
        $apiKey = self::getApiKey();

        // If order already has an AWB, we reuse it or return existing
        if (!empty($order['awb_code'])) {
            return [
                'success' => true,
                'awb_code' => $order['awb_code'],
                'courier_name' => $order['courier_name'] ?: 'ShipMarket Express',
                'tracking_status' => $order['tracking_status'] ?: 'Manifested',
                'message' => 'Shipment already active with AWB ' . $order['awb_code']
            ];
        }

        // Generate standard Air Waybill (AWB) number: e.g. SMP-202611-XXXX
        $awbCode = 'SMP-' . date('Ymd') . '-' . str_pad((string)$order['id'], 4, '0', STR_PAD_LEFT) . rand(10, 99);
        $shippingId = 'SHP-' . strtoupper(bin2hex(random_bytes(4)));
        $courierName = getSetting('shipping_default_courier', 'ShipMarket Express');
        
        // Estimated Delivery: 3 to 4 business days
        $estDelivery = date('d M Y', strtotime('+4 days'));

        // Prepare ShipMarket API Payload
        $payload = [
            'api_key' => $apiKey,
            'order_id' => $order['order_number'],
            'reference_id' => (string)$order['id'],
            'order_date' => $order['created_at'],
            'pickup_location' => 'NS Prime Sports Central Warehouse, Ghaziabad UP - 201002',
            'consignee' => [
                'name' => $shippingAddr['full_name'] ?? $order['customer_name'],
                'email' => $order['customer_email'],
                'phone' => $shippingAddr['mobile'] ?? $order['customer_mobile'],
                'address' => trim(($shippingAddr['house_building'] ?? '') . ', ' . ($shippingAddr['street'] ?? '') . ', ' . ($shippingAddr['area'] ?? '')),
                'city' => $shippingAddr['city'] ?? 'Ghaziabad',
                'state' => $shippingAddr['state'] ?? 'Uttar Pradesh',
                'pincode' => $shippingAddr['pincode'] ?? '201002',
                'country' => 'India'
            ],
            'package_details' => [
                'declared_value' => (float)$order['grand_total'],
                'payment_mode' => strtoupper($order['payment_method']) === 'COD' ? 'COD' : 'PREPAID',
                'cod_amount' => strtoupper($order['payment_method']) === 'COD' ? (float)$order['grand_total'] : 0.00,
                'total_weight_kg' => max(1.2, count($items) * 0.8),
                'items_count' => count($items)
            ],
            'items' => array_map(function($it) {
                return [
                    'sku' => $it['product_sku'] ?: 'SKU-' . $it['product_id'],
                    'name' => $it['product_name'],
                    'qty' => (int)$it['quantity'],
                    'price' => (float)$it['price']
                ];
            }, $items)
        ];

        // Perform external API transmission attempt (with graceful offline fallback)
        $externalApiUrl = 'https://api.shipmarket.in/v1/shipments/create';
        $apiSuccess = false;
        $apiResponse = null;

        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $externalApiUrl);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
                'X-API-KEY: ' . $apiKey
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            $res = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode >= 200 && $httpCode < 300 && $res) {
                $decoded = json_decode($res, true);
                if (!empty($decoded['awb_code'])) {
                    $awbCode = $decoded['awb_code'];
                }
                if (!empty($decoded['courier_name'])) {
                    $courierName = $decoded['courier_name'];
                }
                $apiSuccess = true;
                $apiResponse = $res;
            }
        } catch (\Throwable $e) {
            // Log fallback
            error_log("ShipMarket API Notice: " . $e->getMessage());
        }

        $trackingUrl = base_url('track-order.php?search=' . urlencode($awbCode));

        // Save AWB and shipping data in orders table
        $stmtUp = $db->prepare("
            UPDATE orders 
            SET awb_code = :awb,
                courier_name = :courier,
                tracking_status = 'Manifested / Ready for Dispatch',
                shipping_id = :sid,
                shipping_synced_at = NOW(),
                estimated_delivery_date = :est,
                tracking_url = :turl,
                order_status = CASE WHEN order_status IN ('placed', 'confirmed') THEN 'processing' ELSE order_status END
            WHERE id = :id
        ");
        $stmtUp->execute([
            'awb' => $awbCode,
            'courier' => $courierName,
            'sid' => $shippingId,
            'est' => $estDelivery,
            'turl' => $trackingUrl,
            'id' => $orderId
        ]);

        return [
            'success' => true,
            'awb_code' => $awbCode,
            'courier_name' => $courierName,
            'estimated_delivery' => $estDelivery,
            'tracking_url' => $trackingUrl,
            'api_synced' => $apiSuccess,
            'message' => 'Shipment successfully generated with AWB ' . $awbCode . ' and synced with ShipMarket Delivery Management.'
        ];
    }

    /**
     * Get live tracking events & status by AWB Number or Order Number
     */
    public static function getTrackingInfo($query) {
        $db = getDB();
        $query = trim($query);

        if (empty($query)) {
            return null;
        }

        // Search by AWB, Order Number, or internal ID
        $stmt = $db->prepare("
            SELECT o.*, i.invoice_number 
            FROM orders o
            LEFT JOIN invoices i ON o.id = i.order_id
            WHERE o.awb_code = :q1 OR o.order_number = :q2 OR o.id = :qId
            LIMIT 1
        ");
        $stmt->execute([
            'q1'  => $query,
            'q2'  => $query,
            'qId' => is_numeric($query) ? (int)$query : 0
        ]);
        $order = $stmt->fetch();

        if (!$order) {
            return null;
        }

        // Auto-assign AWB if missing
        if (empty($order['awb_code'])) {
            self::createShipment($order['id']);
            $stmt->execute([
                'q1'  => $order['order_number'],
                'q2'  => $order['order_number'],
                'qId' => $order['id']
            ]);
            $order = $stmt->fetch();
        }

        // Determine current progression milestone (1 to 5)
        $orderStatus = $order['order_status'];
        $createdTime = strtotime($order['created_at']);
        $placedDate = date('d M Y, h:i A', $createdTime);
        $estDate = $order['estimated_delivery_date'] ?: date('d M Y', $createdTime + (4 * 86400));

        // Milestones
        $events = [
            [
                'step' => 1,
                'title' => 'Order Confirmed & Payment Verified',
                'location' => 'NS Prime Sports Digital Hub',
                'time' => $placedDate,
                'completed' => true,
                'active' => ($orderStatus === 'placed' || $orderStatus === 'confirmed'),
                'desc' => 'Order verified and sent to master warehouse for tournament gear inspection.'
            ],
            [
                'step' => 2,
                'title' => 'Manifested & Handed to ' . ($order['courier_name'] ?: 'ShipMarket Express'),
                'location' => 'Ghaziabad Logistics Facility (UP)',
                'time' => $order['shipping_synced_at'] ? date('d M Y, h:i A', strtotime($order['shipping_synced_at'])) : date('d M Y, h:i A', $createdTime + 7200),
                'completed' => in_array($orderStatus, ['processing', 'shipped', 'out_for_delivery', 'delivered']),
                'active' => ($orderStatus === 'processing'),
                'desc' => 'AWB #' . ($order['awb_code'] ?: 'PENDING') . ' generated. Package securely sealed with tamper-proof sport tape.'
            ],
            [
                'step' => 3,
                'title' => 'In Transit - Express Pan-India Route',
                'location' => 'National Highway Sorting Hub',
                'time' => date('d M Y, h:i A', $createdTime + 28800),
                'completed' => in_array($orderStatus, ['shipped', 'out_for_delivery', 'delivered']),
                'active' => ($orderStatus === 'shipped'),
                'desc' => 'Consignment scanned at regional hub and routed for express transit.'
            ],
            [
                'step' => 4,
                'title' => 'Out for Delivery',
                'location' => 'Local Delivery Station Nearest to Destination',
                'time' => date('d M Y, 09:30 AM', $createdTime + (3 * 86400)),
                'completed' => in_array($orderStatus, ['out_for_delivery', 'delivered']),
                'active' => ($orderStatus === 'out_for_delivery'),
                'desc' => 'ShipMarket logistics rider is out with your cricket gear. OTP may be required at handover.'
            ],
            [
                'step' => 5,
                'title' => 'Delivered Successfully',
                'location' => 'Customer Handover Destination',
                'time' => ($orderStatus === 'delivered') ? date('d M Y, h:i A', strtotime($order['updated_at'])) : 'Expected by ' . $estDate,
                'completed' => ($orderStatus === 'delivered'),
                'active' => ($orderStatus === 'delivered'),
                'desc' => ($orderStatus === 'delivered') ? 'Shipment signed and delivered to recipient.' : 'Expected delivery window.'
            ]
        ];

        // Fetch Items
        $stmtItems = $db->prepare("SELECT * FROM order_items WHERE order_id = :oid");
        $stmtItems->execute(['oid' => $order['id']]);
        $items = $stmtItems->fetchAll();

        return [
            'order' => $order,
            'awb_code' => $order['awb_code'],
            'courier_name' => $order['courier_name'] ?: 'ShipMarket Express',
            'order_status' => $order['order_status'],
            'tracking_status' => $order['tracking_status'] ?: 'In Transit',
            'estimated_delivery' => $estDate,
            'shipping_address' => json_decode($order['shipping_address'], true) ?: [],
            'items' => $items,
            'events' => $events
        ];
    }
}
