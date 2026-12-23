<?php
/**
 * NS Prime Sports - Super Admin Edit Product
 */
$pageTitle = "Edit Product";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/product_pricing_fields.php';

requireAdminLogin();

$db = getDB();
$productId = (int)($_GET['id'] ?? 0);

$stmtP = $db->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
$stmtP->execute(['id' => $productId]);
$product = $stmtP->fetch();

if (!$product) {
    setFlash('warning', 'Product not found.');
    header("Location: " . base_url('admin/products.php'));
    exit;
}

// Handle Delete Gallery Image
if (isset($_GET['delete_img_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $delImgId = (int)$_GET['delete_img_id'];
    $db->prepare("DELETE FROM product_images WHERE id = :id AND product_id = :pid")->execute(['id' => $delImgId, 'pid' => $productId]);
    setFlash('success', 'Gallery image deleted.');
    header("Location: " . base_url('admin/edit-product.php?id=' . $productId));
    exit;
}

// Handle Set Primary Gallery Image
if (isset($_GET['set_primary_img_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $imgId = (int)$_GET['set_primary_img_id'];
    $stmtImg = $db->prepare("SELECT image_path FROM product_images WHERE id = :id AND product_id = :pid LIMIT 1");
    $stmtImg->execute(['id' => $imgId, 'pid' => $productId]);
    $imgRow = $stmtImg->fetch();
    if ($imgRow) {
        $db->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = :pid")->execute(['pid' => $productId]);
        $db->prepare("UPDATE product_images SET is_primary = 1 WHERE id = :id")->execute(['id' => $imgId]);
        $db->prepare("UPDATE products SET primary_image = :img WHERE id = :pid")->execute(['img' => $imgRow['image_path'], 'pid' => $productId]);
        setFlash('success', 'Primary image updated.');
    }
    header("Location: " . base_url('admin/edit-product.php?id=' . $productId));
    exit;
}

$error = '';
$categories = $db->query("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $overflowErr = detectPostSizeOverflow();
    if ($overflowErr !== null) {
        $error = $overflowErr;
    } elseif (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $sku = trim($_POST['sku'] ?? '');
        $pricing = resolveProductOfferPricing($_POST);
        $regularPrice = $pricing['regular_price'];
        $salePrice = $pricing['sale_price'];
        $rawRefPct = trim($_POST['referral_discount_percent'] ?? '');
        $referralDiscountPct = ($rawRefPct === '') ? null : max(0.0, min(100.0, (float)$rawRefPct));
        $stockQuantity = (int)($_POST['stock_quantity'] ?? 0);
        $featured = !empty($_POST['featured']) ? 1 : 0;
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $shortDesc = trim($_POST['short_description'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (empty($name) || $categoryId <= 0 || $regularPrice <= 0 || $salePrice <= 0) {
            $error = 'Please fill in all mandatory product details and prices.';
        } else {
            $uploadedFilesToRollback = [];
            $primaryImage = $product['primary_image'];
            $newPrimaryUploaded = false;

            // Validate & upload Primary Image if provided
            $hasPrimary = !empty($_FILES['primary_image']['name']) || (isset($_FILES['primary_image']['error']) && $_FILES['primary_image']['error'] !== UPLOAD_ERR_NO_FILE);
            if ($hasPrimary) {
                $up = uploadFile($_FILES['primary_image'], 'products');
                if ($up['success']) {
                    $primaryImage = $up['relative_path'];
                    $newPrimaryUploaded = true;
                    if (str_starts_with($primaryImage, 'uploads/')) {
                        $uploadedFilesToRollback[] = __DIR__ . '/../' . $primaryImage;
                    }
                } else {
                    $error = 'Primary Image Error: ' . ($up['error'] ?? 'Failed to upload image.');
                }
            }

            // Validate & upload Additional Gallery Images before writing DB
            $galleryPaths = [];
            if (!$error && !empty($_FILES['gallery_images']['name']) && is_array($_FILES['gallery_images']['name'])) {
                $totalFiles = count($_FILES['gallery_images']['name']);
                for ($i = 0; $i < $totalFiles; $i++) {
                    $errCode = $_FILES['gallery_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                    $fileName = (string)($_FILES['gallery_images']['name'][$i] ?? '');
                    if ($errCode === UPLOAD_ERR_NO_FILE && $fileName === '') {
                        continue;
                    }
                    $fileSlice = [
                        'name'     => $fileName,
                        'type'     => $_FILES['gallery_images']['type'][$i] ?? '',
                        'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i] ?? '',
                        'error'    => $errCode,
                        'size'     => $_FILES['gallery_images']['size'][$i] ?? 0
                    ];
                    $upG = uploadFile($fileSlice, 'products');
                    if ($upG['success']) {
                        $galleryPaths[] = $upG['relative_path'];
                        if (str_starts_with($upG['relative_path'], 'uploads/')) {
                            $uploadedFilesToRollback[] = __DIR__ . '/../' . $upG['relative_path'];
                        }
                    } else {
                        $error = 'Gallery Image Error (' . ($fileName ?: '#' . ($i + 1)) . '): ' . ($upG['error'] ?? 'Failed to upload image.');
                        break;
                    }
                }
            }

            if ($error) {
                foreach ($uploadedFilesToRollback as $tmpFile) {
                    if (is_file($tmpFile)) {
                        @unlink($tmpFile);
                    }
                }
            } else {
                // Update product record
                $stmtUp = $db->prepare("
                    UPDATE products 
                    SET category_id = :cid, name = :name, sku = :sku, short_description = :sdesc,
                        description = :desc, regular_price = :rp, sale_price = :sp, referral_discount_percent = :rdp, stock_quantity = :stock,
                        featured = :feat, status = :stat, primary_image = :img
                    WHERE id = :id
                ");
                $stmtUp->execute([
                    'cid'   => $categoryId,
                    'name'  => $name,
                    'sku'   => $sku,
                    'sdesc' => $shortDesc,
                    'desc'  => $description,
                    'rp'    => $regularPrice,
                    'sp'    => $salePrice,
                    'rdp'   => $referralDiscountPct,
                    'stock' => $stockQuantity,
                    'feat'  => $featured,
                    'stat'  => $status,
                    'img'   => $primaryImage,
                    'id'    => $productId
                ]);

                if ($newPrimaryUploaded) {
                    $db->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = :pid")->execute(['pid' => $productId]);
                    $db->prepare("INSERT INTO product_images (product_id, image_path, is_primary, display_order) VALUES (:pid, :img, 1, 1)")
                       ->execute(['pid' => $productId, 'img' => $primaryImage]);
                }

                foreach ($galleryPaths as $idx => $gPath) {
                    $db->prepare("INSERT INTO product_images (product_id, image_path, is_primary, display_order) VALUES (:pid, :img, 0, :ord)")
                       ->execute(['pid' => $productId, 'img' => $gPath, 'ord' => $idx + 10]);
                }

                if (function_exists('regenerateSeoAssets')) {
                    regenerateSeoAssets();
                }
                setFlash('success', 'Product updated successfully.');
                header("Location: " . base_url('admin/products.php'));
                exit;
            }
        }
    }
}

// Fetch existing gallery images
$gallery = $db->prepare("SELECT * FROM product_images WHERE product_id = :pid ORDER BY is_primary DESC, id ASC");
$gallery->execute(['pid' => $productId]);
$galleryImages = $gallery->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom border-ns-dark pb-3">
        <div>
            <h4 class="text-white fw-bold mb-1">
                <i class="fas fa-pencil text-ns-red me-2"></i> Edit Product: <?= e($product['name']) ?>
            </h4>
            <span class="text-secondary small">SKU: <?= e($product['sku']) ?></span>
        </div>
        <a href="<?= base_url('admin/products.php') ?>" class="btn btn-outline-ns btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Back to Products
        </a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label text-secondary small fw-bold">Product Name *</label>
                <input type="text" name="name" class="form-control form-control-ns" value="<?= e($product['name']) ?>" required>
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Department Category *</label>
                <select name="category_id" class="form-select form-select-ns" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= (int)$product['category_id'] === $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">SKU Code</label>
                <input type="text" name="sku" class="form-control form-control-ns text-uppercase" value="<?= e($product['sku']) ?>" required>
            </div>

            <?php renderProductPricingFields((float)$product['regular_price'], (float)$product['sale_price']); ?>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Stock Quantity *</label>
                <input type="number" name="stock_quantity" class="form-control form-control-ns" value="<?= $product['stock_quantity'] ?>" required>
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Referral Discount % (0 - 100)</label>
                <input type="number" step="0.01" min="0" max="100" name="referral_discount_percent" class="form-control form-control-ns" placeholder="Global default (<?= e(getSetting('referral_discount_percent', '10')) ?>%)" value="<?= $product['referral_discount_percent'] !== null ? e($product['referral_discount_percent']) : '' ?>">
                <span class="small text-secondary">Blank = use global default (<?= e(getSetting('referral_discount_percent', '10')) ?>%)</span>
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Status</label>
                <select name="status" class="form-select form-select-ns">
                    <option value="active" <?= $product['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $product['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>

            <div class="col-md-4 d-flex align-items-center">
                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" name="featured" id="chkFeatured" value="1" <?= $product['featured'] ? 'checked' : '' ?>>
                    <label class="form-check-label text-white small fw-bold" for="chkFeatured">
                        <i class="fas fa-star text-warning me-1"></i> Featured Product
                    </label>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label text-secondary small fw-bold">Short Description</label>
                <textarea name="short_description" rows="2" class="form-control form-control-ns"><?= e($product['short_description']) ?></textarea>
            </div>

            <div class="col-12">
                <label class="form-label text-secondary small fw-bold">Full Detailed Description</label>
                <textarea name="description" rows="5" class="form-control form-control-ns"><?= e($product['description']) ?></textarea>
            </div>

            <!-- Existing Gallery Management -->
            <div class="col-12">
                <label class="form-label text-secondary small fw-bold d-block">Manage Existing Gallery Images</label>
                <div class="d-flex flex-wrap gap-3 p-3 bg-dark border border-ns-dark rounded-3">
                    <?php foreach ($galleryImages as $gi): ?>
                        <div class="position-relative border <?= $gi['is_primary'] ? 'border-danger' : 'border-secondary' ?> rounded p-1" style="width: 100px;">
                            <img src="<?= upload_url($gi['image_path']) ?>" alt="Gallery Image" class="w-100 rounded" style="height: 80px; object-fit: cover;">
                            <?php if ($gi['is_primary']): ?>
                                <span class="badge bg-danger position-absolute top-0 start-0 m-1" style="font-size: 8px;">Primary</span>
                            <?php else: ?>
                                <a href="<?= base_url('admin/edit-product.php?id=' . $productId . '&set_primary_img_id=' . $gi['id'] . '&csrf_token=' . csrf_token()) ?>" class="badge bg-secondary position-absolute top-0 start-0 m-1 text-decoration-none" style="font-size: 8px;" title="Set as Primary">Set Main</a>
                            <?php endif; ?>
                            <a href="<?= base_url('admin/edit-product.php?id=' . $productId . '&delete_img_id=' . $gi['id'] . '&csrf_token=' . csrf_token()) ?>" class="badge bg-dark text-danger position-absolute top-0 end-0 m-1 text-decoration-none" onclick="return confirm('Remove image?');" title="Delete">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Replace Primary Thumbnail (Max 15MB)</label>
                <input type="file" name="primary_image" class="form-control form-control-ns" accept="image/*" onchange="if(this.files&&this.files[0]){var r=new FileReader();r.onload=function(e){var img=document.getElementById('editPrimaryPreview');img.src=e.target.result;img.classList.remove('d-none');};r.readAsDataURL(this.files[0]);}">
                <div class="mt-2">
                    <img id="editPrimaryPreview" src="<?= $product['primary_image'] ? upload_url($product['primary_image']) : '' ?>" alt="Primary Preview" class="rounded border border-secondary <?= $product['primary_image'] ? '' : 'd-none' ?>" style="height: 70px; width: 70px; object-fit: cover;">
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Upload More Gallery Images (Max 15MB each)</label>
                <input type="file" name="gallery_images[]" class="form-control form-control-ns" accept="image/*" multiple onchange="var box=document.getElementById('editGalleryPreview');box.innerHTML='';if(this.files){Array.from(this.files).forEach(function(f){var r=new FileReader();r.onload=function(e){var img=document.createElement('img');img.src=e.target.result;img.className='rounded border border-secondary';img.style='height:64px;width:64px;object-fit:cover;';box.appendChild(img);};r.readAsDataURL(f);});}">
                <div id="editGalleryPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top border-ns-dark text-end">
            <a href="<?= base_url('admin/products.php') ?>" class="btn btn-outline-ns me-2">Cancel</a>
            <button type="submit" class="btn btn-ns-red px-4">
                <i class="fas fa-floppy-disk me-1"></i> Update Product
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
