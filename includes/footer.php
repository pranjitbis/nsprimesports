<?php
/**
 * NS Prime Sports - Global Footer
 */
$db = getDB();
$footerCats = $db->query("SELECT name, slug FROM categories WHERE status = 'active' ORDER BY display_order ASC LIMIT 6")->fetchAll();
?>
    <!-- Toast Notification Container -->
    <div id="nsToastContainer" style="position: fixed; top: 25px; right: 25px; z-index: 9999;"></div>

    <!-- Footer -->
    <footer class="ns-footer">
        <div class="container-fluid px-3 px-md-4 px-xl-5">
            <div class="row g-4">
                <!-- Col 1: Brand & Bio -->
                <div class="col-lg-4 col-md-6">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <img src="<?= e(getBrandLogoUrl()) ?>" alt="NS Prime Sports" style="height: 48px; max-width: 120px; object-fit: contain; border-radius: 6px;">
                        <span class="fs-4 fw-black text-white">NS PRIME <span class="text-ns-red">SPORTS</span></span>
                    </div>
                    <p class="text-secondary small mb-3">
                        <strong class="text-white">NS Prime Sports Pvt. Ltd.</strong> is a cricket equipment manufacturer and sports accessories wholesaler based in Madhuban Bapudham, Ghaziabad, Uttar Pradesh. Founded by Sagar Gupta with Co-Founder Neha Gupta, offering offline retail &amp; wholesale in Ghaziabad plus online ordering across India and internationally.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-dark border border-secondary text-light p-2"><i class="fas fa-shield-halved text-ns-red me-1"></i> 100% Authentic</span>
                        <span class="badge bg-dark border border-secondary text-light p-2"><i class="fas fa-truck-fast text-ns-red me-1"></i> Fast Shipping</span>
                        <span class="badge bg-dark border border-secondary text-light p-2"><i class="fas fa-rotate-left text-ns-red me-1"></i> 10-Day Replacement Only</span>
                    </div>
                </div>

                <!-- Col 2: Quick Links -->
                <div class="col-lg-2 col-md-6 col-6">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled d-flex flex-direction-column flex-column gap-2">
                        <li><a href="<?= base_url() ?>"><i class="fas fa-angle-right me-1 text-ns-red"></i> Home</a></li>
                        <li><a href="<?= base_url('products.php') ?>"><i class="fas fa-angle-right me-1 text-ns-red"></i> All Products</a></li>
                        <li><a href="<?= base_url('cart.php') ?>"><i class="fas fa-angle-right me-1 text-ns-red"></i> Shopping Cart</a></li>
                        <li><a href="<?= base_url('track-order.php') ?>"><i class="fas fa-angle-right me-1 text-ns-red"></i> Track Orders</a></li>
                        <li><a href="<?= base_url('about.php') ?>"><i class="fas fa-angle-right me-1 text-ns-red"></i> About Us</a></li>
                        <li><a href="<?= base_url('contact.php') ?>"><i class="fas fa-angle-right me-1 text-ns-red"></i> Contact Us</a></li>
                        <li><a href="<?= base_url('privacy.php') ?>"><i class="fas fa-angle-right me-1 text-ns-red"></i> Privacy Policy</a></li>
                        <li><a href="<?= base_url('admin/login.php') ?>" target="_blank"><i class="fas fa-lock me-1 text-ns-red"></i> Admin Portal</a></li>
                    </ul>
                </div>

                <!-- Col 3: Categories -->
                <div class="col-lg-3 col-md-6 col-6">
                    <h5>Top Categories</h5>
                    <ul class="list-unstyled d-flex flex-column gap-2">
                        <?php foreach ($footerCats as $fc): ?>
                            <li>
                                <a href="<?= base_url('products.php?category=' . urlencode($fc['slug'])) ?>">
                                    <i class="fas fa-angle-right me-1 text-ns-red"></i> <?= e($fc['name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Col 4: Contact & Support -->
                <div class="col-lg-3 col-md-6">
                    <h5>Contact Us</h5>
                    <ul class="list-unstyled text-secondary small d-flex flex-column gap-2">
                        <li class="d-flex align-items-start gap-2">
                            <i class="fas fa-map-location-dot text-ns-red mt-1"></i>
                            <span><?= e(getSetting('contact_address', 'F9/2, Near EWS Flats, Madhuban Bapudham, Govindpuram Opposite Cut, Matiyala, Ghaziabad, Uttar Pradesh 201002')) ?></span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i class="fas fa-phone-volume text-ns-red"></i>
                            <span><?= e(getSetting('contact_phone', '+91 9899872515 | +91 7678331905')) ?></span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i class="fas fa-envelope-open-text text-ns-red"></i>
                            <span><?= e(getSetting('contact_email', 'support@nsprimesports.in')) ?></span>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="fas fa-clock text-ns-red mt-1"></i>
                            <div>
                                <div class="text-light">Opening Days: <strong class="text-white">Tuesday &ndash; Sunday</strong></div>
                                <div>Opening Time: <strong class="text-white">11:00 AM &ndash; 7:30 PM</strong></div>
                                <div class="text-danger fw-semibold">Closing Day: Monday</div>
                            </div>
                        </li>
                    </ul>
                    <div class="mt-3">
                        <div class="fw-semibold text-white small mb-2">Supported Payment Methods:</div>
                        <div class="d-flex gap-2 text-secondary fs-5">
                            <i class="fab fa-cc-visa text-light" title="Visa"></i>
                            <i class="fab fa-cc-mastercard text-light" title="Mastercard"></i>
                            <i class="fas fa-building-columns text-light" title="NetBanking Prepaid"></i>
                            <i class="fas fa-qrcode text-warning" title="UPI Payment"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Full-Width Bottom Copyright Bar -->
        <div class="ns-footer-bottom w-100 mt-5">
            <div class="container-fluid px-3 px-md-4 px-xl-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center text-center text-md-start gap-2 ns-footer-bottom-row">
                    <div>
                        &copy; <span id="nsCopyYear"><?= date('Y') ?></span> <strong class="text-white"><?= e(stripos($siteName, 'Pvt') !== false ? $siteName : $siteName . ' Pvt. Ltd.') ?></strong> All Rights Reserved.
                    </div>
                    <div>
                        <span class="text-secondary small">Authorized Cricket &amp; Sports Equipment Manufacturer (Pvt. Ltd.)</span>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <script>
        (function(){ var el = document.getElementById('nsCopyYear'); if (el) el.textContent = String(new Date().getFullYear()); })();
    </script>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Swiper 11 JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

    <!-- Hidden Google Translate Element -->
    <div id="google_translate_element" style="position: fixed; bottom: 0; right: 0; opacity: 0; pointer-events: none; width: 1px; height: 1px; overflow: hidden;"></div>
    
    <!-- Google Translate Script Loader -->
    <script type="text/javascript">
        function googleTranslateElementInit() {
            new google.translate.TranslateElement({
                pageLanguage: 'en',
                includedLanguages: 'en,hi,mr,ta,te,pa',
                autoDisplay: false
            }, 'google_translate_element');
        }
    </script>
    <script type="text/javascript" src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async defer></script>

    <!-- NS Prime Sports Main JS -->
    <script src="<?= asset_url('js/main.js') ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/main.js') ?: time() ?>"></script>
    <?php require_once __DIR__ . '/support_widget.php'; ?>
</body>
</html>
