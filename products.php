<?php
/**
 * NS Prime Sports - All Products Catalog
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$db = getDB();

// Filters
$categorySlug = trim($_GET['category'] ?? '');
$searchKeyword = trim($_GET['search'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');
$isFeatured = isset($_GET['featured']) ? (int)$_GET['featured'] : null;

// Build query
$where = ["p.status = 'active'"];
$params = [];

$pageTitle = "All Cricket & Sports Equipment";
$currentCategory = null;
if (!empty($categorySlug)) {
    $stmtCat = $db->prepare("SELECT * FROM categories WHERE slug = :slug LIMIT 1");
    $stmtCat->execute(['slug' => $categorySlug]);
    $currentCategory = $stmtCat->fetch();
    if ($currentCategory) {
        $where[] = "p.category_id = :cat_id";
        $params['cat_id'] = $currentCategory['id'];
        $pageTitle = $currentCategory['name'];
    }
}

if (!empty($searchKeyword)) {
    $where[] = "(p.name LIKE :kw1 OR p.description LIKE :kw2 OR p.sku LIKE :kw3 OR c.name LIKE :kw4)";
    $kwTerm = "%$searchKeyword%";
    $params['kw1'] = $kwTerm;
    $params['kw2'] = $kwTerm;
    $params['kw3'] = $kwTerm;
    $params['kw4'] = $kwTerm;
    $pageTitle = 'Search Results: ' . $searchKeyword;
    $metaRobots = 'noindex, follow';
}

if ($isFeatured !== null) {
    $where[] = "p.featured = 1";
    $pageTitle = "Featured Tournament Cricket Gear";
}

$orderBy = match ($sort) {
    'price_low'  => 'p.sale_price ASC',
    'price_high' => 'p.sale_price DESC',
    'rating'     => 'p.rating_cache DESC, p.reviews_count DESC',
    'popularity' => 'p.reviews_count DESC, p.id DESC',
    default      => 'p.id DESC'
};

$sql = "
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY $orderBy
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Categories for sidebar filter
$allCats = $db->query("
    SELECT c.*, COUNT(p.id) as count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
    WHERE c.status = 'active'
    GROUP BY c.id
    ORDER BY c.display_order ASC
")->fetchAll();

$seoBase = getSeoBaseUrl();
$metaDescription = $currentCategory
    ? "Shop authentic {$currentCategory['name']} at NS Prime Sports. Verified tournament quality, INR pricing, GST billing, and Pan-India shipping."
    : "Browse all cricket bats, batting pads, gloves, helmets, leather balls, and kit bags at NS Prime Sports. Filter by department and sort by price or rating.";

$breadcrumbs = [
    ['name' => 'Home', 'url' => $seoBase . '/'],
    ['name' => 'Products', 'url' => $seoBase . '/products.php']
];
if ($currentCategory) {
    $breadcrumbs[] = ['name' => $currentCategory['name'], 'url' => $seoBase . '/products.php?category=' . urlencode($currentCategory['slug'])];
}

$itemListElements = [];
foreach (array_slice($products, 0, 12) as $idx => $pItem) {
    $itemListElements[] = [
        '@type' => 'ListItem',
        'position' => $idx + 1,
        'url' => $seoBase . '/product-details.php?id=' . (int)$pItem['id'],
        'name' => $pItem['name']
    ];
}

$jsonLdBlocks = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $pageTitle,
        'description' => $metaDescription,
        'url' => getCurrentCanonicalUrl(),
        'mainEntity' => [
            '@type' => 'ItemList',
            'numberOfItems' => count($products),
            'itemListElement' => $itemListElements
        ]
    ],
    buildBreadcrumbSchema($breadcrumbs)
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none"><i class="fas fa-home me-1"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('products.php') ?>" class="text-secondary text-decoration-none">Products</a></li>
                <?php if ($currentCategory): ?>
                    <li class="breadcrumb-item active text-ns-red" aria-current="page"><?= e($currentCategory['name']) ?></li>
                <?php elseif (!empty($searchKeyword)): ?>
                    <li class="breadcrumb-item active text-ns-red" aria-current="page">Search: "<?= e($searchKeyword) ?>"</li>
                <?php else: ?>
                    <li class="breadcrumb-item active text-ns-red" aria-current="page">All Equipment</li>
                <?php endif; ?>
            </ol>
        </nav>

        <div class="row g-4">
            <!-- Left Filter Sidebar -->
            <div class="col-lg-3">
                <div class="bg-ns-card border-ns-dark rounded-3 p-3 mb-4 ns-filter-gear-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="text-white fw-bold mb-0 d-flex align-items-center">
                            <i class="fas fa-filter text-ns-red me-2"></i> Filter Gear
                        </h5>
                        <button type="button"
                                id="filterGearToggleBtn"
                                class="btn btn-sm btn-outline-ns d-inline-flex align-items-center justify-content-center p-0"
                                style="width: 30px; height: 30px;"
                                data-bs-toggle="collapse"
                                data-bs-target="#filterGearBody"
                                aria-expanded="true"
                                aria-controls="filterGearBody"
                                title="Collapse / Expand Filters">
                            <i class="fas fa-minus" id="filterGearToggleIcon"></i>
                        </button>
                    </div>

                    <div class="collapse show mt-3" id="filterGearBody">
                        <!-- Categories Filter -->
                        <div class="mb-4">
                            <label class="form-label text-uppercase small text-ns-red fw-bold">Categories</label>
                            <div class="list-group list-group-flush bg-transparent">
                                <a href="<?= base_url('products.php' . (!empty($searchKeyword) ? '?search=' . urlencode($searchKeyword) : '')) ?>" 
                                   class="list-group-item list-group-item-action bg-transparent border-0 px-2 py-2 d-flex justify-content-between align-items-center <?= empty($categorySlug) ? 'text-ns-red fw-bold' : 'text-secondary' ?>">
                                    <span><i class="fas fa-boxes-stacked me-2"></i> All Departments</span>
                                </a>
                                <?php foreach ($allCats as $cat): ?>
                                    <a href="<?= base_url('products.php?category=' . urlencode($cat['slug']) . (!empty($searchKeyword) ? '&search=' . urlencode($searchKeyword) : '')) ?>" 
                                       class="list-group-item list-group-item-action bg-transparent border-0 px-2 py-2 d-flex justify-content-between align-items-center <?= $categorySlug === $cat['slug'] ? 'text-ns-red fw-bold' : 'text-secondary' ?>">
                                        <span><i class="<?= e($cat['icon']) ?> me-2"></i> <?= e($cat['name']) ?></span>
                                        <span class="badge bg-dark border border-secondary text-light"><?= (int)$cat['count'] ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Reset Filters Button -->
                        <?php if (!empty($categorySlug) || !empty($searchKeyword) || $sort !== 'newest' || $isFeatured !== null): ?>
                            <a href="<?= base_url('products.php') ?>" class="btn btn-outline-ns btn-sm w-100">
                                <i class="fas fa-rotate-left me-1"></i> Clear All Filters
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function () {
                const filterBody = document.getElementById('filterGearBody');
                const filterIcon = document.getElementById('filterGearToggleIcon');
                if (filterBody && filterIcon) {
                    filterBody.addEventListener('show.bs.collapse', function () {
                        filterIcon.classList.remove('fa-plus');
                        filterIcon.classList.add('fa-minus');
                    });
                    filterBody.addEventListener('hide.bs.collapse', function () {
                        filterIcon.classList.remove('fa-minus');
                        filterIcon.classList.add('fa-plus');
                    });
                }
            });
            </script>

            <!-- Right Products Grid -->
            <div class="col-lg-9">
                <!-- Top Header Bar with Sort & Counts -->
                <div class="bg-ns-card border-ns-dark rounded-3 p-3 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h4 class="text-white fw-bold mb-1">
                            <?= $currentCategory ? e($currentCategory['name']) : (!empty($searchKeyword) ? 'Search Results: "' . e($searchKeyword) . '"' : 'All Sports Equipment') ?>
                        </h4>
                        <span class="small text-secondary">Showing <?= count($products) ?> items found</span>
                    </div>

                    <!-- Sort Dropdown -->
                    <form method="GET" class="d-flex align-items-center gap-2">
                        <?php if (!empty($categorySlug)): ?>
                            <input type="hidden" name="category" value="<?= e($categorySlug) ?>">
                        <?php endif; ?>
                        <?php if (!empty($searchKeyword)): ?>
                            <input type="hidden" name="search" value="<?= e($searchKeyword) ?>">
                        <?php endif; ?>
                        <label class="small text-secondary text-nowrap">Sort By:</label>
                        <select name="sort" class="form-select form-select-sm form-select-ns" onchange="this.form.submit()">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                            <option value="popularity" <?= $sort === 'popularity' ? 'selected' : '' ?>>Most Popular</option>
                            <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Customer Rating</option>
                            <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                        </select>
                    </form>
                </div>

                <!-- Products Grid -->
                <?php if (!empty($products)): ?>
                    <div class="row g-4">
                        <?php foreach ($products as $product): ?>
                            <div class="col-md-4 col-sm-6">
                                <?php renderProductCard($product); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <!-- Empty State -->
                    <div class="text-center py-5 bg-ns-card border-ns-dark rounded-3">
                        <i class="fas fa-box-open fs-1 text-secondary mb-3"></i>
                        <h4 class="text-white fw-bold">No Products Found</h4>
                        <p class="text-secondary mb-4">We couldn't find any equipment matching your criteria. Try adjusting your filters or search keywords.</p>
                        <a href="<?= base_url('products.php') ?>" class="btn btn-ns-red">
                            <i class="fas fa-boxes-stacked me-1"></i> View All Products
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
