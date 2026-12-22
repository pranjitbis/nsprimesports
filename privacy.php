<?php
/**
 * NS Prime Sports - Privacy Policy
 */
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "Privacy Policy";
$metaDescription = "Read the NS Prime Sports Privacy Policy covering order data, ShipMarket courier tracking, cookie preferences, and account security.";
$seoBase = getSeoBaseUrl();
$jsonLdBlocks = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => 'Privacy Policy - NS Prime Sports',
        'url' => $seoBase . '/privacy.php',
        'description' => $metaDescription
    ],
    buildBreadcrumbSchema([
        ['name' => 'Home', 'url' => $seoBase . '/'],
        ['name' => 'Privacy Policy', 'url' => $seoBase . '/privacy.php']
    ])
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
                <li class="breadcrumb-item active text-ns-red" aria-current="page">Privacy Policy</li>
            </ol>
        </nav>

        <div class="bg-ns-card border-ns-dark rounded-3 p-4 p-md-5">
            <div class="border-bottom border-ns-dark pb-3 mb-4">
                <span class="badge bg-ns-red mb-2 text-uppercase fw-bold"><i class="fas fa-user-shield me-1"></i> Legal &amp; Data Protection</span>
                <h2 class="text-white fw-bold mb-1">Privacy Policy</h2>
                <p class="text-secondary small mb-0">Effective Date: <?= date('F Y') ?> &bull; NS Prime Sports (GSTIN: 09AIZPG1519P2ZF)</p>
            </div>

            <div class="d-flex flex-column gap-4 text-secondary" style="line-height: 1.75; font-size: 14.5px;">
                <section>
                    <h5 class="text-white fw-bold mb-2">1. Information We Collect</h5>
                    <p class="mb-0">
                        When you browse, register, or place an order on NS Prime Sports, we collect essential details required to fulfill your order and provide customer support—including your full name, email address, phone number, shipping/billing address, order history, and product reviews you choose to submit.
                    </p>
                </section>

                <section>
                    <h5 class="text-white fw-bold mb-2">2. How We Use Your Information</h5>
                    <ul class="mb-0 ps-3">
                        <li>Processing equipment orders, generating GST Tax Invoices, and handling product replacements or bat handle service requests.</li>
                        <li>Transmitting delivery details (name, shipping address, contact number) to our logistics partner <strong>ShipMarket Express</strong> to generate AWB tracking codes and deliver parcels safely.</li>
                        <li>Tracking teammate referral codes and applying eligible referral or coupon discounts accurately.</li>
                        <li>Sending order status notifications and responding to support inquiries.</li>
                    </ul>
                </section>

                <section>
                    <h5 class="text-white fw-bold mb-2">3. Cookies &amp; Language Preferences</h5>
                    <p class="mb-0">
                        We use essential session cookies to keep your shopping cart and account login secure, as well as local preference storage (<code class="text-light">ns_active_lang</code> / <code class="text-light">googtrans</code>) solely to remember your chosen interface language (English, Hindi, Marathi, Tamil, Telugu, or Punjabi).
                    </p>
                </section>

                <section>
                    <h5 class="text-white fw-bold mb-2">4. Payment &amp; Account Security</h5>
                    <p class="mb-0">
                        All account passwords are stored using strong cryptographic hashing, forms are protected by CSRF security tokens, and we never sell, rent, or trade your personal information to third-party marketers.
                    </p>
                </section>

                <section>
                    <h5 class="text-white fw-bold mb-2">5. Your Rights &amp; Contact</h5>
                    <p class="mb-2">
                        You may view or update your account profile, saved addresses, and email notification preferences anytime from your Customer Dashboard, or request assistance via our Contact page.
                    </p>
                    <div class="p-3 bg-dark border border-ns-dark rounded-3 small">
                        <strong class="text-white d-block mb-1">Privacy &amp; Grievance Contact:</strong>
                        <div>NS Prime Sports (Founder: Sagar Gupta &bull; Co-Founder: Neha Gupta) &bull; F9/2, Near EWS Flats, Madhuban Bapudham, Govindpuram Opposite Cut, Matiyala, Ghaziabad, Uttar Pradesh 201002</div>
                        <div>Email: <span class="text-light"><?= e(getSetting('contact_email', 'support@nsprimesports.in')) ?></span> &bull; Phone: <span class="text-light">+91 8799793537 | +91 7678331905</span></div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
