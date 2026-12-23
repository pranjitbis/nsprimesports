<?php
/**
 * NS Prime Sports - Homepage
 */
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "Authentic Cricket Bats & Tournament Sports Gear";
$metaDescription = "Shop Grade 1+ English Willow cricket bats, seasoned Kashmir Willow bats, protective batting pads, gloves, helmets, and match leather balls at NS Prime Sports. Pan-India express delivery & GST tax invoicing.";

$homeFaqs = [
    [
        'q' => 'Q1. What is NS PRIME SPORTS?',
        'a' => 'NS PRIME SPORTS (NS Prime Sports Pvt. Ltd.) is a cricket sports brand offering premium cricket bats and quality cricket equipment for cricket lovers and professional players.'
    ],
    [
        'q' => 'Q2. What products do you offer?',
        'a' => 'We offer cricket bats, leather balls, batting pads, gloves, helmets, cricket shoes, kit bags and other cricket accessories.'
    ],
    [
        'q' => 'Q3. Do you deliver across India?',
        'a' => 'Yes! We provide all-India delivery, so customers can order our products from anywhere in India.'
    ],
    [
        'q' => 'Q4. What makes NS PRIME SPORTS cricket bats special?',
        'a' => 'Our bats focus on quality willow, excellent balance, professional finishing and powerful performance.'
    ],
    [
        'q' => 'Q5. Are your cricket bats ready to play?',
        'a' => 'Yes! Our bats undergo essential preparation, including oiling, knocking, taping, scuff sheet application and rubber toe guard fitting.'
    ],
    [
        'q' => 'Q6. How can I choose the right cricket bat?',
        'a' => "You should consider the bat's weight, balance, pickup, willow quality, handle and playing style."
    ],
    [
        'q' => 'Q7. Do you offer different bat sizes and weights?',
        'a' => 'Yes, different sizes and weights are available depending on the model and stock.'
    ],
    [
        'q' => 'Q8. How can I place an order?',
        'a' => 'You can order directly through our website or contact our sales team via phone or WhatsApp (+91 8799793537 / +91 7678331905).'
    ],
    [
        'q' => 'Q9. Do you offer Cash on Delivery (COD)?',
        'a' => 'No, there is no cash on delivery option; we accept prepaid orders only.'
    ],
    [
        'q' => 'Q10. What payment methods do you accept?',
        'a' => 'We accept available online payment methods (UPI, Debit/Credit Cards, and NetBanking via Razorpay) and other payment options confirmed by our sales team.'
    ],
    [
        'q' => 'Q11. How long does delivery take?',
        'a' => 'Delivery time depends on your location and courier service. Our team will provide an estimated delivery timeline.'
    ],
    [
        'q' => 'Q12. Can I track my order?',
        'a' => 'Yes! Order tracking details can be shared once your product has been dispatched, and you can also check status anytime on our Track Order page.'
    ],
    [
        'q' => 'Q13. Can I return or exchange a product?',
        'a' => 'There is only a 10-day replacement policy (no returns or refunds; for cricket bats, bat handle repair or replacement applies).'
    ],
    [
        'q' => 'Q14. What should I do if my product arrives damaged?',
        'a' => 'Contact our customer support team immediately and share photographs or a video of the damaged product.'
    ],
    [
        'q' => 'Q15. How can I contact NS PRIME SPORTS?',
        'a' => 'You can contact our team for product details, orders and support via phone/WhatsApp at +91 8799793537 / +91 7678331905 or email support@nsprimesports.in (Open Tue–Sun, 11:00 AM – 7:30 PM; Closed Monday).'
    ]
];

