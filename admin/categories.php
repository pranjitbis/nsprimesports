<?php
/**
 * NS Prime Sports - Super Admin Categories Management
 */
$pageTitle = "Category Management";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$db = getDB();

// Handle Delete Category
if (isset($_GET['delete_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $delId = (int)$_GET['delete_id'];
    // Check if products exist in category
    $chkP = $db->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = :id");
    $chkP->execute(['id' => $delId]);
    if ($chkP->fetch()['count'] > 0) {
        setFlash('danger', 'Cannot delete this category because products are assigned to it. Move or delete those products first.');
    } else {
        $db->prepare("DELETE FROM categories WHERE id = :id")->execute(['id' => $delId]);
        setFlash('success', 'Category deleted successfully.');
    }
    header("Location: " . base_url('admin/categories.php'));
    exit;
}

// Handle Status Toggle
if (isset($_GET['toggle_status_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $tId = (int)$_GET['toggle_status_id'];
    $db->prepare("UPDATE categories SET status = IF(status='active', 'inactive', 'active') WHERE id = :id")->execute(['id' => $tId]);
    setFlash('success', 'Category status toggled.');
    header("Location: " . base_url('admin/categories.php'));
    exit;
}

// Handle Menu Placement Toggle (Navbar vs Dropdown)
if (isset($_GET['toggle_placement_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $pId = (int)$_GET['toggle_placement_id'];
    $db->prepare("UPDATE categories SET menu_placement = IF(menu_placement='navbar', 'dropdown', 'navbar') WHERE id = :id")->execute(['id' => $pId]);
    setFlash('success', 'Navigation menu placement updated.');
    header("Location: " . base_url('admin/categories.php'));
    exit;
}

$categories = $db->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id
    GROUP BY c.id
    ORDER BY c.display_order ASC, c.id DESC
")->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="text-white fw-bold mb-1"><i class="fas fa-layer-group text-ns-red me-2"></i> Product Categories</h4>
            <span class="text-secondary small">Manage equipment categories, display sequence, and navigation bar placement</span>
        </div>
        <a href="<?= base_url('admin/add-category.php') ?>" class="btn btn-ns-red">
            <i class="fas fa-plus me-1"></i> Add Category
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-ns align-middle">
            <thead>
                <tr>
                    <th style="width: 70px;">Image</th>
                    <th>Category Name</th>
                    <th>Slug</th>
                    <th>Icon</th>
                    <th class="text-center">Order</th>
                    <th class="text-center">Menu Placement</th>
                    <th class="text-center">Products</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($categories)): ?>
                    <?php 
                    $navbarCounter = 0;
                    foreach ($categories as $cat): 
                        $isNav = ($cat['menu_placement'] ?? 'navbar') === 'navbar' && $cat['status'] === 'active';
                        if ($isNav) $navbarCounter++;
                    ?>
                        <tr>
                            <td>
                                <img src="<?= upload_url($cat['image']) ?>" alt="<?= e($cat['name']) ?>" class="rounded border border-secondary" style="width: 50px; height: 35px; object-fit: cover;">
                            </td>
                            <td class="fw-bold text-white"><?= e($cat['name']) ?></td>
                            <td><code class="text-secondary"><?= e($cat['slug']) ?></code></td>
                            <td><i class="<?= e($cat['icon']) ?> text-ns-red me-1"></i> <span class="small text-secondary"><?= e($cat['icon']) ?></span></td>
                            <td class="text-center">
                                <span class="badge bg-dark border border-secondary text-light px-2 py-1"><?= $cat['display_order'] ?></span>
                            </td>
                            <td class="text-center">
                                <a href="<?= base_url('admin/categories.php?toggle_placement_id=' . $cat['id'] . '&csrf_token=' . csrf_token()) ?>" 
                                   class="badge <?= ($cat['menu_placement'] ?? 'navbar') === 'navbar' ? 'bg-ns-red' : 'bg-secondary' ?> text-decoration-none py-2 px-3"
                                   title="Click to toggle between Top Navbar and Dropdown">
                                    <?php if (($cat['menu_placement'] ?? 'navbar') === 'navbar'): ?>
                                        <i class="fas fa-window-maximize me-1"></i> Top Navbar <?= $navbarCounter <= 7 ? "(#$navbarCounter)" : "(Overflow)" ?>
                                    <?php else: ?>
                                        <i class="fas fa-caret-down me-1"></i> Dropdown Only
                                    <?php endif; ?>
                                </a>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-dark border border-secondary text-light"><?= (int)$cat['product_count'] ?></span>
                            </td>
                            <td class="text-center">
                                <a href="<?= base_url('admin/categories.php?toggle_status_id=' . $cat['id'] . '&csrf_token=' . csrf_token()) ?>" class="badge <?= $cat['status'] === 'active' ? 'bg-success' : 'bg-danger' ?> text-decoration-none">
                                    <?= ucfirst($cat['status']) ?>
                                </a>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= base_url('admin/edit-category.php?id=' . $cat['id']) ?>" class="btn btn-outline-warning" title="Edit">
                                        <i class="fas fa-pencil"></i>
                                    </a>
                                    <a href="<?= base_url('admin/categories.php?delete_id=' . $cat['id'] . '&csrf_token=' . csrf_token()) ?>" class="btn btn-outline-danger" onclick="return confirm('Delete this category?');" title="Delete">
                                        <i class="fas fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="text-center py-4 text-secondary">No categories created yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
