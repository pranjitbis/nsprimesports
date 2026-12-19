<?php
/**
 * NS Prime Sports - Create Razorpay Order Endpoint
 */
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/razorpay.php';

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
    echo json_encode(['success' => false, 'error' => 'Security session expired. Please refresh the page.']);
    exit;
}

$cfg = RazorpayService::getConfig();
if (!$cfg['enabled']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Razorpay payment method is currently disabled.']);
    exit;
}

if (!$cfg['configured']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Razorpay Key ID & Key Secret are not configured in Admin Settings yet.']);
    exit;
}

$summary = getCartSummary();
if (empty($summary['items'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Your shopping cart is empty.']);
    exit;
}

$addr = $_SESSION['checkout_address'] ?? [];
if (empty($addr) || empty($addr['full_name']) || empty($addr['mobile'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Delivery address missing. Please complete checkout address step.']);
    exit;
}

$user = getLoggedInUser();
$guestEmail = trim((string)($input['guest_email'] ?? ''));
if ($user && filter_var($user['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
    $custEmail = $user['email'];
} elseif (filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
    $custEmail = $guestEmail;
} else {
    $custEmail = 'guest@nsprimesports.com';
}

$receipt = 'NSRZP-' . date('YmdHis') . '-' . random_int(100, 999);
$notes = [
    'store'         => getSetting('site_name', 'NS Prime Sports'),
    'customer_name' => substr($addr['full_name'], 0, 100),
    'pincode'       => (string)($addr['pincode'] ?? ''),
    'mode'          => $cfg['mode'],
];

$orderRes = RazorpayService::createOrder((float)$summary['grand_total'], $receipt, $notes);
if (!$orderRes['success']) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error'   => $orderRes['error'] ?? 'Unable to create Razorpay order.',
    ]);
    exit;
}

$rzpOrder = $orderRes['order'];
$_SESSION['razorpay_pending'] = [
    'rzp_order_id'   => $rzpOrder['id'],
    'amount_paise'   => (int)$rzpOrder['amount'],
    'grand_total'    => (float)$summary['grand_total'],
    'currency'       => $rzpOrder['currency'] ?? $cfg['currency'],
    'customer_email' => $custEmail,
    'mode'           => $cfg['mode'],
    'created_at'     => time(),
];

$digitsOnly = preg_replace('/\D+/', '', (string)$addr['mobile']);
if (strlen($digitsOnly) > 10) {
    $digitsOnly = substr($digitsOnly, -10);
}

echo json_encode([
    'success'     => true,
    'key_id'      => $cfg['key_id'],
    'mode'        => $cfg['mode'],
    'order_id'    => $rzpOrder['id'],
    'amount'      => (int)$rzpOrder['amount'],
    'currency'    => $rzpOrder['currency'] ?? $cfg['currency'],
    'name'        => getSetting('site_name', 'NS Prime Sports'),
    'description' => 'Order Payment (' . (int)$summary['item_count'] . ' items)',
    'image'       => getBrandLogoUrl(),
    'prefill'     => [
        'name'    => $addr['full_name'],
        'email'   => $custEmail !== 'guest@nsprimesports.com' ? $custEmail : '',
        'contact' => $digitsOnly,
    ],
    'theme'       => ['color' => '#E50914'],
]);