$jsonLdBlocks = [
    buildOrganizationSchema(),
    buildWebsiteSchema(),
    buildFaqSchema($homeFaqs)
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$db = getDB();

// 1. Fetch Dynamic Banners
$bannersStmt = $db->query("SELECT * FROM banners WHERE status = 'active' ORDER BY display_order ASC, id DESC");
$banners = $bannersStmt->fetchAll();

// 2. Fetch Popular Categories
$categoriesStmt = $db->query("
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
    WHERE c.status = 'active' 
    GROUP BY c.id 
    ORDER BY c.display_order ASC 
    LIMIT 6
");
$categories = $categoriesStmt->fetchAll();

// 3. Fetch Featured Products (up to 12)
$featuredStmt = $db->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.featured = 1 AND p.status = 'active' 
    ORDER BY p.id DESC 
    LIMIT 12
");
$featuredProducts = $featuredStmt->fetchAll();

// 4. Fetch Best Selling / Top Rated (up to 12)
$bestSellingStmt = $db->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'active' 
    ORDER BY p.rating_cache DESC, p.reviews_count DESC, p.id DESC 
    LIMIT 12
");
$bestSelling = $bestSellingStmt->fetchAll();

// 5. Fetch Latest Arrivals (up to 12)
$latestStmt = $db->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'active' 
    ORDER BY p.id DESC 
    LIMIT 12
");
$latestProducts = $latestStmt->fetchAll();

// 6. Fetch Popular Products / Deals (up to 12)
$popularStmt = $db->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'active' 
    ORDER BY (p.regular_price - p.sale_price) DESC, p.reviews_count DESC, p.id ASC 
    LIMIT 12
");
$popularProducts = $popularStmt->fetchAll();

// 7. Recent Approved Reviews
$reviewsStmt = $db->query("
    SELECT pr.*, u.full_name as reviewer_name, p.name as product_name, p.primary_image
    FROM product_reviews pr
    JOIN users u ON pr.user_id = u.id
    JOIN products p ON pr.product_id = p.id
    WHERE pr.status = 'approved'
    ORDER BY pr.id DESC
    LIMIT 12
");
$recentReviews = $reviewsStmt->fetchAll();
?>

<main>
    <!-- Display Flash Messages if any -->
    <div class="container-fluid px-3 px-md-4 px-xl-5 mt-2">
        <?= displayFlash() ?>
    </div>

    <!-- Hero Banner Slider (Full Width) -->
    <section class="container-fluid px-3 px-md-4 px-xl-5 mt-3 mb-5">
        <?php if (!empty($banners)): ?>
            <div class="swiper ns-hero-slider">
                <div class="swiper-wrapper">
                    <?php foreach ($banners as $banner): ?>
                        <div class="swiper-slide ns-hero-slide" style="background-image: url('<?= upload_url($banner['image']) ?>');">
                            <div class="ns-hero-content">
                                <span class="badge bg-ns-red px-3 py-2 mb-3 text-uppercase fw-bold letter-spacing-1 shadow-sm">
                                    <i class="fas fa-fire me-1"></i> Pro Tour Edition 2026
                                </span>
                                <h2><?= e($banner['title']) ?></h2>
                                <p><?= e($banner['subtitle']) ?></p>
                                <div class="d-flex flex-wrap gap-2 gap-sm-3 mb-3 mb-md-0">
                                    <a href="<?= base_url($banner['btn_link'] ?: 'products.php') ?>" class="btn btn-ns-red px-3 px-sm-4 py-2 py-sm-3 fw-bold">
                                        <?= e($banner['btn_text'] ?: 'Shop Now') ?> <i class="fas fa-arrow-right ms-2"></i>
                                    </a>
                                    <a href="<?= base_url('products.php?featured=1') ?>" class="btn btn-outline-ns px-3 px-sm-4 py-2 py-sm-3">
                                        <i class="fas fa-layer-group me-2 text-ns-red"></i> View Series
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <!-- Swiper Navigation Controls -->
                <div class="swiper-button-next text-white"></div>
                <div class="swiper-button-prev text-white"></div>
                <div class="swiper-pagination"></div>
            </div>
        <?php endif; ?>
    </section>

    <!-- Value Propositions (Sports Store USPs) -->
    <section class="container-fluid px-3 px-md-4 px-xl-5 mb-5">
        <div class="row g-3">
            <div class="col-lg-3 col-sm-6">
                <div class="ns-feature-card">
                    <div class="ns-feature-icon"><i class="fas fa-medal"></i></div>
                    <div>
                        <h6 class="text-white mb-1 fw-bold font-display" style="font-size: 16px;">100% Genuine Gear</h6>
                        <small class="text-secondary">Direct from master craftsmen</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="ns-feature-card">
                    <div class="ns-feature-icon"><i class="fas fa-hammer"></i></div>
                    <div>
                        <h6 class="text-white mb-1 fw-bold font-display" style="font-size: 16px;">Free Knocking & Oiling</h6>
                        <small class="text-secondary">Ready to play upon arrival</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="ns-feature-card">
                    <div class="ns-feature-icon"><i class="fas fa-truck-fast"></i></div>
                    <div>
                        <h6 class="text-white mb-1 fw-bold font-display" style="font-size: 16px;">Express Pan-India Delivery</h6>
                        <small class="text-secondary">Safe padded courier packaging</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="ns-feature-card">
                    <div class="ns-feature-icon"><i class="fas fa-headset"></i></div>
                    <div>
                        <h6 class="text-white mb-1 fw-bold font-display" style="font-size: 16px;">Cricketer Support</h6>
                        <small class="text-secondary">Expert gear recommendation</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Popular Categories Grid ("WHAT WE SELL - Cricket Equipment Manufacturer") -->
    <section class="ns-what-we-sell py-5 mb-5">
        <div class="container-fluid px-3 px-md-4 px-xl-5">
            <div class="row align-items-end g-4 mb-4">
                <div class="col-lg-5">
                    <span class="ns-section-accent"><i class="fas fa-baseball-bat-ball me-1"></i> What We Sell</span>
                    <h2 class="ns-section-title mb-0" style="font-size: clamp(1.75rem, 3vw, 2.5rem);">Cricket Equipment Manufacturer</h2>
                </div>
                <div class="col-lg-7">
                    <p class="text-secondary mb-0" style="font-size: 14.5px; line-height: 1.65;">
                        <strong class="text-white">NS Prime Sports</strong> is a trusted name in Indian cricket craftsmanship, supplying Grade 1+ English Willow bats, seasoned Kashmir Willow bats, protective helmets, pads, gloves, match leather balls, and pro kit bags directly from our manufacturing workshop to players nationwide.
                    </p>
                </div>
            </div>

            <div class="row g-3 row-cols-2 row-cols-sm-3 row-cols-lg-6">
                <?php foreach ($categories as $cat): ?>
                    <div class="col">
                        <a href="<?= base_url('products.php?category=' . urlencode($cat['slug'])) ?>" class="ns-cat-card ns-cat-pill-card h-100">
                            <div class="ns-cat-thumb-stage">
                                <img src="<?= upload_url($cat['image']) ?>" alt="<?= e($cat['name']) ?>" class="ns-cat-card-img" loading="lazy">
                            </div>
                            <div class="ns-cat-card-body d-flex justify-content-between align-items-center p-3">
                                <div class="min-w-0">
                                    <h6 class="ns-cat-card-title text-truncate mb-0"><?= e($cat['name']) ?></h6>
                                    <span class="x-small text-secondary"><?= (int)$cat['product_count'] ?> Items</span>
                                </div>
                                <span class="ns-cat-arrow-dot flex-shrink-0 ms-2">
                                    <i class="fas fa-arrow-right"></i>
                                </span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 1. Featured Tournament Equipment Carousel -->
    <?php if (!empty($featuredProducts)): ?>
        <section class="container-fluid px-3 px-md-4 px-xl-5 mb-5 ns-slider-section">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <span class="ns-section-accent"><i class="fas fa-trophy me-1"></i> Pro Tournament Series</span>
                    <h3 class="ns-section-title mb-0">Featured Tournament Equipment</h3>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= base_url('products.php?featured=1') ?>" class="btn btn-outline-ns btn-sm me-2 d-none d-sm-inline-flex">
                        View All <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                    <button class="ns-slider-nav-btn ns-nav-prev-featured" type="button" aria-label="Previous Featured Products">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="ns-slider-nav-btn ns-nav-next-featured" type="button" aria-label="Next Featured Products">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <div class="swiper ns-product-slider swiper-featured">
                <div class="swiper-wrapper">
                    <?php foreach ($featuredProducts as $product): ?>
                        <div class="swiper-slide h-auto">
                            <?php renderProductCard($product); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- 2. Best Selling Products Carousel -->
    <?php if (!empty($bestSelling)): ?>
        <section class="container-fluid px-3 px-md-4 px-xl-5 mb-5 ns-slider-section">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <span class="ns-section-accent"><i class="fas fa-fire me-1"></i> Player Favorites</span>
                    <h3 class="ns-section-title mb-0">Best Selling Products</h3>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= base_url('products.php?sort=popularity') ?>" class="btn btn-outline-ns btn-sm me-2 d-none d-sm-inline-flex">
                        View All <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                    <button class="ns-slider-nav-btn ns-nav-prev-bestselling" type="button" aria-label="Previous Best Sellers">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="ns-slider-nav-btn ns-nav-next-bestselling" type="button" aria-label="Next Best Sellers">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <div class="swiper ns-product-slider swiper-bestselling">
                <div class="swiper-wrapper">
                    <?php foreach ($bestSelling as $product): ?>
                        <div class="swiper-slide h-auto">
                            <?php renderProductCard($product); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Manufacturer Showcase ("About Us - 15+ Years Experience" inspired by nsprimesports.com) -->
    <section class="container-fluid px-3 px-md-4 px-xl-5 mb-5">
        <div class="bg-ns-card border-ns-dark rounded-3 p-4 p-lg-5">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-5">
                    <div class="ns-manufacturer-media position-relative">
                        <img src="<?= base_url('uploads/banners/about_manufacturer.jpg') ?>" alt="NS Prime Sports Cricket Bat Manufacturing Showroom" class="img-fluid rounded-3 shadow-sm w-100" style="object-fit: cover; max-height: 360px;">
                        <div class="ns-exp-ribbon">
                            <span class="ns-exp-num">15+</span>
                            <span class="ns-exp-label">YEARS OF<br>EXPERIENCE</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <span class="ns-section-accent mb-2"><i class="fas fa-award me-1"></i> About Us &bull; Manufacturer Direct</span>
                    <h2 class="ns-section-title mb-2" style="font-size: clamp(1.65rem, 2.8vw, 2.3rem);">We Are Cricket Equipment Manufacturers</h2>
                    <p class="fw-bold text-white mb-3" style="font-size: 15px;">
                        Cricket Equipment Manufacturer &amp; Sports Accessories Wholesaler in Madhuban Bapudham, Ghaziabad (UP) — Founded by Sagar Gupta &amp; Co-Founder Neha Gupta.
                    </p>
                    <p class="text-secondary mb-4" style="line-height: 1.7;">
                        Offering offline retail &amp; wholesale directly from our Ghaziabad facility and fast online ordering across India and internationally. Every bat is cleft-selected, pressed, knocked, and balanced before shipping with genuine GST invoicing and live ShipMarket AWB tracking.
                    </p>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-3 border-top border-ns-dark">
                        <div>
                            <div class="x-small text-secondary text-uppercase fw-bold">For Bulk / Custom Bat Queries</div>
                            <div class="fs-5 fw-bold text-ns-red"><i class="fas fa-phone me-1"></i> +91 8799793537 | +91 7678331905</div>
                        </div>
                        <a href="<?= base_url('about.php') ?>" class="btn btn-ns-red px-4">
                            Know Us Better <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Promotional Referral Banner -->
    <section class="container-fluid px-3 px-md-4 px-xl-5 mb-5">
        <div class="p-4 p-md-5 rounded-3 position-relative overflow-hidden ns-navy-banner">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <span class="badge bg-ns-red mb-2"><i class="fas fa-users me-1"></i> Teammate Referral Network</span>
                    <h3 class="text-white fw-bold mb-2">Equip Your Team with NS Prime Sports</h3>
                    <p class="text-secondary mb-3">
                        Share your unique referral link with your cricket club, teammates, and fellow athletes. Track your referral clicks and gear orders directly from your personalized customer dashboard!
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= base_url('user/referrals.php') ?>" class="btn btn-ns-red">
                            <i class="fas fa-share-nodes me-2"></i> Get My Referral Link
                        </a>
                        <a href="<?= base_url('products.php') ?>" class="btn btn-outline-ns">
                            <i class="fas fa-shopping-bag me-2"></i> Explore Store
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 text-center d-none d-lg-block">
                    <img src="<?= e(getBrandLogoUrl()) ?>" alt="NS Prime Sports" style="max-height: 180px; max-width: 260px; object-fit: contain; filter: drop-shadow(0 4px 20px rgba(229,9,20,0.3));">
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Latest Arrivals Carousel -->
    <?php if (!empty($latestProducts)): ?>
        <section class="container-fluid px-3 px-md-4 px-xl-5 mb-5 ns-slider-section">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <span class="ns-section-accent"><i class="fas fa-bolt me-1"></i> New Season 2026</span>
                    <h3 class="ns-section-title mb-0">Latest Arrivals</h3>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= base_url('products.php?sort=newest') ?>" class="btn btn-outline-ns btn-sm me-2 d-none d-sm-inline-flex">
                        View All <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                    <button class="ns-slider-nav-btn ns-nav-prev-latest" type="button" aria-label="Previous Latest Products">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="ns-slider-nav-btn ns-nav-next-latest" type="button" aria-label="Next Latest Products">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <div class="swiper ns-product-slider swiper-latest">
                <div class="swiper-wrapper">
                    <?php foreach ($latestProducts as $product): ?>
                        <div class="swiper-slide h-auto">
                            <?php renderProductCard($product); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- 4. Popular Equipment & Deals Carousel -->
    <?php if (!empty($popularProducts)): ?>
        <section class="container-fluid px-3 px-md-4 px-xl-5 mb-5 ns-slider-section">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <span class="ns-section-accent"><i class="fas fa-star me-1"></i> Popular Gear</span>
                    <h3 class="ns-section-title mb-0">Popular Products</h3>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= base_url('products.php') ?>" class="btn btn-outline-ns btn-sm me-2 d-none d-sm-inline-flex">
                        View All <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                    <button class="ns-slider-nav-btn ns-nav-prev-popular" type="button" aria-label="Previous Popular Products">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="ns-slider-nav-btn ns-nav-next-popular" type="button" aria-label="Next Popular Products">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <div class="swiper ns-product-slider swiper-popular">
                <div class="swiper-wrapper">
                    <?php foreach ($popularProducts as $product): ?>
                        <div class="swiper-slide h-auto">
                            <?php renderProductCard($product); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- GEO Buying Guide: Cricket Willow Comparison & FAQs -->
    <section class="container-fluid px-3 px-md-4 px-xl-5 mb-5">
        <div class="bg-ns-card border-ns-dark rounded-3 p-4 p-md-5">
            <div class="row g-4 align-items-start">
                <div class="col-lg-6">
                    <span class="text-ns-red fw-bold text-uppercase small"><i class="fas fa-book-open me-1"></i> Official Gear Buying Guide</span>
                    <h3 class="text-white fw-bold mt-1 mb-3">English Willow vs. Kashmir Willow: Which Cricket Bat Should You Buy?</h3>
                    <p class="text-secondary small mb-3" style="line-height: 1.75;">
                        <strong class="text-white">NS Prime Sports</strong> crafts match-ready English Willow bats (INR 10,999–18,999) for professional turf tournaments requiring maximum rebound and light pickup, alongside durable Kashmir Willow bats (INR 2,499–5,999) engineered for club practice, academy nets, and tennis-to-leather transition play.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-ns table-bordered small mb-2 ns-comparison-table">
                            <thead>
                                <tr>
                                    <th>Criterion</th>
                                    <th>English Willow Bats</th>
                                    <th>Kashmir Willow Bats</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-semibold text-white">Best For</td>
                                    <td>Pro tournaments &amp; leather ball matches</td>
                                    <td>Academy practice, net sessions &amp; club play</td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold text-white">Price Range</td>
                                    <td>INR 10,999 – INR 18,999</td>
                                    <td>INR 2,499 – INR 5,999</td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold text-white">Grains &amp; Ping</td>
                                    <td>8–12 straight grains, explosive rebound</td>
                                    <td>Dense grain structure, high impact durability</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="small text-secondary mb-0">
                        <strong class="text-ns-red">Bottom line:</strong> Choose <strong class="text-white">English Willow</strong> for competitive turf matches and peak stroke ping; choose <strong class="text-white">Kashmir Willow</strong> for rugged daily practice and high value.
                    </p>
                </div>

                <div class="col-lg-6">
                    <style>
                        #homeFaqAccordion {
                            max-height: 480px;
                            overflow-y: auto;
                            padding-right: 6px;
                            scrollbar-width: thin;
                        }
                        #homeFaqAccordion .accordion-item {
                            margin-bottom: 10px;
                            flex-shrink: 0;
                        }
                        #homeFaqAccordion .accordion-button::after { filter: invert(1) brightness(1.4); }
                        #homeFaqAccordion .accordion-button:not(.collapsed) {
                            background-color: #18181c !important;
                            color: #ffffff !important;
                            border-left: 3px solid #E50914;
                        }
                        #homeFaqAccordion .accordion-button:focus { box-shadow: none; }
                    </style>
                    <span class="text-ns-red fw-bold text-uppercase small"><i class="fas fa-circle-question me-1"></i> Frequently Asked Questions (Q1 &ndash; Q15)</span>
                    <h3 class="text-white fw-bold mt-1 mb-3">NS Prime Sports &ndash; Quick Answers</h3>
                    <div class="accordion accordion-flush" id="homeFaqAccordion">
                        <?php foreach ($homeFaqs as $idx => $faq): ?>
                            <?php $collapseId = 'homeFaqCollapse' . $idx; $headingId = 'homeFaqHead' . $idx; ?>
                            <div class="accordion-item bg-dark border border-ns-dark rounded-3 overflow-hidden">
                                <h6 class="accordion-header" id="<?= $headingId ?>">
                                    <button class="accordion-button <?= $idx === 0 ? '' : 'collapsed' ?> bg-dark text-white fw-semibold py-2 px-3 shadow-none"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#<?= $collapseId ?>"
                                            aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>"
                                            aria-controls="<?= $collapseId ?>"
                                            style="font-size: 13.5px; text-transform: none;">
                                        <?= e($faq['q']) ?>
                                    </button>
                                </h6>
                                <div id="<?= $collapseId ?>"
                                     class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>"
                                     aria-labelledby="<?= $headingId ?>"
                                     data-bs-parent="#homeFaqAccordion">
                                    <div class="accordion-body text-secondary small pt-1 pb-3 px-3" style="line-height: 1.6; border-top: 1px solid rgba(255,255,255,0.06);">
                                        <?= e($faq['a']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Customer Reviews & Testimonials -->
    <?php if (!empty($recentReviews)): ?>
        <section class="container-fluid px-3 px-md-4 px-xl-5 mb-5 ns-slider-section">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <span class="ns-section-accent"><i class="fas fa-comments me-1"></i> Verified Cricketer Feedback</span>
                    <h3 class="ns-section-title mb-0">What Our Players Say</h3>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button class="ns-slider-nav-btn ns-nav-prev-reviews" type="button" aria-label="Previous Player Reviews">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="ns-slider-nav-btn ns-nav-next-reviews" type="button" aria-label="Next Player Reviews">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <div class="swiper ns-reviews-slider">
                <div class="swiper-wrapper">
                    <?php foreach ($recentReviews as $rev): ?>
                        <div class="swiper-slide h-auto">
                            <div class="p-4 bg-ns-card border-ns-dark rounded-3 h-100 d-flex flex-column">
                                <div class="d-flex text-warning mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="<?= $i <= $rev['rating'] ? 'fas' : 'far' ?> fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                                <h6 class="text-white fw-bold mb-2"><?= e($rev['review_title']) ?></h6>
                                <p class="text-secondary small fst-italic flex-grow-1">
                                    "<?= e($rev['review_text']) ?>"
                                </p>
                                <div class="border-top border-ns-dark pt-3 d-flex align-items-center gap-3">
                                    <div class="bg-dark rounded-circle text-ns-red fw-bold d-flex align-items-center justify-content-center" style="width:38px;height:38px;">
                                        <i class="fas fa-user-check"></i>
                                    </div>
                                    <div>
                                        <div class="text-white fw-semibold small"><?= e($rev['reviewer_name']) ?></div>
                                        <div class="text-success small"><i class="fas fa-circle-check me-1"></i> Verified Purchaser</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
