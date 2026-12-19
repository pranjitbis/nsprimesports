<?php
/**
 * NS Prime Sports - Payment Failed Page
 */
$pageTitle = "Payment Failed - NS Prime Sports";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$reason = $_SESSION['failed_payment_reason'] ?? 'The transaction could not be processed by the bank simulator. Please try again or choose another payment method.';
unset($_SESSION['failed_payment_reason']);
?>

<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 p-md-5 text-center">
                    <div class="mb-3">
                        <span class="badge bg-danger rounded-circle p-3 fs-3" style="width:64px;height:64px;display:inline-flex;align-items:center;justify-content:center;">
                            <i class="fas fa-times"></i>
                        </span>
                    </div>

                    <h3 class="text-white fw-bold mb-2">Payment Transaction Failed</h3>
                    <p class="text-secondary mb-4">
                        <?= e($reason) ?>
                    </p>

                    <div class="alert alert-dark border border-secondary text-secondary small text-start mb-4">
                        <i class="fas fa-circle-info text-warning me-1"></i> <strong>Note:</strong> Your items are still safely preserved in your cart. You can retry your <strong>Prepaid Payment</strong> via UPI, Debit/Credit Card, or NetBanking.
                    </div>

                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="<?= base_url('checkout/payment.php') ?>" class="btn btn-ns-red">
                            <i class="fas fa-rotate-right me-1"></i> Retry Payment
                        </a>
                        <a href="<?= base_url('cart.php') ?>" class="btn btn-outline-ns">
                            <i class="fas fa-cart-shopping me-1"></i> Review Cart
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
