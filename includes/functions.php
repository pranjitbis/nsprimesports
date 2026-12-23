<?php
/**
 * NS Prime Sports - Reusable Core Helper Functions
 */

if (session_status() === PHP_SESSION_NONE) {
    // Secure session settings
    $isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
               (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    
    session_set_cookie_params([
        'lifetime' => 86400 * 7,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

if (!ob_get_level()) {
    ob_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Sanitize and escape HTML output (XSS Prevention)
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Get Base URL dynamically
 */
function base_url(string $path = ''): string {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
                (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Calculate project root based on script path relative to doc root
    $scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    // Strip trailing /admin, /user, /checkout, /api
    $baseDir = preg_replace('#/(admin|user|checkout|api).*$#', '', $scriptName);
    $baseDir = rtrim($baseDir, '/');

    return $protocol . $host . $baseDir . '/' . ltrim($path, '/');
}

/**
 * Resolve configured live production domain URL (defaults to https://nsprimesports.in).
 */
function getLiveSiteUrl(string $path = ''): string {
    $raw = trim(getSetting('site_url', 'https://nsprimesports.in'));
    if ($raw === '' || !preg_match('#^https?://#i', $raw)) {
        $raw = 'https://nsprimesports.in';
    }
    $base = rtrim($raw, '/');
    return $path !== '' ? ($base . '/' . ltrim($path, '/')) : $base;
}

/**
 * Asset URL helper
 */
function asset_url(?string $path = ''): string {
    return base_url('assets/' . ltrim($path ?? '', '/'));
}

/**
 * Uploaded files URL helper
 */
function upload_url(?string $path = ''): string {
    $path = trim($path ?? '');
    if ($path === '') {
        return asset_url('images/logo.png');
    }
    // Pass through full URLs and inline data URIs (used in read-only serverless demo mode)
    if (
        strpos($path, 'http://') === 0 ||
        strpos($path, 'https://') === 0 ||
        strpos($path, 'data:image/') === 0
    ) {
        return $path;
    }
    $cleanPath = ltrim($path, '/');
    if (!str_starts_with($cleanPath, 'uploads/') && !str_starts_with($cleanPath, 'assets/')) {
        $cleanPath = 'uploads/' . $cleanPath;
    }
    return base_url($cleanPath);
}

/**
 * Resolve active Brand Logo filesystem path (falling back to default emblem)
 */
function getBrandLogoPath(bool $fpdfSafe = false): string {
    $defaultPath = __DIR__ . '/../assets/images/logo.png';
    $rel = trim((string)getSetting('site_logo', ''));
    if ($rel !== '' && !preg_match('#^https?://#i', $rel)) {
        $cleanRel = ltrim(str_replace('\\', '/', $rel), '/');
        if (!str_starts_with($cleanRel, 'uploads/') && !str_starts_with($cleanRel, 'assets/')) {
            $cleanRel = 'uploads/' . $cleanRel;
        }
        $candidate = __DIR__ . '/../' . $cleanRel;
        if (is_file($candidate)) {
            if ($fpdfSafe) {
                $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
                if (!in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                    return $defaultPath;
                }
            }
            return $candidate;
        }
    }
    return $defaultPath;
}

/**
 * Resolve active Brand Logo URL (cache-busted by filemtime)
 */
function getBrandLogoUrl(): string {
    $rel = trim((string)getSetting('site_logo', ''));
    if ($rel !== '') {
        if (preg_match('#^https?://#i', $rel)) {
            return $rel;
        }
        $cleanRel = ltrim(str_replace('\\', '/', $rel), '/');
        if (!str_starts_with($cleanRel, 'uploads/') && !str_starts_with($cleanRel, 'assets/')) {
            $cleanRel = 'uploads/' . $cleanRel;
        }
        $fsPath = __DIR__ . '/../' . $cleanRel;
        if (is_file($fsPath)) {
            return base_url($cleanRel) . '?v=' . (@filemtime($fsPath) ?: time());
        }
    }
    $defFs = __DIR__ . '/../assets/images/logo.png';
    return asset_url('images/logo.png') . (is_file($defFs) ? ('?v=' . @filemtime($defFs)) : '');
}

/**
 * Resolve WhatsApp / Open Graph compatible image metadata (URL, MIME, width, height)
 * Ensures size <= 600KB and valid aspect ratio so WhatsApp/Meta crawlers always render thumbnails.
 */
function getSocialShareImageMeta(?string $preferredUrl = null): array {
    $ogFallbackRel = 'assets/images/og-share.jpg';
    $ogFallbackFs = __DIR__ . '/../' . $ogFallbackRel;
    $fallbackMeta = [
        'url'    => asset_url('images/og-share.jpg') . (is_file($ogFallbackFs) ? ('?v=' . @filemtime($ogFallbackFs)) : ''),
        'type'   => 'image/jpeg',
        'width'  => 1200,
        'height' => 630,
    ];
    if (!is_file($ogFallbackFs)) {
        $defLogoFs = __DIR__ . '/../assets/images/logo.png';
        $fallbackMeta = [
            'url'    => asset_url('images/logo.png') . (is_file($defLogoFs) ? ('?v=' . @filemtime($defLogoFs)) : ''),
            'type'   => 'image/png',
            'width'  => 572,
            'height' => 573,
        ];
    }

    $inspectLocalRel = function (string $relPath): ?array {
        $clean = ltrim(str_replace('\\', '/', explode('?', $relPath)[0]), '/');
        if (str_contains($clean, '..')) return null;
        $fs = __DIR__ . '/../' . $clean;
        if (!is_file($fs)) return null;
        $sz = @filesize($fs);
        if (!$sz || $sz > 600 * 1024) return null; // WhatsApp rejects large (> ~600KB) OG images
        $info = @getimagesize($fs);
        if (!$info || empty($info[0]) || empty($info[1])) return null;
        $w = (int)$info[0];
        $h = (int)$info[1];
        if ($w < 200 || $h < 200) return null;
        $ratio = $w / max(1, $h);
        if ($ratio < 0.45 || $ratio > 2.4) return null; // Reject extreme tall screenshots (e.g. 1920x5816)
        return [
            'url'    => base_url($clean) . '?v=' . (@filemtime($fs) ?: time()),
            'type'   => $info['mime'] ?? 'image/jpeg',
            'width'  => $w,
            'height' => $h,
        ];
    };

    // 1. Page-specific preferred image (e.g. product primary photo)
    $pref = trim((string)$preferredUrl);
    if ($pref !== '') {
        if (preg_match('#^https?://[^/]+(/.*)$#i', $pref, $m)) {
            $meta = $inspectLocalRel($m[1]);
            if ($meta) return $meta;
        } elseif (!preg_match('#^https?://#i', $pref)) {
            $meta = $inspectLocalRel($pref);
            if ($meta) return $meta;
        }
        return [
            'url'    => $pref,
            'type'   => str_ends_with(strtolower(explode('?', $pref)[0]), '.png') ? 'image/png' : 'image/jpeg',
            'width'  => 1200,
            'height' => 630,
        ];
    }

    // 2. Check configured brand logo only if reasonably sized & aspect-safe; otherwise use 1200x630 og-share.jpg
    $relLogo = trim((string)getSetting('site_logo', ''));
    if ($relLogo !== '' && !preg_match('#^https?://#i', $relLogo)) {
        $cleanLogo = ltrim(str_replace('\\', '/', $relLogo), '/');
        if (!str_starts_with($cleanLogo, 'uploads/') && !str_starts_with($cleanLogo, 'assets/')) {
            $cleanLogo = 'uploads/' . $cleanLogo;
        }
        $meta = $inspectLocalRel($cleanLogo);
        if ($meta) return $meta;
    }

    return $fallbackMeta;
}

/**
 * CSRF Protection
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf_token(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Flash Messaging
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type, // success, danger, warning, info
        'message' => $message
    ];
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function displayFlash(): string {
    $flash = getFlash();
    if (!$flash) return '';
    $icon = match($flash['type']) {
        'success' => 'fas fa-check-circle',
        'danger'  => 'fas fa-exclamation-circle',
        'warning' => 'fas fa-exclamation-triangle',
        default   => 'fas fa-info-circle'
    };
    return '
    <div class="alert alert-' . e($flash['type']) . ' alert-dismissible fade show my-3" role="alert">
        <i class="' . $icon . ' me-2"></i> ' . e($flash['message']) . '
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>';
}

/**
 * Website Settings Cache & Getters
 */
function getSetting(string $key, string $default = ''): string {
    if (!isset($GLOBALS['_ns_settings_cache']) || $GLOBALS['_ns_settings_cache'] === null) {
        try {
            $db = getDB();
            $stmt = $db->query("SELECT setting_key, setting_value FROM website_settings");
            $GLOBALS['_ns_settings_cache'] = [];
            while ($row = $stmt->fetch()) {
                $GLOBALS['_ns_settings_cache'][$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            $GLOBALS['_ns_settings_cache'] = [];
        }
    }
    return $GLOBALS['_ns_settings_cache'][$key] ?? $default;
}

function updateSetting(string $key, string $value): bool {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO website_settings (setting_key, setting_value) VALUES (:k, :v)
                              ON DUPLICATE KEY UPDATE setting_value = :v2");
        $ok = $stmt->execute(['k' => $key, 'v' => $value, 'v2' => $value]);
        if ($ok && isset($GLOBALS['_ns_settings_cache']) && is_array($GLOBALS['_ns_settings_cache'])) {
            $GLOBALS['_ns_settings_cache'][$key] = $value;
        }
        return $ok;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Currency and Price Formatter
 */
function formatPrice(float|int|string $amount): string {
    $symbol = getSetting('currency_symbol', '₹');
    return $symbol . ' ' . number_format((float)$amount, 2);
}

/**
 * Format Date helper
 */
function formatDate(?string $datetime, string $format = 'd M Y, h:i A'): string {
    if (empty($datetime)) return 'N/A';
    return date($format, strtotime($datetime));
}

/**
 * Order Status Badge HTML
 */
function orderStatusBadge(string $status): string {
    $map = [
        'placed'           => ['class' => 'bg-secondary', 'text' => 'Order Placed', 'icon' => 'fas fa-clipboard-list'],
        'confirmed'        => ['class' => 'bg-info text-dark', 'text' => 'Confirmed', 'icon' => 'fas fa-check'],
        'processing'       => ['class' => 'bg-primary', 'text' => 'Processing', 'icon' => 'fas fa-box-open'],
        'shipped'          => ['class' => 'bg-warning text-dark', 'text' => 'Shipped', 'icon' => 'fas fa-truck-moving'],
        'out_for_delivery' => ['class' => 'bg-primary text-white', 'text' => 'Out for Delivery', 'icon' => 'fas fa-shipping-fast'],
        'delivered'        => ['class' => 'bg-success', 'text' => 'Delivered', 'icon' => 'fas fa-check-double'],
        'cancelled'        => ['class' => 'bg-danger', 'text' => 'Cancelled', 'icon' => 'fas fa-times-circle'],
    ];
    $info = $map[$status] ?? ['class' => 'bg-secondary', 'text' => ucfirst($status), 'icon' => 'fas fa-circle'];
    return '<span class="badge ' . $info['class'] . ' px-2 py-1"><i class="' . $info['icon'] . ' me-1"></i>' . $info['text'] . '</span>';
}

/**
 * Payment Status Badge HTML
 */
function paymentStatusBadge(string $status): string {
    $map = [
        'pending'  => ['class' => 'bg-warning text-dark', 'text' => 'Pending', 'icon' => 'fas fa-hourglass-half'],
        'paid'     => ['class' => 'bg-success', 'text' => 'Paid', 'icon' => 'fas fa-check-circle'],
        'success'  => ['class' => 'bg-success', 'text' => 'Success', 'icon' => 'fas fa-check-circle'],
        'failed'   => ['class' => 'bg-danger', 'text' => 'Failed', 'icon' => 'fas fa-times-circle'],
        'refunded' => ['class' => 'bg-secondary', 'text' => 'Refunded', 'icon' => 'fas fa-undo'],
    ];
    $info = $map[$status] ?? ['class' => 'bg-secondary', 'text' => ucfirst($status), 'icon' => 'fas fa-circle'];
    return '<span class="badge ' . $info['class'] . ' px-2 py-1"><i class="' . $info['icon'] . ' me-1"></i>' . $info['text'] . '</span>';
}

/**
 * Support Ticket Status Badge
 */
function ticketStatusBadge(string $status): string {
    $map = [
        'open'        => ['class' => 'bg-warning text-dark', 'text' => 'Open'],
        'in_progress' => ['class' => 'bg-primary text-white', 'text' => 'In Progress'],
        'resolved'    => ['class' => 'bg-success text-white', 'text' => 'Resolved'],
        'closed'      => ['class' => 'bg-secondary text-white', 'text' => 'Closed'],
    ];
    $info = $map[$status] ?? ['class' => 'bg-secondary', 'text' => ucfirst($status)];
    return '<span class="badge ' . $info['class'] . ' px-2 py-1">' . $info['text'] . '</span>';
}

/**
 * Cart System Helpers
 */
function getCartId(): int {
    $db = getDB();
    $userId = $_SESSION['user_id'] ?? null;
    $sessionId = session_id();

    if ($userId) {
        $stmt = $db->prepare("SELECT id FROM carts WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $cart = $stmt->fetch();
        if ($cart) return (int)$cart['id'];

        // Associate any guest cart with user if available
        $stmtGuest = $db->prepare("SELECT id FROM carts WHERE session_id = :sid AND user_id IS NULL LIMIT 1");
        $stmtGuest->execute(['sid' => $sessionId]);
        $guestCart = $stmtGuest->fetch();
        if ($guestCart) {
            $stmtUp = $db->prepare("UPDATE carts SET user_id = :uid WHERE id = :cid");
            $stmtUp->execute(['uid' => $userId, 'cid' => $guestCart['id']]);
            return (int)$guestCart['id'];
        }

        // Create new user cart
        $stmtIns = $db->prepare("INSERT INTO carts (user_id, session_id) VALUES (:uid, :sid)");
        $stmtIns->execute(['uid' => $userId, 'sid' => $sessionId]);
        return (int)$db->lastInsertId();
    } else {
        $stmt = $db->prepare("SELECT id FROM carts WHERE session_id = :sid AND user_id IS NULL LIMIT 1");
        $stmt->execute(['sid' => $sessionId]);
        $cart = $stmt->fetch();
        if ($cart) return (int)$cart['id'];

        $stmtIns = $db->prepare("INSERT INTO carts (session_id) VALUES (:sid)");
        $stmtIns->execute(['sid' => $sessionId]);
        return (int)$db->lastInsertId();
    }
}

function getCartCount(): int {
    try {
        $db = getDB();
        $cartId = getCartId();
        $stmt = $db->prepare("SELECT COALESCE(SUM(quantity), 0) as total FROM cart_items WHERE cart_id = :cid");
        $stmt->execute(['cid' => $cartId]);
        $res = $stmt->fetch();
        return (int)($res['total'] ?? 0);
    } catch (Exception $e) {
        return 0;
    }
}

function getCartItems(): array {
    $db = getDB();
    $cartId = getCartId();
    $stmt = $db->prepare("
        SELECT ci.id as item_id, ci.quantity, p.id as product_id, p.category_id, p.name, p.slug, p.sku, 
               p.sale_price, p.regular_price, p.referral_discount_percent, p.stock_quantity, p.primary_image
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        WHERE ci.cart_id = :cid AND p.status = 'active'
        ORDER BY ci.id DESC
    ");
    $stmt->execute(['cid' => $cartId]);
    return $stmt->fetchAll();
}

/**
 * Ensure category-wise and product-wise targeting columns exist on coupons table
 */
function ensureCouponScopeColumns(): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $db = getDB();
        $cols = $db->query("SHOW COLUMNS FROM coupons")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('applicable_scope', $cols, true)) {
            $db->exec("ALTER TABLE coupons ADD COLUMN applicable_scope ENUM('all','categories','products') NOT NULL DEFAULT 'all' AFTER status");
        }
        if (!in_array('applicable_category_ids', $cols, true)) {
            $db->exec("ALTER TABLE coupons ADD COLUMN applicable_category_ids TEXT NULL AFTER applicable_scope");
        }
        if (!in_array('applicable_product_ids', $cols, true)) {
            $db->exec("ALTER TABLE coupons ADD COLUMN applicable_product_ids TEXT NULL AFTER applicable_category_ids");
        }
    } catch (Exception $e) {
        // Ignore if table unavailable
    }
}

/**
 * Resolve effective Referral Discount percentage (0 - 100) for a product
 */
function getProductReferralDiscountPercent(?float $productCustomPct = null): float {
    if (getSetting('referral_discount_enabled', '1') !== '1') {
        return 0.0;
    }
    $pct = ($productCustomPct !== null)
        ? (float)$productCustomPct
        : (float)getSetting('referral_discount_percent', '10');
    return max(0.0, min(100.0, round($pct, 2)));
}

/**
 * Check if an active referral in session is valid and not a self-referral
 */
function isActiveReferralValid(): bool {
    if (getSetting('referral_discount_enabled', '1') !== '1') {
        return false;
    }
    if (empty($_SESSION['active_referral_code']) || empty($_SESSION['active_referrer_id'])) {
        return false;
    }
    $referrerId = (int)$_SESSION['active_referrer_id'];
    if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $referrerId) {
        return false;
    }
    return true;
}

function getCartSummary(): array {
    $items = getCartItems();
    $subtotal = 0.0;
    $itemCount = 0;

    foreach ($items as $item) {
        $subtotal += ((float)$item['sale_price'] * (int)$item['quantity']);
        $itemCount += (int)$item['quantity'];
    }

    // Check applied coupon
    $db = getDB();
    $cartId = getCartId();
    $stmt = $db->prepare("SELECT coupon_code FROM carts WHERE id = :cid");
    $stmt->execute(['cid' => $cartId]);
    $cart = $stmt->fetch();
    $couponCode = $cart['coupon_code'] ?? null;

    $couponDiscount = 0.0;
    $couponInfo = null;

    if ($couponCode && $subtotal > 0) {
        $userId = $_SESSION['user_id'] ?? null;
        $couponCheck = validateCoupon($couponCode, $subtotal, $userId, $items);
        if ($couponCheck['valid']) {
            $couponDiscount = (float)$couponCheck['discount'];
            $couponInfo = $couponCheck['coupon'];
        } else {
            // Remove invalid coupon from cart
            $stmtRem = $db->prepare("UPDATE carts SET coupon_code = NULL WHERE id = :cid");
            $stmtRem->execute(['cid' => $cartId]);
            $couponCode = null;
        }
    }

    // Check active referral discount (per-product override or global 0-100%)
    $referralDiscount = 0.0;
    $referralCode = null;
    if (isActiveReferralValid() && $subtotal > 0) {
        $referralCode = $_SESSION['active_referral_code'];
        foreach ($items as $item) {
            $customPct = ($item['referral_discount_percent'] !== null && $item['referral_discount_percent'] !== '')
                ? (float)$item['referral_discount_percent']
                : null;
            $effPct = getProductReferralDiscountPercent($customPct);
            if ($effPct > 0) {
                $lineTotal = (float)$item['sale_price'] * (int)$item['quantity'];
                $referralDiscount += round($lineTotal * ($effPct / 100.0), 2);
            }
        }
        $referralDiscount = round(min($subtotal, $referralDiscount), 2);
    }

    $couponDiscount = round($couponDiscount, 2);
    $discount = round(min($subtotal, $couponDiscount + $referralDiscount), 2);

    $shippingType = getSetting('shipping_type', 'paid_threshold');
    $shippingCharge = (float)getSetting('shipping_charge', '99.00');
    $freeShippingThreshold = (float)getSetting('free_shipping_threshold', '1999.00');

    if ($subtotal == 0) {
        $shipping = 0.0;
    } elseif ($shippingType === 'free') {
        $shipping = 0.0;
    } elseif ($shippingType === 'paid_flat') {
        $shipping = $shippingCharge;
    } else { // 'paid_threshold'
        if ($subtotal >= $freeShippingThreshold) {
            $shipping = 0.0;
        } else {
            $shipping = $shippingCharge;
        }
    }

    $taxable = max(0.0, $subtotal - $discount);
    $cgstRate = 6.0;
    $sgstRate = 6.0;
    $cgstAmount = round($taxable * ($cgstRate / 100), 2);
    $sgstAmount = round($taxable * ($sgstRate / 100), 2);
    $taxAmount = $cgstAmount + $sgstAmount;

    $grandTotal = max(0.0, $taxable + $taxAmount + $shipping);

    return [
        'items'             => $items,
        'item_count'        => $itemCount,
        'subtotal'          => $subtotal,
        'discount'          => $discount,
        'coupon_discount'   => $couponDiscount,
        'referral_discount' => $referralDiscount,
        'referral_code'     => $referralCode,
        'taxable'           => $taxable,
        'cgst_rate'         => $cgstRate,
        'cgst_amount'       => $cgstAmount,
        'sgst_rate'         => $sgstRate,
        'sgst_amount'       => $sgstAmount,
        'tax_amount'        => $taxAmount,
        'coupon_code'       => $couponCode,
        'coupon'            => $couponInfo,
        'shipping'          => $shipping,
        'shipping_type'     => $shippingType,
        'shipping_charge'   => $shippingCharge,
        'grand_total'       => $grandTotal,
        'free_shipping_at'  => $freeShippingThreshold
    ];
}

/**
 * Coupon Validator (Supports Storewide, Category-Wise & Product-Wise Rules)
 */
function validateCoupon(string $code, float $subtotal, ?int $userId = null, array $cartItems = []): array {
    ensureCouponScopeColumns();
    $db = getDB();
    $today = date('Y-m-d');
    $stmt = $db->prepare("SELECT * FROM coupons WHERE UPPER(code) = UPPER(:c) AND status = 'active' LIMIT 1");
    $stmt->execute(['c' => trim($code)]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        return ['valid' => false, 'message' => 'Invalid or expired coupon code.'];
    }

    if ($today < $coupon['start_date'] || $today > $coupon['expiry_date']) {
        return ['valid' => false, 'message' => 'Coupon code has expired.'];
    }

    if ($coupon['usage_limit'] !== null && $coupon['used_count'] >= $coupon['usage_limit']) {
        return ['valid' => false, 'message' => 'Coupon usage limit has been reached.'];
    }

    $scope = $coupon['applicable_scope'] ?? 'all';
    $eligibleSubtotal = $subtotal;

    if ($scope === 'categories' || $scope === 'products') {
        $items = !empty($cartItems) ? $cartItems : getCartItems();
        $eligibleSubtotal = 0.0;
        if ($scope === 'categories') {
            $allowedCats = array_map('intval', json_decode((string)($coupon['applicable_category_ids'] ?? '[]'), true) ?: []);
            foreach ($items as $it) {
                if (in_array((int)($it['category_id'] ?? 0), $allowedCats, true)) {
                    $eligibleSubtotal += ((float)$it['sale_price'] * (int)$it['quantity']);
                }
            }
            if ($eligibleSubtotal <= 0) {
                return ['valid' => false, 'message' => 'This coupon is only valid for selected categories (not in your cart).'];
            }
        } else {
            $allowedProds = array_map('intval', json_decode((string)($coupon['applicable_product_ids'] ?? '[]'), true) ?: []);
            foreach ($items as $it) {
                if (in_array((int)($it['product_id'] ?? 0), $allowedProds, true)) {
                    $eligibleSubtotal += ((float)$it['sale_price'] * (int)$it['quantity']);
                }
            }
            if ($eligibleSubtotal <= 0) {
                return ['valid' => false, 'message' => 'This coupon is only valid for selected products (not in your cart).'];
            }
        }
    }

    if ($eligibleSubtotal < (float)$coupon['min_order_amount']) {
        $scopeNote = $scope === 'all' ? 'Minimum order amount' : 'Minimum qualifying item(s) total';
        return [
            'valid'   => false,
            'message' => $scopeNote . ' for this coupon is ' . formatPrice($coupon['min_order_amount']) . '.'
        ];
    }

    if ($userId && $coupon['per_customer_limit']) {
        $stmtUsage = $db->prepare("SELECT COUNT(*) as count FROM coupon_usage WHERE coupon_id = :cid AND user_id = :uid");
        $stmtUsage->execute(['cid' => $coupon['id'], 'uid' => $userId]);
        $usage = $stmtUsage->fetch();
        if ($usage && (int)$usage['count'] >= (int)$coupon['per_customer_limit']) {
            return ['valid' => false, 'message' => 'You have already reached the maximum usage limit for this coupon.'];
        }
    }

    // Calculate discount strictly on eligible items subtotal
    if ($coupon['discount_type'] === 'percentage') {
        $disc = ($eligibleSubtotal * (float)$coupon['discount_value']) / 100.0;
        if (!empty($coupon['max_discount']) && (float)$coupon['max_discount'] > 0) {
            $disc = min($disc, (float)$coupon['max_discount']);
        }
    } else {
        $disc = (float)$coupon['discount_value'];
    }

    $disc = min($disc, $eligibleSubtotal);

    return [
        'valid'             => true,
        'discount'          => round($disc, 2),
        'eligible_subtotal' => round($eligibleSubtotal, 2),
        'coupon'            => $coupon,
        'message'           => 'Coupon applied successfully!'
    ];
}

/**
 * Detect when a POST multipart payload exceeded PHP's post_max_size limit,
 * leaving $_POST and $_FILES empty instead of submitting form fields.
 */
function detectPostSizeOverflow(): ?string {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return null;
    }
    if (!empty($_POST) || !empty($_FILES)) {
        return null;
    }
    $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength <= 0) {
        return null;
    }
    $rawLimit = trim((string)ini_get('post_max_size'));
    if ($rawLimit === '' || $rawLimit === '0') {
        return null;
    }
    $unit = strtolower(substr($rawLimit, -1));
    $bytes = (int)$rawLimit;
    if ($unit === 'g') {
        $bytes *= 1024 * 1024 * 1024;
    } elseif ($unit === 'm') {
        $bytes *= 1024 * 1024;
    } elseif ($unit === 'k') {
        $bytes *= 1024;
    }
    if ($bytes > 0 && $contentLength > $bytes) {
        return "Uploaded file(s) exceed server POST limit ({$rawLimit}). Please upload smaller images (under 15MB each).";
    }
    return null;
}

/**
 * File Upload Handler (Security Hardened)
 */
function uploadFile(array $file, string $subfolder, array $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'bmp']): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Invalid file upload payload.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errMessages = [
            UPLOAD_ERR_INI_SIZE   => 'Uploaded file exceeds server max file size (' . ini_get('upload_max_filesize') . ').',
            UPLOAD_ERR_FORM_SIZE  => 'Uploaded file exceeds the allowed form size limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE    => 'Please choose a file to upload.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary upload folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Server could not write the uploaded file to temporary storage.',
            UPLOAD_ERR_EXTENSION  => 'File upload was stopped by a PHP extension.',
        ];
        return [
            'success' => false,
            'error'   => $errMessages[$file['error']] ?? ('File upload error code: ' . $file['error']),
        ];
    }

    $tmpName = $file['tmp_name'] ?? '';
    if ($tmpName === '' || !is_file($tmpName)) {
        return ['success' => false, 'error' => 'Uploaded temporary file is missing.'];
    }

    // Limit to 15MB
    if ((int)($file['size'] ?? 0) > 15 * 1024 * 1024) {
        return ['success' => false, 'error' => 'File size exceeds the maximum 15MB limit.'];
    }

    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string)$finfo->file($tmpName));
    }
    if (($mime === '' || $mime === 'application/octet-stream') && function_exists('getimagesize')) {
        $imgInfo = @getimagesize($tmpName);
        if (!empty($imgInfo[2])) {
            $mime = strtolower((string)image_type_to_mime_type($imgInfo[2]));
        }
    }

    $allowedMimes = [
        'image/jpeg'      => 'jpg',
        'image/jpg'       => 'jpg',
        'image/pjpeg'     => 'jpg',
        'image/png'       => 'png',
        'image/x-png'     => 'png',
        'image/webp'      => 'webp',
        'image/gif'       => 'gif',
        'image/avif'      => 'avif',
        'image/bmp'       => 'bmp',
        'image/x-ms-bmp'  => 'bmp',
    ];

    if (!array_key_exists($mime, $allowedMimes)) {
        return ['success' => false, 'error' => 'Unsupported image format (' . ($mime ?: 'unknown') . '). Please upload JPG, PNG, WebP, GIF, AVIF, or BMP.'];
    }

    $ext = strtolower((string)pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedLower = array_map('strtolower', $allowedExtensions);
    if (!in_array($ext, $allowedLower, true)) {
        $ext = $allowedMimes[$mime];
    }

    $subClean = trim($subfolder, '/\\');
    $targetDir = __DIR__ . '/../uploads/' . $subClean;
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }

    $uniqueName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = $targetDir . '/' . $uniqueName;

    if (is_dir($targetDir) && is_writable($targetDir) && @move_uploaded_file($tmpName, $destination)) {
        return [
            'success'       => true,
            'relative_path' => 'uploads/' . $subClean . '/' . $uniqueName,
            'filename'      => $uniqueName
        ];
    }

    // Serverless read-only filesystem fallback (SQLite demo DB stores data URI cleanly in TEXT column)
    $isSqliteDemo = false;
    try {
        $isSqliteDemo = getDB()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    } catch (Throwable $e) {
        $isSqliteDemo = false;
    }

    if ($isSqliteDemo) {
        $rawBytes = @file_get_contents($tmpName);
        if ($rawBytes !== false && strlen($rawBytes) > 0) {
            if (extension_loaded('gd') && function_exists('imagecreatefromstring')) {
                $src = @imagecreatefromstring($rawBytes);
                if ($src !== false) {
                    $w = imagesx($src);
                    $h = imagesy($src);
                    $maxW = ($subClean === 'banners') ? 1280 : 900;
                    $dst = $src;
                    if ($w > $maxW && $w > 0 && $h > 0) {
                        $newH = max(1, (int)round($h * ($maxW / $w)));
                        $resized = imagecreatetruecolor($maxW, $newH);
                        imagealphablending($resized, false);
                        imagesavealpha($resized, true);
                        imagecopyresampled($resized, $src, 0, 0, 0, 0, $maxW, $newH, $w, $h);
                        $dst = $resized;
                    }
                    ob_start();
                    $outMime = ($ext === 'png' || $ext === 'webp') ? 'image/webp' : 'image/jpeg';
                    if ($outMime === 'image/webp' && function_exists('imagewebp')) {
                        imagewebp($dst, null, 82);
                    } else {
                        $outMime = 'image/jpeg';
                        imagejpeg($dst, null, 82);
                    }
                    $encoded = ob_get_clean();
                    if ($dst !== $src) {
                        imagedestroy($dst);
                    }
                    imagedestroy($src);
                    if ($encoded !== false && strlen($encoded) > 0) {
                        return [
                            'success'       => true,
                            'relative_path' => 'data:' . $outMime . ';base64,' . base64_encode($encoded),
                            'filename'      => $uniqueName
                        ];
                    }
                }
            }
            if (strlen($rawBytes) <= 1024 * 1024) {
                return [
                    'success'       => true,
                    'relative_path' => 'data:' . $mime . ';base64,' . base64_encode($rawBytes),
                    'filename'      => $uniqueName
                ];
            }
        }
    }

    return ['success' => false, 'error' => 'Failed to save uploaded file. Please ensure uploads/' . $subClean . ' is writable.'];
}

