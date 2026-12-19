<?php
/**
 * NS Prime Sports - ShipMarket Delivery Management Webhook Callback Endpoint
 * Receives automated real-time dispatch and scan notifications from logistics partner
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$configuredKey = getSetting('shipping_api_key', '208262e7e98384ba3c1740de0d92115c5290edb5');

// Verify API Key from Header or Query
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['HTTP_X_API_KEY'] ?? '');
$providedKey = '';

if (!empty($authHeader)) {
    if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
        $providedKey = $matches[1];
    } else {
        $providedKey = trim($authHeader);
    }
}
if (empty($providedKey) && !empty($_GET['api_key'])) {
    $providedKey = trim($_GET['api_key']);
}

// Security Check
if ($providedKey !== $configuredKey) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Invalid ShipMarket API key.']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (empty($data)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Bad Request: Empty or invalid JSON payload.']);
    exit;
}

$awbCode = trim($data['awb_code'] ?? ($data['waybill'] ?? ''));
$orderNumber = trim($data['order_number'] ?? ($data['order_id'] ?? ''));
$status = strtolower(trim($data['status'] ?? ''));
$trackingStatus = trim($data['tracking_status'] ?? ($data['scan_status'] ?? ($data['remarks'] ?? '')));
$courier = trim($data['courier_name'] ?? 'ShipMarket Express');

if (empty($awbCode) && empty($orderNumber)) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Unprocessable: Missing AWB or order identifier.']);
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT id, order_status, awb_code FROM orders WHERE awb_code = :awb OR order_number = :onum LIMIT 1");
$stmt->execute(['awb' => $awbCode, 'onum' => $orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Order not found in database.']);
    exit;
}

// Map external status to internal status
$mappedOrderStatus = $order['order_status'];
if (in_array($status, ['delivered', 'complete', 'successful'])) {
    $mappedOrderStatus = 'delivered';
} elseif (in_array($status, ['out_for_delivery', 'dispatched_for_delivery', 'ofd'])) {
    $mappedOrderStatus = 'out_for_delivery';
} elseif (in_array($status, ['in_transit', 'shipped', 'picked_up', 'transit'])) {
    $mappedOrderStatus = 'shipped';
}

$stmtUp = $db->prepare("
    UPDATE orders 
    SET tracking_status = COALESCE(:tstat, tracking_status),
        order_status = :ostat,
        courier_name = COALESCE(:courier, courier_name),
        shipping_synced_at = NOW(),
        updated_at = NOW()
    WHERE id = :id
");
$stmtUp->execute([
    'tstat' => $trackingStatus ?: null,
    'ostat' => $mappedOrderStatus,
    'courier' => $courier ?: null,
    'id' => $order['id']
]);

echo json_encode([
    'status' => 'success',
    'message' => 'Shipment status updated successfully.',
    'order_id' => $order['id'],
    'awb_code' => $awbCode,
    'new_status' => $mappedOrderStatus
]);
