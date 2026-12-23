<?php
/**
 * NS Prime Sports - Super Admin Add Category
 */
$pageTitle = "Add Category";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$db = getDB();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $overflowErr = detectPostSizeOverflow();
    if ($overflowErr !== null) {
        $error = $overflowErr;
    } elseif (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? 'fas fa-shield-alt');
        $displayOrder = (int)($_POST['display_order'] ?? 0);
        $menuPlacement = $_POST['menu_placement'] ?? 'navbar';
        $showInMenu = isset($_POST['show_in_menu']) ? 1 : 0;
        $status = $_POST['status'] ?? 'active';

        if (empty($name)) {
            $error = 'Please enter a category name.';
        } else {
            $slugBase = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
            $slug = $slugBase;
            $stmtChk = $db->prepare("SELECT id FROM categories WHERE slug = :s LIMIT 1");
            $stmtChk->execute(['s' => $slug]);
            if ($stmtChk->fetch()) {
                $slug = $slugBase . '-' . rand(10, 99);
            }

            $imagePath = null;
            $hasImg = !empty($_FILES['image']['name']) || (isset($_FILES['image']['error']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE);
            if ($hasImg) {
                $up = uploadFile($_FILES['image'], 'categories');
                if ($up['success']) {
                    $imagePath = $up['relative_path'];
                } else {
                    $error = 'Image error: ' . ($up['error'] ?? 'Failed to upload image.');
                }
            }

            if (!$error) {
                $stmtIns = $db->prepare("
                    INSERT INTO categories (name, slug, description, image, icon, display_order, show_in_menu, menu_placement, status)
                    VALUES (:n, :s, :d, :img, :ico, :ord, :sim, :mp, :stat)
                ");
                $stmtIns->execute([
                    'n'    => $name,
                    's'    => $slug,
                    'd'    => $description,
                    'img'  => $imagePath,
                    'ico'  => $icon,
                    'ord'  => $displayOrder,
                    'sim'  => $showInMenu,
                    'mp'   => $menuPlacement,
                    'stat' => $status
                ]);

                setFlash('success', 'Category "' . $name . '" created successfully.');
                header("Location: " . base_url('admin/categories.php'));
                exit;
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom border-ns-dark pb-3">
        <h4 class="text-white fw-bold mb-0">
            <i class="fas fa-plus text-ns-red me-2"></i> Add New Category
        </h4>
        <a href="<?= base_url('admin/categories.php') ?>" class="btn btn-outline-ns btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Categories
        </a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Category Name *</label>
                <input type="text" name="name" class="form-control form-control-ns" placeholder="e.g. Cricket Helmets & Guard Protection" value="<?= e($_POST['name'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label text-secondary small fw-bold">Font Awesome Icon</label>
                <input type="text" name="icon" class="form-control form-control-ns" placeholder="fas fa-shield-alt" value="<?= e($_POST['icon'] ?? 'fas fa-shield-alt') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label text-secondary small fw-bold">Display Order (Sequence)</label>
                <input type="number" name="display_order" class="form-control form-control-ns" value="<?= e($_POST['display_order'] ?? '0') ?>" placeholder="e.g. 1, 2, 3">
                <div class="form-text text-secondary x-small">Lower number displays first in menu</div>
            </div>
            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Menu Placement (Where to display)</label>
                <select name="menu_placement" class="form-select form-select-ns">
                    <option value="navbar" <?= ($_POST['menu_placement'] ?? '') === 'navbar' ? 'selected' : '' ?>>Top Navbar (Direct link in main header - Up to 7)</option>
                    <option value="dropdown" <?= ($_POST['menu_placement'] ?? '') === 'dropdown' ? 'selected' : '' ?>>Dropdown Only (Inside 'More Categories' menu)</option>
                </select>
                <div class="form-text text-secondary x-small">Configure whether this shows as a direct menu button or inside dropdown</div>
            </div>
            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Status</label>
                <select name="status" class="form-select form-select-ns">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Category Image</label>
                <input type="file" name="image" class="form-control form-control-ns" accept="image/*">
            </div>
            <div class="col-md-6 d-flex align-items-center mt-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="show_in_menu" id="showInMenu" value="1" checked>
                    <label class="form-check-label text-white fw-semibold small" for="showInMenu">Show in Storefront Navigation</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label text-secondary small fw-bold">Category Description</label>
                <textarea name="description" rows="3" class="form-control form-control-ns"><?= e($_POST['description'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top border-ns-dark text-end">
            <a href="<?= base_url('admin/categories.php') ?>" class="btn btn-outline-ns me-2">Cancel</a>
            <button type="submit" class="btn btn-ns-red px-4">
                <i class="fas fa-floppy-disk me-1"></i> Save Category
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
