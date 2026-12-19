<?php
/**
 * NS Prime Sports - Super Admin View Product
 */
$pageTitle = "View Product Details";
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$productId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.id = :id LIMIT 1
");
$stmt->execute(['id' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    echo "<div class='alert alert-warning'>Product not found. <a href='" . base_url('admin/products.php') . "'>Back</a></div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Fetch images
$stmtImgs = $db->prepare("SELECT * FROM product_images WHERE product_id = :pid ORDER BY is_primary DESC, id ASC");
$stmtImgs->execute(['pid' => $productId]);
$images = $stmtImgs->fetchAll();

// Fetch sales stats
$stmtSales = $db->prepare("
    SELECT COALESCE(SUM(quantity), 0) as total_units, COALESCE(SUM(total_price), 0) as total_val
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE oi.product_id = :pid AND o.payment_status = 'paid'
");
$stmtSales->execute(['pid' => $productId]);
$sales = $stmtSales->fetch();

// Fetch reviews
$stmtRev = $db->prepare("
    SELECT pr.*, u.full_name as reviewer_name 
    FROM product_reviews pr 
    JOIN users u ON pr.user_id = u.id 
    WHERE pr.product_id = :pid 
    ORDER BY pr.id DESC
");
$stmtRev->execute(['pid' => $productId]);
$reviews = $stmtRev->fetchAll();
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom border-ns-dark pb-3">
        <div>
            <h4 class="text-white fw-bold mb-1"><?= e($product['name']) ?></h4>
            <span class="badge bg-secondary me-2">SKU: <?= e($product['sku']) ?></span>
            <span class="badge bg-dark border border-secondary text-ns-red"><?= e($product['category_name']) ?></span>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('admin/edit-product.php?id=' . $product['id']) ?>" class="btn btn-outline-warning btn-sm">
                <i class="fas fa-pencil me-1"></i> Edit
            </a>
            <a href="<?= base_url('product-details.php?id=' . $product['id']) ?>" target="_blank" class="btn btn-outline-info btn-sm">
                <i class="fas fa-arrow-up-right-from-square me-1"></i> View Live
            </a>
            <a href="<?= base_url('admin/products.php') ?>" class="btn btn-outline-ns btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- Overview Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3">
                <span class="text-secondary small fw-bold text-uppercase">Sale Price</span>
                <h4 class="text-white fw-bold mb-0 mt-1"><?= formatPrice($product['sale_price']) ?></h4>
                <span class="text-secondary small text-decoration-line-through">MRP <?= formatPrice($product['regular_price']) ?></span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3">
                <span class="text-secondary small fw-bold text-uppercase">Current Inventory</span>
                <h4 class="text-white fw-bold mb-0 mt-1"><?= (int)$product['stock_quantity'] ?> Units</h4>
                <span class="badge <?= $product['stock_quantity'] > 0 ? 'bg-success' : 'bg-danger' ?> mt-1">
                    <?= $product['stock_quantity'] > 0 ? 'Available' : 'Out of Stock' ?>
                </span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3">
                <span class="text-secondary small fw-bold text-uppercase">Total Units Sold</span>
                <h4 class="text-white fw-bold mb-0 mt-1"><?= (int)$sales['total_units'] ?></h4>
                <span class="text-secondary small">Revenue: <?= formatPrice($sales['total_val']) ?></span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="p-3 bg-dark border border-ns-dark rounded-3">
                <span class="text-secondary small fw-bold text-uppercase">Customer Score</span>
                <h4 class="text-warning fw-bold mb-0 mt-1"><i class="fas fa-star me-1"></i><?= number_format($product['rating_cache'], 1) ?></h4>
                <span class="text-secondary small">From <?= count($reviews) ?> reviews</span>
            </div>
        </div>
    </div>

    <!-- Gallery Photos -->
    <h5 class="text-white fw-bold mb-3"><i class="fas fa-images text-ns-red me-2"></i> Product Gallery (<?= count($images) ?> images)</h5>
    <div class="d-flex flex-wrap gap-3 p-3 bg-dark border border-ns-dark rounded-3 mb-4">
        <?php foreach ($images as $img): ?>
            <div class="position-relative border <?= $img['is_primary'] ? 'border-danger' : 'border-secondary' ?> rounded p-1" style="width: 120px;">
                <img src="<?= upload_url($img['image_path']) ?>" alt="Product angle" class="w-100 rounded" style="height: 100px; object-fit: cover;">
                <?php if ($img['is_primary']): ?>
                    <span class="badge bg-danger position-absolute top-0 start-0 m-1" style="font-size: 8px;">Main</span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Description & Specs -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2">Short Description</h6>
            <p class="text-secondary small"><?= nl2br(e($product['short_description'])) ?></p>
        </div>
        <div class="col-md-6">
            <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2">Full Description</h6>
            <p class="text-secondary small"><?= nl2br(e($product['description'])) ?></p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
