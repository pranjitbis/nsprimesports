<?php
/**
 * Shared 3-Step Arrow Progress Stepper for Checkout Pages.
 * Expects $checkoutStep (1 = Delivery Address, 2 = Review & Coupon, 3 = Payment).
 */
$stepNum = isset($checkoutStep) ? (int)$checkoutStep : 1;
$steps = [
    1 => ['label' => 'Delivery Address', 'icon' => 'fa-location-dot', 'url' => base_url('checkout/address.php')],
    2 => ['label' => 'Review & Coupon',  'icon' => 'fa-tags',         'url' => base_url('checkout/summary.php')],
    3 => ['label' => 'Payment',          'icon' => 'fa-shield-halved','url' => base_url('checkout/payment.php')],
];
?>
<div class="row justify-content-center mb-4 mb-md-5">
    <div class="col-lg-9 col-xl-8">
        <div class="ns-checkout-stepper" role="navigation" aria-label="Checkout Steps">
            <?php foreach ($steps as $num => $st): ?>
                <?php
                    $isDone = $num < $stepNum;
                    $isActive = $num === $stepNum;
                    $stateClass = $isDone ? 'is-done' : ($isActive ? 'is-active' : 'is-pending');
                ?>
                <div class="ns-step-node <?= $stateClass ?>">
                    <?php if ($isDone): ?>
                        <a href="<?= e($st['url']) ?>" class="ns-step-pill text-decoration-none">
                            <span class="ns-step-badge"><i class="fas fa-check"></i></span>
                            <span class="ns-step-label"><?= e($st['label']) ?></span>
                        </a>
                    <?php else: ?>
                        <div class="ns-step-pill">
                            <span class="ns-step-badge"><?= $num ?></span>
                            <span class="ns-step-label"><?= e($st['label']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($num < 3): ?>
                    <div class="ns-step-arrow <?= $num < $stepNum ? 'is-done' : ($num === $stepNum ? 'is-active' : '') ?>" aria-hidden="true">
                        <span class="ns-step-line"></span>
                        <i class="fas fa-chevron-right ns-step-chevron"></i>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>
