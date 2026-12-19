<?php
/**
 * NS Prime Sports - Customer Dashboard Left Sidebar Component
 * 11 Functional Sidebar Menu Items
 */
$currentPage = basename($_SERVER['PHP_SELF']);
$user = getLoggedInUser();
?>
<div class="ns-sidebar mb-4">
    <!-- User Overview Chip -->
    <div class="d-flex align-items-center gap-3 p-2 mb-3 border-bottom border-ns-dark">
        <div class="bg-dark rounded-circle text-ns-red fw-bold d-flex align-items-center justify-content-center fs-5" style="width: 44px; height: 44px; border: 2px solid var(--ns-secondary);">
            <?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?>
        </div>
        <div class="overflow-hidden">
            <h6 class="text-white fw-bold mb-0 text-truncate"><?= e($user['full_name'] ?? 'Player') ?></h6>
            <span class="badge bg-dark border border-secondary text-secondary small" style="font-size:10px;">
                Ref: <?= e($user['referral_code'] ?? 'N/A') ?>
            </span>
        </div>
    </div>

    <!-- 12 Sidebar Navigation Items -->
    <ul class="ns-sidebar-nav">
        <!-- 1. Dashboard -->
        <li class="ns-sidebar-item">
            <a href="<?= base_url('user/dashboard.php') ?>" class="ns-sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-gauge-high"></i> Dashboard
            </a>
        </li>

        <!-- 2. My Orders -->
        <li class="ns-sidebar-item">
            <a href="<?= base_url('user/orders.php') ?>" class="ns-sidebar-link <?= $currentPage === 'orders.php' ? 'active' : '' ?>">
                <i class="fas fa-box-archive"></i> My Orders
            </a>
        </li>

        <!-- 3. My Cart -->
        <li class="ns-sidebar-item">
            <a href="<?= base_url('cart.php') ?>" class="ns-sidebar-link">
                <i class="fas fa-shopping-bag"></i> My Cart
            </a>
        </li>

        <!-- 4. Track Orders -->
        <li class="ns-sidebar-item">
            <a href="<?= base_url('user/track-order.php') ?>" class="ns-sidebar-link <?= $currentPage === 'track-order.php' ? 'active' : '' ?>">
                <i class="fas fa-truck-fast"></i> Track Orders
            </a>
        </li>

        <!-- 5. My Addresses -->
        <li class="ns-sidebar-item">
            <a href="<?= base_url('user/addresses.php') ?>" class="ns-sidebar-link <?= $currentPage === 'addresses.php' ? 'active' : '' ?>">
                <i class="fas fa-map-location-dot"></i> My Addresses
            </a>
        </li>

        <!-- 6. My Profile -->
        <li class="ns-sidebar-item">
            <a href="<?= base_url('user/profile.php') ?>" class="ns-sidebar-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>">
                <i class="fas fa-user-gear"></i> My Profile
            </a>
        </li>

        <!-- 7. My Reviews -->
        <li class="ns-sidebar-item">
            <a href="<?= base_url('user/reviews.php') ?>" class="ns-sidebar-link <?= $currentPage === 'reviews.php' ? 'active' : '' ?>">
                <i class="fas fa-star-half-stroke"></i> My Reviews
            </a>
        </li>

        <!-- 8. My Referrals -->
        <li class="ns-sidebar-item">
            <a href="<?= base_url('user/referrals.php') ?>" class="ns-sidebar-link <?= $currentPage === 'referrals.php' ? 'active' : '' ?>">
                <i class="fas fa-share-nodes"></i> My Referrals
            </a>
        </li>

        <!-- 9. Email Notifications -->
        <li class="ns-sidebar-item">
            <a href="<?= base_url('user/notifications.php') ?>" class="ns-sidebar-link <?= $currentPage === 'notifications.php' ? 'active' : '' ?>">
                <i class="fas fa-envelope-open-text"></i> Email Notifications
            </a>
        </li>

        <!-- 11. Settings -->
        <li class="ns-sidebar-item">
            <a href="<?= base_url('user/settings.php') ?>" class="ns-sidebar-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>">
                <i class="fas fa-sliders"></i> Settings
            </a>
        </li>

        <!-- 12. Logout -->
        <li class="ns-sidebar-item mt-2 pt-2 border-top border-ns-dark">
            <a href="<?= base_url('logout.php') ?>" class="ns-sidebar-link text-danger">
                <i class="fas fa-right-from-bracket text-danger"></i> Logout
            </a>
        </li>
    </ul>
</div>
