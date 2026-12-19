<?php
/**
 * NS Prime Sports - Customer Account Settings
 */
$pageTitle = "Account Settings";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

requireUserLogin();
$user = getLoggedInUser();
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('user/dashboard.php') ?>" class="text-secondary text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">Account Settings</li>
            </ol>
        </nav>

        <?= displayFlash() ?>

        <div class="row g-4">
            <!-- Left Sidebar -->
            <div class="col-lg-3 col-xl-3 col-xxl-2">
                <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
            </div>

            <!-- Right Content -->
            <div class="col-lg-9 col-xl-9 col-xxl-10">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                    <h4 class="text-white fw-bold mb-1"><i class="fas fa-sliders text-ns-red me-2"></i> Account Preferences & Settings</h4>
                    <p class="text-secondary small mb-4">Manage regional configurations and account security status.</p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100">
                                <h6 class="text-white fw-bold mb-2"><i class="fas fa-wallet text-ns-red me-2"></i> Currency & Store Region</h6>
                                <p class="text-secondary small mb-3">All product prices and transactions are processed in Indian Rupees (INR - ₹).</p>
                                <span class="badge bg-secondary">INR (₹) - Standard</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100">
                                <h6 class="text-white fw-bold mb-2"><i class="fas fa-shield-halved text-ns-red me-2"></i> Account Status</h6>
                                <p class="text-secondary small mb-3">Your customer account is fully verified and active with full shopping and review rights.</p>
                                <span class="badge bg-success">Status: Active & Verified</span>
                            </div>
                        </div>
                    </div>

                    <hr class="border-ns-dark my-4">

                    <!-- Danger Zone -->
                    <div class="p-3 border border-danger border-opacity-25 rounded-3 bg-dark">
                        <h6 class="text-danger fw-bold mb-1"><i class="fas fa-triangle-exclamation me-1"></i> Data Privacy & Account Deletion</h6>
                        <p class="text-secondary small mb-3">If you wish to delete your customer profile and personal order history, please reach out via our Support Team chat or Contact Us form.</p>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="if(window.nsOpenSupportChat) window.nsOpenSupportChat();">
                            <i class="fas fa-headset me-1"></i> Contact Support Team
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