/**
 * Record Referral Click
 */
function recordReferralClick(string $refCode): void {
    if (empty($refCode)) return;
    $db = getDB();
    $stmt = $db->prepare("SELECT user_id FROM referral_codes WHERE code = :code LIMIT 1");
    $stmt->execute(['code' => trim($refCode)]);
    $ref = $stmt->fetch();
    if (!$ref) return;

    $referrerId = (int)$ref['user_id'];
    // Prevent self-referral click tracking if logged in
    if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $referrerId) {
        return;
    }

    // Save in session for registration attribution
    $_SESSION['active_referral_code'] = trim($refCode);
    $_SESSION['active_referrer_id'] = $referrerId;

    // Track click if not counted recently from this IP
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

    // Check duplicate click in last 1 hour
    $stmtCheck = $db->prepare("
        SELECT id FROM referral_clicks 
        WHERE referral_code = :c AND ip_address = :ip AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        LIMIT 1
    ");
    $stmtCheck->execute(['c' => trim($refCode), 'ip' => $ip]);
    if (!$stmtCheck->fetch()) {
        $stmtIns = $db->prepare("INSERT INTO referral_clicks (referral_code, referrer_user_id, ip_address, user_agent) VALUES (:c, :rid, :ip, :ua)");
        $stmtIns->execute(['c' => trim($refCode), 'rid' => $referrerId, 'ip' => $ip, 'ua' => substr($ua, 0, 500)]);
    }
}

