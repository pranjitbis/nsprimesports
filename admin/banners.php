<?php
/**
 * NS Prime Sports - Super Admin Banners Management
 */
$pageTitle = "Banner Slider Management";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$db = getDB();

// Handle Delete Banner
if (isset($_GET['delete_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $delId = (int)$_GET['delete_id'];
    $db->prepare("DELETE FROM banners WHERE id = :id")->execute(['id' => $delId]);
    setFlash('success', 'Banner deleted successfully.');
    header("Location: " . base_url('admin/banners.php'));
    exit;
}

// Handle Status Toggle
if (isset($_GET['toggle_status_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $tId = (int)$_GET['toggle_status_id'];
    $db->prepare("UPDATE banners SET status = IF(status='active', 'inactive', 'active') WHERE id = :id")->execute(['id' => $tId]);
    setFlash('success', 'Banner status updated.');
    header("Location: " . base_url('admin/banners.php'));
    exit;
}

$banners = $db->query("SELECT * FROM banners ORDER BY display_order ASC, id DESC")->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="text-white fw-bold mb-1"><i class="fas fa-images text-ns-red me-2"></i> Homepage Hero Banners</h4>
            <span class="text-secondary small">Manage homepage promotional slides, buttons, and visual banners</span>
        </div>
        <a href="<?= base_url('admin/add-banner.php') ?>" class="btn btn-ns-red">
            <i class="fas fa-plus me-1"></i> Add New Banner
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-ns">
            <thead>
                <tr>
                    <th style="width: 140px;">Preview</th>
                    <th>Title & Subtitle</th>
                    <th>CTA Button</th>
                    <th>Link URL</th>
                    <th class="text-center">Order</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($banners)): ?>
                    <?php foreach ($banners as $b): ?>
                        <tr>
                            <td>
                                <img src="<?= upload_url($b['image']) ?>" alt="<?= e($b['title']) ?>" class="rounded border border-secondary" style="width: 120px; height: 50px; object-fit: cover;">
                            </td>
                            <td>
                                <div class="fw-bold text-white"><?= e($b['title']) ?></div>
                                <div class="text-secondary small"><?= e($b['subtitle']) ?></div>
                            </td>
                            <td><span class="badge bg-secondary"><?= e($b['btn_text'] ?: 'Shop Now') ?></span></td>
                            <td class="small"><code class="text-ns-red"><?= e($b['btn_link']) ?></code></td>
                            <td class="text-center"><?= $b['display_order'] ?></td>
                            <td class="text-center">
                                <a href="<?= base_url('admin/banners.php?toggle_status_id=' . $b['id'] . '&csrf_token=' . csrf_token()) ?>" class="badge <?= $b['status'] === 'active' ? 'bg-success' : 'bg-danger' ?> text-decoration-none">
                                    <?= ucfirst($b['status']) ?>
                                </a>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= base_url('admin/edit-banner.php?id=' . $b['id']) ?>" class="btn btn-outline-warning" title="Edit">
                                        <i class="fas fa-pencil"></i>
                                    </a>
                                    <a href="<?= base_url('admin/banners.php?delete_id=' . $b['id'] . '&csrf_token=' . csrf_token()) ?>" class="btn btn-outline-danger" onclick="return confirm('Delete this banner?');" title="Delete">
                                        <i class="fas fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center py-4 text-secondary">No banners found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
