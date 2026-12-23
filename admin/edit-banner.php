<?php
/**
 * NS Prime Sports - Super Admin Edit Banner
 */
$pageTitle = "Edit Hero Banner";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();

$db = getDB();
$bannerId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM banners WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $bannerId]);
$banner = $stmt->fetch();

if (!$banner) {
    setFlash('warning', 'Banner not found.');
    header("Location: " . base_url('admin/banners.php'));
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
        $title = trim($_POST['title'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');
        $btnText = trim($_POST['btn_text'] ?? 'Shop Now');
        $btnLink = trim($_POST['btn_link'] ?? 'products.php');
        $displayOrder = (int)($_POST['display_order'] ?? 0);
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if (empty($title)) {
            $error = 'Please provide banner headline title.';
        } else {
            $imgPath = $banner['image'];
            $hasNewFile = !empty($_FILES['image']['name']) || (isset($_FILES['image']['error']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE);
            if ($hasNewFile) {
                $up = uploadFile($_FILES['image'], 'banners');
                if ($up['success']) {
                    $imgPath = $up['relative_path'];
                } else {
                    $error = 'Banner upload error: ' . ($up['error'] ?? 'Failed to upload image.');
                }
            }

            if (!$error) {
                $stmtUp = $db->prepare("
                    UPDATE banners 
                    SET title = :t, subtitle = :sub, image = :img, btn_text = :bt, btn_link = :bl, display_order = :ord, status = :stat
                    WHERE id = :id
                ");
                $stmtUp->execute([
                    't'    => $title,
                    'sub'  => $subtitle,
                    'img'  => $imgPath,
                    'bt'   => $btnText,
                    'bl'   => $btnLink,
                    'ord'  => $displayOrder,
                    'stat' => $status,
                    'id'   => $bannerId
                ]);

                setFlash('success', 'Banner updated successfully.');
                header("Location: " . base_url('admin/banners.php'));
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
            <i class="fas fa-pencil text-ns-red me-2"></i> Edit Banner: <?= e($banner['title']) ?>
        </h4>
        <a href="<?= base_url('admin/banners.php') ?>" class="btn btn-outline-ns btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Banners
        </a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Banner Headline Title *</label>
                <input type="text" name="title" class="form-control form-control-ns" value="<?= e($banner['title']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Subtitle / Subtext</label>
                <input type="text" name="subtitle" class="form-control form-control-ns" value="<?= e($banner['subtitle']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">CTA Button Label</label>
                <input type="text" name="btn_text" class="form-control form-control-ns" value="<?= e($banner['btn_text']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Destination URL / Page</label>
                <input type="text" name="btn_link" class="form-control form-control-ns" value="<?= e($banner['btn_link']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label text-secondary small fw-bold">Display Order</label>
                <input type="number" name="display_order" class="form-control form-control-ns" value="<?= $banner['display_order'] ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label text-secondary small fw-bold">Status</label>
                <select name="status" class="form-select form-select-ns">
                    <option value="active" <?= $banner['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $banner['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label text-secondary small fw-bold">Replace Banner Image (Max 15MB)</label>
                <input type="file" name="image" class="form-control form-control-ns" accept="image/*" onchange="if(this.files&&this.files[0]){var r=new FileReader();r.onload=function(e){var img=document.getElementById('bannerEditPreview');img.src=e.target.result;img.classList.remove('d-none');};r.readAsDataURL(this.files[0]);}">
                <div class="mt-2">
                    <img id="bannerEditPreview" src="<?= $banner['image'] ? upload_url($banner['image']) : '' ?>" alt="Banner Preview" class="rounded border border-secondary <?= $banner['image'] ? '' : 'd-none' ?>" style="height: 90px; max-width: 250px; object-fit: cover;">
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top border-ns-dark text-end">
            <a href="<?= base_url('admin/banners.php') ?>" class="btn btn-outline-ns me-2">Cancel</a>
            <button type="submit" class="btn btn-ns-red px-4">
                <i class="fas fa-floppy-disk me-1"></i> Update Banner
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
