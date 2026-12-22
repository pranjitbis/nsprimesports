<?php
/**
 * NS Prime Sports - About Us
 */
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "About Us";
$metaDescription = "Learn about NS Prime Sports (GSTIN: 09AIZPG1519P2ZF) — cricket equipment manufacturer and wholesaler in Madhuban Bapudham, Ghaziabad, founded by Sagar Gupta with Co-Founder Neha Gupta.";
$aboutFaqs = [
    [
        'q' => 'What is NS Prime Sports?',
        'a' => 'NS Prime Sports Pvt. Ltd. is a cricket equipment manufacturer and sports accessories wholesaler based in Madhuban Bapudham, Ghaziabad, Uttar Pradesh (GSTIN: 09AIZPG1519P2ZF). Founded by Sagar Gupta alongside Co-Founder Neha Gupta, the business offers both offline retail/wholesale in Ghaziabad and online ordering across India and internationally.'
    ],
    [
        'q' => 'Where is NS Prime Sports located?',
        'a' => 'Our manufacturing workshop, offline retail/wholesale outlet, and dispatch center is located at F9/2, Near EWS Flats, Madhuban Bapudham, Govindpuram Opposite Cut, Matiyala, Ghaziabad, Uttar Pradesh 201002, India.'
    ],
    [
        'q' => 'How can cricket clubs or players contact NS Prime Sports?',
        'a' => 'You can reach Founder Sagar Gupta & Co-Founder Neha Gupta\'s support team Tuesday to Sunday (11:00 AM - 7:30 PM IST; Closed Monday) at +91 8799793537, +91 7678331905, or via our 24/7 AI Support Assistant and Contact Us page.'
    ]
];
$seoBase = getSeoBaseUrl();
$jsonLdBlocks = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'AboutPage',
        'name' => 'About NS Prime Sports',
        'url' => $seoBase . '/about.php',
        'description' => $metaDescription,
        'mainEntity' => buildOrganizationSchema()
    ],
    buildBreadcrumbSchema([
        ['name' => 'Home', 'url' => $seoBase . '/'],
        ['name' => 'About Us', 'url' => $seoBase . '/about.php']
    ]),
    buildFaqSchema($aboutFaqs)
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">About Us</li>
            </ol>
        </nav>

        <!-- Hero Story Card -->
        <div class="bg-ns-card border-ns-dark rounded-3 p-4 p-md-5 mb-4 position-relative overflow-hidden">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge bg-ns-red px-3 py-2 mb-3 text-uppercase fw-bold">
                        <i class="fas fa-shield-halved me-1"></i> Official Cricket &amp; Sports Equipment House
                    </span>
                    <h2 class="text-white fw-bold mb-3">Built for Cricketers. Engineered for Champions.</h2>
                    <p class="text-secondary mb-3" style="line-height: 1.75;">
                        <strong class="text-white">NS Prime Sports</strong> is a cricket equipment manufacturer and sports accessories wholesaler based in Madhuban Bapudham, Ghaziabad, Uttar Pradesh. Founded by <strong class="text-white">Sagar Gupta</strong> alongside Co-Founder <strong class="text-white">Neha Gupta</strong>, the business offers both offline retail/wholesale in Ghaziabad and online ordering across India and internationally.
                    </p>
                    <p class="text-secondary mb-4" style="line-height: 1.75;">
                        Every piece of gear—from Grade 1+ English Willow and seasoned Kashmir Willow bats to tournament-grade armour and match leather balls—leaves our Ghaziabad facility inspected for balance and match durability, supported by authentic GST invoicing, pre-dispatch bat knocking &amp; oiling, and real-time courier tracking via ShipMarket Express.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= base_url('products.php') ?>" class="btn btn-ns-red px-4">
                            <i class="fas fa-boxes-stacked me-2"></i> Explore Equipment
                        </a>
                        <a href="<?= base_url('contact.php') ?>" class="btn btn-outline-ns px-4">
                            <i class="fas fa-headset me-2 text-ns-red"></i> Contact Our Team
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 text-center">
                    <div class="p-4 bg-dark border border-ns-dark rounded-3">
                        <img src="<?= e(getBrandLogoUrl()) ?>" alt="NS Prime Sports" style="max-height: 130px; max-width: 220px; object-fit: contain;" class="mb-3">
                        <div class="text-white fw-bold font-display fs-5">NS PRIME SPORTS PVT. LTD.</div>
                        <div class="small text-secondary mt-1">Founder: <strong class="text-white">Sagar Gupta</strong></div>
                        <div class="small text-secondary">Co-Founder: <strong class="text-white">Neha Gupta</strong></div>
                        <div class="small text-secondary mt-1">GSTIN: <span class="text-light font-monospace">09AIZPG1519P2ZF</span></div>
                        <div class="small text-secondary mt-1">Madhuban Bapudham, Ghaziabad, UP</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 Core Pillars -->
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="ns-feature-card">
                    <div class="ns-feature-icon"><i class="fas fa-medal"></i></div>
                    <div>
                        <h6 class="text-white mb-1 fw-bold">100% Genuine Gear</h6>
                        <small class="text-secondary">Direct craftsmanship with authenticity assurance on every product.</small>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="ns-feature-card">
                    <div class="ns-feature-icon"><i class="fas fa-hammer"></i></div>
                    <div>
                        <h6 class="text-white mb-1 fw-bold">Match-Ready Prep</h6>
                        <small class="text-secondary">Free knocking, linseed oiling, and scuff sheet preparation available.</small>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="ns-feature-card">
                    <div class="ns-feature-icon"><i class="fas fa-truck-fast"></i></div>
                    <div>
                        <h6 class="text-white mb-1 fw-bold">Tracked Dispatch</h6>
                        <small class="text-secondary">Live AWB shipment tracking powered by ShipMarket Logistics.</small>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="ns-feature-card">
                    <div class="ns-feature-icon"><i class="fas fa-file-invoice"></i></div>
                    <div>
                        <h6 class="text-white mb-1 fw-bold">GST Compliant</h6>
                        <small class="text-secondary">Transparent billing and instant downloadable PDF Tax Invoices.</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Registered Office -->
        <div class="bg-ns-card border-ns-dark rounded-3 p-4">
            <h5 class="text-white fw-bold mb-3"><i class="fas fa-building text-ns-red me-2"></i> Registered Business &amp; Dispatch Center</h5>
            <div class="row g-3 text-secondary small">
                <div class="col-md-4">
                    <div class="fw-bold text-white mb-1">Workshop &amp; Retail/Wholesale Address</div>
                    <div>F9/2, Near EWS Flats, Madhuban Bapudham, Govindpuram Opposite Cut, Matiyala, Ghaziabad, Uttar Pradesh 201002</div>
                </div>
                <div class="col-md-4">
                    <div class="fw-bold text-white mb-1">Official Helplines &amp; Leadership</div>
                    <div>Founder: <span class="text-white">Sagar Gupta</span> &bull; Co-Founder: <span class="text-white">Neha Gupta</span></div>
                    <div>+91 8799793537 | +91 7678331905</div>
                    <div><?= e(getSetting('contact_email', 'support@nsprimesports.in')) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="fw-bold text-white mb-1">Tax, Retail &amp; Shipping</div>
                    <div>GSTIN: <span class="text-white font-monospace">09AIZPG1519P2ZF</span></div>
                    <div>Offline Retail/Wholesale (Ghaziabad) &bull; India &amp; International Shipping</div>
                    <div>Opening Days: Tue &ndash; Sun (11:00 AM &ndash; 7:30 PM) &bull; Closed: Monday</div>
                </div>
            </div>
        </div>

        <!-- GEO Quick FAQ Section -->
        <div class="bg-ns-card border-ns-dark rounded-3 p-4 mt-4">
            <h5 class="text-white fw-bold mb-3"><i class="fas fa-circle-question text-ns-red me-2"></i> Quick Facts &amp; Answers</h5>
            <div class="row g-3">
                <?php foreach ($aboutFaqs as $af): ?>
                    <div class="col-md-4">
                        <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100">
                            <h6 class="text-white fw-bold mb-2" style="font-size: 14px; text-transform: none;"><?= e($af['q']) ?></h6>
                            <p class="text-secondary small mb-0" style="line-height: 1.6;"><?= e($af['a']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
