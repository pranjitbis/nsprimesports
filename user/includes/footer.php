<?php
/**
 * NS Prime Sports - Customer Dashboard Minimal Footer (Zero Marketing Footer)
 */
?>
    <!-- Toast Notification Container -->
    <div id="nsToastContainer" style="position: fixed; top: 25px; right: 25px; z-index: 9999;"></div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Swiper 11 JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

    <!-- Hidden Google Translate Element -->
    <div id="google_translate_element" style="position: fixed; bottom: 0; right: 0; opacity: 0; pointer-events: none; width: 1px; height: 1px; overflow: hidden;"></div>

    <!-- Google Translate Script Loader -->
    <script type="text/javascript">
        function googleTranslateElementInit() {
            if (window.google && window.google.translate && window.google.translate.TranslateElement) {
                new google.translate.TranslateElement({
                    pageLanguage: 'en',
                    includedLanguages: 'en,hi,mr,ta,te,pa',
                    autoDisplay: false
                }, 'google_translate_element');
            }
        }
    </script>
    <script type="text/javascript" src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async defer></script>

    <!-- NS Prime Sports Main JS -->
    <script src="<?= asset_url('js/main.js') ?>?v=<?= @filemtime(__DIR__ . '/../../assets/js/main.js') ?: time() ?>"></script>
    <?php require_once __DIR__ . '/../../includes/support_widget.php'; ?>
</body>
</html>
