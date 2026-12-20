<?php
/**
 * NS Prime Sports - Global Header
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

// Capture referral parameter anywhere on site
if (!empty($_GET['ref'])) {
    recordReferralClick($_GET['ref']);
}

$siteName = getSetting('site_name', 'NS Prime Sports');
$pageTitle = isset($pageTitle) ? $pageTitle . ' | ' . $siteName : $siteName . ' - The Ultimate Arena of Authentic Sports Gear';
$defaultMetaDesc = getSetting('seo_default_description', 'Shop premium Grade 1+ English Willow cricket bats, Kashmir Willow bats, protective batting gear, match leather balls, and sports kit bags at NS Prime Sports. Pan-India delivery & GST billing.');
$metaDescription = isset($metaDescription) && trim($metaDescription) !== '' ? trim($metaDescription) : $defaultMetaDesc;
$metaKeywords = isset($metaKeywords) && trim($metaKeywords) !== ''
    ? trim($metaKeywords)
    : getSetting('seo_default_keywords', 'cricket bats, English willow bat, Kashmir willow bat, batting pads, batting gloves, cricket helmet, leather cricket ball, NS Prime Sports, Ghaziabad cricket store');
$reqUri = $_SERVER['REQUEST_URI'] ?? '';
$isPrivateArea = (strpos($reqUri, '/user/') !== false || strpos($reqUri, '/checkout/') !== false);
$metaRobots = isset($metaRobots) && trim($metaRobots) !== ''
    ? trim($metaRobots)
    : ($isPrivateArea ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1');
$canonicalUrl = isset($canonicalUrl) && trim($canonicalUrl) !== '' ? trim($canonicalUrl) : getCurrentCanonicalUrl();
$ogUrl = isset($ogUrl) && trim($ogUrl) !== '' ? trim($ogUrl) : (function_exists('getCurrentLiveRequestUrl') ? getCurrentLiveRequestUrl() : $canonicalUrl);
$ogType = isset($ogType) && trim($ogType) !== '' ? trim($ogType) : 'website';
$preferredOgImage = isset($ogImage) && trim($ogImage) !== '' ? trim($ogImage) : null;
$ogImageMeta = getSocialShareImageMeta($preferredOgImage);
$ogImage = $ogImageMeta['url'];
$googleVerification = trim(getSetting('seo_google_verification', ''));
$cartCount = getCartCount();
$user = getLoggedInUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <meta name="keywords" content="<?= e($metaKeywords) ?>">
    <meta name="robots" content="<?= e($metaRobots) ?>">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <?php if (!empty($googleVerification)): ?>
        <meta name="google-site-verification" content="<?= e($googleVerification) ?>">
    <?php endif; ?>

    <!-- Open Graph / Social Sharing (WhatsApp, Facebook, LinkedIn) -->
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:url" content="<?= e($ogUrl) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php if (str_starts_with($ogImage, 'https://')): ?>
        <meta property="og:image:secure_url" content="<?= e($ogImage) ?>">
    <?php endif; ?>
    <meta property="og:image:type" content="<?= e($ogImageMeta['type']) ?>">
    <meta property="og:image:width" content="<?= (int)$ogImageMeta['width'] ?>">
    <meta property="og:image:height" content="<?= (int)$ogImageMeta['height'] ?>">
    <meta property="og:image:alt" content="<?= e($pageTitle) ?>">
    <meta property="og:locale" content="en_IN">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e($metaDescription) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">
    <meta name="twitter:image:alt" content="<?= e($pageTitle) ?>">

    <?php if (!empty($jsonLdBlocks) && is_array($jsonLdBlocks)): ?>
        <?php foreach ($jsonLdBlocks as $ldBlock): ?>
            <?php if (!empty($ldBlock) && is_array($ldBlock)): ?>
                <script type="application/ld+json"><?= json_encode($ldBlock, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= e(getBrandLogoUrl()) ?>">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Rajdhani:wght@600;700&family=Rubik:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">

    <!-- Custom NS Prime Sports CSS -->
    <link rel="stylesheet" href="<?= asset_url('css/style.css') ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: time() ?>">

    <script>
        window.NS_BASE_URL = '<?= base_url() ?>';
    </script>
</head>
<body class="ns-storefront">
    <!-- Top Announcement Bar -->
    <?php
        $topShipType = getSetting('shipping_type', 'paid_threshold');
        if ($topShipType === 'free') {
            $topShipText = 'Free shipping on all orders';
        } elseif ($topShipType === 'paid_flat') {
            $topShipText = 'Express Pan-India delivery at ' . formatPrice(getSetting('shipping_charge', '99'));
        } else {
            $topShipText = 'Free shipping on all orders above ' . formatPrice(getSetting('free_shipping_threshold', '1999'));
        }

        $topPromoSetting = trim(getSetting('topbar_promo_coupon', 'WELCOME10'));
        $topActiveCoupon = null;
        if ($topPromoSetting !== '' && strtoupper($topPromoSetting) !== 'NONE') {
            try {
                $dbTop = getDB();
                $stmtTopC = $dbTop->prepare("SELECT code FROM coupons WHERE UPPER(code) = UPPER(:c) AND status = 'active' AND start_date <= CURDATE() AND expiry_date >= CURDATE() LIMIT 1");
                $stmtTopC->execute(['c' => $topPromoSetting]);
                $topActiveCoupon = $stmtTopC->fetch();
            } catch (Exception $e) {
                $topActiveCoupon = null;
            }
        }
    ?>
    <div class="ns-topbar d-none d-md-block">
        <div class="container-fluid px-3 px-md-4 px-xl-5 d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-truck-fast text-ns-red me-2"></i>
                <span><?= $topShipText ?><?php if ($topActiveCoupon): ?> | Use code <strong class="text-white notranslate"><?= e($topActiveCoupon['code']) ?></strong><?php endif; ?></span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span><i class="fas fa-phone text-ns-red me-1"></i> <?= e(getSetting('contact_phone', '+91 9899872515 | +91 7678331905')) ?></span>
                <span class="text-secondary">|</span>
                <a href="<?= base_url('track-order.php') ?>" class="text-decoration-none text-light small"><i class="fas fa-location-dot text-ns-red me-1"></i> Track Order</a>
            </div>
        </div>
    </div>
