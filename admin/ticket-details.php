<?php
/**
 * NS Prime Sports - Super Admin Ticket Conversation & Reply
 */
$pageTitle = "Ticket Conversation";
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$ticketId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT t.*, u.full_name as customer_name, u.email as customer_email, u.mobile as customer_mobile
    FROM support_tickets t
    JOIN users u ON t.user_id = u.id
    WHERE t.id = :id LIMIT 1
");
$stmt->execute(['id' => $ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    echo "<div class='alert alert-warning'>Ticket not found. <a href='" . base_url('admin/support-tickets.php') . "'>Back</a></div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$error = '';

// Handle Status Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired.';
    } else {
        $newStatus = $_POST['status'] ?? $ticket['status'];
        $db->prepare("UPDATE support_tickets SET status = :s, updated_at = NOW() WHERE id = :id")->execute(['s' => $newStatus, 'id' => $ticketId]);
        setFlash('success', 'Ticket status updated to ' . ucfirst($newStatus) . '.');
        header("Location: " . base_url('admin/ticket-details.php?id=' . $ticketId));
        exit;
    }
}

// Handle Admin Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reply'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired.';
    } else {
        $replyText = trim($_POST['reply_message'] ?? '');
        $statusAfterReply = $_POST['status_after_reply'] ?? 'in_progress';

        if (empty($replyText)) {
            $error = 'Reply text cannot be empty.';
        } else {
            // Insert admin message
            $stmtMsg = $db->prepare("
                INSERT INTO support_messages (ticket_id, sender_type, sender_id, message)
                VALUES (:tid, 'admin', :aid, :msg)
            ");
            $stmtMsg->execute(['tid' => $ticketId, 'aid' => $_SESSION['admin_id'], 'msg' => $replyText]);

            // Update status
            $db->prepare("UPDATE support_tickets SET status = :s, updated_at = NOW() WHERE id = :id")->execute(['s' => $statusAfterReply, 'id' => $ticketId]);

            setFlash('success', 'Admin reply sent to customer.');
            header("Location: " . base_url('admin/ticket-details.php?id=' . $ticketId));
            exit;
        }
    }
}

// Fetch Messages
$stmtMsgs = $db->prepare("SELECT * FROM support_messages WHERE ticket_id = :tid ORDER BY id ASC");
$stmtMsgs->execute(['tid' => $ticketId]);
$messages = $stmtMsgs->fetchAll();
?>

