<?php
/**
 * NS Prime Sports - Coupon Validation & Application API
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/functions.php';

$action = $_POST['action'] ?? '';
$cartId = getCartId();
$db = getDB();

if ($action === 'apply') {
    $code = trim($_POST['coupon_code'] ?? '');
    if (empty($code)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a coupon code.']);
        exit;
    }

    $summary = getCartSummary();
    if ($summary['subtotal'] <= 0) {
        echo json_encode(['success' => false, 'message' => 'Your cart is empty.']);
        exit;
    }

    $userId = $_SESSION['user_id'] ?? null;
    $res = validateCoupon($code, $summary['subtotal'], $userId, $summary['items']);

    if ($res['valid']) {
        // Save coupon code to cart record
        $stmt = $db->prepare("UPDATE carts SET coupon_code = :c WHERE id = :id");
        $stmt->execute(['c' => $res['coupon']['code'], 'id' => $cartId]);

        $updatedSummary = getCartSummary();
        echo json_encode([
            'success'  => true,
            'message'  => 'Coupon ' . e($res['coupon']['code']) . ' applied! You saved ' . formatPrice($res['discount']),
            'discount' => $res['discount'],
            'summary'  => $updatedSummary
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => $res['message']
        ]);
    }
    exit;
}

if ($action === 'remove') {
    $stmt = $db->prepare("UPDATE carts SET coupon_code = NULL WHERE id = :id");
    $stmt->execute(['id' => $cartId]);

    $updatedSummary = getCartSummary();
    echo json_encode([
        'success' => true,
        'message' => 'Coupon removed.',
        'summary' => $updatedSummary
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid coupon action.']);
