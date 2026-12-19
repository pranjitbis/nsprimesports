<?php
/**
 * NS Prime Sports - Super Admin Support Ticket Management
 */
$pageTitle = "Support Tickets";
require_once __DIR__ . '/includes/header.php';

$db = getDB();

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$priorityFilter = trim($_GET['priority'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(t.ticket_number LIKE :s1 OR t.subject LIKE :s2 OR u.full_name LIKE :s3 OR u.email LIKE :s4)";
    $sTerm = "%$search%";
    $params['s1'] = $sTerm;
    $params['s2'] = $sTerm;
    $params['s3'] = $sTerm;
    $params['s4'] = $sTerm;
}

if (!empty($statusFilter)) {
    $where[] = "t.status = :stat";
    $params['stat'] = $statusFilter;
}

if (!empty($priorityFilter)) {
    $where[] = "t.priority = :pr";
    $params['pr'] = $priorityFilter;
}

$sql = "
    SELECT t.*, u.full_name as customer_name, u.email as customer_email,
           (SELECT COUNT(*) FROM support_messages WHERE ticket_id = t.id) as message_count
    FROM support_tickets t
    JOIN users u ON t.user_id = u.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY CASE WHEN t.status = 'open' THEN 1 WHEN t.status = 'in_progress' THEN 2 ELSE 3 END, t.id DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="text-white fw-bold mb-1"><i class="fas fa-headset text-ns-red me-2"></i> Player Support Tickets</h4>
            <span class="text-secondary small">Manage and reply to customer inquiries, complaints, and equipment requests</span>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-magnifying-glass"></i></span>
                <input type="text" name="search" class="form-control form-control-ns" placeholder="Search ticket #, customer, subject..." value="<?= e($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-ns">
                <option value="">All Statuses</option>
                <option value="open" <?= $statusFilter === 'open' ? 'selected' : '' ?>>Open</option>
                <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="resolved" <?= $statusFilter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>>Closed</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="priority" class="form-select form-select-ns">
                <option value="">All Priorities</option>
                <option value="high" <?= $priorityFilter === 'high' ? 'selected' : '' ?>>High</option>
                <option value="medium" <?= $priorityFilter === 'medium' ? 'selected' : '' ?>>Medium</option>
                <option value="low" <?= $priorityFilter === 'low' ? 'selected' : '' ?>>Low</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-outline-ns flex-grow-1"><i class="fas fa-filter me-1"></i> Filter</button>
            <?php if (!empty($search) || !empty($statusFilter) || !empty($priorityFilter)): ?>
                <a href="<?= base_url('admin/support-tickets.php') ?>" class="btn btn-outline-secondary"><i class="fas fa-rotate-left"></i></a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-ns">
            <thead>
                <tr>
                    <th>Ticket Ref</th>
                    <th>Customer</th>
                    <th>Subject</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Messages</th>
                    <th>Created</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($tickets)): ?>
                    <?php foreach ($tickets as $t): ?>
                        <tr>
                            <td>
                                <strong class="text-ns-red"><?= e($t['ticket_number']) ?></strong>
                            </td>
                            <td>
                                <div class="text-white fw-semibold small"><?= e($t['customer_name']) ?></div>
                                <div class="text-secondary small"><?= e($t['customer_email']) ?></div>
                            </td>
                            <td>
                                <a href="<?= base_url('admin/ticket-details.php?id=' . $t['id']) ?>" class="text-white text-decoration-none fw-semibold">
                                    <?= e($t['subject']) ?>
                                </a>
                            </td>
                            <td>
                                <span class="badge <?= $t['priority'] === 'high' ? 'bg-danger' : ($t['priority'] === 'medium' ? 'bg-warning text-dark' : 'bg-secondary') ?> text-uppercase" style="font-size: 10px;">
                                    <?= e($t['priority']) ?>
                                </span>
                            </td>
                            <td><?= ticketStatusBadge($t['status']) ?></td>
                            <td><span class="badge bg-dark border border-secondary text-light"><?= (int)$t['message_count'] ?> msgs</span></td>
                            <td class="small text-secondary"><?= formatDate($t['created_at'], 'd M Y') ?></td>
                            <td class="text-end">
                                <a href="<?= base_url('admin/ticket-details.php?id=' . $t['id']) ?>" class="btn btn-sm btn-ns-red">
                                    <i class="fas fa-comments me-1"></i> Reply
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center py-4 text-secondary">No support tickets found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
