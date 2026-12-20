<?php
/**
 * NS Prime Sports - Super Admin Platform Settings
 */
$pageTitle = "Platform Settings";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/razorpay.php';

requireAdminLogin();

$db = getDB();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        // 01. General Store & Brand Settings
        updateSetting('site_name', trim($_POST['site_name'] ?? 'NS Prime Sports'));
        $rawSiteUrl = rtrim(trim($_POST['site_url'] ?? 'https://nsprimesports.in'), '/');
        if ($rawSiteUrl === '' || !preg_match('#^https?://#i', $rawSiteUrl)) {
            $rawSiteUrl = 'https://nsprimesports.in';
        }
        updateSetting('site_url', $rawSiteUrl);
        updateSetting('site_tagline', trim($_POST['site_tagline'] ?? ''));
        updateSetting('contact_email', trim($_POST['contact_email'] ?? ''));
        updateSetting('contact_phone', trim($_POST['contact_phone'] ?? ''));
        updateSetting('contact_address', trim($_POST['contact_address'] ?? ''));
        updateSetting('founder_name', trim($_POST['founder_name'] ?? 'Sagar Gupta'));
        updateSetting('cofounder_name', trim($_POST['cofounder_name'] ?? 'Neha Gupta'));

        // Logo Upload / Reset
        $logoErr = '';
        if (!empty($_POST['reset_default_logo'])) {
            updateSetting('site_logo', '');
        } elseif (!empty($_FILES['site_logo']['name'])) {
            $upL = uploadFile($_FILES['site_logo'], 'logos');
            if ($upL['success']) {
                updateSetting('site_logo', $upL['relative_path']);
            } else {
                $logoErr = $upL['error'] ?? 'Logo upload failed.';
            }
        }

        // 02. Store, Currency & Referral Settings
        updateSetting('currency_symbol', trim($_POST['currency_symbol'] ?? '₹'));
        updateSetting('currency_code', strtoupper(trim($_POST['currency_code'] ?? 'INR')) ?: 'INR');
        updateSetting('shipping_type', trim($_POST['shipping_type'] ?? 'paid_threshold'));
        updateSetting('shipping_charge', (string)(float)($_POST['shipping_charge'] ?? 99));
        updateSetting('free_shipping_threshold', (string)(float)($_POST['free_shipping_threshold'] ?? 1999));
        if (isset($_POST['tax_percentage'])) {
            updateSetting('tax_percentage', (string)(float)$_POST['tax_percentage']);
        }
        updateSetting('max_navbar_categories', (string)(int)($_POST['max_navbar_categories'] ?? 7));
        updateSetting('enable_cod', '0');
        updateSetting('enable_demo_payment', !empty($_POST['enable_demo_payment']) ? '1' : '0');
        updateSetting('topbar_promo_coupon', strtoupper(trim($_POST['topbar_promo_coupon'] ?? 'NONE')));
        updateSetting('cart_quick_apply_coupons', !empty($_POST['cart_quick_apply_coupons']) ? '1' : '0');
        updateSetting('referral_discount_enabled', !empty($_POST['referral_discount_enabled']) ? '1' : '0');
        updateSetting('referral_discount_percent', (string)max(0.0, min(100.0, round((float)($_POST['referral_discount_percent'] ?? 10), 2))));

        // 03. Razorpay Payment Gateway Settings (Test / Live)
        updateSetting('enable_razorpay', !empty($_POST['enable_razorpay']) ? '1' : '0');
        $rzpMode = in_array(($_POST['razorpay_mode'] ?? 'test'), ['test', 'live'], true) ? $_POST['razorpay_mode'] : 'test';
        updateSetting('razorpay_mode', $rzpMode);
        updateSetting('razorpay_key_id', trim($_POST['razorpay_key_id'] ?? ''));
        if (isset($_POST['razorpay_key_secret'])) {
            updateSetting('razorpay_key_secret', trim((string)$_POST['razorpay_key_secret']));
        }
        if (isset($_POST['razorpay_webhook_secret'])) {
            updateSetting('razorpay_webhook_secret', trim((string)$_POST['razorpay_webhook_secret']));
        }

        // 04. ShipMarket Delivery Management API
        updateSetting('shipping_api_enabled', !empty($_POST['shipping_api_enabled']) ? '1' : '0');
        updateSetting('shipping_api_provider', trim($_POST['shipping_api_provider'] ?? 'ShipMarket Logistics API'));
        if (!empty($_POST['shipping_api_key'])) {
            updateSetting('shipping_api_key', trim($_POST['shipping_api_key']));
        }
        updateSetting('shipping_default_courier', trim($_POST['shipping_default_courier'] ?? 'ShipMarket Express'));
        updateSetting('shipping_auto_awb', !empty($_POST['shipping_auto_awb']) ? '1' : '0');

        // 05. Email & Notification Settings
        updateSetting('smtp_host', trim($_POST['smtp_host'] ?? 'smtp.hostinger.com'));
        updateSetting('smtp_port', trim($_POST['smtp_port'] ?? '465'));
        updateSetting('smtp_username', trim($_POST['smtp_username'] ?? ''));
        if (!empty($_POST['smtp_password'])) {
            updateSetting('smtp_password', trim($_POST['smtp_password']));
        }
        updateSetting('smtp_sender_name', trim($_POST['smtp_sender_name'] ?? 'NS Prime Sports'));
        updateSetting('smtp_sender_email', trim($_POST['smtp_sender_email'] ?? 'info@nsprimesports.in'));
        updateSetting('smtp_support_email', trim($_POST['smtp_support_email'] ?? 'support@nsprimesports.in'));
        updateSetting('smtp_verify_email', trim($_POST['smtp_verify_email'] ?? 'verify@nsprimesports.in'));
        updateSetting('order_email_enabled', !empty($_POST['order_email_enabled']) ? '1' : '0');
        updateSetting('promotional_email_enabled', !empty($_POST['promotional_email_enabled']) ? '1' : '0');
        updateSetting('admin_email_notifications', !empty($_POST['admin_email_notifications']) ? '1' : '0');

        // 06. Gemini AI Support Settings
        updateSetting('gemini_api_enabled', !empty($_POST['gemini_api_enabled']) ? '1' : '0');
        if (!empty($_POST['gemini_api_key'])) {
            updateSetting('gemini_api_key', trim($_POST['gemini_api_key']));
        }
        updateSetting('gemini_model', trim($_POST['gemini_model'] ?? 'gemini-3-flash-preview'));

        // Preserve existing SEO settings untouched if not submitted
        if (isset($_POST['seo_default_description'])) {
            updateSetting('seo_default_description', trim($_POST['seo_default_description']));
        }
        if (isset($_POST['seo_default_keywords'])) {
            updateSetting('seo_default_keywords', trim($_POST['seo_default_keywords']));
        }
        if (isset($_POST['seo_google_verification'])) {
            updateSetting('seo_google_verification', trim($_POST['seo_google_verification']));
        }

        if ($logoErr !== '') {
            setFlash('warning', 'Settings saved, but Brand Logo could not be updated: ' . $logoErr);
        } else {
            setFlash('success', 'All platform settings saved successfully.');
        }
        header("Location: " . base_url('admin/settings.php'));
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';

