<?php
/**
 * NS Prime Sports - Super Admin Left Sidebar
 * Exactly 13 Working Sidebar Menu Items
 */
$adminCurrentPage = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">
    <!-- Brand Header -->
    <div class="p-3 border-bottom border-ns-dark text-center">
        <a href="<?= base_url('admin/dashboard.php') ?>" class="text-decoration-none d-flex align-items-center justify-content-center gap-2">
            <img src="<?= e(getBrandLogoUrl()) ?>" alt="NS Prime Sports" style="height: 38px; max-width: 72px; object-fit: contain; border-radius: 4px;">
            <div class="text-start">
                <div class="fw-bold text-white fs-6 leading-none" style="letter-spacing: 0.5px;">NS PRIME <span class="text-ns-red">SPORTS</span></div>
                <div class="text-secondary" style="font-size: 10px; letter-spacing: 1px;">SUPER ADMIN</div>
            </div>
        </a>
    </div>

    <!-- Navigation List (13 Sections) -->
    <ul class="list-unstyled mb-0 py-2">
        <!-- 1. Dashboard -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/dashboard.php') ?>" class="admin-nav-link <?= $adminCurrentPage === 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-gauge-high"></i> Dashboard
            </a>
        </li>

        <!-- 2. Products -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/products.php') ?>" class="admin-nav-link <?= in_array($adminCurrentPage, ['products.php', 'add-product.php', 'edit-product.php', 'view-product.php']) ? 'active' : '' ?>">
                <i class="fas fa-cubes"></i> Products
            </a>
        </li>

        <!-- 3. Categories -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/categories.php') ?>" class="admin-nav-link <?= in_array($adminCurrentPage, ['categories.php', 'add-category.php', 'edit-category.php']) ? 'active' : '' ?>">
                <i class="fas fa-layer-group"></i> Categories
            </a>
        </li>

        <!-- 4. Banners -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/banners.php') ?>" class="admin-nav-link <?= in_array($adminCurrentPage, ['banners.php', 'add-banner.php', 'edit-banner.php']) ? 'active' : '' ?>">
                <i class="fas fa-images"></i> Banners
            </a>
        </li>

        <!-- 5. Orders -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/orders.php') ?>" class="admin-nav-link <?= in_array($adminCurrentPage, ['orders.php', 'order-details.php', 'invoice.php']) ? 'active' : '' ?>">
                <i class="fas fa-cart-shopping"></i> Orders
            </a>
        </li>

        <!-- 6. Customers -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/customers.php') ?>" class="admin-nav-link <?= in_array($adminCurrentPage, ['customers.php', 'customer-details.php']) ? 'active' : '' ?>">
                <i class="fas fa-users"></i> Customers
            </a>
        </li>

        <!-- 7. Reviews -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/reviews.php') ?>" class="admin-nav-link <?= $adminCurrentPage === 'reviews.php' ? 'active' : '' ?>">
                <i class="fas fa-star-half-stroke"></i> Reviews
            </a>
        </li>

        <!-- 8. Coupons -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/coupons.php') ?>" class="admin-nav-link <?= in_array($adminCurrentPage, ['coupons.php', 'add-coupon.php', 'edit-coupon.php']) ? 'active' : '' ?>">
                <i class="fas fa-ticket"></i> Coupons
            </a>
        </li>

        <!-- 9. Referrals -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/referrals.php') ?>" class="admin-nav-link <?= $adminCurrentPage === 'referrals.php' ? 'active' : '' ?>">
                <i class="fas fa-share-nodes"></i> Referrals
            </a>
        </li>

        <!-- 10. Support Tickets -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/support-tickets.php') ?>" class="admin-nav-link <?= in_array($adminCurrentPage, ['support-tickets.php', 'ticket-details.php']) ? 'active' : '' ?>">
                <i class="fas fa-headset"></i> Support Tickets
            </a>
        </li>

        <!-- 11. Reports & Analytics -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/reports.php') ?>" class="admin-nav-link <?= $adminCurrentPage === 'reports.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i> Reports & Analytics
            </a>
        </li>

        <!-- 12. Settings -->
        <li class="admin-nav-item">
            <a href="<?= base_url('admin/settings.php') ?>" class="admin-nav-link <?= $adminCurrentPage === 'settings.php' ? 'active' : '' ?>">
                <i class="fas fa-sliders"></i> Settings
            </a>
        </li>

        <!-- 13. Logout -->
        <li class="admin-nav-item mt-3 pt-2 border-top border-ns-dark">
            <a href="<?= base_url('admin/logout.php') ?>" class="admin-nav-link text-danger">
                <i class="fas fa-right-from-bracket text-danger"></i> Logout
            </a>
        </li>
    </ul>
</aside>
