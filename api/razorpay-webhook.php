<?php
/**
 * NS Prime Sports - Razorpay Webhook Receiver
 * Keeps payment/order state synced if browser closes mid-redirect.
 */
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/razorpay.php';

$rawBody = file_get_contents('php://input') ?: '';
$sigHeader = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

if (!RazorpayService::verifyWebhookSignature($rawBody, $sigHeader)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid webhook signature']);
    exit;
}

$event = json_decode($rawBody, true);
if (!is_array($event) || empty($event['event'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid event payload']);
    exit;
}

$db = getDB();
$paymentEntity = $event['payload']['payment']['entity'] ?? null;
$paymentId = $paymentEntity['id'] ?? '';

if ($paymentId !== '') {
    if ($event['event'] === 'payment.captured') {
        $stmt = $db->prepare("SELECT order_id FROM payments WHERE transaction_id = :tx LIMIT 1");
        $stmt->execute(['tx' => $paymentId]);
        $row = $stmt->fetch();
        if ($row) {
            $db->prepare("UPDATE payments SET payment_status = 'success' WHERE transaction_id = :tx")->execute(['tx' => $paymentId]);
            $db->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = :oid")->execute(['oid' => (int)$row['order_id']]);
        }
    } elseif ($event['event'] === 'payment.failed') {
        $stmt = $db->prepare("SELECT order_id FROM payments WHERE transaction_id = :tx LIMIT 1");
        $stmt->execute(['tx' => $paymentId]);
        $row = $stmt->fetch();
        if ($row) {
            $db->prepare("UPDATE payments SET payment_status = 'failed' WHERE transaction_id = :tx")->execute(['tx' => $paymentId]);
            $db->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = :oid")->execute(['oid' => (int)$row['order_id']]);
        }
    }
}

echo json_encode(['success' => true, 'event' => $event['event']]);
