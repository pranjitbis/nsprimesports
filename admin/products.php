<?php
/**
 * NS Prime Sports - Super Admin Products Listing
 */
$pageTitle = "Product Management";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$db = getDB();

// Handle Delete Product
if (isset($_GET['delete_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $delId = (int)$_GET['delete_id'];
    $stmtDel = $db->prepare("DELETE FROM products WHERE id = :id");
    $stmtDel->execute(['id' => $delId]);
    setFlash('success', 'Product deleted successfully.');
    header("Location: " . base_url('admin/products.php'));
    exit;
}

// Handle Status Toggle
if (isset($_GET['toggle_status_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $tId = (int)$_GET['toggle_status_id'];
    $db->prepare("UPDATE products SET status = IF(status='active', 'inactive', 'active') WHERE id = :id")->execute(['id' => $tId]);
    setFlash('success', 'Product status toggled.');
    header("Location: " . base_url('admin/products.php'));
    exit;
}

// Handle Featured Toggle
if (isset($_GET['toggle_featured_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $tId = (int)$_GET['toggle_featured_id'];
    $db->prepare("UPDATE products SET featured = IF(featured=1, 0, 1) WHERE id = :id")->execute(['id' => $tId]);
    setFlash('success', 'Featured status updated.');
    header("Location: " . base_url('admin/products.php'));
    exit;
}

// Search and Category Filter
$search = trim($_GET['search'] ?? '');
$categoryFilter = (int)($_GET['category_id'] ?? 0);

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(p.name LIKE :s1 OR p.sku LIKE :s2)";
    $sTerm = "%$search%";
    $params['s1'] = $sTerm;
    $params['s2'] = $sTerm;
}

if ($categoryFilter > 0) {
    $where[] = "p.category_id = :cid";
    $params['cid'] = $categoryFilter;
}

$sql = "
    SELECT p.*, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY p.id DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="text-white fw-bold mb-1"><i class="fas fa-cubes text-ns-red me-2"></i> Sports Products</h4>
            <span class="text-secondary small">Total <?= count($products) ?> items cataloged</span>
        </div>
        <a href="<?= base_url('admin/add-product.php') ?>" class="btn btn-ns-red">
            <i class="fas fa-plus me-1"></i> Add New Product
        </a>
    </div>

    <!-- Filter Form -->
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-magnifying-glass"></i></span>
                <input type="text" name="search" class="form-control form-control-ns" placeholder="Search by name or SKU..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-4">
            <select name="category_id" class="form-select form-select-ns">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $categoryFilter === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-ns flex-grow-1"><i class="fas fa-filter me-1"></i> Filter</button>
            <?php if (!empty($search) || $categoryFilter > 0): ?>
                <a href="<?= base_url('admin/products.php') ?>" class="btn btn-outline-secondary"><i class="fas fa-rotate-left"></i></a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Products Table -->
    <div class="table-responsive">
        <table class="table table-ns">
            <thead>
                <tr>
                    <th style="width: 70px;">Image</th>
                    <th>Product & SKU</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th class="text-center">Featured</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <img src="<?= upload_url($p['primary_image']) ?>" alt="<?= e($p['name']) ?>" class="rounded border border-secondary" style="width: 50px; height: 50px; object-fit: cover;">
                            </td>
                            <td>
                                <a href="<?= base_url('admin/view-product.php?id=' . $p['id']) ?>" class="fw-bold text-white text-decoration-none d-block">
                                    <?= e($p['name']) ?>
                                </a>
                                <span class="badge bg-dark border border-secondary text-secondary" style="font-size: 11px;">SKU: <?= e($p['sku']) ?></span>
                            </td>
                            <td class="small text-secondary"><?= e($p['category_name']) ?></td>
                            <td>
                                <div class="fw-bold text-white"><?= formatPrice($p['sale_price']) ?></div>
                                <?php if ($p['regular_price'] > $p['sale_price']): ?>
                                    <div class="text-secondary small text-decoration-line-through"><?= formatPrice($p['regular_price']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['stock_quantity'] > 5): ?>
                                    <span class="badge bg-success"><?= $p['stock_quantity'] ?> units</span>
                                <?php elseif ($p['stock_quantity'] > 0): ?>
                                    <span class="badge bg-warning text-dark"><?= $p['stock_quantity'] ?> low</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Out of Stock</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="<?= base_url('admin/products.php?toggle_featured_id=' . $p['id'] . '&csrf_token=' . csrf_token()) ?>" class="badge <?= $p['featured'] ? 'bg-warning text-dark' : 'bg-dark border border-secondary text-secondary' ?> text-decoration-none">
                                    <i class="fas fa-star me-1"></i> <?= $p['featured'] ? 'Featured' : 'Standard' ?>
                                </a>
                            </td>
                            <td class="text-center">
                                <a href="<?= base_url('admin/products.php?toggle_status_id=' . $p['id'] . '&csrf_token=' . csrf_token()) ?>" class="badge <?= $p['status'] === 'active' ? 'bg-success' : 'bg-danger' ?> text-decoration-none">
                                    <?= ucfirst($p['status']) ?>
                                </a>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <a href="<?= base_url('admin/view-product.php?id=' . $p['id']) ?>" class="btn btn-sm btn-outline-info" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="<?= base_url('admin/edit-product.php?id=' . $p['id']) ?>" class="btn btn-sm btn-outline-warning" title="Edit Product">
                                        <i class="fas fa-pencil"></i>
                                    </a>
                                    <a href="<?= base_url('admin/products.php?delete_id=' . $p['id'] . '&csrf_token=' . csrf_token()) ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this product permanently?');" title="Delete">
                                        <i class="fas fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-secondary">No products found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
