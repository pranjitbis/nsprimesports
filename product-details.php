<?php
/**
 * NS Prime Sports - Amazon-Inspired Product Details Page
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$db = getDB();
$productId = (int)($_GET['id'] ?? 0);

// Fetch product details
$stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.id = :id AND p.status = 'active'
    LIMIT 1
");
$stmt->execute(['id' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    $pageTitle = "Product Not Found";
    $metaRobots = "noindex, nofollow";
    require_once __DIR__ . '/includes/header.php';
    require_once __DIR__ . '/includes/navbar.php';
    echo "<main class='container py-5 text-center'><div class='alert alert-warning my-5'><h4>Product Not Found</h4><p>The sports product you are looking for does not exist or has been removed.</p><a href='" . base_url('products.php') . "' class='btn btn-ns-red'>Back to Catalog</a></div></main>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $product['name'] . " (" . $product['category_name'] . ")";
$user = getLoggedInUser();

// Fetch product gallery images
$stmtImgs = $db->prepare("SELECT * FROM product_images WHERE product_id = :pid ORDER BY is_primary DESC, display_order ASC");
$stmtImgs->execute(['pid' => $productId]);
$images = $stmtImgs->fetchAll();

// If no gallery images, use primary_image as fallback
if (empty($images) && !empty($product['primary_image'])) {
    $images = [['image_path' => $product['primary_image'], 'is_primary' => 1]];
}

// Review sorting parameter
$reviewSort = $_GET['review_sort'] ?? 'recent';
$sortSql = 'pr.id DESC';
if ($reviewSort === 'highest') {
    $sortSql = 'pr.rating DESC, pr.id DESC';
} elseif ($reviewSort === 'lowest') {
    $sortSql = 'pr.rating ASC, pr.id DESC';
}

// Fetch approved reviews, plus recent review submitted in this session
$recentReviewId = (int)($_SESSION['last_submitted_review_id'] ?? 0);
$currentUserId = isUserLoggedIn() ? (int)$_SESSION['user_id'] : (isAdminLoggedIn() ? 999 : 0);

$whereRev = "pr.product_id = :pid AND (pr.status = 'approved'";
$paramsRev = ['pid' => $productId];

if ($recentReviewId > 0) {
    $whereRev .= " OR pr.id = :rec_id";
    $paramsRev['rec_id'] = $recentReviewId;
}
if ($currentUserId > 0) {
    $whereRev .= " OR pr.user_id = :cur_uid";
    $paramsRev['cur_uid'] = $currentUserId;
}
$whereRev .= ")";

$stmtRev = $db->prepare("
    SELECT pr.*, COALESCE(u.full_name, 'Sports Player') as reviewer_name
    FROM product_reviews pr
    LEFT JOIN users u ON pr.user_id = u.id
    WHERE {$whereRev}
    ORDER BY {$sortSql}
");
$stmtRev->execute($paramsRev);
$reviews = $stmtRev->fetchAll();

// Rating breakdown calculations
$ratingCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$totalReviews = count($reviews);
$sumRating = 0;
foreach ($reviews as $r) {
    $val = (int)$r['rating'];
    if (isset($ratingCounts[$val])) {
        $ratingCounts[$val]++;
    }
    $sumRating += $val;
}
$avgRating = $totalReviews > 0 ? round($sumRating / $totalReviews, 1) : (float)$product['rating_cache'];

// Handle Review Submission (Open to Customers, Admins & Guest Sports Players)
$reviewError = '';
$reviewSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    try {
        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
            throw new Exception('Security token expired or invalid. Please refresh the page and try again.');
        }

        $rating = (int)($_POST['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) {
            throw new Exception('Please select a rating from 1 to 5 stars before submitting.');
        }

        $title = trim($_POST['review_title'] ?? '');
        $text = trim($_POST['review_text'] ?? '');

        if (empty($title)) {
            throw new Exception('Please enter a review headline / title.');
        }
        if (empty($text)) {
            throw new Exception('Please write your detailed product review experience.');
        }

        // Determine reviewer identity
        $revUserId = 0;
        $revAuthorName = '';
        if (isUserLoggedIn()) {
            $revUserId = (int)$_SESSION['user_id'];
            $revAuthorName = $user['full_name'] ?? 'Customer';
        } elseif (isAdminLoggedIn()) {
            $revUserId = 999; // Super Admin user ID
            $revAuthorName = 'Super Admin';
        } else {
            $guestName = trim($_POST['reviewer_name'] ?? '');
            $guestEmail = trim($_POST['reviewer_email'] ?? '');
            if (empty($guestName)) {
                throw new Exception('Please enter your full name.');
            }
            if (empty($guestEmail) || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Please enter a valid email address.');
            }
            $revAuthorName = $guestName;

            // Look up user by email or create
            $stmtU = $db->prepare("SELECT id FROM users WHERE email = :em LIMIT 1");
            $stmtU->execute(['em' => $guestEmail]);
            $uRow = $stmtU->fetch();
            if ($uRow) {
                $revUserId = (int)$uRow['id'];
            } else {
                $stmtNewU = $db->prepare("
                    INSERT INTO users (full_name, email, mobile, password, status)
                    VALUES (:fn, :em, '9876543210', :pw, 'active')
                ");
                $stmtNewU->execute([
                    'fn' => $guestName,
                    'em' => $guestEmail,
                    'pw' => password_hash('Player@' . time(), PASSWORD_DEFAULT)
                ]);
                $revUserId = (int)$db->lastInsertId();
            }
        }

        $uploadedReviewImages = [];
        // Support multi-image upload (up to 4 equipment photos)
        if (!empty($_FILES['review_images']['name']) && is_array($_FILES['review_images']['name'])) {
            $totalSelected = count($_FILES['review_images']['name']);
            for ($i = 0; $i < min($totalSelected, 4); $i++) {
                if (empty($_FILES['review_images']['name'][$i])) continue;
                if ($_FILES['review_images']['error'][$i] !== UPLOAD_ERR_OK) continue;

                $singleFile = [
                    'name'     => $_FILES['review_images']['name'][$i],
                    'type'     => $_FILES['review_images']['type'][$i] ?? '',
                    'tmp_name' => $_FILES['review_images']['tmp_name'][$i],
                    'error'    => $_FILES['review_images']['error'][$i],
                    'size'     => $_FILES['review_images']['size'][$i]
                ];
                $upRes = uploadFile($singleFile, 'reviews');
                if ($upRes['success']) {
                    $uploadedReviewImages[] = $upRes['relative_path'];
                }
            }
        } elseif (!empty($_FILES['review_image']['name'])) {
            $upRes = uploadFile($_FILES['review_image'], 'reviews');
            if ($upRes['success']) {
                $uploadedReviewImages[] = $upRes['relative_path'];
            }
        }

        $reviewImgValue = !empty($uploadedReviewImages) ? json_encode($uploadedReviewImages) : null;

        // Status is strictly 'pending' so it appears in Super Admin for approval!
        $newStatus = 'pending';

        $stmtInsRev = $db->prepare("
            INSERT INTO product_reviews (product_id, user_id, rating, review_title, review_text, review_image, is_verified_purchase, status, created_at)
            VALUES (:pid, :uid, :r, :title, :txt, :img, 1, :stat, NOW())
        ");
        $stmtInsRev->execute([
            'pid'   => $productId,
            'uid'   => $revUserId,
            'r'     => $rating,
            'title' => $title,
            'txt'   => $text,
            'img'   => $reviewImgValue,
            'stat'  => $newStatus
        ]);
        $newRevId = (int)$db->lastInsertId();
        $_SESSION['last_submitted_review_id'] = $newRevId;

        $successMsg = 'Review submitted successfully! Your review has been sent to Super Admin for approval and will appear publicly once approved.';
        $_SESSION['review_submitted_msg'] = $successMsg;

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'status'  => 'pending',
                'message' => $successMsg,
                'review_id' => $newRevId
            ]);
            exit;
        }

        header("Location: " . base_url("product-details.php?id=" . $productId . "#reviews"));
        exit;

    } catch (Exception $e) {
        $reviewError = $e->getMessage();
        $_SESSION['review_submitted_err'] = $reviewError;

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => $reviewError
            ]);
            exit;
        }
    }
}

// Related products in same category
$stmtRelated = $db->prepare("
    SELECT * FROM products 
    WHERE category_id = :cid AND id != :pid AND status = 'active' 
    LIMIT 4
");
$stmtRelated->execute(['cid' => $product['category_id'], 'pid' => $productId]);
$related = $stmtRelated->fetchAll();

// Build Rich Product SEO Metadata & Schema.org JSON-LD
$seoBase = getSeoBaseUrl();
$productCanonical = $seoBase . '/product-details.php?id=' . (int)$product['id'];
$canonicalUrl = $productCanonical;
$ogType = 'product';
$primaryImgUrl = !empty($images[0]['image_path']) ? upload_url($images[0]['image_path']) : upload_url($product['primary_image']);
$ogImage = $primaryImgUrl;

$shortClean = trim(preg_replace('/\s+/', ' ', strip_tags((string)($product['short_description'] ?: $product['description']))));
if (strlen($shortClean) > 155) {
    $shortClean = substr($shortClean, 0, 152) . '...';
}
$metaDescription = "Buy {$product['name']} (SKU: {$product['sku']}) at INR " . number_format((float)$product['sale_price'], 2) . " on NS Prime Sports. {$shortClean}";
$metaKeywords = "{$product['name']}, {$product['category_name']}, {$product['sku']}, buy cricket gear India, NS Prime Sports";

$galleryUrls = [];
foreach ($images as $gImg) {
    if (!empty($gImg['image_path'])) {
        $galleryUrls[] = upload_url($gImg['image_path']);
    }
}
if (empty($galleryUrls)) {
    $galleryUrls[] = $primaryImgUrl;
}

$productSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product['name'],
    'sku' => $product['sku'],
    'image' => $galleryUrls,
    'description' => trim(strip_tags((string)($product['description'] ?: $product['short_description']))),
    'category' => $product['category_name'],
    'brand' => [
        '@type' => 'Brand',
        'name' => 'NS Prime Sports'
    ],
    'offers' => [
        '@type' => 'Offer',
        'url' => $productCanonical,
        'priceCurrency' => 'INR',
        'price' => number_format((float)$product['sale_price'], 2, '.', ''),
        'availability' => ((int)$product['stock_quantity'] > 0) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'itemCondition' => 'https://schema.org/NewCondition',
        'seller' => [
            '@type' => 'Organization',
            'name' => 'NS Prime Sports'
        ]
    ]
];

if ($totalReviews > 0) {
    $productSchema['aggregateRating'] = [
        '@type' => 'AggregateRating',
        'ratingValue' => number_format((float)$avgRating, 1),
        'reviewCount' => (int)$totalReviews,
        'bestRating' => '5',
        'worstRating' => '1'
    ];
    $schemaReviews = [];
    foreach (array_slice($reviews, 0, 5) as $sr) {
        if (($sr['status'] ?? '') !== 'approved') continue;
        $schemaReviews[] = [
            '@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => $sr['reviewer_name'] ?? 'Verified Player'],
            'datePublished' => date('Y-m-d', strtotime($sr['created_at'] ?? 'now')),
            'reviewBody' => $sr['review_text'] ?? '',
            'name' => $sr['review_title'] ?? '',
            'reviewRating' => [
                '@type' => 'Rating',
                'ratingValue' => (int)$sr['rating'],
                'bestRating' => 5,
                'worstRating' => 1
            ]
        ];
    }
    if (!empty($schemaReviews)) {
        $productSchema['review'] = $schemaReviews;
    }
}

$productFaqs = [
    [
        'q' => "Is {$product['name']} 100% authentic and eligible for GST invoicing?",
        'a' => "Yes. {$product['name']} (SKU: {$product['sku']}) is supplied directly by NS Prime Sports (GSTIN: 09AIZPG1519P2ZF) with an official authenticity seal and downloadable PDF Tax Invoice."
    ],
    [
        'q' => "What is the price and delivery timeline for {$product['name']}?",
        'a' => "{$product['name']} is priced at INR " . number_format((float)$product['sale_price'], 2) . " inclusive of GST. Orders ship within 24–48 hours with 3–5 days express Pan-India delivery and live AWB tracking."
    ],
    [
        'q' => 'What is the replacement and cricket bat warranty policy?',
        'a' => 'NS Prime Sports Pvt. Ltd. has no return/refund policy. Eligible unused products qualify for a 10-day replacement policy in original undamaged packaging; for cricket bats, only bat handle repair or replacement applies.'
    ]
];

$jsonLdBlocks = [
    $productSchema,
    buildBreadcrumbSchema([
        ['name' => 'Home', 'url' => $seoBase . '/'],
        ['name' => 'Products', 'url' => $seoBase . '/products.php'],
        ['name' => $product['category_name'], 'url' => $seoBase . '/products.php?category=' . urlencode($product['category_slug'])],
        ['name' => $product['name'], 'url' => $productCanonical]
    ]),
    buildFaqSchema($productFaqs)
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-3 mb-md-4">
            <ol class="breadcrumb small ns-pdp-breadcrumb flex-nowrap overflow-auto mb-0 pb-1">
                <li class="breadcrumb-item flex-shrink-0"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item flex-shrink-0"><a href="<?= base_url('products.php') ?>" class="text-secondary text-decoration-none">Products</a></li>
                <li class="breadcrumb-item flex-shrink-0"><a href="<?= base_url('products.php?category=' . urlencode($product['category_slug'])) ?>" class="text-secondary text-decoration-none"><?= e($product['category_name']) ?></a></li>
                <li class="breadcrumb-item active text-ns-red text-truncate" aria-current="page"><?= e($product['name']) ?></li>
            </ol>
        </nav>

        <?= displayFlash() ?>

        <?php if ($reviewError): ?>
            <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($reviewError) ?></div>
        <?php endif; ?>

        <!-- Pro Athletic Product Details Main Section -->
        <div class="ns-pdp-shell bg-ns-card border-ns-dark rounded-4 p-3 p-md-4 mb-4 mb-md-5">
            <div class="row g-3 g-lg-4 align-items-start">
                <!-- Col 1: Product Image Gallery -->
                <div class="col-lg-6">
                    <div class="ns-gallery-main" id="galleryContainer" data-bs-toggle="modal" data-bs-target="#zoomModal" title="Click to view full zoom">
                        <?php $mainImgSrc = !empty($images[0]['image_path']) ? upload_url($images[0]['image_path']) : upload_url($product['primary_image']); ?>
                        <img src="<?= $mainImgSrc ?>" alt="<?= e($product['name']) ?>" id="mainGalleryImg">
                        <span class="ns-pdp-zoom-chip">
                            <i class="fas fa-expand"></i>
                            <span class="d-none d-sm-inline ms-1">Zoom</span>
                        </span>
                    </div>

                    <!-- Thumbnails Strip -->
                    <?php if (count($images) > 1): ?>
                        <div class="ns-gallery-thumbs">
                            <?php foreach ($images as $idx => $img): ?>
                                <div class="ns-thumb-item <?= $idx === 0 ? 'active' : '' ?>" data-full-img="<?= upload_url($img['image_path']) ?>">
                                    <img src="<?= upload_url($img['image_path']) ?>" alt="Thumbnail <?= $idx + 1 ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Col 2: Product Specifications & Actions -->
                <div class="col-lg-6 d-flex flex-column">
                    <!-- Category & SKU Meta Row -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <span class="ns-pdp-cat-chip">
                            <?= e($product['category_name']) ?>
                        </span>
                        <span class="ns-pdp-sku-chip">SKU: <strong><?= e($product['sku']) ?></strong></span>
                    </div>

                    <h1 class="ns-pdp-title text-white fw-bold mb-2"><?= e($product['name']) ?></h1>

                    <!-- Star Ratings Summary -->
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <a href="#reviews" class="ns-pdp-rating-pill text-decoration-none">
                            <i class="fas fa-star text-ns-star"></i>
                            <span class="fw-bold text-white"><?= number_format($avgRating, 1) ?></span>
                            <span class="text-secondary small">(<?= $totalReviews ?> <?= $totalReviews === 1 ? 'Review' : 'Reviews' ?>)</span>
                        </a>
                        <span class="text-secondary small"><i class="fas fa-award text-ns-red me-1"></i> Match Grade Certified</span>
                    </div>

                    <!-- Elevated Pricing Card -->
                    <?php 
                        $discPercent = 0;
                        $savings = 0;
                        if ($product['regular_price'] > $product['sale_price']) {
                            $discPercent = round((($product['regular_price'] - $product['sale_price']) / $product['regular_price']) * 100);
                            $savings = $product['regular_price'] - $product['sale_price'];
                        }
                        $prodRefCustom = ($product['referral_discount_percent'] !== null && $product['referral_discount_percent'] !== '')
                            ? (float)$product['referral_discount_percent']
                            : null;
                        $prodRefPct = getProductReferralDiscountPercent($prodRefCustom);
                        $hasActiveRef = isActiveReferralValid() && $prodRefPct > 0;
                        $refDiscountedPrice = $hasActiveRef ? max(0.0, round((float)$product['sale_price'] * (1 - ($prodRefPct / 100)), 2)) : (float)$product['sale_price'];
                    ?>
                    <div class="ns-pdp-price-box mb-3">
                        <div class="d-flex flex-wrap align-items-baseline gap-2 gap-sm-3">
                            <span class="ns-pdp-price font-display"><?= formatPrice($product['sale_price']) ?></span>
                            <?php if ($product['regular_price'] > $product['sale_price']): ?>
                                <span class="ns-pdp-mrp"><?= formatPrice($product['regular_price']) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($product['regular_price'] > $product['sale_price']): ?>
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                <span class="ns-pdp-disc-pill"><i class="fas fa-bolt me-1"></i> <?= $discPercent ?>% OFF</span>
                                <span class="ns-pdp-save-pill">Save <?= formatPrice($savings) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($hasActiveRef): ?>
                            <div class="ns-pdp-ref-applied mt-2">
                                <span class="badge bg-ns-red fw-bold"><i class="fas fa-gift me-1"></i> REFERRAL APPLIED</span>
                                <span class="small text-white">Extra <strong><?= rtrim(rtrim(number_format($prodRefPct, 2), '0'), '.') ?>% OFF</strong> (<span class="font-monospace"><?= e($_SESSION['active_referral_code']) ?></span>) &rarr; Effective: <strong class="text-white"><?= formatPrice($refDiscountedPrice) ?></strong></span>
                            </div>
                        <?php endif; ?>
                        <div class="ns-pdp-tax-note mt-2">
                            <i class="fas fa-shield-halved text-ns-red me-1"></i> Inclusive of all taxes &amp; GST &bull; 100% Genuine Cleft
                        </div>
                    </div>

                    <!-- Short Description -->
                    <p class="ns-pdp-short-desc mb-3">
                        <?= nl2br(e($product['short_description'])) ?>
                    </p>

                    <!-- Availability & Quantity Purchase Dock -->
                    <div class="ns-pdp-buy-dock mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2 <?= $product['stock_quantity'] > 0 ? 'mb-3' : '' ?>">
                            <?php if ($product['stock_quantity'] > 0): ?>
                                <div class="d-flex align-items-center gap-2">
                                    <label for="productQty" class="small text-secondary fw-bold text-uppercase mb-0" style="letter-spacing: 0.6px;">Qty</label>
                                    <div class="ns-qty-group">
                                        <button type="button" class="ns-qty-btn ns-qty-minus" aria-label="Decrease quantity"><i class="fas fa-minus"></i></button>
                                        <input type="number" id="productQty" inputmode="numeric" class="ns-qty-input" value="1" min="1" max="<?= (int)$product['stock_quantity'] ?>" readonly>
                                        <button type="button" class="ns-qty-btn ns-qty-plus" aria-label="Increase quantity"><i class="fas fa-plus"></i></button>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div>
                                <?php if ($product['stock_quantity'] > 5): ?>
                                    <span class="ns-pdp-stock-pill">
                                        <i class="fas fa-check-circle text-ns-red"></i> In Stock
                                    </span>
                                <?php elseif ($product['stock_quantity'] > 0): ?>
                                    <span class="ns-pdp-stock-pill">
                                        <i class="fas fa-bolt text-ns-red"></i> Limited Stock
                                    </span>
                                <?php else: ?>
                                    <span class="ns-pdp-stock-pill ns-pdp-stock-out">
                                        <i class="fas fa-times-circle"></i> Out of Stock
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($product['stock_quantity'] > 0): ?>
                            <div class="ns-pdp-cta-grid">
                                <button type="button" class="btn ns-pdp-btn-cart btn-add-to-cart" data-product-id="<?= $product['id'] ?>">
                                    <i class="fas fa-cart-shopping"></i>
                                    <span>Add to Cart</span>
                                </button>
                                <button type="button" class="btn btn-ns-red ns-pdp-btn-buy btn-buy-now" data-product-id="<?= $product['id'] ?>">
                                    <i class="fas fa-bolt"></i>
                                    <span>Buy Now</span>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Refer & Save Product Share Card -->
                    <?php if (getSetting('referral_discount_enabled', '1') === '1' && $prodRefPct > 0): ?>
                        <div class="ns-pdp-ref-card mb-3">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="ns-pdp-ref-icon"><i class="fas fa-share-nodes"></i></span>
                                    <span class="fw-bold text-white small" style="line-height: 1.3;">
                                        Refer &amp; Give <span class="text-ns-red"><?= rtrim(rtrim(number_format($prodRefPct, 2), '0'), '.') ?>% OFF</span>
                                    </span>
                                </div>
                                <span class="ns-pdp-ref-tag">REFERRAL</span>
                            </div>

                            <?php if (!empty($user) && !empty($user['referral_code'])): ?>
                                <?php $prodRefUrl = base_url('product-details.php?id=' . $product['id'] . '&ref=' . urlencode($user['referral_code'])); ?>
                                <div class="ns-pdp-ref-copy-row mb-2">
                                    <input type="text" class="form-control form-control-ns font-monospace text-light" id="prodRefLinkInput" value="<?= e($prodRefUrl) ?>" readonly aria-label="Product referral link">
                                    <button type="button" class="btn ns-pdp-ref-copy-btn" onclick="var b=this; navigator.clipboard.writeText(document.getElementById('prodRefLinkInput').value); b.innerHTML='<i class=\'fas fa-check me-1\'></i> Copied'; setTimeout(function(){ b.innerHTML='<i class=\'fas fa-copy me-1\'></i> Copy'; }, 1800); showToast('Product referral link copied! Friends get <?= rtrim(rtrim(number_format($prodRefPct, 2), '0'), '.') ?>% off.', 'success');">
                                        <i class="fas fa-copy me-1"></i> Copy
                                    </button>
                                </div>
                                <div class="ns-pdp-share-grid">
                                    <a href="https://api.whatsapp.com/send?text=<?= urlencode("Check out " . $product['name'] . " on NS Prime Sports & get " . rtrim(rtrim(number_format($prodRefPct, 2), '0'), '.') . "% Referral Discount: " . $prodRefUrl) ?>" target="_blank" rel="noopener" class="ns-pdp-share-btn ns-share-wa">
                                        <i class="fab fa-whatsapp"></i>
                                        <span>WhatsApp</span>
                                    </a>
                                    <a href="https://t.me/share/url?url=<?= urlencode($prodRefUrl) ?>&text=<?= urlencode("Get " . rtrim(rtrim(number_format($prodRefPct, 2), '0'), '.') . "% OFF on " . $product['name'] . "!") ?>" target="_blank" rel="noopener" class="ns-pdp-share-btn ns-share-tg">
                                        <i class="fab fa-telegram"></i>
                                        <span>Telegram</span>
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                                    <span class="text-secondary small" style="line-height: 1.4;">Sign in to unlock your personal <?= rtrim(rtrim(number_format($prodRefPct, 2), '0'), '.') ?>% friend referral link.</span>
                                    <a href="<?= base_url('login.php') ?>" class="btn ns-pdp-login-ref-btn">
                                        <i class="fas fa-arrow-right-to-bracket me-1"></i> Login to Refer
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Bento Trust Guarantees -->
                    <div class="ns-pdp-trust-grid mt-auto">
                        <div class="ns-pdp-trust-tile">
                            <span class="ns-pdp-trust-icon"><i class="fas fa-shield-halved"></i></span>
                            <div class="min-w-0">
                                <div class="ns-pdp-trust-title">100% Genuine</div>
                                <div class="ns-pdp-trust-sub">Brand Certified Gear</div>
                            </div>
                        </div>
                        <div class="ns-pdp-trust-tile">
                            <span class="ns-pdp-trust-icon"><i class="fas fa-lock"></i></span>
                            <div class="min-w-0">
                                <div class="ns-pdp-trust-title">100% Prepaid Safe</div>
                                <div class="ns-pdp-trust-sub">UPI, Cards &amp; Razorpay</div>
                            </div>
                        </div>
                        <div class="ns-pdp-trust-tile">
                            <span class="ns-pdp-trust-icon"><i class="fas fa-truck-fast"></i></span>
                            <div class="min-w-0">
                                <div class="ns-pdp-trust-title">Express Transit</div>
                                <div class="ns-pdp-trust-sub">3&ndash;5 Days Pan-India</div>
                            </div>
                        </div>
                        <div class="ns-pdp-trust-tile">
                            <span class="ns-pdp-trust-icon"><i class="fas fa-rotate-left"></i></span>
                            <div class="min-w-0">
                                <div class="ns-pdp-trust-title">10-Day Replace</div>
                                <div class="ns-pdp-trust-sub">Bats: Handle Repair</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Full Description & Specifications Tabs -->
        <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-5">
            <ul class="nav nav-tabs border-ns-dark" id="productTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc" type="button" role="tab">
                        <i class="fas fa-file-lines me-2 text-ns-red"></i> Detailed Description
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="specs-tab" data-bs-toggle="tab" data-bs-target="#specs" type="button" role="tab">
                        <i class="fas fa-list-check me-2 text-ns-red"></i> Specifications & Care
                    </button>
                </li>
            </ul>
            <div class="tab-content p-4" id="productTabContent">
                <div class="tab-pane fade show active text-secondary" id="desc" role="tabpanel">
                    <div class="lead text-light mb-3"><?= e($product['name']) ?></div>
                    <p style="line-height: 1.8; font-size: 15px;">
                        <?= nl2br(e($product['description'] ?: $product['short_description'])) ?>
                    </p>
                </div>
                <div class="tab-pane fade text-secondary" id="specs" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-ns table-bordered">
                            <tbody>
                                <tr><th style="width: 250px;">Brand Identity</th><td>NS Prime Sports Official</td></tr>
                                <tr><th>Department Category</th><td><?= e($product['category_name']) ?></td></tr>
                                <tr><th>Model / SKU Code</th><td><?= e($product['sku']) ?></td></tr>
                                <tr><th>Suitability</th><td>Professional Matches, Tournaments & Academy Play</td></tr>
                                <tr><th>Included In Package</th><td>1x <?= e($product['name']) ?>, Official Authenticity Seal</td></tr>
                                <tr><th>Maintenance Care</th><td>Store in dry padded bag away from moisture. Linseed oiling every 2-3 months recommended for wood clefts.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product FAQs (GEO Answer Block) -->
        <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-5">
            <h4 class="text-white fw-bold mb-3"><i class="fas fa-circle-question text-ns-red me-2"></i> Product Questions &amp; Answers</h4>
            <div class="row g-3">
                <?php foreach ($productFaqs as $pf): ?>
                    <div class="col-md-4">
                        <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100">
                            <h6 class="text-white fw-bold mb-2" style="font-size: 14px; text-transform: none;"><?= e($pf['q']) ?></h6>
                            <p class="text-secondary small mb-0" style="line-height: 1.6;"><?= e($pf['a']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Customer Reviews Section (Anchor #reviews) -->
        <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-5" id="reviews">
            <h4 class="text-white fw-bold mb-4"><i class="fas fa-star text-ns-star me-2"></i> Customer Ratings & Reviews</h4>

            <div class="row g-4 mb-4">
                <!-- Left: Customer Rating Summary -->
                <div class="col-lg-4 text-center text-lg-start border-end border-ns-dark pe-lg-4">
                    <div class="d-flex align-items-baseline gap-2 mb-1 justify-content-center justify-content-lg-start">
                        <span class="fs-1 fw-bold text-white"><?= number_format($avgRating, 1) ?></span>
                        <span class="fs-5 text-secondary">/ 5</span>
                    </div>
                    <div class="mb-2 fs-5" style="color: var(--ns-star);">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star<?= $i <= round($avgRating) ? '' : '-o' ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <div class="text-secondary small mb-3">
                        Based on <?= $totalReviews ?> customer <?= $totalReviews === 1 ? 'review' : 'reviews' ?>
                    </div>

                    <!-- Compact Rating Breakdown Progress Bars -->
                    <div class="d-flex flex-column gap-2">
                        <?php for ($star = 5; $star >= 1; $star--): ?>
                            <?php 
                                $count = $ratingCounts[$star] ?? 0;
                                $pct = $totalReviews > 0 ? round(($count / $totalReviews) * 100) : 0;
                            ?>
                            <div class="d-flex align-items-center gap-2 small text-secondary">
                                <span style="width: 50px; text-align: left;"><?= $star ?> <?= $star === 1 ? 'Star' : 'Stars' ?></span>
                                <span class="text-muted">—</span>
                                <div class="progress flex-grow-1" style="height: 6px; background: #27272a; border-radius: 3px;">
                                    <div class="progress-bar" role="progressbar" style="width: <?= $pct ?>%; background-color: var(--ns-star);" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <span style="width: 25px; text-align: right;"><?= $count ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Right: Write a Review Form -->
                <div class="col-lg-8 ps-lg-4">
                    <h5 class="text-white fw-bold mb-3"><i class="fas fa-pen-to-square text-ns-red me-2"></i> Write a Customer Review</h5>

                    <!-- Submission Feedback Alert (Directly inside review section) -->
                    <div id="reviewAlertContainer">
                        <?php if (!empty($_SESSION['review_submitted_msg'])): ?>
                            <div class="alert alert-success border-0 bg-success bg-opacity-25 text-success py-3 px-4 rounded-3 mb-3 d-flex align-items-center gap-3 shadow-sm">
                                <i class="fas fa-circle-check fs-4 flex-shrink-0"></i>
                                <div>
                                    <div class="fw-bold">Review Submitted Successfully!</div>
                                    <div class="small"><?= e($_SESSION['review_submitted_msg']) ?></div>
                                </div>
                            </div>
                            <?php unset($_SESSION['review_submitted_msg']); ?>
                        <?php endif; ?>

                        <?php if (!empty($_SESSION['review_submitted_err'])): ?>
                            <div class="alert alert-danger border-0 bg-danger bg-opacity-25 text-danger py-3 px-4 rounded-3 mb-3 d-flex align-items-center gap-3 shadow-sm">
                                <i class="fas fa-triangle-exclamation fs-4 flex-shrink-0"></i>
                                <div>
                                    <div class="fw-bold">Unable to Submit Review</div>
                                    <div class="small"><?= e($_SESSION['review_submitted_err']) ?></div>
                                </div>
                            </div>
                            <?php unset($_SESSION['review_submitted_err']); ?>
                        <?php elseif (!empty($reviewError)): ?>
                            <div class="alert alert-danger border-0 bg-danger bg-opacity-25 text-danger py-3 px-4 rounded-3 mb-3 d-flex align-items-center gap-3 shadow-sm">
                                <i class="fas fa-triangle-exclamation fs-4 flex-shrink-0"></i>
                                <div>
                                    <div class="fw-bold">Unable to Submit Review</div>
                                    <div class="small"><?= e($reviewError) ?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <form method="POST" action="" enctype="multipart/form-data" id="productReviewForm">
                        <?= csrf_field() ?>
                        
                        <!-- 1-5 Star Interactive Selector -->
                        <div class="mb-3 p-3 bg-dark border border-ns-dark rounded-3">
                            <label class="form-label text-secondary small fw-bold d-block text-uppercase mb-2">
                                Your Rating (Click 1 - 5 Stars):
                            </label>
                            <div class="d-flex align-items-center flex-wrap gap-3">
                                <div class="ns-star-rating-box" id="interactiveStarContainer">
                                    <i class="fas fa-star ns-star-btn" data-rating="1" title="1 Star"></i>
                                    <i class="fas fa-star ns-star-btn" data-rating="2" title="2 Stars"></i>
                                    <i class="fas fa-star ns-star-btn" data-rating="3" title="3 Stars"></i>
                                    <i class="fas fa-star ns-star-btn" data-rating="4" title="4 Stars"></i>
                                    <i class="fas fa-star ns-star-btn" data-rating="5" title="5 Stars"></i>
                                </div>
                                <input type="hidden" name="rating" id="selectedRatingInput" value="" required>
                                <span id="starRatingSimpleText" class="text-secondary small fw-semibold">Click a star to rate (1 - 5)</span>
                            </div>
                        </div>

                        <!-- Review Input Fields (Opens when a star 1-5 is clicked) -->
                        <div id="reviewInputsContainer" style="display: none;">
                            <div class="p-3 bg-dark border border-ns-dark rounded-3 mb-3">
                                <div class="row g-3">
                                    <?php if (!isUserLoggedIn() && !isAdminLoggedIn()): ?>
                                        <div class="col-md-6">
                                            <label class="form-label text-secondary small fw-bold">Your Name <span class="text-danger">*</span></label>
                                            <input type="text" name="reviewer_name" class="form-control form-control-ns" placeholder="e.g. Rahul Sharma" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-secondary small fw-bold">Your Email Address <span class="text-danger">*</span></label>
                                            <input type="email" name="reviewer_email" class="form-control form-control-ns" placeholder="e.g. rahul@example.com" required>
                                        </div>
                                    <?php else: ?>
                                        <div class="col-12">
                                            <div class="small text-secondary">
                                                Reviewing as: <strong class="text-white"><?= e(isUserLoggedIn() ? $user['full_name'] : 'Super Admin') ?></strong>
                                                (<?= e(isUserLoggedIn() ? $user['email'] : 'admin@nsprimesports.com') ?>)
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="col-12">
                                        <label class="form-label text-secondary small fw-bold">Review Title / Headline <span class="text-danger">*</span></label>
                                        <input type="text" name="review_title" id="reviewTitleInput" class="form-control form-control-ns" placeholder="e.g. Magnificent ping, balanced pickup, match winner!" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label text-secondary small fw-bold">Detailed Experience <span class="text-danger">*</span></label>
                                        <textarea name="review_text" rows="3" class="form-control form-control-ns" placeholder="Share your experience regarding balance, build quality, stroke play, and tournament durability..." required></textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label text-secondary small fw-bold d-flex justify-content-between align-items-center mb-1">
                                            <span><i class="fas fa-camera text-ns-red me-1"></i> Upload Equipment Photos (Up to 4 Photos)</span>
                                            <span class="text-secondary opacity-75" style="font-size:11px;">PNG, JPG, WEBP (Max 4 photos)</span>
                                        </label>
                                        <div class="ns-photo-upload-zone">
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <label for="reviewImagesInput" class="btn btn-sm btn-outline-danger px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2 mb-0 cursor-pointer">
                                                    <i class="fas fa-images"></i> Choose Photos
                                                </label>
                                                <input type="file" name="review_images[]" id="reviewImagesInput" class="d-none" multiple accept="image/png, image/jpeg, image/jpg, image/webp">
                                                <span class="text-secondary small ms-2" id="reviewImagesHint">No photos selected yet (Optional)</span>
                                            </div>

                                            <!-- Pre-Upload Live Thumbnails Container with Discard "×" Buttons -->
                                            <div id="reviewImgPreviewsContainer" class="d-flex flex-wrap gap-3 mt-3" style="display: none;"></div>
                                        </div>
                                    </div>
                                    <div class="col-12 d-flex justify-content-end mt-2">
                                        <button type="submit" name="submit_review" id="btnSubmitReview" class="btn btn-ns-red px-5 py-2 fw-bold">
                                            <i class="fas fa-paper-plane me-2"></i> Submit Review
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Customer Reviews List Header with Sorting -->
            <hr class="border-ns-dark my-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h5 class="text-white fw-bold mb-0">Customer Reviews (<?= count($reviews) ?>)</h5>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-secondary small">Sort by:</span>
                    <select class="form-select form-select-sm bg-dark text-light border-ns-dark" style="width: auto;" onchange="window.location.href='?id=<?= $productId ?>&review_sort='+this.value+'#reviews'">
                        <option value="recent" <?= $reviewSort === 'recent' ? 'selected' : '' ?>>Most Recent</option>
                        <option value="highest" <?= $reviewSort === 'highest' ? 'selected' : '' ?>>Highest Rating</option>
                        <option value="lowest" <?= $reviewSort === 'lowest' ? 'selected' : '' ?>>Lowest Rating</option>
                    </select>
                </div>
            </div>

            <!-- Customer Review Cards -->
            <?php if (!empty($reviews)): ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($reviews as $rev): ?>
                        <div class="p-3 bg-dark border border-ns-dark rounded-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-secondary text-dark rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width:34px;height:34px;">
                                        <?= strtoupper(substr($rev['reviewer_name'] ?? 'C', 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="text-white fw-semibold small"><?= e($rev['reviewer_name']) ?></span>
                                            <?php if (($rev['status'] ?? '') === 'pending'): ?>
                                                <span class="badge bg-warning bg-opacity-25 border border-warning text-warning small py-0 px-2" style="font-size:10px;">
                                                    <i class="fas fa-clock me-1"></i> Pending Approval
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="small text-secondary"><?= formatDate($rev['created_at'], 'd M Y') ?></div>
                            </div>

                            <div class="d-flex mb-2" style="color: var(--ns-star);">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star<?= $i <= $rev['rating'] ? '' : '-o' ?>"></i>
                                <?php endfor; ?>
                            </div>

                            <?php if (!empty($rev['review_title'])): ?>
                                <h6 class="text-white fw-bold mb-1"><?= e($rev['review_title']) ?></h6>
                            <?php endif; ?>

                            <p class="text-secondary small mb-2"><?= nl2br(e($rev['review_text'])) ?></p>

                            <?php 
                            $customerImages = [];
                            if (!empty($rev['review_image'])) {
                                $dec = json_decode($rev['review_image'], true);
                                if (is_array($dec)) {
                                    $customerImages = $dec;
                                } else {
                                    $customerImages = [$rev['review_image']];
                                }
                            }
                            ?>
                            <?php if (!empty($customerImages)): ?>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <?php foreach ($customerImages as $imgIdx => $imgSrc): ?>
                                        <div class="ns-review-thumb-wrapper" onclick="openNsLightbox('<?= upload_url($imgSrc) ?>', '<?= e(addslashes($rev['reviewer_name'])) ?> - Equipment Photo <?= $imgIdx + 1 ?>')" title="Click to enlarge photo">
                                            <img src="<?= upload_url($imgSrc) ?>" alt="Customer Review Equipment Photo" class="ns-review-thumbnail">
                                            <div class="ns-thumb-zoom-overlay">
                                                <i class="fas fa-magnifying-glass-plus"></i>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-secondary small mb-0">No reviews yet for this product. Be the first to share your experience!</p>
            <?php endif; ?>
        </div>

        <!-- Related Equipment Grid -->
        <?php if (!empty($related)): ?>
            <div class="mb-5">
                <h4 class="text-white fw-bold mb-4"><i class="fas fa-boxes-packing text-ns-red me-2"></i> Related Equipment</h4>
                <div class="row g-4">
                    <?php foreach ($related as $rel): ?>
                        <div class="col-md-3 col-sm-6">
                            <div class="ns-product-card">
                                <a href="<?= base_url('product-details.php?id=' . $rel['id']) ?>" class="ns-product-img-wrapper" style="padding-top:80%;">
                                    <img src="<?= upload_url($rel['primary_image']) ?>" alt="<?= e($rel['name']) ?>" class="ns-product-img">
                                </a>
                                <div class="ns-product-body p-3">
                                    <a href="<?= base_url('product-details.php?id=' . $rel['id']) ?>" class="ns-product-title mb-2" style="font-size:13px;min-height:36px;">
                                        <?= e($rel['name']) ?>
                                    </a>
                                    <div class="d-flex justify-content-between align-items-center mt-auto">
                                        <span class="fw-bold text-white"><?= formatPrice($rel['sale_price']) ?></span>
                                        <a href="<?= base_url('product-details.php?id=' . $rel['id']) ?>" class="btn btn-sm btn-outline-ns">View</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Full Image Zoom Modal -->
<div class="modal fade" id="zoomModal" tabindex="-1" aria-labelledby="zoomModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-ns-card border-ns-dark text-white">
            <div class="modal-header border-ns-dark py-2">
                <h6 class="modal-title fw-bold" id="zoomModalLabel"><?= e($product['name']) ?></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-3">
                <img src="<?= $mainImgSrc ?>" alt="<?= e($product['name']) ?>" id="modalZoomImg" class="img-fluid rounded" style="max-height: 80vh;">
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Gallery Full Zoom Lightbox Integration
    const mainImg = document.getElementById('mainGalleryImg');
    const galleryContainer = document.getElementById('galleryContainer');
    if (galleryContainer && mainImg) {
        galleryContainer.removeAttribute('data-bs-toggle');
        galleryContainer.removeAttribute('data-bs-target');
        galleryContainer.style.cursor = 'zoom-in';
        galleryContainer.addEventListener('click', function () {
            if (window.openNsLightbox) {
                window.openNsLightbox(mainImg.src, '<?= e(addslashes($product['name'])) ?>');
            }
        });
    }

    // 2. Multi-Image Upload (Up to 4 Photos) with Live Preview & Instant Discard System
    const reviewFilesInput = document.getElementById('reviewImagesInput');
    const previewsContainer = document.getElementById('reviewImgPreviewsContainer');
    const filesHint = document.getElementById('reviewImagesHint');
    let selectedReviewFiles = [];

    function updateFileInputDataTransfer() {
        if (!reviewFilesInput) return;
        try {
            const dt = new DataTransfer();
            selectedReviewFiles.forEach(file => dt.items.add(file));
            reviewFilesInput.files = dt.files;
        } catch (e) {
            console.error('DataTransfer sync:', e);
        }
    }

    function renderReviewPreviews() {
        if (!previewsContainer) return;
        previewsContainer.innerHTML = '';

        if (selectedReviewFiles.length === 0) {
            previewsContainer.style.display = 'none';
            if (filesHint) {
                filesHint.textContent = 'No photos selected yet (Optional)';
                filesHint.className = 'text-secondary small ms-2';
            }
            return;
        }

        previewsContainer.style.display = 'flex';
        if (filesHint) {
            filesHint.textContent = `${selectedReviewFiles.length} of 4 photos selected`;
            filesHint.className = 'text-white small fw-bold ms-2';
        }

        selectedReviewFiles.forEach((file, index) => {
            const card = document.createElement('div');
            card.className = 'ns-preview-card';
            card.title = `${file.name} - Click photo to preview full size, or click red × to remove`;

            const img = document.createElement('img');
            img.className = 'ns-preview-thumb-img';
            img.alt = file.name;

            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                img.onclick = function (ev) {
                    ev.stopPropagation();
                    if (window.openNsLightbox) {
                        window.openNsLightbox(e.target.result, `Selected Photo ${index + 1}: ${file.name}`);
                    }
                };
            };
            reader.readAsDataURL(file);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'ns-preview-remove-btn';
            removeBtn.title = 'Remove this photo';
            removeBtn.innerHTML = '<i class="fas fa-xmark"></i>';
            removeBtn.onclick = function (e) {
                e.stopPropagation();
                removeReviewFile(index);
            };

            const badge = document.createElement('div');
            badge.className = 'ns-preview-badge';
            badge.textContent = `${index + 1}/4`;

            card.appendChild(img);
            card.appendChild(removeBtn);
            card.appendChild(badge);
            previewsContainer.appendChild(card);
        });
    }

    function removeReviewFile(index) {
        selectedReviewFiles.splice(index, 1);
        updateFileInputDataTransfer();
        renderReviewPreviews();
    }

    window.removeReviewFile = removeReviewFile;

    if (reviewFilesInput) {
        reviewFilesInput.addEventListener('change', function () {
            const files = Array.from(this.files || []);
            if (!files.length) return;

            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];

            for (let f of files) {
                if (selectedReviewFiles.length >= 4) {
                    alert('Maximum 4 photos allowed per review.');
                    break;
                }
                if (!allowedTypes.includes(f.type.toLowerCase())) {
                    alert(`"${f.name}" is not a supported format. Please upload JPG, PNG, or WEBP photos.`);
                    continue;
                }
                if (f.size > 5 * 1024 * 1024) {
                    alert(`"${f.name}" exceeds 5MB size limit.`);
                    continue;
                }
                selectedReviewFiles.push(f);
            }

            updateFileInputDataTransfer();
            renderReviewPreviews();
        });
    }

    // 2. Interactive 1-5 Star Rating Selector (Reveals Input Form on Click)
    const starButtons = document.querySelectorAll('#interactiveStarContainer .ns-star-btn');
    const ratingInput = document.getElementById('selectedRatingInput');
    const starSimpleText = document.getElementById('starRatingSimpleText');
    const reviewInputs = document.getElementById('reviewInputsContainer');
    const reviewTitle = document.getElementById('reviewTitleInput');

    if (starButtons.length > 0) {
        starButtons.forEach(btn => {
            // Hover Preview
            btn.addEventListener('mouseenter', function () {
                const hoverVal = parseInt(this.getAttribute('data-rating'));
                starButtons.forEach(s => {
                    const sVal = parseInt(s.getAttribute('data-rating'));
                    if (sVal <= hoverVal) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
            });

            // Click to Lock Rating and OPEN Review Details Form
            btn.addEventListener('click', function () {
                const val = parseInt(this.getAttribute('data-rating'));
                if (ratingInput) {
                    ratingInput.value = val;
                }

                // Highlight active stars
                starButtons.forEach(s => {
                    const sVal = parseInt(s.getAttribute('data-rating'));
                    if (sVal <= val) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });

                // Update rating simple text (Clean "X out of 5 stars", no pills or verification buttons)
                if (starSimpleText) {
                    starSimpleText.className = 'text-white small fw-bold';
                    starSimpleText.textContent = val + ' out of 5 stars';
                }

                // Smoothly reveal input fields
                if (reviewInputs && reviewInputs.style.display === 'none') {
                    reviewInputs.style.display = 'block';
                    reviewInputs.style.opacity = '0';
                    reviewInputs.style.transform = 'translateY(-8px)';
                    setTimeout(() => {
                        reviewInputs.style.transition = 'all 0.3s ease';
                        reviewInputs.style.opacity = '1';
                        reviewInputs.style.transform = 'translateY(0)';
                        if (reviewTitle && !reviewTitle.value) {
                            reviewTitle.focus();
                        }
                    }, 20);
                }
            });
        });

        // Mouseleave star container resets to selected rating
        const starBox = document.getElementById('interactiveStarContainer');
        if (starBox) {
            starBox.addEventListener('mouseleave', function () {
                const currentVal = parseInt(ratingInput ? ratingInput.value : 0) || 0;
                starButtons.forEach(s => {
                    const sVal = parseInt(s.getAttribute('data-rating'));
                    if (sVal <= currentVal) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
            });
        }
    }

    // Enhanced AJAX Review Submission with Instant Visual Feedback
    const reviewForm = document.getElementById('productReviewForm');
    const submitBtn = document.getElementById('btnSubmitReview');
    const alertBox = document.getElementById('reviewAlertContainer');

    if (reviewForm) {
        reviewForm.addEventListener('submit', function (e) {
            const rVal = parseInt(ratingInput ? ratingInput.value : 0);
            if (!rVal || rVal < 1) {
                e.preventDefault();
                if (alertBox) {
                    alertBox.innerHTML = `
                        <div class="alert alert-danger border-0 bg-danger bg-opacity-25 text-danger py-3 px-4 rounded-3 mb-3 d-flex align-items-center gap-3 shadow-sm">
                            <i class="fas fa-triangle-exclamation fs-4 flex-shrink-0"></i>
                            <div>
                                <div class="fw-bold">Rating Required</div>
                                <div class="small">Please click a star (1 to 5 stars) to select your rating before submitting.</div>
                            </div>
                        </div>`;
                    alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }

            e.preventDefault();
            const originalBtnHtml = submitBtn ? submitBtn.innerHTML : 'Submit Review';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Submitting Review...';
            }

            const formData = new FormData(reviewForm);
            formData.append('submit_review', '1');

            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnHtml;
                }

                if (data.success) {
                    if (alertBox) {
                        alertBox.innerHTML = `
                            <div class="alert alert-success border-0 bg-success bg-opacity-25 text-success py-3 px-4 rounded-3 mb-3 d-flex align-items-center gap-3 shadow-sm">
                                <i class="fas fa-circle-check fs-4 flex-shrink-0"></i>
                                <div>
                                    <div class="fw-bold fs-6">Review Submitted Successfully!</div>
                                    <div class="small">${data.message}</div>
                                </div>
                            </div>`;
                        alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    
                    // Reset input fields
                    reviewForm.reset();
                    selectedReviewFiles = [];
                    updateFileInputDataTransfer();
                    renderReviewPreviews();
                    if (ratingInput) ratingInput.value = '';
                    if (starSimpleText) {
                        starSimpleText.className = 'text-secondary small fw-semibold';
                        starSimpleText.textContent = 'Click a star to rate (1 - 5)';
                    }
                    starButtons.forEach(s => s.classList.remove('active'));
                    if (reviewInputs) reviewInputs.style.display = 'none';

                    // Reload review section so user sees their review listed with Pending badge
                    setTimeout(() => {
                        window.location.href = window.location.pathname + window.location.search + '#reviews';
                        window.location.reload();
                    }, 1800);
                } else {
                    if (alertBox) {
                        alertBox.innerHTML = `
                            <div class="alert alert-danger border-0 bg-danger bg-opacity-25 text-danger py-3 px-4 rounded-3 mb-3 d-flex align-items-center gap-3 shadow-sm">
                                <i class="fas fa-triangle-exclamation fs-4 flex-shrink-0"></i>
                                <div>
                                    <div class="fw-bold">Unable to Submit Review</div>
                                    <div class="small">${data.message || 'An unexpected error occurred. Please try again.'}</div>
                                </div>
                            </div>`;
                        alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            })
            .catch(err => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnHtml;
                }
                // Fallback to standard form submit
                reviewForm.submit();
            });
        });
    }

    // Unauthenticated Star Box Click Redirects to Login
    const unauthStars = document.querySelectorAll('#unauthStarBox .ns-star-btn');
    if (unauthStars.length > 0) {
        unauthStars.forEach(btn => {
            btn.addEventListener('click', function () {
                window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
            });
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