<div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 border-bottom border-ns-dark pb-3 mb-4">
        <div>
            <span class="badge bg-secondary mb-1"><?= e($ticket['ticket_number']) ?></span>
            <h4 class="text-white fw-bold mb-1">
                <i class="fas fa-headset text-ns-red me-2"></i> <?= e($ticket['subject']) ?>
            </h4>
            <span class="text-secondary small">
                Player: <strong class="text-white"><?= e($ticket['customer_name']) ?></strong> (<?= e($ticket['customer_email']) ?>) &bull; <?= formatDate($ticket['created_at']) ?>
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= base_url('admin/customer-details.php?id=' . $ticket['user_id']) ?>" class="btn btn-outline-info btn-sm">
                <i class="fas fa-user me-1"></i> Customer 360
            </a>
            <a href="<?= base_url('admin/support-tickets.php') ?>" class="btn btn-outline-ns btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to Tickets
            </a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Left: Messages Thread -->
        <div class="col-lg-8">
            <div class="d-flex flex-column gap-3 mb-4" style="max-height: 480px; overflow-y: auto;">
                <?php foreach ($messages as $msg): ?>
                    <?php $isAdmin = ($msg['sender_type'] === 'admin'); ?>
                    <div class="d-flex <?= $isAdmin ? 'justify-content-end' : 'justify-content-start' ?>">
                        <div class="p-3 rounded-3" style="max-width: 82%; background: <?= $isAdmin ? 'rgba(229, 9, 20, 0.15)' : '#27272a' ?>; border: 1px solid <?= $isAdmin ? 'var(--ns-secondary)' : '#3f3f46' ?>;">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="fw-bold small <?= $isAdmin ? 'text-ns-red' : 'text-white' ?>">
                                    <i class="fas <?= $isAdmin ? 'fa-user-shield' : 'fa-user' ?> me-1"></i>
                                    <?= $isAdmin ? 'Super Admin' : e($ticket['customer_name']) ?>
                                </span>
                                <span class="text-secondary" style="font-size: 11px;">
                                    <?= formatDate($msg['created_at'], 'd M, h:i A') ?>
                                </span>
                            </div>
                            <div class="text-white small" style="line-height: 1.6;">
                                <?= nl2br(e($msg['message'])) ?>
                            </div>
                            <?php if (!empty($msg['attachment'])): ?>
                                <div class="mt-2 pt-2 border-top border-secondary border-opacity-25">
                                    <div class="x-small text-secondary mb-1"><i class="fas fa-paperclip me-1"></i> Attached Screenshot:</div>
                                    <a href="<?= upload_url($msg['attachment']) ?>" target="_blank" rel="noopener">
                                        <img src="<?= upload_url($msg['attachment']) ?>" alt="Ticket Screenshot" class="rounded border border-secondary" style="max-width: 240px; max-height: 180px; object-fit: cover; background: #fff;">
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Reply Box Form -->
            <div class="p-3 bg-dark border border-ns-dark rounded-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h6 class="text-white fw-bold mb-0"><i class="fas fa-reply text-ns-red me-2"></i> Post Official Admin Response</h6>
                    <button type="button" class="btn btn-outline-light btn-sm" id="btnGenAiDraft" data-ticket-id="<?= (int)$ticketId ?>">
                        <i class="fas fa-wand-magic-sparkles me-1"></i> Generate AI Reply Draft
                    </button>
                </div>
                <div class="input-group input-group-sm mb-2">
                    <span class="input-group-text bg-ns-dark border-secondary text-secondary"><i class="fas fa-pen"></i></span>
                    <input type="text" id="aiDraftInstruction" class="form-control form-control-ns" placeholder="Optional AI instruction (e.g. offer 10% coupon or mention ShipMarket AWB dispatch)...">
                </div>
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <textarea name="reply_message" id="adminReplyTextarea" rows="4" class="form-control form-control-ns" placeholder="Type instructions or resolution for the customer..." required></textarea>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <label class="small text-secondary fw-bold text-nowrap">Status After Reply:</label>
                            <select name="status_after_reply" class="form-select form-select-sm form-select-ns">
                                <option value="in_progress">In Progress</option>
                                <option value="resolved">Resolved</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        <button type="submit" name="send_reply" class="btn btn-ns-red btn-sm px-4">
                            <i class="fas fa-paper-plane me-1"></i> Send Reply
                        </button>
                    </div>
                </form>
            </div>
            <script>
            document.getElementById('btnGenAiDraft')?.addEventListener('click', async function () {
                const btn = this;
                const ta = document.getElementById('adminReplyTextarea');
                const note = document.getElementById('aiDraftInstruction')?.value || '';
                const csrf = document.querySelector('input[name="csrf_token"]')?.value || '';
                const origHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Drafting...';
                try {
                    const res = await fetch('<?= base_url('api/support-ai.php') ?>', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: 'admin_draft',
                            ticket_id: Number(btn.dataset.ticketId),
                            instruction: note,
                            csrf_token: csrf
                        })
                    });
                    const data = await res.json();
                    if (data && data.reply && ta) {
                        ta.value = data.reply;
                        ta.focus();
                    }
                } catch (e) {
                    alert('Unable to reach Gemini AI draft service right now.');
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            });
            </script>
        </div>

        <!-- Right: Status Control Panel -->
        <div class="col-lg-4">
            <div class="p-3 bg-dark border border-ns-dark rounded-3 mb-3">
                <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2 mb-3">Ticket Properties</h6>
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">Ticket Status</label>
                        <select name="status" class="form-select form-select-ns">
                            <option value="open" <?= $ticket['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                            <option value="in_progress" <?= $ticket['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="resolved" <?= $ticket['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                            <option value="closed" <?= $ticket['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                        </select>
                    </div>
                    <button type="submit" name="update_status" class="btn btn-outline-ns btn-sm w-100">
                        <i class="fas fa-check me-1"></i> Update Status
                    </button>
                </form>
            </div>

            <div class="p-3 bg-dark border border-ns-dark rounded-3">
                <h6 class="text-white fw-bold border-bottom border-ns-dark pb-2 mb-2">Customer Profile</h6>
                <div class="text-secondary small">
                    <div class="text-white fw-semibold mb-1"><?= e($ticket['customer_name']) ?></div>
                    <div>Email: <?= e($ticket['customer_email']) ?></div>
                    <div>Phone: <?= e($ticket['customer_mobile']) ?></div>
                    <div class="mt-2 pt-2 border-top border-ns-dark">
                        <a href="<?= base_url('admin/customer-details.php?id=' . $ticket['user_id']) ?>" class="btn btn-sm btn-outline-info w-100">
                            View Orders & Activity
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
