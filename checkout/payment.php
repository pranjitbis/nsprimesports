<?php
/**
 * NS Prime Sports - Checkout: Prepaid Online Payment Gateway (Razorpay)
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/razorpay.php';
require_once __DIR__ . '/../includes/order_service.php';

$summary = getCartSummary();
if (empty($summary['items'])) {
    header("Location: " . base_url('cart.php'));
    exit;
}

if (empty($_SESSION['checkout_address'])) {
    header("Location: " . base_url('checkout/address.php'));
    exit;
}

$addr = $_SESSION['checkout_address'];
$user = getLoggedInUser();
$rzpConfig = RazorpayService::getConfig();
$enableRazorpay = $rzpConfig['enabled'];
$razorpayReady = $rzpConfig['enabled'] && $rzpConfig['configured'];
$enableDemo = getSetting('enable_demo_payment', '1') === '1';

// Strictly Prepaid Payment Methods (COD permanently disabled)
$defaultMethod = ($razorpayReady || $enableRazorpay || !$enableDemo) ? 'razorpay' : 'demo_online';

$error = '';

// Handle Prepaid Payment Submissions (Razorpay executes via JS -> api/razorpay-verify.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $paymentMethod = $_POST['payment_method'] ?? $defaultMethod;
        $demoSimulation = $_POST['demo_simulation'] ?? 'success';
        $demoSubMode = $_POST['demo_sub_mode'] ?? 'upi';
        $custEmail = trim($_POST['guest_email'] ?? ($user['email'] ?? 'guest@nsprimesports.com'));

        if ($paymentMethod === 'cod') {
            $error = 'Cash on Delivery (COD) is disabled. All NS Prime Sports orders require online prepaid payment.';
        } elseif ($paymentMethod === 'razorpay') {
            $error = $razorpayReady
                ? 'Please complete the Razorpay popup checkout with JavaScript enabled.'
                : 'Razorpay API Keys are not configured yet. Please add them in Super Admin Settings.';
        } elseif ($paymentMethod === 'demo_online' && $demoSimulation === 'fail') {
            $_SESSION['failed_payment_reason'] = 'Bank server rejected demo online transaction. Insufficient funds or invalid OTP simulation.';
            header("Location: " . base_url('checkout/failed.php'));
            exit;
        } elseif ($paymentMethod === 'demo_online' && $enableDemo) {
            $res = createNsOrderFromCart([
                'payment_method'  => 'demo_online',
                'payment_gateway' => 'demo_online',
                'payment_mode'    => $demoSubMode,
                'payment_status'  => 'paid',
                'order_status'    => 'confirmed',
                'customer_email'  => $custEmail,
                'notes'           => 'Prepaid order placed via Demo Online Simulator',
            ]);

            if ($res['success']) {
                header("Location: " . base_url('checkout/success.php?order_id=' . $res['order_id']));
                exit;
            }
            $error = $res['error'] ?? 'Failed to process order.';
        } else {
            $error = 'Please choose an active prepaid payment method.';
        }
    }
}

$pageTitle = "Checkout - Payment Gateway";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="py-4">
    <div class="container">
        <!-- Checkout Steps Progress Bar -->
        <?php $checkoutStep = 3; require __DIR__ . '/_stepper.php'; ?>

        <div class="row g-4 justify-content-center">
            <div class="col-lg-8">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                        <h4 class="text-white fw-bold mb-0">
                            <i class="fas fa-credit-card text-ns-red me-2"></i> Step 4: Choose Payment Method
                        </h4>
                        <div class="fs-4 fw-black text-white"><?= formatPrice($summary['grand_total']) ?></div>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?= e($error) ?></div>
                    <?php endif; ?>

                    <div id="rzpStatusBox" class="alert d-none mb-3" role="alert"></div>

                    <form method="POST" action="" id="checkoutPaymentForm">
                        <?= csrf_field() ?>

                        <!-- Receipt & Payment Email -->
                        <div class="mb-4">
                            <label for="checkoutEmailInput" class="form-label text-secondary small fw-bold">
                                <i class="fas fa-envelope text-ns-red me-1"></i> Email for Order Receipt &amp; Payment Updates
                            </label>
                            <input type="email"
                                   id="checkoutEmailInput"
                                   name="guest_email"
                                   class="form-control form-control-ns"
                                   placeholder="you@example.com"
                                   value="<?= e($user['email'] ?? '') ?>">
                        </div>

                        <!-- Payment Method 1: Razorpay Secure Checkout -->
                        <?php if ($enableRazorpay): ?>
                            <div class="p-3 bg-dark border rounded-3 mb-3 <?= $defaultMethod === 'razorpay' ? 'border-danger' : 'border-ns-dark' ?>" id="cardPayRazorpay">
                                <div class="form-check">
                                    <input class="form-check-input"
                                           type="radio"
                                           name="payment_method"
                                           id="payMethodRazorpay"
                                           value="razorpay"
                                           <?= $defaultMethod === 'razorpay' ? 'checked' : '' ?>
                                           <?= !$razorpayReady ? 'disabled' : '' ?>
                                           onchange="togglePaymentPanels(this.value)">
                                    <label class="form-check-label fw-bold text-white d-flex flex-wrap align-items-center justify-content-between gap-2 w-100" for="payMethodRazorpay">
                                        <span>
                                            <i class="fas fa-shield-halved text-ns-red me-2"></i>
                                            Razorpay Secure Checkout (UPI, Cards, NetBanking, Wallets)
                                        </span>
                                        <span class="d-flex align-items-center gap-1">
                                            <?php if ($rzpConfig['mode'] === 'test' || $rzpConfig['key_prefix_mode'] === 'test'): ?>
                                                <span class="badge bg-warning text-dark">TEST MODE</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">LIVE SECURE</span>
                                            <?php endif; ?>
                                            <span class="badge bg-primary">Razorpay</span>
                                        </span>
                                    </label>
                                </div>

                                <div class="ps-4 mt-2">
                                    <?php if ($razorpayReady): ?>
                                        <div class="small text-secondary mb-2">
                                            Pay instantly using Google Pay, PhonePe, Paytm UPI, RuPay/Visa/Mastercard Credit &amp; Debit Cards, or Net Banking.
                                        </div>
                                        <div class="d-flex flex-wrap gap-2">
                                            <span class="badge bg-black border border-ns-dark text-light fw-normal"><i class="fas fa-qrcode text-warning me-1"></i> UPI / QR</span>
                                            <span class="badge bg-black border border-ns-dark text-light fw-normal"><i class="fas fa-credit-card text-info me-1"></i> Cards</span>
                                            <span class="badge bg-black border border-ns-dark text-light fw-normal"><i class="fas fa-building-columns text-success me-1"></i> NetBanking</span>
                                            <span class="badge bg-black border border-ns-dark text-light fw-normal"><i class="fas fa-wallet text-danger me-1"></i> Wallets</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-warning py-2 px-3 small mb-0 mt-2">
                                            <i class="fas fa-triangle-exclamation me-1"></i>
                                            Razorpay is enabled, but <strong>Key ID / Key Secret</strong> are not saved yet in Super Admin &rarr; Settings &rarr; Razorpay Payment Gateway.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Payment Method 2: Demo Online Payment -->
                        <?php if ($enableDemo): ?>
                            <div class="p-3 bg-dark border rounded-3 mb-3 cursor-pointer <?= $defaultMethod === 'demo_online' ? 'border-danger' : 'border-ns-dark' ?>" id="cardPayDemo">
                                <div class="form-check">
                                    <input class="form-check-input"
                                           type="radio"
                                           name="payment_method"
                                           id="payMethodDemo"
                                           value="demo_online"
                                           <?= $defaultMethod === 'demo_online' ? 'checked' : '' ?>
                                           onchange="togglePaymentPanels(this.value)">
                                    <label class="form-check-label fw-bold text-white d-flex align-items-center justify-content-between w-100" for="payMethodDemo">
                                        <span><i class="fas fa-bolt text-ns-red me-2"></i> Demo Online Payment (Offline Simulator)</span>
                                        <span class="badge bg-info text-dark">Simulator</span>
                                    </label>
                                </div>
                                <div class="small text-secondary ps-4 mt-1">
                                    Simulate instant payment without hitting an external payment gateway.
                                </div>

                                <!-- Sub Options for Demo Online Payment -->
                                <div id="demoOptionsPanel" class="mt-3 pt-3 border-top border-ns-dark ps-4" style="display: <?= $defaultMethod === 'demo_online' ? 'block' : 'none' ?>;">
                                    <label class="form-label text-secondary small fw-bold">Select Demo Online Mode:</label>
                                    <div class="d-flex flex-wrap gap-3 mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="demo_sub_mode" id="subUpi" value="upi" checked>
                                            <label class="form-check-label text-white small" for="subUpi"><i class="fas fa-qrcode text-warning me-1"></i> UPI (GPay/PhonePe/Paytm)</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="demo_sub_mode" id="subCard" value="card">
                                            <label class="form-check-label text-white small" for="subCard"><i class="fas fa-credit-card text-primary me-1"></i> Credit / Debit Card</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="demo_sub_mode" id="subNb" value="netbanking">
                                            <label class="form-check-label text-white small" for="subNb"><i class="fas fa-building-columns text-success me-1"></i> Net Banking</label>
                                        </div>
                                    </div>

                                    <div class="p-2 bg-ns-card rounded border border-secondary mb-2">
                                        <label class="form-label text-white small fw-bold mb-1">
                                            <i class="fas fa-flask text-warning me-1"></i> Test Simulation Result:
                                        </label>
                                        <div class="d-flex gap-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="demo_simulation" id="simSuccess" value="success" checked>
                                                <label class="form-check-label text-success small fw-bold" for="simSuccess">Simulate Payment SUCCESS</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="demo_simulation" id="simFail" value="fail">
                                                <label class="form-check-label text-danger small fw-bold" for="simFail">Simulate Payment FAILURE</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 pt-3 border-top border-ns-dark">
                            <a href="<?= base_url('checkout/summary.php') ?>" class="btn btn-outline-ns">
                                <i class="fas fa-arrow-left me-1"></i> Back to Review
                            </a>
                            <button type="submit" name="process_payment" id="paySubmitBtn" class="btn btn-ns-red btn-lg px-4 fw-bold">
                                <i class="fas fa-lock me-2"></i>
                                <span id="paySubmitBtnLabel">
                                    <?= $defaultMethod === 'razorpay' ? 'Pay ' . formatPrice($summary['grand_total']) . ' via Razorpay' : 'Complete Purchase' ?>
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php if ($razorpayReady): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<?php endif; ?>

<script>
const NS_GRAND_TOTAL_LABEL = <?= json_encode(formatPrice($summary['grand_total'])) ?>;
const NS_RZP_ORDER_URL = <?= json_encode(base_url('api/razorpay-order.php')) ?>;
const NS_RZP_VERIFY_URL = <?= json_encode(base_url('api/razorpay-verify.php')) ?>;
const NS_CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;

function showRzpStatus(type, msg) {
    const box = document.getElementById('rzpStatusBox');
    if (!box) return;
    box.className = 'alert alert-' + type + ' mb-3';
    box.innerHTML = msg;
    box.classList.remove('d-none');
}

function setPayButtonBusy(busy, labelText) {
    const btn = document.getElementById('paySubmitBtn');
    const lbl = document.getElementById('paySubmitBtnLabel');
    if (!btn || !lbl) return;
    btn.disabled = busy;
    lbl.textContent = labelText;
}

function togglePaymentPanels(method) {
    const demoPanel = document.getElementById('demoOptionsPanel');
    if (demoPanel) {
        demoPanel.style.display = (method === 'demo_online') ? 'block' : 'none';
    }
    const cards = {
        razorpay: document.getElementById('cardPayRazorpay'),
        demo_online: document.getElementById('cardPayDemo')
    };
    Object.entries(cards).forEach(([k, el]) => {
        if (!el) return;
        el.classList.toggle('border-danger', k === method);
        el.classList.toggle('border-ns-dark', k !== method);
    });
    const lbl = document.getElementById('paySubmitBtnLabel');
    if (lbl) {
        lbl.textContent = (method === 'razorpay')
            ? ('Pay ' + NS_GRAND_TOTAL_LABEL + ' via Razorpay')
            : 'Complete Purchase';
    }
}

document.getElementById('checkoutPaymentForm')?.addEventListener('submit', async function (e) {
    const checked = document.querySelector('input[name="payment_method"]:checked');
    if (!checked || checked.value !== 'razorpay') {
        return; // Normal form submit for Demo Online prepaid simulator
    }

    e.preventDefault();

    if (typeof Razorpay === 'undefined') {
        showRzpStatus('danger', '<i class="fas fa-exclamation-triangle me-2"></i>Razorpay Checkout SDK could not load. Please check internet connectivity or refresh the page.');
        return;
    }

    const emailVal = (document.getElementById('checkoutEmailInput')?.value || '').trim();
    setPayButtonBusy(true, 'Connecting to Razorpay...');
    showRzpStatus('info', '<i class="fas fa-spinner fa-spin me-2"></i>Creating secure Razorpay payment order...');

    try {
        const orderResp = await fetch(NS_RZP_ORDER_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                csrf_token: NS_CSRF_TOKEN,
                guest_email: emailVal
            })
        });
        const orderData = await orderResp.json();

        if (!orderResp.ok || !orderData.success) {
            showRzpStatus('danger', '<i class="fas fa-circle-exclamation me-2"></i>' + (orderData.error || 'Could not start Razorpay checkout.'));
            setPayButtonBusy(false, 'Pay ' + NS_GRAND_TOTAL_LABEL + ' via Razorpay');
            return;
        }

        const rzpOptions = {
            key: orderData.key_id,
            amount: orderData.amount,
            currency: orderData.currency,
            name: orderData.name,
            description: orderData.description,
            image: orderData.image,
            order_id: orderData.order_id,
            prefill: orderData.prefill,
            theme: orderData.theme,
            modal: {
                ondismiss: function () {
                    showRzpStatus('warning', '<i class="fas fa-circle-info me-2"></i>Payment window closed before completion. You can click Pay again or choose another payment method.');
                    setPayButtonBusy(false, 'Pay ' + NS_GRAND_TOTAL_LABEL + ' via Razorpay');
                }
            },
            handler: async function (response) {
                showRzpStatus('info', '<i class="fas fa-spinner fa-spin me-2"></i>Payment authorized! Verifying Razorpay signature...');
                setPayButtonBusy(true, 'Verifying Payment...');

                try {
                    const verifyResp = await fetch(NS_RZP_VERIFY_URL, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            csrf_token: NS_CSRF_TOKEN,
                            razorpay_order_id: response.razorpay_order_id,
                            razorpay_payment_id: response.razorpay_payment_id,
                            razorpay_signature: response.razorpay_signature
                        })
                    });
                    const verifyData = await verifyResp.json();
                    if (verifyResp.ok && verifyData.success && verifyData.redirect_url) {
                        showRzpStatus('success', '<i class="fas fa-check-circle me-2"></i>Payment verified! Redirecting to order confirmation...');
                        window.location.href = verifyData.redirect_url;
                    } else {
                        showRzpStatus('danger', '<i class="fas fa-circle-exclamation me-2"></i>' + (verifyData.error || 'Payment verification failed.'));
                        setPayButtonBusy(false, 'Pay ' + NS_GRAND_TOTAL_LABEL + ' via Razorpay');
                    }
                } catch (err) {
                    showRzpStatus('danger', '<i class="fas fa-circle-exclamation me-2"></i>Network error during signature verification. Contact support with Payment ID: ' + (response.razorpay_payment_id || ''));
                    setPayButtonBusy(false, 'Pay ' + NS_GRAND_TOTAL_LABEL + ' via Razorpay');
                }
            }
        };

        const rzp = new Razorpay(rzpOptions);
        rzp.on('payment.failed', function (resp) {
            const desc = resp?.error?.description || resp?.error?.reason || 'Transaction failed.';
            showRzpStatus('danger', '<i class="fas fa-times-circle me-2"></i>Razorpay Payment Failed: ' + desc);
            setPayButtonBusy(false, 'Pay ' + NS_GRAND_TOTAL_LABEL + ' via Razorpay');
        });

        setPayButtonBusy(true, 'Awaiting Razorpay Payment...');
        rzp.open();
    } catch (err) {
        showRzpStatus('danger', '<i class="fas fa-circle-exclamation me-2"></i>Unable to reach Razorpay service right now. Please try again.');
        setPayButtonBusy(false, 'Pay ' + NS_GRAND_TOTAL_LABEL + ' via Razorpay');
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
