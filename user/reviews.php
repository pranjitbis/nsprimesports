<?php
/**
 * NS Prime Sports - Customer My Reviews
 */
$pageTitle = "My Reviews";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

requireUserLogin();
$user = getLoggedInUser();
$db = getDB();

// Handle Delete Review
if (isset($_GET['delete_id']) && verify_csrf_token($_GET['csrf_token'] ?? '')) {
    $delId = (int)$_GET['delete_id'];
    $stmtDel = $db->prepare("DELETE FROM product_reviews WHERE id = :id AND user_id = :uid");
    $stmtDel->execute(['id' => $delId, 'uid' => $user['id']]);
    setFlash('success', 'Review deleted successfully.');
    header("Location: " . base_url('user/reviews.php'));
    exit;
}

$stmt = $db->prepare("
    SELECT pr.*, p.name as product_name, p.slug as product_slug, p.primary_image
    FROM product_reviews pr
    JOIN products p ON pr.product_id = p.id
    WHERE pr.user_id = :uid
    ORDER BY pr.id DESC
");
$stmt->execute(['uid' => $user['id']]);
$reviews = $stmt->fetchAll();
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('user/dashboard.php') ?>" class="text-secondary text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">My Reviews</li>
            </ol>
        </nav>

        <?= displayFlash() ?>

        <div class="row g-4">
            <!-- Left Sidebar -->
            <div class="col-lg-3 col-xl-3 col-xxl-2">
                <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
            </div>

            <!-- Right Reviews List -->
            <div class="col-lg-9 col-xl-9 col-xxl-10">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="text-white fw-bold mb-1"><i class="fas fa-star text-warning me-2"></i> My Product Reviews</h4>
                            <span class="text-secondary small">Reviews and ratings you submitted for sports gear</span>
                        </div>
                    </div>

                    <?php if (!empty($reviews)): ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($reviews as $rev): ?>
                                <div class="p-3 bg-dark border border-ns-dark rounded-3">
                                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-2 mb-2">
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= upload_url($rev['primary_image']) ?>" alt="<?= e($rev['product_name']) ?>" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                            <div>
                                                <a href="<?= base_url('product-details.php?id=' . $rev['product_id']) ?>" class="text-white text-decoration-none fw-semibold">
                                                    <?= e($rev['product_name']) ?>
                                                </a>
                                                <div class="d-flex text-warning mt-1" style="font-size: 12px;">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star<?= $i <= $rev['rating'] ? '' : '-o' ?>"></i>
                                                    <?php endfor; ?>
                                                    <span class="text-secondary ms-2 small"><?= formatDate($rev['created_at']) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($rev['status'] === 'approved'): ?>
                                                <span class="badge bg-success small"><i class="fas fa-check-circle me-1"></i> Live</span>
                                            <?php elseif ($rev['status'] === 'rejected'): ?>
                                                <span class="badge bg-danger small"><i class="fas fa-times-circle me-1"></i> Rejected</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark small"><i class="fas fa-clock me-1"></i> Under Moderation</span>
                                            <?php endif; ?>

                                            <a href="<?= base_url('user/reviews.php?delete_id=' . $rev['id'] . '&csrf_token=' . csrf_token()) ?>" class="btn btn-sm btn-link text-danger p-0 ms-2" onclick="return confirm('Delete this review?');" title="Delete">
                                                <i class="fas fa-trash-can"></i>
                                            </a>
                                        </div>
                                    </div>

                                    <?php if (!empty($rev['review_title'])): ?>
                                        <h6 class="text-white fw-bold mb-1 mt-2"><?= e($rev['review_title']) ?></h6>
                                    <?php endif; ?>
                                    <p class="text-secondary small mb-2"><?= nl2br(e($rev['review_text'])) ?></p>

                                    <?php if (!empty($rev['review_image'])): ?>
                                        <img src="<?= upload_url($rev['review_image']) ?>" alt="Review picture" class="rounded border border-secondary" style="height: 60px; width: 60px; object-fit: cover;">
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-secondary">
                            <i class="fas fa-star fs-1 mb-3 opacity-50"></i>
                            <h5 class="text-white fw-bold">No Reviews Submitted</h5>
                            <p class="mb-3">Once you purchase cricket or sports gear, share your performance feedback here.</p>
                            <a href="<?= base_url('user/orders.php') ?>" class="btn btn-ns-red">View My Orders</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
