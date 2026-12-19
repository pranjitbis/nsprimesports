<?php
/**
 * NS Prime Sports - Super Admin Review Moderation & Management
 */
$pageTitle = "Review Management";
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// Current filters to preserve across actions
$statusFilter = trim($_GET['status'] ?? '');
$productFilter = (int)($_GET['product_id'] ?? 0);
$search = trim($_GET['search'] ?? '');

$filterParams = array_filter([
    'status' => $statusFilter,
    'product_id' => $productFilter ?: null,
    'search' => $search ?: null,
]);
$redirectUrl = base_url('admin/reviews.php' . (!empty($filterParams) ? '?' . http_build_query($filterParams) : ''));

// Handle Approve / Reject / Set Status
if (isset($_GET['set_status']) && isset($_GET['id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $revId = (int)$_GET['id'];
    $newStatus = in_array($_GET['set_status'], ['approved', 'rejected', 'pending']) ? $_GET['set_status'] : 'approved';
    
    $stmtUp = $db->prepare("UPDATE product_reviews SET status = :stat WHERE id = :id");
    $stmtUp->execute(['stat' => $newStatus, 'id' => $revId]);

    // Recalculate average rating for that product
    $stmtProd = $db->prepare("SELECT product_id FROM product_reviews WHERE id = :id LIMIT 1");
    $stmtProd->execute(['id' => $revId]);
    $pid = $stmtProd->fetch()['product_id'] ?? 0;
    if ($pid) {
        $stmtRe = $db->prepare("SELECT AVG(rating) as avg_r, COUNT(*) as cnt FROM product_reviews WHERE product_id = :pid AND status = 'approved'");
        $stmtRe->execute(['pid' => $pid]);
        $re = $stmtRe->fetch();
        $db->prepare("UPDATE products SET rating_cache = :r, reviews_count = :c WHERE id = :pid")
           ->execute(['r' => $re['avg_r'] ?: 0, 'c' => $re['cnt'] ?: 0, 'pid' => $pid]);
    }

    setFlash('success', 'Review #' . $revId . ' marked as ' . ucfirst($newStatus) . '.');
    header("Location: " . $redirectUrl);
    exit;
}

// Handle Delete
if (isset($_GET['delete_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $delId = (int)$_GET['delete_id'];
    $stmtProd = $db->prepare("SELECT product_id FROM product_reviews WHERE id = :id LIMIT 1");
    $stmtProd->execute(['id' => $delId]);
    $pid = $stmtProd->fetch()['product_id'] ?? 0;

    $db->prepare("DELETE FROM product_reviews WHERE id = :id")->execute(['id' => $delId]);

    if ($pid) {
        $stmtRe = $db->prepare("SELECT AVG(rating) as avg_r, COUNT(*) as cnt FROM product_reviews WHERE product_id = :pid AND status = 'approved'");
        $stmtRe->execute(['pid' => $pid]);
        $re = $stmtRe->fetch();
        $db->prepare("UPDATE products SET rating_cache = :r, reviews_count = :c WHERE id = :pid")
           ->execute(['r' => $re['avg_r'] ?: 0, 'c' => $re['cnt'] ?: 0, 'pid' => $pid]);
    }

    setFlash('success', 'Review #' . $delId . ' deleted.');
    header("Location: " . $redirectUrl);
    exit;
}

// Count statistics by status
$countAll = (int)$db->query("SELECT COUNT(*) FROM product_reviews")->fetchColumn();
$countPending = (int)$db->query("SELECT COUNT(*) FROM product_reviews WHERE status = 'pending'")->fetchColumn();
$countApproved = (int)$db->query("SELECT COUNT(*) FROM product_reviews WHERE status = 'approved'")->fetchColumn();
$countRejected = (int)$db->query("SELECT COUNT(*) FROM product_reviews WHERE status = 'rejected'")->fetchColumn();

// Query building
$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(pr.review_title LIKE :s1 OR pr.review_text LIKE :s2 OR u.full_name LIKE :s3 OR p.name LIKE :s4)";
    $sTerm = "%$search%";
    $params['s1'] = $sTerm;
    $params['s2'] = $sTerm;
    $params['s3'] = $sTerm;
    $params['s4'] = $sTerm;
}

if (!empty($statusFilter)) {
    $where[] = "pr.status = :stat";
    $params['stat'] = $statusFilter;
}

if ($productFilter > 0) {
    $where[] = "pr.product_id = :pid";
    $params['pid'] = $productFilter;
}

$sql = "
    SELECT pr.*, 
           COALESCE(u.full_name, 'Guest Customer') as reviewer_name, 
           COALESCE(u.email, 'N/A') as reviewer_email, 
           COALESCE(p.name, 'Product # ' || pr.product_id) as product_name, 
           p.primary_image
    FROM product_reviews pr
    LEFT JOIN users u ON pr.user_id = u.id
    LEFT JOIN products p ON pr.product_id = p.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY pr.id DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

$allProducts = $db->query("SELECT id, name FROM products ORDER BY name ASC")->fetchAll();
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="text-white fw-bold mb-1"><i class="fas fa-star text-warning me-2"></i> Review Moderation & Management</h4>
            <span class="text-secondary small">Moderate customer product ratings, reviews, test feedback, and approval workflow</span>
        </div>

        <!-- Quick Status Pills -->
        <div class="d-flex flex-wrap gap-2">
            <a href="?status=&product_id=<?= $productFilter ?>&search=<?= urlencode($search) ?>" 
               class="btn btn-sm <?= empty($statusFilter) ? 'btn-ns-red' : 'btn-outline-ns' ?>">
                All (<?= $countAll ?>)
            </a>
            <a href="?status=pending&product_id=<?= $productFilter ?>&search=<?= urlencode($search) ?>" 
               class="btn btn-sm <?= $statusFilter === 'pending' ? 'btn-warning text-dark fw-bold' : 'btn-outline-warning' ?>">
                <i class="fas fa-clock me-1"></i> Pending (<?= $countPending ?>)
            </a>
            <a href="?status=approved&product_id=<?= $productFilter ?>&search=<?= urlencode($search) ?>" 
               class="btn btn-sm <?= $statusFilter === 'approved' ? 'btn-success fw-bold' : 'btn-outline-success' ?>">
                <i class="fas fa-check-circle me-1"></i> Approved (<?= $countApproved ?>)
            </a>
            <a href="?status=rejected&product_id=<?= $productFilter ?>&search=<?= urlencode($search) ?>" 
               class="btn btn-sm <?= $statusFilter === 'rejected' ? 'btn-danger fw-bold' : 'btn-outline-danger' ?>">
                <i class="fas fa-ban me-1"></i> Rejected (<?= $countRejected ?>)
            </a>
        </div>
    </div>

    <!-- Filters Form (Auto-submits on dropdown selection) -->
    <form method="GET" class="row g-2 mb-4" id="reviewFilterForm">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-magnifying-glass"></i></span>
                <input type="text" name="search" class="form-control form-control-ns" placeholder="Search review text, customer, or product..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="product_id" class="form-select form-select-ns" onchange="this.form.submit()">
                <option value="0">All Products</option>
                <?php foreach ($allProducts as $ap): ?>
                    <option value="<?= $ap['id'] ?>" <?= $productFilter === (int)$ap['id'] ? 'selected' : '' ?>>
                        <?= e($ap['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select form-select-ns" onchange="this.form.submit()">
                <option value="" <?= empty($statusFilter) ? 'selected' : '' ?>>All Statuses</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending (<?= $countPending ?>)</option>
                <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved (<?= $countApproved ?>)</option>
                <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Rejected (<?= $countRejected ?>)</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-outline-ns flex-grow-1"><i class="fas fa-filter me-1"></i> Filter</button>
            <?php if (!empty($search) || !empty($statusFilter) || $productFilter > 0): ?>
                <a href="<?= base_url('admin/reviews.php') ?>" class="btn btn-outline-secondary" title="Reset Filters"><i class="fas fa-rotate-left"></i></a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-ns">
            <thead>
                <tr>
                    <th style="width: 200px;">Product</th>
                    <th style="width: 170px;">Customer</th>
                    <th style="width: 120px;">Rating</th>
                    <th>Review Content</th>
                    <th style="width: 110px;">Status</th>
                    <th style="width: 110px;">Date</th>
                    <th class="text-end" style="width: 130px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($reviews)): ?>
                    <?php foreach ($reviews as $rev): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= upload_url($rev['primary_image']) ?>" alt="" class="rounded" style="width: 40px; height: 40px; object-fit: contain; background: #17181B;">
                                    <div class="text-white fw-semibold small text-truncate" style="max-width: 140px;" title="<?= e($rev['product_name']) ?>">
                                        <?= e($rev['product_name']) ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="text-white small fw-bold"><?= e($rev['reviewer_name']) ?></div>
                                <div class="text-secondary small text-truncate" style="max-width: 150px;"><?= e($rev['reviewer_email']) ?></div>
                            </td>
                            <td>
                                <div class="text-warning small text-nowrap">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star<?= $i <= $rev['rating'] ? '' : '-o' ?>"></i>
                                    <?php endfor; ?>
                                    <span class="ms-1 fw-bold"><?= $rev['rating'] ?>.0</span>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($rev['review_title'])): ?>
                                    <strong class="text-white small d-block mb-1"><?= e($rev['review_title']) ?></strong>
                                <?php endif; ?>
                                <span class="text-secondary small d-block" style="max-width: 360px; line-height: 1.5;"><?= e($rev['review_text']) ?></span>
                                <?php 
                                $adminRevImages = [];
                                if (!empty($rev['review_image'])) {
                                    $dec = json_decode($rev['review_image'], true);
                                    if (is_array($dec)) {
                                        $adminRevImages = $dec;
                                    } else {
                                        $adminRevImages = [$rev['review_image']];
                                    }
                                }
                                ?>
                                <?php if (!empty($adminRevImages)): ?>
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <?php foreach ($adminRevImages as $pIdx => $pSrc): ?>
                                            <div class="ns-review-thumb-wrapper" style="width: 48px; height: 48px;" onclick="openNsLightbox('<?= upload_url($pSrc) ?>', '<?= e(addslashes($rev['reviewer_name'])) ?> - Attached Photo <?= $pIdx + 1 ?>')" title="Click to enlarge photo">
                                                <img src="<?= upload_url($pSrc) ?>" alt="Customer Photo" class="ns-review-thumbnail">
                                                <div class="ns-thumb-zoom-overlay" style="font-size: 11px;">
                                                    <i class="fas fa-magnifying-glass-plus"></i>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($rev['status'] === 'approved'): ?>
                                    <span class="badge bg-success bg-opacity-25 border border-success text-success px-2 py-1">
                                        <i class="fas fa-circle-check me-1"></i> Approved
                                    </span>
                                <?php elseif ($rev['status'] === 'rejected'): ?>
                                    <span class="badge bg-danger bg-opacity-25 border border-danger text-danger px-2 py-1">
                                        <i class="fas fa-ban me-1"></i> Rejected
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning bg-opacity-25 border border-warning text-warning px-2 py-1">
                                        <i class="fas fa-clock me-1"></i> Pending
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-secondary"><?= formatDate($rev['created_at'], 'd M Y') ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <?php if ($rev['status'] !== 'approved'): ?>
                                        <a href="<?= base_url('admin/reviews.php?id=' . $rev['id'] . '&set_status=approved&csrf_token=' . csrf_token() . '&status=' . urlencode($statusFilter) . '&product_id=' . $productFilter . '&search=' . urlencode($search)) ?>" 
                                           class="btn btn-outline-success" title="Approve Review">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($rev['status'] !== 'rejected'): ?>
                                        <a href="<?= base_url('admin/reviews.php?id=' . $rev['id'] . '&set_status=rejected&csrf_token=' . csrf_token() . '&status=' . urlencode($statusFilter) . '&product_id=' . $productFilter . '&search=' . urlencode($search)) ?>" 
                                           class="btn btn-outline-warning" title="Reject / Hold Review">
                                            <i class="fas fa-ban"></i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= base_url('admin/reviews.php?delete_id=' . $rev['id'] . '&csrf_token=' . csrf_token() . '&status=' . urlencode($statusFilter) . '&product_id=' . $productFilter . '&search=' . urlencode($search)) ?>" 
                                       class="btn btn-outline-danger" onclick="return confirm('Delete this review permanently?');" title="Delete Review">
                                        <i class="fas fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-secondary">
                            <i class="fas fa-inbox fs-2 mb-2 d-block text-secondary opacity-50"></i>
                            No reviews found matching status <?= !empty($statusFilter) ? '<strong>"' . e($statusFilter) . '"</strong>' : '' ?>.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
