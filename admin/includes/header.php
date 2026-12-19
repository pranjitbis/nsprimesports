<?php
/**
 * NS Prime Sports - Super Admin Header
 */
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

requireAdminLogin();
$admin = getLoggedInAdmin();
$siteName = getSetting('site_name', 'NS Prime Sports');
$adminTitle = isset($pageTitle) ? $pageTitle . ' - Admin Control Center | ' . $siteName : 'Admin Control Center | ' . $siteName;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminTitle) ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= e(getBrandLogoUrl()) ?>">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= asset_url('css/style.css') ?>?v=<?= @filemtime(__DIR__ . '/../../assets/css/style.css') ?: time() ?>">

    <style>
        .admin-sidebar {
            width: 260px;
            background: #080808;
            border-right: 1px solid #222;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            overflow-y: auto;
            transition: transform 0.3s ease;
        }
        .admin-main {
            flex: 1;
            min-width: 0;
            max-width: 100%;
            margin-left: 260px;
            padding: 25px 30px;
            min-height: 100vh;
            background: #121212;
            transition: margin-left 0.3s ease;
        }
        .admin-nav-item .admin-nav-link {
            display: flex;
            align-items: center;
            padding: 10px 18px;
            color: #a1a1aa;
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }
        .admin-nav-item .admin-nav-link i {
            width: 24px;
            font-size: 15px;
            color: #71717a;
            transition: color 0.2s;
        }
        .admin-nav-item .admin-nav-link:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.04);
            border-left-color: var(--ns-secondary);
        }
        .admin-nav-item .admin-nav-link:hover i {
            color: var(--ns-secondary);
        }
        .admin-nav-item .admin-nav-link.active {
            color: #fff;
            background: rgba(229, 9, 20, 0.15);
            border-left-color: var(--ns-secondary);
            font-weight: 600;
        }
        .admin-nav-item .admin-nav-link.active i {
            color: var(--ns-secondary);
        }
        .admin-topbar {
            background: #080808;
            border-bottom: 1px solid #222;
            padding: 12px 25px;
            margin-bottom: 25px;
            border-radius: 8px;
        }
        @media (max-width: 991px) {
            .admin-sidebar {
                transform: translateX(-100%);
            }
            .admin-sidebar.show {
                transform: translateX(0);
            }
            .admin-main {
                margin-left: 0;
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar Inclusion -->
        <?php require_once __DIR__ . '/sidebar.php'; ?>

        <!-- Main Wrapper -->
        <div class="admin-main flex-grow-1">
            <!-- Admin Topbar -->
            <div class="admin-topbar d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn btn-outline-ns btn-sm d-lg-none" type="button" onclick="document.querySelector('.admin-sidebar').classList.toggle('show')">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h5 class="text-white fw-bold mb-0 d-none d-sm-block">
                        <?= e($pageTitle ?? 'Admin Control Center') ?>
                    </h5>
                </div>

                <div class="d-flex align-items-center gap-3">
                    <a href="<?= base_url() ?>" target="_blank" class="btn btn-outline-ns btn-sm" title="Open Storefront in New Tab">
                        <i class="fas fa-store me-1"></i> Live Store
                    </a>
                    <div class="dropdown">
                        <button class="btn btn-outline-ns btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-shield text-ns-red"></i>
                            <span class="text-white fw-semibold"><?= e($admin['full_name']) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end bg-ns-card border-ns-dark py-1">
                            <li><a class="dropdown-item py-2 small" href="<?= base_url('admin/settings.php') ?>"><i class="fas fa-sliders text-ns-red me-2"></i> Settings</a></li>
                            <li><hr class="dropdown-divider border-ns-dark"></li>
                            <li><a class="dropdown-item py-2 small text-danger" href="<?= base_url('admin/logout.php') ?>"><i class="fas fa-right-from-bracket me-2"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Global Flash Output -->
            <?= displayFlash() ?>