$curSym = trim(getSetting('currency_symbol', '₹')) ?: '₹';
$curCode = strtoupper(trim(getSetting('currency_code', 'INR')) ?: 'INR');
$rzpCfg = RazorpayService::getConfig();
$currentShippingType = getSetting('shipping_type', 'paid_threshold');
$curGemModel = getSetting('gemini_model', 'gemini-3-flash-preview');
$currentLogo = trim(getSetting('site_logo', ''));

$currencyPresets = [
    ['symbol' => '₹',   'code' => 'INR', 'label' => 'Indian Rupee'],
    ['symbol' => '$',   'code' => 'USD', 'label' => 'US Dollar'],
    ['symbol' => '€',   'code' => 'EUR', 'label' => 'Euro'],
    ['symbol' => '£',   'code' => 'GBP', 'label' => 'British Pound'],
    ['symbol' => 'د.إ', 'code' => 'AED', 'label' => 'UAE Dirham'],
    ['symbol' => 'A$',  'code' => 'AUD', 'label' => 'Australian Dollar'],
    ['symbol' => 'C$',  'code' => 'CAD', 'label' => 'Canadian Dollar'],
    ['symbol' => 'S$',  'code' => 'SGD', 'label' => 'Singapore Dollar'],
];
$hasMatchedCurrency = false;
foreach ($currencyPresets as $cpItem) {
    if ($cpItem['symbol'] === $curSym) {
        $hasMatchedCurrency = true;
        break;
    }
}
?>

