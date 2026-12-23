<?php
/**
 * NS Prime Sports - Add New Product
 */
$pageTitle = "Add New Product";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/email.php';
require_once __DIR__ . '/includes/product_pricing_fields.php';

requireAdminLogin();

$db = getDB();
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
            $error = 'Please fill in product name, category, and pricing.';
        } else {
            // Generate slug
            $slugBase = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
            $slug = $slugBase;
            $chkSlug = $db->prepare("SELECT id FROM products WHERE slug = :s LIMIT 1");
            $chkSlug->execute(['s' => $slug]);
            if ($chkSlug->fetch()) {
                $slug = $slugBase . '-' . rand(100, 999);
            }

            // Generate SKU if blank
            if (empty($sku)) {
                $sku = 'NSP-' . strtoupper(substr($slugBase, 0, 4)) . '-' . rand(100, 999);
            }

            $uploadedFilesToRollback = [];

            // Primary Image Upload
            $primaryImage = null;
            $hasPrimary = !empty($_FILES['primary_image']['name']) || (isset($_FILES['primary_image']['error']) && $_FILES['primary_image']['error'] !== UPLOAD_ERR_NO_FILE);
            if ($hasPrimary) {
                $up = uploadFile($_FILES['primary_image'], 'products');
                if ($up['success']) {
                    $primaryImage = $up['relative_path'];
                    if (str_starts_with($primaryImage, 'uploads/')) {
                        $uploadedFilesToRollback[] = __DIR__ . '/../' . $primaryImage;
                    }
                } else {
                    $error = 'Primary Image Error: ' . ($up['error'] ?? 'Upload failed.');
                }
            }

            // Gallery Images Upload (validate & upload before DB insert so failed uploads never leave partial product)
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
                        $error = 'Gallery Image Error (' . ($fileName ?: '#' . ($i + 1)) . '): ' . ($upG['error'] ?? 'Upload failed.');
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
                // Insert Product
                $stmtIns = $db->prepare("
                    INSERT INTO products (category_id, name, slug, sku, short_description, description, regular_price, sale_price, referral_discount_percent, stock_quantity, featured, status, primary_image)
                    VALUES (:cid, :name, :slug, :sku, :sdesc, :desc, :rp, :sp, :rdp, :stock, :feat, :stat, :img)
                ");
                $stmtIns->execute([
                    'cid'   => $categoryId,
                    'name'  => $name,
                    'slug'  => $slug,
                    'sku'   => $sku,
                    'sdesc' => $shortDesc,
                    'desc'  => $description,
                    'rp'    => $regularPrice,
                    'sp'    => $salePrice,
                    'rdp'   => $referralDiscountPct,
                    'stock' => $stockQuantity,
                    'feat'  => $featured,
                    'stat'  => $status,
                    'img'   => $primaryImage
                ]);
                $productId = (int)$db->lastInsertId();

                // Insert primary image into product_images table
                if ($primaryImage) {
                    $db->prepare("INSERT INTO product_images (product_id, image_path, is_primary, display_order) VALUES (:pid, :img, 1, 1)")
                       ->execute(['pid' => $productId, 'img' => $primaryImage]);
                }

                // Insert Gallery Images
                foreach ($galleryPaths as $idx => $gPath) {
                    $db->prepare("INSERT INTO product_images (product_id, image_path, is_primary, display_order) VALUES (:pid, :img, 0, :ord)")
                       ->execute(['pid' => $productId, 'img' => $gPath, 'ord' => $idx + 2]);
                }

                if (function_exists('regenerateSeoAssets')) {
                    regenerateSeoAssets();
                }

                $broadcastNote = '';
                if ($status === 'active') {
                    $bRes = sendNewProductLaunchEmails([
                        'id'                => $productId,
                        'name'              => $name,
                        'regular_price'     => $regularPrice,
                        'sale_price'        => $salePrice,
                        'short_description' => $shortDesc
                    ]);
                    $broadcastNote = " New arrival alert sent via info@nsprimesports.in to {$bRes['sent']} subscriber(s)" . ($bRes['skipped'] > 0 ? " ({$bRes['skipped']} unsubscribed/skipped)" : "") . ".";
                }

                setFlash('success', 'Product "' . $name . '" created successfully.' . $broadcastNote);
                header("Location: " . base_url('admin/products.php'));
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
            <i class="fas fa-plus text-ns-red me-2"></i> Add New Sports Product
        </h4>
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
                <input type="text" name="name" class="form-control form-control-ns" placeholder="e.g. NS Prime Elite English Willow Cricket Bat" value="<?= e($_POST['name'] ?? '') ?>" required>
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Department Category *</label>
                <select name="category_id" class="form-select form-select-ns" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && (int)$_POST['category_id'] === $cat['id']) ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">SKU Code (Auto-generated if empty)</label>
                <input type="text" name="sku" class="form-control form-control-ns text-uppercase" placeholder="e.g. NSP-BAT-01" value="<?= e($_POST['sku'] ?? '') ?>">
            </div>

            <?php renderProductPricingFields((float)($_POST['regular_price'] ?? 0), (float)($_POST['sale_price'] ?? 0)); ?>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Initial Stock Quantity *</label>
                <input type="number" name="stock_quantity" class="form-control form-control-ns" value="<?= e($_POST['stock_quantity'] ?? '10') ?>" required>
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Referral Discount % (0 - 100)</label>
                <input type="number" step="0.01" min="0" max="100" name="referral_discount_percent" class="form-control form-control-ns" placeholder="Leave blank for global (<?= e(getSetting('referral_discount_percent', '10')) ?>%)" value="<?= e($_POST['referral_discount_percent'] ?? '') ?>">
                <span class="small text-secondary">Blank = use global default (<?= e(getSetting('referral_discount_percent', '10')) ?>%)</span>
            </div>

            <div class="col-md-4">
                <label class="form-label text-secondary small fw-bold">Catalog Status</label>
                <select name="status" class="form-select form-select-ns">
                    <option value="active">Active (Visible in Store)</option>
                    <option value="inactive">Inactive (Hidden)</option>
                </select>
            </div>

            <div class="col-md-4 d-flex align-items-center">
                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" name="featured" id="chkFeatured" value="1">
                    <label class="form-check-label text-white small fw-bold" for="chkFeatured">
                        <i class="fas fa-star text-warning me-1"></i> Mark as Featured Product
                    </label>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label text-secondary small fw-bold">Short Description (Key Features / Highlights)</label>
                <textarea name="short_description" rows="2" class="form-control form-control-ns" placeholder="Key willow specs, grain count, edge thickness, grip..."><?= e($_POST['short_description'] ?? '') ?></textarea>
            </div>

            <div class="col-12">
                <label class="form-label text-secondary small fw-bold">Full Detailed Product Description</label>
                <textarea name="description" rows="5" class="form-control form-control-ns" placeholder="Detailed craftsmanship, materials, safety rating, care instructions..."><?= e($_POST['description'] ?? '') ?></textarea>
            </div>

            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Primary Thumbnail Image *</label>
                <input type="file" name="primary_image" class="form-control form-control-ns" accept="image/*" required onchange="if(this.files&&this.files[0]){var r=new FileReader();r.onload=function(e){var img=document.getElementById('addPrimaryPreview');img.src=e.target.result;img.classList.remove('d-none');};r.readAsDataURL(this.files[0]);}">
                <span class="small text-secondary">Main product card image (JPG, PNG, WebP, GIF, AVIF, max 15MB)</span>
                <div class="mt-2">
                    <img id="addPrimaryPreview" src="" alt="Primary Preview" class="rounded border border-secondary d-none" style="height: 80px; width: 80px; object-fit: cover;">
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label text-secondary small fw-bold">Additional Gallery Images (Upload 3-4 or more)</label>
                <input type="file" name="gallery_images[]" class="form-control form-control-ns" accept="image/*" multiple onchange="var box=document.getElementById('addGalleryPreview');box.innerHTML='';if(this.files){Array.from(this.files).forEach(function(f){var r=new FileReader();r.onload=function(e){var img=document.createElement('img');img.src=e.target.result;img.className='rounded border border-secondary';img.style='height:64px;width:64px;object-fit:cover;';box.appendChild(img);};r.readAsDataURL(f);});}">
                <span class="small text-secondary">Hold Ctrl / Cmd to select multiple angle shots (max 15MB each)</span>
                <div id="addGalleryPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top border-ns-dark text-end">
            <a href="<?= base_url('admin/products.php') ?>" class="btn btn-outline-ns me-2">Cancel</a>
            <button type="submit" class="btn btn-ns-red px-4">
                <i class="fas fa-floppy-disk me-1"></i> Publish Product
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
