<?php
/**
 * NS Prime Sports - Super Admin Edit Category
 */
$pageTitle = "Edit Category";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$db = getDB();
$catId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM categories WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $catId]);
$cat = $stmt->fetch();

if (!$cat) {
    setFlash('warning', 'Category not found.');
    header("Location: " . base_url('admin/categories.php'));
    exit;
}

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
            $imagePath = $cat['image'];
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
                $stmtUp = $db->prepare("
                    UPDATE categories 
                    SET name = :n, description = :d, image = :img, icon = :ico, display_order = :ord, show_in_menu = :sim, menu_placement = :mp, status = :stat
                    WHERE id = :id
                ");
                $stmtUp->execute([
                    'n'    => $name,
                    'd'    => $description,
                    'img'  => $imagePath,
                    'ico'  => $icon,
                    'ord'  => $displayOrder,
                    'sim'  => $showInMenu,
                    'mp'   => $menuPlacement,
                    'stat' => $status,
                    'id'   => $catId
                ]);

                setFlash('success', 'Category updated successfully.');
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
            <i class="fas fa-pencil text-ns-red me-2"></i> Edit Category: <?= e($cat['name']) ?>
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
                <input type="text" name="name" class="form-control form-control-ns" value="<?= e($cat['name']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label text-secondary small fw-bold">Font Awesome Icon</label>
                <input type="text" name="icon" class="form-control form-control-ns" value="<?= e($cat['icon']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label text-secondary small fw-bold">Display Order (Sequence)</label>
                <input type="number" name="display_order" class="form-control form-control-ns" value="<?= $cat['display_order'] ?>">
                <div class="form-text text-secondary x-small">Lower number displays first in menu</div>
            </div>
            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Menu Placement (Where to display)</label>
                <select name="menu_placement" class="form-select form-select-ns">
                    <option value="navbar" <?= ($cat['menu_placement'] ?? 'navbar') === 'navbar' ? 'selected' : '' ?>>Top Navbar (Direct link in main header - Up to 7)</option>
                    <option value="dropdown" <?= ($cat['menu_placement'] ?? 'navbar') === 'dropdown' ? 'selected' : '' ?>>Dropdown Only (Inside 'More Categories' menu)</option>
                </select>
                <div class="form-text text-secondary x-small">Configure whether this shows as a direct menu button or inside dropdown</div>
            </div>
            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Status</label>
                <select name="status" class="form-select form-select-ns">
                    <option value="active" <?= $cat['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $cat['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Replace Image</label>
                <input type="file" name="image" class="form-control form-control-ns" accept="image/*">
                <?php if ($cat['image']): ?>
                    <div class="mt-2">
                        <img src="<?= upload_url($cat['image']) ?>" alt="Category Preview" class="rounded border border-secondary" style="height: 60px;">
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6 d-flex align-items-center mt-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="show_in_menu" id="showInMenu" value="1" <?= ($cat['show_in_menu'] ?? 1) ? 'checked' : '' ?>>
                    <label class="form-check-label text-white fw-semibold small" for="showInMenu">Show in Storefront Navigation</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label text-secondary small fw-bold">Description</label>
                <textarea name="description" rows="3" class="form-control form-control-ns"><?= e($cat['description']) ?></textarea>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top border-ns-dark text-end">
            <a href="<?= base_url('admin/categories.php') ?>" class="btn btn-outline-ns me-2">Cancel</a>
            <button type="submit" class="btn btn-ns-red px-4">
                <i class="fas fa-floppy-disk me-1"></i> Update Category
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