<style>
.ns-cfg-wrap {
    max-width: 100%;
    color: #e4e4e7;
}
.ns-cfg-hero {
    background: linear-gradient(135deg, #141416 0%, #18181b 65%, #1e1316 100%);
    border: 1px solid #27272a;
    border-radius: 14px;
    padding: 20px 24px;
    margin-bottom: 18px;
}
.ns-cfg-icon-box {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background: rgba(229, 9, 20, 0.14);
    border: 1px solid rgba(229, 9, 20, 0.35);
    color: #E50914;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}
.ns-cfg-tabs {
    display: flex;
    flex-wrap: nowrap;
    gap: 8px;
    overflow-x: auto;
    scrollbar-width: none;
    -ms-overflow-style: none;
    padding-bottom: 4px;
    margin-bottom: 20px;
}
.ns-cfg-tabs::-webkit-scrollbar {
    display: none;
}
.ns-cfg-tab {
    background: #141416;
    border: 1px solid #27272a;
    color: #a1a1aa;
    padding: 9px 16px;
    border-radius: 999px;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.18s ease;
}
.ns-cfg-tab:hover {
    background: #1c1c21;
    border-color: #3f3f46;
    color: #ffffff;
}
.ns-cfg-tab.active {
    background: #E50914;
    border-color: #E50914;
    color: #ffffff;
    box-shadow: 0 4px 16px rgba(229, 9, 20, 0.28);
}
.ns-cfg-card {
    background: #141416;
    border: 1px solid #27272a;
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 20px;
    transition: border-color 0.2s ease;
}
.ns-cfg-card:hover {
    border-color: #34343a;
}
.ns-cfg-card-head {
    background: #18181c;
    border-bottom: 1px solid #27272a;
    padding: 14px 20px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.ns-cfg-step-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: rgba(229, 9, 20, 0.14);
    border: 1px solid rgba(229, 9, 20, 0.35);
    color: #E50914;
    font-family: 'Rajdhani', sans-serif;
    font-weight: 800;
    font-size: 14px;
    flex-shrink: 0;
}
.ns-cfg-card-body {
    padding: 20px;
}
.ns-cfg-card .form-control-ns,
.ns-cfg-card .form-select-ns {
    background-color: #101013 !important;
    border: 1px solid #27272a !important;
    color: #ffffff !important;
    border-radius: 8px;
    font-size: 13.5px;
    padding: 10px 13px;
}
.ns-cfg-card .form-control-ns:focus,
.ns-cfg-card .form-select-ns:focus {
    border-color: #E50914 !important;
    box-shadow: 0 0 0 3px rgba(229, 9, 20, 0.2) !important;
    background-color: #141418 !important;
}
.ns-cfg-card .input-group-text {
    background-color: #1c1c21 !important;
    border: 1px solid #27272a !important;
    color: #d4d4d8 !important;
}
.ns-cfg-tile {
    background: #18181c;
    border: 1px solid #27272a;
    border-radius: 10px;
    padding: 12px 14px;
}
.ns-switch .form-check-input {
    width: 2.6em;
    height: 1.35em;
    background-color: #27272a;
    border-color: #3f3f46;
    cursor: pointer;
    box-shadow: none;
}
.ns-switch .form-check-input:checked {
    background-color: #E50914;
    border-color: #E50914;
}
.ns-currency-btn {
    background: #18181c;
    border: 1px solid #27272a;
    color: #d4d4d8;
    font-size: 12px;
    font-weight: 600;
    padding: 6px 11px;
    border-radius: 7px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.ns-currency-btn:hover {
    background: #222228;
    border-color: #3f3f46;
    color: #ffffff;
}
.ns-currency-btn.active {
    background: rgba(229, 9, 20, 0.16);
    border-color: #E50914;
    color: #ffffff;
}
.ns-ship-card {
    background: #18181c;
    border: 1px solid #27272a;
    border-radius: 10px;
    padding: 15px 16px;
    cursor: pointer;
    display: block;
    height: 100%;
    transition: all 0.18s ease;
}
.ns-ship-card:hover {
    background: #1f1f25;
    border-color: #3f3f46;
}
.ns-ship-card .form-check-input {
    background-color: #101013;
    border: 2px solid #52525b;
    box-shadow: none;
    cursor: pointer;
}
.ns-ship-card.is-active-free {
    background: rgba(34, 197, 94, 0.1);
    border-color: #22c55e;
}
.ns-ship-card.is-active-free .form-check-input:checked {
    background-color: #22c55e;
    border-color: #22c55e;
}
.ns-ship-card.is-active-flat {
    background: rgba(229, 9, 20, 0.12);
    border-color: #E50914;
}
.ns-ship-card.is-active-flat .form-check-input:checked {
    background-color: #E50914;
    border-color: #E50914;
}
.ns-ship-card.is-active-threshold {
    background: rgba(234, 179, 8, 0.12);
    border-color: #eab308;
}
.ns-ship-card.is-active-threshold .form-check-input:checked {
    background-color: #eab308;
    border-color: #eab308;
}
.ns-status-pill {
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.4px;
    padding: 5px 10px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.ns-cfg-savebar {
    background: #141416;
    border: 1px solid #27272a;
    border-radius: 12px;
    padding: 16px 20px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.ns-logo-preview {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    object-fit: contain;
    background: #101013;
    border: 1px solid #27272a;
    padding: 4px;
}
</style>

<div class="ns-cfg-wrap pb-4">
    <form method="POST" action="" enctype="multipart/form-data" id="nsSettingsForm">
        <?= csrf_field() ?>

        <!-- Top Executive Header -->
        <div class="ns-cfg-hero">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="ns-cfg-icon-box">
                        <i class="fas fa-sliders"></i>
                    </div>
                    <div>
                        <h4 class="font-display text-white fw-bold mb-0">Website &amp; API Configuration</h4>
                        <div class="text-secondary small">Manage store identity, currency, Razorpay gateway, delivery pricing, courier API, SMTP &amp; AI support.</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="ns-status-pill" style="background: rgba(229, 9, 20, 0.14); border: 1px solid rgba(229, 9, 20, 0.35); color: #fca5a5;">
                        <i class="fas fa-lock"></i> Prepaid Only
                    </span>
                    <span class="ns-status-pill" style="background: <?= $rzpCfg['configured'] ? 'rgba(34, 197, 94, 0.14)' : 'rgba(234, 179, 8, 0.14)' ?>; border: 1px solid <?= $rzpCfg['configured'] ? 'rgba(34, 197, 94, 0.35)' : 'rgba(234, 179, 8, 0.35)' ?>; color: <?= $rzpCfg['configured'] ? '#86efac' : '#fde047' ?>;">
                        <i class="fas fa-shield-halved"></i> Razorpay: <?= strtoupper($rzpCfg['mode']) ?><?= $rzpCfg['configured'] ? ' Ready' : ' Key Needed' ?>
                    </span>
                    <button type="submit" name="save_settings" class="btn btn-ns-red fw-bold px-4">
                        <i class="fas fa-floppy-disk me-2"></i> Save All Settings
                    </button>
                </div>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger border-danger bg-danger bg-opacity-10 text-white mb-3">
                <i class="fas fa-circle-exclamation text-danger me-2"></i><?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- Category Quick Filter Tabs -->
        <div class="ns-cfg-tabs" role="tablist" aria-label="Settings Categories">
            <button type="button" class="ns-cfg-tab active" data-tab="all" onclick="setSettingsTab('all', this)">
                <i class="fas fa-layer-group"></i> All Settings
            </button>
            <button type="button" class="ns-cfg-tab" data-tab="brand" onclick="setSettingsTab('brand', this)">
                <i class="fas fa-store"></i> Brand &amp; Currency
            </button>
            <button type="button" class="ns-cfg-tab" data-tab="payments" onclick="setSettingsTab('payments', this)">
                <i class="fas fa-credit-card"></i> Razorpay Payments
            </button>
            <button type="button" class="ns-cfg-tab" data-tab="delivery" onclick="setSettingsTab('delivery', this)">
                <i class="fas fa-truck-fast"></i> Delivery &amp; Courier
            </button>
            <button type="button" class="ns-cfg-tab" data-tab="comms" onclick="setSettingsTab('comms', this)">
                <i class="fas fa-envelope-open-text"></i> Email &amp; AI Support
            </button>
        </div>

        <!-- 01. Brand & Store Identity -->
        <section class="ns-cfg-card" data-group="brand">
            <div class="ns-cfg-card-head">
                <div class="d-flex align-items-center gap-2">
                    <span class="ns-cfg-step-badge">01</span>
                    <h5 class="font-display text-white fw-bold mb-0">
                        <i class="fas fa-globe text-ns-red me-2"></i> Brand &amp; Store Identity
                    </h5>
                </div>
                <span class="small text-secondary">Storefront header, contact info &amp; invoice details</span>
            </div>
            <div class="ns-cfg-card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label text-secondary small fw-semibold">Website / Store Name</label>
                        <input type="text" name="site_name" class="form-control form-control-ns" value="<?= e(getSetting('site_name', 'NS Prime Sports')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-secondary small fw-semibold">Live Website URL (.in Domain)</label>
                        <input type="url" name="site_url" id="inputSiteUrl" class="form-control form-control-ns font-monospace" value="<?= e(getLiveSiteUrl()) ?>" placeholder="https://nsprimesports.in" required>
                        <div class="form-text text-secondary x-small">Used for webhooks, canonical links &amp; customer emails.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-secondary small fw-semibold">Brand Tagline</label>
                        <input type="text" name="site_tagline" class="form-control form-control-ns" value="<?= e(getSetting('site_tagline')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Contact Email</label>
                        <input type="email" name="contact_email" class="form-control form-control-ns" value="<?= e(getSetting('contact_email')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Contact Phone Number</label>
                        <input type="text" name="contact_phone" class="form-control form-control-ns" value="<?= e(getSetting('contact_phone')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-secondary small fw-semibold">Founder Name</label>
                        <input type="text" name="founder_name" class="form-control form-control-ns" value="<?= e(getSetting('founder_name', 'Sagar Gupta')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-secondary small fw-semibold">Co-Founder Name</label>
                        <input type="text" name="cofounder_name" class="form-control form-control-ns" value="<?= e(getSetting('cofounder_name', 'Neha Gupta')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Physical Store / Warehouse Address</label>
                        <input type="text" name="contact_address" class="form-control form-control-ns" value="<?= e(getSetting('contact_address')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Store Brand Logo</label>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= e(getBrandLogoUrl()) ?>" alt="Store Logo" class="ns-logo-preview">
                            <input type="file" name="site_logo" class="form-control form-control-ns" accept="image/png,image/jpeg,image/webp">
                        </div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-1">
                            <div class="form-text text-secondary x-small m-0">Recommended PNG/WebP/JPG (max 5 MB).</div>
                            <?php if ($currentLogo !== ''): ?>
                                <div class="form-check m-0">
                                    <input class="form-check-input" type="checkbox" name="reset_default_logo" id="chkResetLogo" value="1">
                                    <label class="form-check-label text-warning x-small fw-semibold cursor-pointer" for="chkResetLogo">Reset to Default Crest</label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 02. Storefront, Currency & Referrals -->
        <section class="ns-cfg-card" data-group="brand">
            <div class="ns-cfg-card-head">
                <div class="d-flex align-items-center gap-2">
                    <span class="ns-cfg-step-badge">02</span>
                    <h5 class="font-display text-white fw-bold mb-0">
                        <i class="fas fa-store text-ns-red me-2"></i> Storefront, Currency &amp; Referrals
                    </h5>
                </div>
                <span class="small text-secondary">Display currency, header navigation, promo bar &amp; referral discounts</span>
            </div>
            <div class="ns-cfg-card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label text-secondary small fw-semibold">Currency Symbol</label>
                        <select name="currency_symbol" id="selectCurrencySymbol" class="form-select form-select-ns" onchange="syncCurrencyFromSelect(this)">
                            <?php foreach ($currencyPresets as $cpItem): ?>
                                <option value="<?= e($cpItem['symbol']) ?>" data-code="<?= e($cpItem['code']) ?>" <?= $curSym === $cpItem['symbol'] ? 'selected' : '' ?>>
                                    <?= e($cpItem['symbol']) ?> &mdash; <?= e($cpItem['label']) ?> (<?= e($cpItem['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                            <?php if (!$hasMatchedCurrency): ?>
                                <option value="<?= e($curSym) ?>" data-code="<?= e($curCode) ?>" selected>
                                    <?= e($curSym) ?> &mdash; Custom (<?= e($curCode) ?>)
                                </option>
                            <?php endif; ?>
                        </select>
                        <div class="d-flex flex-wrap gap-1 mt-2" role="group" aria-label="Quick select currency symbol">
                            <?php foreach (array_slice($currencyPresets, 0, 6) as $cpItem): ?>
                                <button type="button"
                                        class="ns-currency-btn <?= $curSym === $cpItem['symbol'] ? 'active' : '' ?>"
                                        data-symbol="<?= e($cpItem['symbol']) ?>"
                                        data-code="<?= e($cpItem['code']) ?>"
                                        onclick="pickCurrencyPreset('<?= e($cpItem['symbol']) ?>', '<?= e($cpItem['code']) ?>')">
                                    <?= e($cpItem['symbol']) ?> <?= e($cpItem['code']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label text-secondary small fw-semibold">Currency Code</label>
                        <input type="text" name="currency_code" id="inputCurrencyCode" class="form-control form-control-ns text-center font-monospace fw-bold" value="<?= e($curCode) ?>" readonly>
                        <div class="form-text text-secondary x-small">Auto-synced on select.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Max Top Navbar Categories (Default: 7)</label>
                        <input type="number" min="1" max="15" name="max_navbar_categories" class="form-control form-control-ns" value="<?= getSetting('max_navbar_categories', '7') ?>">
                        <div class="form-text text-secondary x-small">Direct header categories count. Extra categories move to &ldquo;More Categories&rdquo;.</div>
                    </div>

                    <div class="col-md-6">
                        <div class="ns-cfg-tile d-flex align-items-center justify-content-between h-100">
                            <div>
                                <div class="text-white small fw-bold"><i class="fas fa-lock text-ns-red me-2"></i>Prepaid-Only Checkout Policy</div>
                                <div class="text-secondary x-small">Cash on Delivery is permanently disabled storewide.</div>
                            </div>
                            <span class="badge bg-success bg-opacity-25 border border-success text-success px-2 py-1">Active</span>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="ns-cfg-tile d-flex align-items-center justify-content-between h-100">
                            <div>
                                <label class="text-white small fw-bold mb-0 cursor-pointer" for="chkDemo">Demo Online Payment Simulator</label>
                                <div class="text-secondary x-small">Allow simulated UPI/Card tests alongside Razorpay.</div>
                            </div>
                            <div class="form-check form-switch ns-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="enable_demo_payment" id="chkDemo" value="1" <?= getSetting('enable_demo_payment', '1') === '1' ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="ns-cfg-tile d-flex align-items-center justify-content-between h-100">
                            <div>
                                <label class="text-white small fw-bold mb-0 cursor-pointer" for="chkRefGlobal">Product Referral Discount System</label>
                                <div class="text-secondary x-small">Reward customers who share product referral links.</div>
                            </div>
                            <div class="form-check form-switch ns-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="referral_discount_enabled" id="chkRefGlobal" value="1" <?= getSetting('referral_discount_enabled', '1') === '1' ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Default Referral Discount Percentage (0 &ndash; 100%)</label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" max="100" name="referral_discount_percent" class="form-control form-control-ns" value="<?= e(getSetting('referral_discount_percent', '10')) ?>">
                            <span class="input-group-text">%</span>
                        </div>
                        <div class="form-text text-secondary x-small">Per-product overrides can be managed in Admin &rarr; Referrals.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Top Announcement Bar Coupon Code</label>
                        <?php
                            $allActiveCpSettings = $db->query("SELECT code, discount_type, discount_value FROM coupons WHERE status = 'active' AND start_date <= CURDATE() AND expiry_date >= CURDATE() ORDER BY id ASC")->fetchAll();
                            $selTopCp = strtoupper(trim(getSetting('topbar_promo_coupon', 'WELCOME10')));
                        ?>
                        <select name="topbar_promo_coupon" class="form-select form-select-ns">
                            <option value="NONE" <?= ($selTopCp === '' || $selTopCp === 'NONE') ? 'selected' : '' ?>>None (Hide Coupon from Top Bar)</option>
                            <?php foreach ($allActiveCpSettings as $scp): ?>
                                <option value="<?= e($scp['code']) ?>" <?= strtoupper($scp['code']) === $selTopCp ? 'selected' : '' ?>>
                                    <?= e($scp['code']) ?> (<?= $scp['discount_type'] === 'percentage' ? (float)$scp['discount_value'] . '% OFF' : $curSym . (float)$scp['discount_value'] . ' OFF' ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <div class="ns-cfg-tile d-flex align-items-center justify-content-between h-100 mt-md-4">
                            <div>
                                <label class="text-white small fw-bold mb-0 cursor-pointer" for="chkCartQuickCp">&ldquo;Quick Apply&rdquo; Coupon Chips in Cart</label>
                                <div class="text-secondary x-small">Display one-click coupon badges inside Your Shopping Cart.</div>
                            </div>
                            <div class="form-check form-switch ns-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="cart_quick_apply_coupons" id="chkCartQuickCp" value="1" <?= getSetting('cart_quick_apply_coupons', '0') === '1' ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 03. Razorpay Payment Gateway -->
        <section class="ns-cfg-card" data-group="payments" id="razorpaySettingsSection">
            <div class="ns-cfg-card-head">
                <div class="d-flex align-items-center gap-2">
                    <span class="ns-cfg-step-badge">03</span>
                    <h5 class="font-display text-white fw-bold mb-0">
                        <i class="fas fa-shield-halved text-ns-red me-2"></i> Razorpay Payment Gateway (Test &amp; Live Keys)
                    </h5>
                </div>
                <?php if ($rzpCfg['configured']): ?>
                    <span class="ns-status-pill" style="background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.35); color: #86efac;">
                        <i class="fas fa-circle-check"></i> <?= strtoupper($rzpCfg['mode']) ?> Mode Active
                    </span>
                <?php else: ?>
                    <span class="ns-status-pill" style="background: rgba(234, 179, 8, 0.15); border: 1px solid rgba(234, 179, 8, 0.35); color: #fde047;">
                        <i class="fas fa-key"></i> Awaiting Key Secret
                    </span>
                <?php endif; ?>
            </div>
            <div class="ns-cfg-card-body">
                <?php if ($rzpCfg['key_mismatch']): ?>
                    <div class="alert alert-warning border-warning bg-warning bg-opacity-10 text-warning small py-2 mb-3">
                        <i class="fas fa-triangle-exclamation me-1"></i>
                        <strong>Mode Mismatch:</strong> Selected mode is <code><?= strtoupper($rzpCfg['mode']) ?></code>, but your Key ID starts with <code><?= e($rzpCfg['key_prefix_mode']) ?></code>. Please match them before live payments.
                    </div>
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="ns-cfg-tile d-flex align-items-center justify-content-between h-100">
                            <div>
                                <label class="text-white small fw-bold mb-0 cursor-pointer" for="chkRazorpay">Enable Razorpay Checkout</label>
                                <div class="text-secondary x-small">Accept UPI, Cards, NetBanking &amp; Wallets at checkout.</div>
                            </div>
                            <div class="form-check form-switch ns-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="enable_razorpay" id="chkRazorpay" value="1" <?= $rzpCfg['enabled'] ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Environment Mode</label>
                        <select name="razorpay_mode" id="razorpayModeSelect" class="form-select form-select-ns">
                            <option value="test" <?= $rzpCfg['mode'] === 'test' ? 'selected' : '' ?>>Test Mode (Sandbox - rzp_test_...)</option>
                            <option value="live" <?= $rzpCfg['mode'] === 'live' ? 'selected' : '' ?>>Live Production (Real Money - rzp_live_...)</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Razorpay Key ID (Editable)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-id-badge text-ns-red"></i></span>
                            <input type="text"
                                   name="razorpay_key_id"
                                   id="inputRzpKeyId"
                                   class="form-control form-control-ns font-monospace"
                                   placeholder="rzp_test_xxxxxxxxxxxxxx"
                                   value="<?= e($rzpCfg['key_id']) ?>">
                        </div>
                        <div class="form-text text-secondary x-small">Razorpay Dashboard &rarr; Account &amp; Settings &rarr; API Keys.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Razorpay Key Secret (Editable)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-key text-ns-red"></i></span>
                            <input type="password"
                                   name="razorpay_key_secret"
                                   id="inputRzpKeySecret"
                                   class="form-control form-control-ns font-monospace"
                                   placeholder="<?= $rzpCfg['key_secret'] !== '' ? 'Saved (enter new secret to replace)' : 'Enter Key Secret' ?>"
                                   value="<?= e($rzpCfg['key_secret']) ?>">
                            <button type="button" class="btn btn-outline-secondary border-ns-dark" onclick="toggleSecretField('inputRzpKeySecret', this)" title="Show / Hide Secret">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="form-text text-secondary x-small">Used server-side for order creation &amp; HMAC-SHA256 verification.</div>
                    </div>

                    <div class="col-md-7">
                        <label class="form-label text-secondary small fw-semibold">Razorpay Webhook Secret (Optional)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-shield"></i></span>
                            <input type="password"
                                   name="razorpay_webhook_secret"
                                   id="inputRzpWebhookSecret"
                                   class="form-control form-control-ns font-monospace"
                                   placeholder="Optional webhook verification secret"
                                   value="<?= e($rzpCfg['webhook_secret']) ?>">
                            <button type="button" class="btn btn-outline-secondary border-ns-dark" onclick="toggleSecretField('inputRzpWebhookSecret', this)" title="Show / Hide Webhook Secret">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-5 d-flex flex-column justify-content-end">
                        <button type="button" id="btnTestRzpConn" onclick="testRazorpayConnection()" class="btn btn-outline-ns w-100 fw-bold">
                            <i class="fas fa-plug me-2"></i> Test Razorpay API Keys
                        </button>
                        <div id="rzpTestResult" class="small mt-2 d-none"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 04. Delivery Charge System & Policy -->
        <section class="ns-cfg-card" data-group="delivery">
            <div class="ns-cfg-card-head">
                <div class="d-flex align-items-center gap-2">
                    <span class="ns-cfg-step-badge">04</span>
                    <h5 class="font-display text-white fw-bold mb-0">
                        <i class="fas fa-truck-fast text-ns-red me-2"></i> Delivery Charge System &amp; Policy
                    </h5>
                </div>
                <span class="small text-secondary">Configure free, flat, or order-threshold shipping rules</span>
            </div>
            <div class="ns-cfg-card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label text-secondary small fw-semibold mb-2">Select Delivery Charge Model</label>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label id="cardShipFree" class="ns-ship-card <?= $currentShippingType === 'free' ? 'is-active-free' : '' ?>" for="shipFree">
                                    <div class="form-check mb-1">
                                        <input class="form-check-input" type="radio" name="shipping_type" id="shipFree" value="free" <?= $currentShippingType === 'free' ? 'checked' : '' ?> onchange="toggleShippingInputs()">
                                        <span class="fw-bold text-white small">
                                            <i class="fas fa-gift text-success me-1"></i> 100% Free Delivery
                                        </span>
                                    </div>
                                    <div class="small text-secondary ps-4">
                                        Zero delivery charges on all customer orders regardless of cart total.
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <label id="cardShipFlat" class="ns-ship-card <?= $currentShippingType === 'paid_flat' ? 'is-active-flat' : '' ?>" for="shipFlat">
                                    <div class="form-check mb-1">
                                        <input class="form-check-input" type="radio" name="shipping_type" id="shipFlat" value="paid_flat" <?= $currentShippingType === 'paid_flat' ? 'checked' : '' ?> onchange="toggleShippingInputs()">
                                        <span class="fw-bold text-white small">
                                            <i class="fas fa-money-bill-wave text-ns-red me-1"></i> Flat Paid Delivery
                                        </span>
                                    </div>
                                    <div class="small text-secondary ps-4">
                                        Fixed delivery charge applied to every order regardless of cart value.
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <label id="cardShipThreshold" class="ns-ship-card <?= $currentShippingType === 'paid_threshold' ? 'is-active-threshold' : '' ?>" for="shipThreshold">
                                    <div class="form-check mb-1">
                                        <input class="form-check-input" type="radio" name="shipping_type" id="shipThreshold" value="paid_threshold" <?= $currentShippingType === 'paid_threshold' ? 'checked' : '' ?> onchange="toggleShippingInputs()">
                                        <span class="fw-bold text-white small">
                                            <i class="fas fa-sliders text-warning me-1"></i> Conditional (Threshold)
                                        </span>
                                    </div>
                                    <div class="small text-secondary ps-4">
                                        Free delivery above minimum order amount; paid delivery charge below it.
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6" id="wrapShippingCharge">
                        <label class="form-label text-secondary small fw-semibold">Standard Delivery Charge (<span class="js-currency-sym"><?= e($curSym) ?></span>)</label>
                        <div class="input-group">
                            <span class="input-group-text fw-bold js-currency-sym"><?= e($curSym) ?></span>
                            <input type="number" step="0.01" min="0" name="shipping_charge" id="inputShippingCharge" class="form-control form-control-ns" value="<?= getSetting('shipping_charge', '99.00') ?>" required>
                        </div>
                        <div class="form-text text-secondary x-small">Delivery fee applied when shipping is paid (e.g. <span class="js-currency-sym"><?= e($curSym) ?></span>99.00).</div>
                    </div>

                    <div class="col-md-6" id="wrapShippingThreshold">
                        <label class="form-label text-secondary small fw-semibold">Free Delivery Minimum Order Amount (<span class="js-currency-sym"><?= e($curSym) ?></span>)</label>
                        <div class="input-group">
                            <span class="input-group-text fw-bold js-currency-sym"><?= e($curSym) ?></span>
                            <input type="number" step="0.01" min="0" name="free_shipping_threshold" id="inputShippingThreshold" class="form-control form-control-ns" value="<?= getSetting('free_shipping_threshold', '1999.00') ?>">
                        </div>
                        <div class="form-text text-secondary x-small">Orders above this amount qualify for free shipping (e.g. <span class="js-currency-sym"><?= e($curSym) ?></span>1999.00).</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 05. ShipMarket Delivery Management & Courier API -->
        <section class="ns-cfg-card" data-group="delivery">
            <div class="ns-cfg-card-head">
                <div class="d-flex align-items-center gap-2">
                    <span class="ns-cfg-step-badge">05</span>
                    <h5 class="font-display text-white fw-bold mb-0">
                        <i class="fas fa-boxes-packing text-ns-red me-2"></i> ShipMarket Delivery &amp; Courier API
                    </h5>
                </div>
                <span class="ns-status-pill" style="background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.35); color: #86efac;">
                    <i class="fas fa-circle-check"></i> Integration Ready
                </span>
            </div>
            <div class="ns-cfg-card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Shipping Provider Name</label>
                        <input type="text" name="shipping_api_provider" class="form-control form-control-ns" value="<?= e(getSetting('shipping_api_provider', 'ShipMarket Logistics API')) ?>">
                        <div class="form-text text-secondary x-small">Courier aggregation and dispatch gateway title</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-semibold">Default Courier Partner</label>
                        <input type="text" name="shipping_default_courier" class="form-control form-control-ns" value="<?= e(getSetting('shipping_default_courier', 'ShipMarket Express')) ?>">
                        <div class="form-text text-secondary x-small">Displayed on tracking pages and order invoices</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label text-secondary small fw-semibold">ShipMarket API Secret Key (40-char Hex Token)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-key text-ns-red"></i></span>
                            <input type="password" name="shipping_api_key" id="inputShipApiKey" class="form-control form-control-ns font-monospace" value="<?= e(getSetting('shipping_api_key', '208262e7e98384ba3c1740de0d92115c5290edb5')) ?>" placeholder="Enter ShipMarket API key">
                            <button type="button" class="btn btn-outline-secondary border-ns-dark" onclick="toggleSecretField('inputShipApiKey', this)" title="Show / Hide Token">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="ns-cfg-tile d-flex align-items-center justify-content-between h-100">
                            <div>
                                <label class="text-white small fw-bold mb-0 cursor-pointer" for="chkShipApi">Live ShipMarket API Sync</label>
                                <div class="text-secondary x-small">Sync order manifestation and pull live AWB updates.</div>
                            </div>
                            <div class="form-check form-switch ns-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="shipping_api_enabled" id="chkShipApi" value="1" <?= getSetting('shipping_api_enabled', '1') === '1' ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="ns-cfg-tile d-flex align-items-center justify-content-between h-100">
                            <div>
                                <label class="text-white small fw-bold mb-0 cursor-pointer" for="chkAutoAwb">Auto-Generate AWB Number</label>
                                <div class="text-secondary x-small">Generate AWB automatically upon order placement &amp; invoice.</div>
                            </div>
                            <div class="form-check form-switch ns-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="shipping_auto_awb" id="chkAutoAwb" value="1" <?= getSetting('shipping_auto_awb', '1') === '1' ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 06. Email SMTP & Notification Toggles -->
        <section class="ns-cfg-card" data-group="comms">
            <div class="ns-cfg-card-head">
                <div class="d-flex align-items-center gap-2">
                    <span class="ns-cfg-step-badge">06</span>
                    <h5 class="font-display text-white fw-bold mb-0">
                        <i class="fas fa-envelope-open-text text-ns-red me-2"></i> Transactional SMTP &amp; Email Alerts
                    </h5>
                </div>
                <span class="small text-secondary">Hostinger mail server, sender aliases &amp; automated notifications</span>
            </div>
            <div class="ns-cfg-card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label text-secondary small fw-semibold">SMTP Host</label>
                        <input type="text" name="smtp_host" class="form-control form-control-ns" placeholder="smtp.hostinger.com" value="<?= e(getSetting('smtp_host', 'smtp.hostinger.com')) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label text-secondary small fw-semibold">SMTP Port (SSL)</label>
                        <input type="text" name="smtp_port" class="form-control form-control-ns text-center font-monospace" placeholder="465" value="<?= e(getSetting('smtp_port', '465')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-secondary small fw-semibold">SMTP Username</label>
                        <input type="text" name="smtp_username" class="form-control form-control-ns" value="<?= e(getSetting('smtp_username', 'info@nsprimesports.in')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-secondary small fw-semibold">SMTP Password</label>
                        <input type="password" name="smtp_password" class="form-control form-control-ns" placeholder="Leave blank to retain current">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-secondary small fw-semibold">Sender Name</label>
                        <input type="text" name="smtp_sender_name" class="form-control form-control-ns" value="<?= e(getSetting('smtp_sender_name', 'NS Prime Sports')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-secondary small fw-semibold">Product &amp; Info Email</label>
                        <input type="email" name="smtp_sender_email" class="form-control form-control-ns" value="<?= e(getSetting('smtp_sender_email', 'info@nsprimesports.in')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-secondary small fw-semibold">Support Alias Email</label>
                        <input type="email" name="smtp_support_email" class="form-control form-control-ns" value="<?= e(getSetting('smtp_support_email', 'support@nsprimesports.in')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-secondary small fw-semibold">OTP Verify Alias Email</label>
                        <input type="email" name="smtp_verify_email" class="form-control form-control-ns" value="<?= e(getSetting('smtp_verify_email', 'verify@nsprimesports.in')) ?>">
                    </div>

                    <div class="col-12 mt-2">
                        <hr class="border-ns-dark my-1">
                    </div>

                    <div class="col-md-4">
                        <div class="ns-cfg-tile d-flex align-items-center justify-content-between h-100">
                            <label class="text-white small fw-semibold mb-0 cursor-pointer" for="chkOrderE">Order Confirmation Emails</label>
                            <div class="form-check form-switch ns-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="order_email_enabled" id="chkOrderE" value="1" <?= getSetting('order_email_enabled', '1') === '1' ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="ns-cfg-tile d-flex align-items-center justify-content-between h-100">
                            <label class="text-white small fw-semibold mb-0 cursor-pointer" for="chkPromoE">Promotional Dispatches</label>
                            <div class="form-check form-switch ns-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="promotional_email_enabled" id="chkPromoE" value="1" <?= getSetting('promotional_email_enabled', '1') === '1' ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="ns-cfg-tile d-flex align-items-center justify-content-between h-100">
                            <label class="text-white small fw-semibold mb-0 cursor-pointer" for="chkAdminE">Admin New Order Alerts</label>
                            <div class="form-check form-switch ns-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="admin_email_notifications" id="chkAdminE" value="1" <?= getSetting('admin_email_notifications', '1') === '1' ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 07. Gemini AI Support Team -->
        <section class="ns-cfg-card" data-group="comms">
            <div class="ns-cfg-card-head">
                <div class="d-flex align-items-center gap-2">
                    <span class="ns-cfg-step-badge">07</span>
                    <h5 class="font-display text-white fw-bold mb-0">
                        <i class="fas fa-brain text-ns-red me-2"></i> Gemini AI Support Team (Website-Trained)
                    </h5>
                </div>
                <span class="small text-secondary">Trained dynamically on catalog, pricing, coupons &amp; policies</span>
            </div>
            <div class="ns-cfg-card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="ns-cfg-tile d-flex align-items-center justify-content-between h-100">
                            <div>
                                <label class="text-white small fw-bold mb-0 cursor-pointer" for="chkGemini">Enable Gemini AI Support</label>
                                <div class="text-secondary x-small">Powers live storefront chat &amp; admin draft replies.</div>
                            </div>
                            <div class="form-check form-switch ns-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="gemini_api_enabled" id="chkGemini" value="1" <?= getSetting('gemini_api_enabled', '0') === '1' ? 'checked' : '' ?>>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-secondary small fw-semibold">Gemini API Key (Stored Securely)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-key text-ns-red"></i></span>
                            <input type="password" name="gemini_api_key" id="inputGeminiKey" class="form-control form-control-ns" placeholder="Leave blank to keep existing key">
                            <button type="button" class="btn btn-outline-secondary border-ns-dark" onclick="toggleSecretField('inputGeminiKey', this)" title="Show / Hide API Key">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-secondary small fw-semibold">Gemini Model Selection</label>
                        <select name="gemini_model" class="form-select form-select-ns">
                            <option value="gemini-3-flash-preview" <?= $curGemModel === 'gemini-3-flash-preview' ? 'selected' : '' ?>>gemini-3-flash-preview (Recommended &bull; Fastest)</option>
                            <option value="gemini-3.5-flash-lite" <?= $curGemModel === 'gemini-3.5-flash-lite' ? 'selected' : '' ?>>gemini-3.5-flash-lite (Lite Backup)</option>
                            <option value="gemini-3.5-flash" <?= $curGemModel === 'gemini-3.5-flash' ? 'selected' : '' ?>>gemini-3.5-flash (Balanced)</option>
                        </select>
                    </div>
                </div>
            </div>
        </section>

        <!-- Bottom Save Bar -->
        <div class="ns-cfg-savebar">
            <div class="small text-secondary">
                <i class="fas fa-circle-info text-ns-red me-1"></i> Changes take effect immediately across the storefront, checkout, and email services.
            </div>
            <button type="submit" name="save_settings" class="btn btn-ns-red btn-lg px-5 fw-bold">
                <i class="fas fa-floppy-disk me-2"></i> Save All Platform Settings
            </button>
        </div>
    </form>
</div>

<script>
function setSettingsTab(tab, btn) {
    document.querySelectorAll('.ns-cfg-tab').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    document.querySelectorAll('section.ns-cfg-card').forEach(card => {
        if (tab === 'all' || card.dataset.group === tab) {
            card.classList.remove('d-none');
        } else {
            card.classList.add('d-none');
        }
    });
}

function applyCurrencySelection(symbol, code) {
    const sel = document.getElementById('selectCurrencySymbol');
    const codeInp = document.getElementById('inputCurrencyCode');
    if (sel && sel.value !== symbol) {
        sel.value = symbol;
    }
    if (codeInp && code) {
        codeInp.value = code;
    }
    document.querySelectorAll('.ns-currency-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.symbol === symbol);
    });
    document.querySelectorAll('.js-currency-sym').forEach(el => {
        el.textContent = symbol;
    });
}

function syncCurrencyFromSelect(sel) {
    if (!sel) return;
    const opt = sel.options[sel.selectedIndex];
    const symbol = sel.value || '₹';
    const code = (opt && opt.dataset && opt.dataset.code) ? opt.dataset.code : 'INR';
    applyCurrencySelection(symbol, code);
}

function pickCurrencyPreset(symbol, code) {
    applyCurrencySelection(symbol, code);
}

function toggleShippingInputs() {
    const isFree = document.getElementById('shipFree') && document.getElementById('shipFree').checked;
    const isFlat = document.getElementById('shipFlat') && document.getElementById('shipFlat').checked;

    const cardFree = document.getElementById('cardShipFree');
    const cardFlat = document.getElementById('cardShipFlat');
    const cardThreshold = document.getElementById('cardShipThreshold');
    if (cardFree) cardFree.classList.toggle('is-active-free', !!isFree);
    if (cardFlat) cardFlat.classList.toggle('is-active-flat', !!isFlat);
    if (cardThreshold) cardThreshold.classList.toggle('is-active-threshold', !isFree && !isFlat);

    const wrapCharge = document.getElementById('wrapShippingCharge');
    const wrapThreshold = document.getElementById('wrapShippingThreshold');

    if (wrapCharge && wrapThreshold) {
        if (isFree) {
            wrapCharge.style.opacity = '0.35';
            wrapThreshold.style.opacity = '0.35';
        } else if (isFlat) {
            wrapCharge.style.opacity = '1';
            wrapThreshold.style.opacity = '0.35';
        } else {
            wrapCharge.style.opacity = '1';
            wrapThreshold.style.opacity = '1';
        }
    }
}
document.addEventListener('DOMContentLoaded', toggleShippingInputs);

function toggleSecretField(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    const isPass = inp.type === 'password';
    inp.type = isPass ? 'text' : 'password';
    const icon = btn.querySelector('i');
    if (icon) {
        icon.className = isPass ? 'fas fa-eye-slash' : 'fas fa-eye';
    }
}

async function testRazorpayConnection() {
    const btn = document.getElementById('btnTestRzpConn');
    const out = document.getElementById('rzpTestResult');
    const keyId = document.getElementById('inputRzpKeyId')?.value.trim() || '';
    const keySecret = document.getElementById('inputRzpKeySecret')?.value.trim() || '';
    const csrfToken = document.querySelector('input[name="csrf_token"]')?.value || '';

    if (!out || !btn) return;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Testing Razorpay API...';
    out.className = 'small mt-2 text-info';
    out.textContent = 'Contacting api.razorpay.com...';
    out.classList.remove('d-none');

    try {
        const resp = await fetch('<?= base_url('admin/ajax-test-razorpay.php') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                csrf_token: csrfToken,
                key_id: keyId,
                key_secret: keySecret
            })
        });
        const data = await resp.json();
        out.className = 'small mt-2 ' + (data.success ? 'text-success fw-semibold' : 'text-danger');
        out.innerHTML = '<i class="fas ' + (data.success ? 'fa-circle-check' : 'fa-circle-exclamation') + ' me-1"></i>' + (data.message || 'Check completed.');
    } catch (e) {
        out.className = 'small mt-2 text-danger';
        out.textContent = 'Network error while testing Razorpay credentials.';
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-plug me-2"></i> Test Razorpay API Keys';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
