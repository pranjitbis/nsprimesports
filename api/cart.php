<?php
/**
 * NS Prime Sports - Cart Operations API
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/functions.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$db = getDB();
$cartId = getCartId();

if ($action === 'add') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));

    if ($productId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product.']);
        exit;
    }

    // Check product stock and status
    $stmt = $db->prepare("SELECT id, name, sale_price, stock_quantity, status FROM products WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $productId]);
    $product = $stmt->fetch();

    if (!$product || $product['status'] !== 'active') {
        echo json_encode(['success' => false, 'message' => 'This product is currently unavailable.']);
        exit;
    }

    if ($product['stock_quantity'] < 1) {
        echo json_encode(['success' => false, 'message' => 'Sorry, this item is out of stock.']);
        exit;
    }

    // Check if already in cart
    $stmtItem = $db->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = :cid AND product_id = :pid LIMIT 1");
    $stmtItem->execute(['cid' => $cartId, 'pid' => $productId]);
    $existing = $stmtItem->fetch();

    if ($existing) {
        $newQty = min((int)$existing['quantity'] + $quantity, (int)$product['stock_quantity']);
        $stmtUp = $db->prepare("UPDATE cart_items SET quantity = :q WHERE id = :id");
        $stmtUp->execute(['q' => $newQty, 'id' => $existing['id']]);
    } else {
        $actualQty = min($quantity, (int)$product['stock_quantity']);
        $stmtIns = $db->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (:cid, :pid, :q)");
        $stmtIns->execute(['cid' => $cartId, 'pid' => $productId, 'q' => $actualQty]);
    }

    echo json_encode([
        'success'    => true,
        'message'    => e($product['name']) . ' added to your cart!',
        'cart_count' => getCartCount()
    ]);
    exit;
}

if ($action === 'update') {
    $itemId = (int)($_POST['item_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);

    if ($quantity <= 0) {
        $stmtDel = $db->prepare("DELETE FROM cart_items WHERE id = :id AND cart_id = :cid");
        $stmtDel->execute(['id' => $itemId, 'cid' => $cartId]);
    } else {
        // Verify stock
        $stmtChk = $db->prepare("SELECT p.stock_quantity FROM cart_items ci JOIN products p ON ci.product_id = p.id WHERE ci.id = :id AND ci.cart_id = :cid");
        $stmtChk->execute(['id' => $itemId, 'cid' => $cartId]);
        $prod = $stmtChk->fetch();

        if ($prod) {
            $cappedQty = min($quantity, (int)$prod['stock_quantity']);
            $stmtUp = $db->prepare("UPDATE cart_items SET quantity = :q WHERE id = :id AND cart_id = :cid");
            $stmtUp->execute(['q' => $cappedQty, 'id' => $itemId, 'cid' => $cartId]);
        }
    }

    $summary = getCartSummary();
    echo json_encode([
        'success'    => true,
        'message'    => 'Cart updated successfully.',
        'cart_count' => getCartCount(),
        'summary'    => $summary
    ]);
    exit;
}

if ($action === 'remove') {
    $itemId = (int)($_POST['item_id'] ?? 0);
    $stmtDel = $db->prepare("DELETE FROM cart_items WHERE id = :id AND cart_id = :cid");
    $stmtDel->execute(['id' => $itemId, 'cid' => $cartId]);

    $summary = getCartSummary();
    echo json_encode([
        'success'    => true,
        'message'    => 'Item removed from cart.',
        'cart_count' => getCartCount(),
        'summary'    => $summary
    ]);
    exit;
}

if ($action === 'clear') {
    $stmtDel = $db->prepare("DELETE FROM cart_items WHERE cart_id = :cid");
    $stmtDel->execute(['cid' => $cartId]);

    echo json_encode([
        'success'    => true,
        'message'    => 'Cart cleared.',
        'cart_count' => 0
    ]);
    exit;
}

if ($action === 'apply_referral') {
    if (getSetting('referral_discount_enabled', '1') !== '1') {
        echo json_encode(['success' => false, 'message' => 'Referral discounts are currently paused by Admin.']);
        exit;
    }

    $code = strtoupper(trim($_POST['referral_code'] ?? ''));
    if (empty($code)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid referral code.']);
        exit;
    }

    $stmtRef = $db->prepare("SELECT user_id, code FROM referral_codes WHERE UPPER(code) = :c LIMIT 1");
    $stmtRef->execute(['c' => $code]);
    $refRow = $stmtRef->fetch();
    if (!$refRow) {
        echo json_encode(['success' => false, 'message' => 'Invalid referral code. Please check with your friend.']);
        exit;
    }

    $referrerId = (int)$refRow['user_id'];
    if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $referrerId) {
        echo json_encode(['success' => false, 'message' => 'You cannot apply your own referral code on your order.']);
        exit;
    }

    $_SESSION['active_referral_code'] = $refRow['code'];
    $_SESSION['active_referrer_id'] = $referrerId;
    $summary = getCartSummary();

    echo json_encode([
        'success' => true,
        'message' => 'Referral code ' . $refRow['code'] . ' applied! Discount: ' . formatPrice($summary['referral_discount']),
        'summary' => $summary
    ]);
    exit;
}

if ($action === 'remove_referral') {
    unset($_SESSION['active_referral_code'], $_SESSION['active_referrer_id']);
    echo json_encode([
        'success' => true,
        'message' => 'Referral code removed.'
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Action not supported.']);
