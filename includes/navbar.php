<?php
/**
 * NS Prime Sports - Sticky Responsive Navbar & Categories Subnav
 */
$db = getDB();

// Fetch active categories configured for menu
$navCatsStmt = $db->query("
    SELECT id, name, slug, icon, menu_placement, display_order 
    FROM categories 
    WHERE status = 'active'
    ORDER BY display_order ASC, name ASC
");
$allNavCats = $navCatsStmt->fetchAll();

$topNavbarCategories = [];
$dropdownCategories = [];
$maxNavbar = max(1, (int)getSetting('max_navbar_categories', '7')); // Configurable by Super Admin

foreach ($allNavCats as $cat) {
    if (($cat['menu_placement'] ?? 'navbar') === 'navbar' && count($topNavbarCategories) < $maxNavbar) {
        $topNavbarCategories[] = $cat;
    } else {
        $dropdownCategories[] = $cat;
    }
}

$currentCat = $_GET['category'] ?? '';
$activePage = basename($_SERVER['PHP_SELF']);
?>

<!-- Main Header / Navbar (Full Width) -->
<nav class="navbar navbar-expand-lg ns-navbar p-0">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Top Row: Logo, Desktop Search Bar, and Action Controls -->
        <div class="d-flex align-items-center justify-content-between w-100 py-2 py-lg-3 flex-nowrap gap-2">
            <!-- Left: Brand Logo -->
            <a class="navbar-brand d-flex align-items-center gap-2 me-1 me-lg-4 flex-shrink-0" href="<?= base_url() ?>">
                <img src="<?= e(getBrandLogoUrl()) ?>" alt="NS Prime Sports" class="ns-brand-logo">
                <div class="ns-brand-text d-none d-sm-block notranslate">
                    NS PRIME <span>SPORTS</span>
                </div>
            </a>

            <!-- Middle: Centered Search Bar (Desktop: >= 992px) -->
            <form class="d-none d-lg-flex mx-auto flex-grow-1 justify-content-center px-4" style="max-width: 620px;" action="<?= base_url('products.php') ?>" method="GET">
                <div class="input-group ns-search-group w-100 shadow-sm">
                    <input class="form-control ns-search-input py-2" type="search" name="search" placeholder="Search premium bats, pads, gloves, balls, kits..." value="<?= e($_GET['search'] ?? '') ?>" aria-label="Search" required>
                    <button class="ns-search-btn px-4" type="submit" aria-label="Submit search">
                        <i class="fas fa-magnifying-glass text-ns-red"></i>
                    </button>
                </div>
            </form>

            <!-- Right Side: Language Selector, Bag / Cart, User Profile or Login/Register, and Hamburger -->
            <div class="d-flex align-items-center gap-1 gap-sm-2 flex-shrink-0 ns-nav-actions">
                <!-- Language Selector Dropdown -->
                <div class="dropdown ns-lang-dropdown notranslate">
                    <button class="btn btn-outline-ns btn-sm d-inline-flex align-items-center justify-content-center gap-1 gap-md-2" type="button" id="nsLangDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="Translate Website / भाषा बदलें">
                        <i class="fas fa-language text-ns-red"></i>
                        <span id="nsCurrentLangText" class="d-none d-xl-inline fw-semibold small">English</span>
                        <span id="nsCurrentLangBadge" class="badge bg-secondary text-white fw-bold px-1 py-0 d-inline d-xl-none" style="font-size: 10px;">EN</span>
                        <i class="fas fa-chevron-down text-secondary d-none d-sm-inline" style="font-size: 9px;"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end bg-ns-card border-ns-dark shadow-lg py-2 notranslate" aria-labelledby="nsLangDropdown" style="min-width: 210px;">
                        <li class="px-3 py-1 border-bottom border-ns-dark mb-1">
                            <span class="text-secondary x-small fw-bold text-uppercase"><i class="fas fa-globe text-ns-red me-1"></i> Select Language</span>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item py-2 d-flex align-items-center justify-content-between ns-lang-item" onclick="changeAppLanguage('en', 'English')">
                                <span class="d-flex align-items-center gap-2">
                                    <span class="badge bg-secondary-subtle border border-secondary text-light px-1 py-0 small fw-bold" style="font-size: 10px;">EN</span>
                                    <span>English</span>
                                </span>
                                <i class="fas fa-check text-ns-red ns-lang-check" data-lang="en"></i>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item py-2 d-flex align-items-center justify-content-between ns-lang-item" onclick="changeAppLanguage('hi', 'हिन्दी')">
                                <span class="d-flex align-items-center gap-2">
                                    <span class="badge bg-danger text-white px-1 py-0 small fw-bold" style="font-size: 10px;">HI</span>
                                    <span>हिन्दी (Hindi)</span>
                                </span>
                                <i class="fas fa-check text-ns-red ns-lang-check d-none" data-lang="hi"></i>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item py-2 d-flex align-items-center justify-content-between ns-lang-item" onclick="changeAppLanguage('mr', 'मराठी')">
                                <span class="d-flex align-items-center gap-2">
                                    <span class="badge bg-warning text-dark px-1 py-0 small fw-bold" style="font-size: 10px;">MR</span>
                                    <span>मराठी (Marathi)</span>
                                </span>
                                <i class="fas fa-check text-ns-red ns-lang-check d-none" data-lang="mr"></i>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item py-2 d-flex align-items-center justify-content-between ns-lang-item" onclick="changeAppLanguage('ta', 'தமிழ்')">
                                <span class="d-flex align-items-center gap-2">
                                    <span class="badge bg-info text-dark px-1 py-0 small fw-bold" style="font-size: 10px;">TA</span>
                                    <span>தமிழ் (Tamil)</span>
                                </span>
                                <i class="fas fa-check text-ns-red ns-lang-check d-none" data-lang="ta"></i>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item py-2 d-flex align-items-center justify-content-between ns-lang-item" onclick="changeAppLanguage('te', 'తెలుగు')">
                                <span class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success text-white px-1 py-0 small fw-bold" style="font-size: 10px;">TE</span>
                                    <span>తెలుగు (Telugu)</span>
                                </span>
                                <i class="fas fa-check text-ns-red ns-lang-check d-none" data-lang="te"></i>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item py-2 d-flex align-items-center justify-content-between ns-lang-item" onclick="changeAppLanguage('pa', 'ਪੰਜਾਬੀ')">
                                <span class="d-flex align-items-center gap-2">
                                    <span class="badge bg-primary text-white px-1 py-0 small fw-bold" style="font-size: 10px;">PA</span>
                                    <span>ਪੰਜਾਬੀ (Punjabi)</span>
                                </span>
                                <i class="fas fa-check text-ns-red ns-lang-check d-none" data-lang="pa"></i>
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Shopping Bag (Cart) -->
                <a href="<?= base_url('cart.php') ?>" class="ns-cart-icon-wrapper" title="Shopping Bag">
                    <i class="fas fa-shopping-bag"></i>
                    <span class="ns-cart-badge"><?= $cartCount ?></span>
                </a>

                <?php if ($user): ?>
                    <!-- Logged in Customer Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-outline-ns btn-sm dropdown-toggle d-flex align-items-center gap-1 gap-md-2 py-1 px-2 py-md-2 px-md-3 ns-nav-auth-btn" type="button" id="userMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-circle-user text-ns-red"></i>
                            <span class="d-none d-sm-inline-block fw-semibold text-truncate ns-user-nav-name"><?= e(explode(' ', $user['full_name'])[0]) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end bg-ns-card border-ns-dark shadow-lg py-2" aria-labelledby="userMenuDropdown" style="min-width: 230px;">
                            <li class="px-3 py-2 border-bottom border-ns-dark">
                                <div class="fw-bold text-white"><?= e($user['full_name']) ?></div>
                                <div class="small text-muted text-truncate"><?= e($user['email']) ?></div>
                            </li>
                            <li><a class="dropdown-item py-2" href="<?= base_url('user/dashboard.php') ?>"><i class="fas fa-gauge-high text-ns-red me-2"></i> Dashboard</a></li>
                            <li><a class="dropdown-item py-2" href="<?= base_url('user/orders.php') ?>"><i class="fas fa-box-archive text-ns-red me-2"></i> My Orders</a></li>
                            <li><a class="dropdown-item py-2" href="<?= base_url('user/track-order.php') ?>"><i class="fas fa-truck-fast text-ns-red me-2"></i> Track Orders</a></li>
                            <li><a class="dropdown-item py-2" href="<?= base_url('user/referrals.php') ?>"><i class="fas fa-share-nodes text-ns-red me-2"></i> My Referrals</a></li>
                            <li><a class="dropdown-item py-2" href="<?= base_url('user/profile.php') ?>"><i class="fas fa-user-gear text-ns-red me-2"></i> Profile & Settings</a></li>
                            <li><hr class="dropdown-divider border-ns-dark"></li>
                            <li><a class="dropdown-item py-2 text-danger fw-semibold" href="<?= base_url('logout.php') ?>"><i class="fas fa-right-from-bracket me-2"></i> Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <!-- Guest Sign In & Register Buttons -->
                    <div class="d-flex align-items-center gap-1 gap-md-2">
                        <a href="<?= base_url('login.php') ?>" class="btn btn-outline-ns btn-sm px-2 px-md-3 py-1 py-md-2 ns-nav-auth-btn" title="Login">
                            <i class="fas fa-arrow-right-to-bracket me-0 me-sm-1"></i> <span class="d-none d-sm-inline">Login</span>
                        </a>
                        <a href="<?= base_url('register.php') ?>" class="btn btn-ns-red btn-sm px-2 px-md-3 py-1 py-md-2 ns-nav-auth-btn" title="Register">
                            <i class="fas fa-user-plus me-0 me-sm-1"></i> <span class="d-none d-sm-inline">Register</span>
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Mobile Navbar Toggle Button (Hidden on Desktop) -->
                <button class="navbar-toggler border-0 text-white p-1 ms-1 d-lg-none" type="button" id="nsMobileNavToggler" data-bs-toggle="collapse" data-bs-target="#nsMobileCollapsible" aria-controls="nsMobileCollapsible" aria-expanded="false" aria-label="Toggle navigation">
                    <i class="fas fa-bars fs-4" id="nsMobileNavIcon"></i>
                </button>
            </div>
        </div>

        <!-- Row 2: Dedicated Full-Width Mobile & Tablet Search Bar (< 992px) -->
        <div class="d-lg-none w-100 pb-2 px-1">
            <form action="<?= base_url('products.php') ?>" method="GET">
                <div class="input-group ns-search-group w-100 shadow-sm">
                    <input class="form-control ns-search-input py-1" type="search" name="search" placeholder="Search bats, pads, gloves, kits..." value="<?= e($_GET['search'] ?? '') ?>" aria-label="Search" required style="font-size: 13px;">
                    <button class="ns-search-btn px-3" type="submit" aria-label="Submit search">
                        <i class="fas fa-magnifying-glass text-ns-red"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MOBILE-ONLY DRAWER (CATEGORIES TOP + NAV INSIDE) ================= -->
    <div class="collapse d-lg-none w-100 border-top border-ns-dark mt-1" id="nsMobileCollapsible">
        <div class="ns-mobile-drawer-inner px-3 pt-2 pb-3">

            <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom border-ns-dark">
                <span class="text-secondary small fw-bold text-uppercase"><i class="fas fa-compass text-ns-red me-1"></i> Menu</span>
            </div>

            <!-- 1. CATEGORIES ACCORDION (TOP) — with NAVIGATION LINKS inside -->
            <div class="mb-3">
                <span class="text-secondary small fw-bold text-uppercase d-block mb-2">
                    <i class="fas fa-layer-group text-ns-red me-1"></i> Categories
                </span>

                <div class="accordion accordion-flush" id="nsMobileCategoryAccordion">
                    <div class="accordion-item bg-transparent border-0">
                        <h2 class="accordion-header" id="nsCatAccordionHeading">
                            <button class="accordion-button collapsed bg-ns-card text-white border border-ns-dark rounded px-3 py-2 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#nsCatAccordionBody" aria-expanded="false" aria-controls="nsCatAccordionBody">
                                <i class="fas fa-layer-group text-ns-red me-2"></i>
                                <span class="fw-semibold small">Browse All Categories</span>
                                <span class="badge bg-ns-red text-white ms-2" style="font-size: 10px;"><?= count($allNavCats) ?></span>
                            </button>
                        </h2>
                        <div id="nsCatAccordionBody" class="accordion-collapse collapse" aria-labelledby="nsCatAccordionHeading" data-bs-parent="#nsMobileCategoryAccordion">
                            <div class="accordion-body px-2 py-2">
                                <div class="d-flex flex-column gap-1">
                                    <?php foreach ($allNavCats as $mCat): ?>
                                        <a href="<?= base_url('products.php?category=' . urlencode($mCat['slug'])) ?>"
                                           class="d-flex align-items-center justify-content-between text-decoration-none py-2 px-2 rounded <?= $currentCat === $mCat['slug'] ? 'bg-ns-red text-white fw-bold' : 'text-light' ?>"
                                           style="transition: background 0.15s;">
                                            <span class="d-flex align-items-center gap-2">
                                                <i class="<?= e($mCat['icon'] ?: 'fas fa-shield-halved') ?> <?= $currentCat === $mCat['slug'] ? 'text-white' : 'text-ns-red' ?>"></i>
                                                <span class="small"><?= e($mCat['name']) ?></span>
                                            </span>
                                            <i class="fas fa-chevron-right small <?= $currentCat === $mCat['slug'] ? 'text-white' : 'text-secondary' ?>" style="font-size: 10px;"></i>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. NAVIGATION LINKS (Inside Categories section, below accordion) -->
            <div class="border-top border-ns-dark pt-2 mb-3">
                <span class="text-secondary small fw-bold text-uppercase d-block mb-2">
                    <i class="fas fa-bars text-ns-red me-1"></i> Navigation
                </span>
                <ul class="list-unstyled d-flex flex-column gap-1 ps-1 mb-0">
                    <li>
                        <a class="nav-link py-2 <?= $activePage === 'index.php' ? 'active text-ns-red fw-bold' : 'text-light' ?>" href="<?= base_url() ?>">
                            <i class="fas fa-house text-ns-red me-2"></i> Home
                        </a>
                    </li>
                    <li>
                        <a class="nav-link py-2 <?= $activePage === 'products.php' && empty($currentCat) ? 'active text-ns-red fw-bold' : 'text-light' ?>" href="<?= base_url('products.php') ?>">
                            <i class="fas fa-boxes-stacked text-ns-red me-2"></i> All Products
                        </a>
                    </li>
                    <li>
                        <a class="nav-link py-2 text-light" href="<?= base_url('products.php?sort=popular') ?>">
                            <i class="fas fa-fire text-ns-red me-2"></i> Best Sellers
                        </a>
                    </li>
                    <li>
                        <a class="nav-link py-2 <?= $activePage === 'track-order.php' ? 'active text-ns-red fw-bold' : 'text-light' ?>" href="<?= base_url('track-order.php') ?>">
                            <i class="fas fa-truck-fast text-ns-red me-2"></i> Track Order
                        </a>
                    </li>
                    <li>
                        <a class="nav-link py-2 <?= $activePage === 'about.php' ? 'active text-ns-red fw-bold' : 'text-light' ?>" href="<?= base_url('about.php') ?>">
                            <i class="fas fa-shield-halved text-ns-red me-2"></i> About Us
                        </a>
                    </li>
                    <li>
                        <a class="nav-link py-2 <?= $activePage === 'contact.php' ? 'active text-ns-red fw-bold' : 'text-light' ?>" href="<?= base_url('contact.php') ?>">
                            <i class="fas fa-headset text-ns-red me-2"></i> Contact Us
                        </a>
                    </li>
                    <li>
                        <a class="nav-link py-2 <?= $activePage === 'privacy.php' ? 'active text-ns-red fw-bold' : 'text-light' ?>" href="<?= base_url('privacy.php') ?>">
                            <i class="fas fa-user-shield text-ns-red me-2"></i> Privacy Policy
                        </a>
                    </li>
                </ul>
            </div>

            <!-- 3. MOBILE LANGUAGE SELECTOR -->
            <div class="border-top border-ns-dark pt-2 mb-2 notranslate">
                <span class="text-secondary small fw-bold text-uppercase d-block mb-2">
                    <i class="fas fa-language text-ns-red me-1"></i> Choose Language / भाषा
                </span>
                <div class="d-flex flex-wrap gap-2 ps-1">
                    <button type="button" class="btn btn-sm btn-outline-ns px-2 py-1 ns-mob-lang-btn notranslate" data-lang="en" onclick="changeAppLanguage('en', 'English')"><span class="badge bg-secondary-subtle border border-secondary text-light px-1 py-0 me-1" style="font-size: 9px;">EN</span> English</button>
                    <button type="button" class="btn btn-sm btn-outline-ns px-2 py-1 ns-mob-lang-btn notranslate" data-lang="hi" onclick="changeAppLanguage('hi', 'हिन्दी')"><span class="badge bg-danger text-white px-1 py-0 me-1" style="font-size: 9px;">HI</span> हिन्दी</button>
                    <button type="button" class="btn btn-sm btn-outline-ns px-2 py-1 ns-mob-lang-btn notranslate" data-lang="mr" onclick="changeAppLanguage('mr', 'मराठी')"><span class="badge bg-warning text-dark px-1 py-0 me-1" style="font-size: 9px;">MR</span> मराठी</button>
                    <button type="button" class="btn btn-sm btn-outline-ns px-2 py-1 ns-mob-lang-btn notranslate" data-lang="ta" onclick="changeAppLanguage('ta', 'தமிழ்')"><span class="badge bg-info text-dark px-1 py-0 me-1" style="font-size: 9px;">TA</span> தமிழ்</button>
                    <button type="button" class="btn btn-sm btn-outline-ns px-2 py-1 ns-mob-lang-btn notranslate" data-lang="te" onclick="changeAppLanguage('te', 'తెలుగు')"><span class="badge bg-success text-white px-1 py-0 me-1" style="font-size: 9px;">TE</span> తెలుగు</button>
                    <button type="button" class="btn btn-sm btn-outline-ns px-2 py-1 ns-mob-lang-btn notranslate" data-lang="pa" onclick="changeAppLanguage('pa', 'ਪੰਜਾਬੀ')"><span class="badge bg-primary text-white px-1 py-0 me-1" style="font-size: 9px;">PA</span> ਪੰਜਾਬੀ</button>
                </div>
            </div>

        </div>
    </div>
</nav>

<!-- Secondary Menu Bar: Crimson Athletic Navigation Slider (Mouse Drag & Touch Swipe) -->
<nav class="ns-subnav">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <div class="ns-subnav-slider-wrap">
            <div class="ns-subnav-inner" id="nsSubnavSlider">
                <!-- All Products link -->
                <a href="<?= base_url('products.php') ?>" class="ns-subnav-link <?= empty($currentCat) && $activePage === 'products.php' ? 'active' : '' ?>">
                    <i class="fas fa-boxes-stacked me-2"></i> <span class="fw-bold">All Products</span>
                </a>

                <span class="ns-subnav-divider">|</span>

                <!-- Essential Store Info Pages in Menu Bar -->
                <a href="<?= base_url('about.php') ?>" class="ns-subnav-link <?= $activePage === 'about.php' ? 'active' : '' ?>">
                    <i class="fas fa-shield-halved me-1"></i> <span>About Us</span>
                </a>
                <a href="<?= base_url('contact.php') ?>" class="ns-subnav-link <?= $activePage === 'contact.php' ? 'active' : '' ?>">
                    <i class="fas fa-headset me-1"></i> <span>Contact Us</span>
                </a>
                <a href="<?= base_url('privacy.php') ?>" class="ns-subnav-link <?= $activePage === 'privacy.php' ? 'active' : '' ?>">
                    <i class="fas fa-user-shield me-1"></i> <span>Privacy Policy</span>
                </a>

                <span class="ns-subnav-divider">|</span>

                <!-- Top Navbar Categories (Capped by Super Admin max_navbar_categories) -->
                <?php foreach ($topNavbarCategories as $tCat): ?>
                    <a href="<?= base_url('products.php?category=' . urlencode($tCat['slug'])) ?>" 
                       class="ns-subnav-link ns-top-cat-link <?= $currentCat === $tCat['slug'] ? 'active' : '' ?>">
                        <i class="<?= e($tCat['icon'] ?: 'fas fa-shield-halved') ?> me-1"></i>
                        <span><?= e($tCat['name']) ?></span>
                    </a>
                <?php endforeach; ?>

                <!-- Best Sellers Highlight -->
                <a href="<?= base_url('products.php?sort=popular') ?>" class="ns-subnav-link">
                    <i class="fas fa-fire me-1"></i> <span>Best Sellers</span>
                </a>
            </div>

            <div class="ns-subnav-controls d-none d-sm-flex" id="nsSubnavControls">
                <button type="button" class="ns-subnav-arrow" id="nsSubnavPrev" aria-label="Slide categories left">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button type="button" class="ns-subnav-arrow" id="nsSubnavNext" aria-label="Slide categories right">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>

            <?php if (!empty($dropdownCategories)): ?>
                <?php
                    $isDropdownCatActive = false;
                    foreach ($dropdownCategories as $dc) {
                        if ($currentCat === $dc['slug']) {
                            $isDropdownCatActive = true;
                            break;
                        }
                    }
                ?>
                <div class="dropdown flex-shrink-0" id="nsMoreCategoriesWrap">
                    <button type="button"
                            class="ns-subnav-link ns-more-cats-btn dropdown-toggle border-0 bg-transparent <?= $isDropdownCatActive ? 'active' : '' ?>"
                            id="nsMoreCategoriesBtn"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                        <i class="fas fa-layer-group me-1"></i>
                        <span class="d-none d-md-inline">More Categories</span>
                        <span class="d-inline d-md-none">More</span>
                        <span class="badge bg-ns-red text-white ms-1" style="font-size: 10px;"><?= count($dropdownCategories) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end bg-ns-card border-ns-dark shadow-lg py-2"
                        aria-labelledby="nsMoreCategoriesBtn"
                        style="min-width: 240px; max-height: 360px; overflow-y: auto; z-index: 1050;">
                        <li class="px-3 py-1 border-bottom border-ns-dark mb-1">
                            <span class="text-secondary x-small fw-bold text-uppercase">Additional Departments</span>
                        </li>
                        <?php foreach ($dropdownCategories as $dCat): ?>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center gap-2 <?= $currentCat === $dCat['slug'] ? 'active bg-ns-red text-white' : '' ?>"
                                   href="<?= base_url('products.php?category=' . urlencode($dCat['slug'])) ?>">
                                    <i class="<?= e($dCat['icon'] ?: 'fas fa-shield-halved') ?> text-ns-red"></i>
                                    <span><?= e($dCat['name']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <a href="<?= base_url('products.php') ?>" class="ns-subnav-cta d-none d-lg-inline-flex align-items-center gap-2">
                <i class="fas fa-bag-shopping"></i> <span>PLACE ORDER</span>
            </a>
        </div>
    </div>
</nav>