/**
 * Render Reusable Premium Product Card
 * Complies strictly with NS Prime Sports UI/UX guidelines:
 * - Card Background: #1E2023, Border: #303236
 * - Image container: object-fit: contain, centered, no logo replacement
 * - Consistent dimensions & title truncation
 * - Details outlined button with eye icon
 * - Add to Cart red button with cart icon
 * - Both buttons aligned at the bottom
 */
function renderProductCard(array $product): void {
    $disc = 0;
    if (!empty($product['regular_price']) && !empty($product['sale_price']) && $product['regular_price'] > $product['sale_price']) {
        $disc = round((($product['regular_price'] - $product['sale_price']) / $product['regular_price']) * 100);
    }
    $rating = !empty($product['rating_cache']) ? (float)$product['rating_cache'] : 5.0;
    $reviewsCount = !empty($product['reviews_count']) ? (int)$product['reviews_count'] : 0;
    $detailUrl = base_url('product-details.php?id=' . $product['id']);
    ?>
    <div class="ns-product-card h-100">
        <?php if ($disc > 0): ?>
            <span class="ns-badge-discount" title="<?= $disc ?>% Off">Sale! -<?= $disc ?>%</span>
        <?php endif; ?>

        <a href="<?= $detailUrl ?>" class="ns-product-img-wrapper" title="<?= e($product['name']) ?>">
            <img src="<?= upload_url($product['primary_image']) ?>" alt="<?= e($product['name']) ?>" class="ns-product-img" loading="lazy">
        </a>

        <div class="ns-product-body">
            <div class="ns-product-category text-uppercase"><?= e($product['category_name'] ?? 'Cricket Gear') ?></div>
            <a href="<?= $detailUrl ?>" class="ns-product-title" title="<?= e($product['name']) ?>">
                <?= e($product['name']) ?>
            </a>

            <div class="ns-product-rating">
                <span class="text-ns-star"><i class="fas fa-star"></i> <?= number_format($rating, 1) ?></span>
                <span class="ns-review-count">(<?= $reviewsCount ?>)</span>
            </div>

            <div class="ns-product-price-row">
                <span class="ns-sale-price"><?= formatPrice($product['sale_price']) ?></span>
                <?php if (!empty($product['regular_price']) && $product['regular_price'] > $product['sale_price']): ?>
                    <span class="ns-regular-price"><?= formatPrice($product['regular_price']) ?></span>
                <?php endif; ?>
            </div>

            <div class="ns-card-actions mt-auto">
                <a href="<?= $detailUrl ?>" class="btn btn-outline-ns btn-sm flex-fill" title="View details">
                    <i class="fas fa-eye me-1"></i> Details
                </a>
                <button type="button" class="btn btn-ns-red btn-sm btn-add-to-cart flex-fill" data-product-id="<?= $product['id'] ?>" title="Add to Cart">
                    <i class="fas fa-cart-shopping me-1"></i> Add to Cart
                </button>
            </div>
        </div>
    </div>
    <?php
}

// SEO & GEO Helpers
require_once __DIR__ . '/seo.php';
