<?php
/**
 * NS Prime Sports - Verify Razorpay Payment Signature & Place Order
 */
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/razorpay.php';
require_once __DIR__ . '/../includes/order_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput ?: '{}', true);
$input = is_array($jsonInput) && !empty($jsonInput) ? $jsonInput : $_POST;

if (!verify_csrf_token($input['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Security session expired. Please refresh and contact support if debited.']);
    exit;
}

$rzpOrderId   = trim((string)($input['razorpay_order_id'] ?? ''));
$rzpPaymentId = trim((string)($input['razorpay_payment_id'] ?? ''));
$rzpSignature = trim((string)($input['razorpay_signature'] ?? ''));

if ($rzpOrderId === '' || $rzpPaymentId === '' || $rzpSignature === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing Razorpay verification parameters.']);
    exit;
}

$pending = $_SESSION['razorpay_pending'] ?? null;
if (empty($pending) || empty($pending['rzp_order_id']) || !hash_equals($pending['rzp_order_id'], $rzpOrderId)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Razorpay order session mismatch or expired. Please retry checkout.']);
    exit;
}

// 1. Verify HMAC-SHA256 signature from Razorpay Checkout
if (!RazorpayService::verifyPaymentSignature($rzpOrderId, $rzpPaymentId, $rzpSignature)) {
    $_SESSION['failed_payment_reason'] = 'Razorpay payment signature verification failed.';
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Payment signature verification failed.']);
    exit;
}

// 2. Verify live cart total matches server-side pending Razorpay amount
$summary = getCartSummary();
$expectedPaise = (int)round((float)$summary['grand_total'] * 100);
if (empty($summary['items']) || $expectedPaise !== (int)$pending['amount_paise']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Cart amount changed during payment. Please retry checkout.']);
    exit;
}

// 3. Cross-verify payment state & method directly with Razorpay REST API
$payRes = RazorpayService::fetchPayment($rzpPaymentId);
if (!$payRes['success'] || empty($payRes['data'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $payRes['error'] ?? 'Could not verify payment status with Razorpay server.']);
    exit;
}

$payData = $payRes['data'];
if (($payData['order_id'] ?? '') !== $rzpOrderId || (int)($payData['amount'] ?? 0) !== (int)$pending['amount_paise']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Payment amount or order mismatch detected by server verification.']);
    exit;
}

if (($payData['status'] ?? '') === 'authorized') {
    $capRes = RazorpayService::capturePayment($rzpPaymentId, (int)$payData['amount'], $payData['currency'] ?? 'INR');
    if ($capRes['success'] && !empty($capRes['data'])) {
        $payData = $capRes['data'];
    }
}

if (!in_array(($payData['status'] ?? ''), ['captured', 'authorized'], true)) {
    $_SESSION['failed_payment_reason'] = 'Razorpay transaction status is ' . ($payData['status'] ?? 'unknown') . '.';
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Payment was not captured (status: ' . ($payData['status'] ?? 'unknown') . ').']);
    exit;
}

$cfg = RazorpayService::getConfig();
$paymentMode = strtolower(trim((string)($payData['method'] ?? 'online')));

$orderRes = createNsOrderFromCart([
    'payment_method'  => 'razorpay',
    'payment_gateway' => 'razorpay',
    'payment_mode'    => $paymentMode,
    'transaction_id'  => $rzpPaymentId,
    'payment_status'  => 'paid',
    'order_status'    => 'confirmed',
    'customer_email'  => $pending['customer_email'] ?? ($payData['email'] ?? ''),
    'notes'           => 'Paid via Razorpay (' . strtoupper($cfg['mode']) . ' | ' . strtoupper($paymentMode) . ' | Order: ' . $rzpOrderId . ')',
    'raw_response'    => [
        'gateway'             => 'razorpay',
        'mode'                => $cfg['mode'],
        'method'              => $paymentMode,
        'razorpay_order_id'   => $rzpOrderId,
        'razorpay_payment_id' => $rzpPaymentId,
        'razorpay_signature'  => $rzpSignature,
        'status'              => $payData['status'] ?? 'captured',
        'amount_paise'        => $payData['amount'] ?? $pending['amount_paise'],
        'vpa'                 => $payData['vpa'] ?? null,
        'bank'                => $payData['bank'] ?? null,
        'wallet'              => $payData['wallet'] ?? null,
        'verified_at'         => date('c'),
    ],
]);

if (!$orderRes['success']) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $orderRes['error'] ?? 'Order creation failed after payment.']);
    exit;
}

echo json_encode([
    'success'      => true,
    'order_id'     => $orderRes['order_id'],
    'order_number' => $orderRes['order_number'],
    'redirect_url' => base_url('checkout/success.php?order_id=' . $orderRes['order_id']),
]);
