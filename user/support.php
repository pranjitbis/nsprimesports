<?php
/**
 * NS Prime Sports - Customer Support Center & Tickets
 */
$pageTitle = "Support Center";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

requireUserLogin();
$user = getLoggedInUser();
$db = getDB();

$ticketId = (int)($_GET['ticket_id'] ?? 0);
$error = '';

// Handle Create New Ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_ticket'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        $subject = trim($_POST['subject'] ?? '');
        $priority = $_POST['priority'] ?? 'medium';
        $message = trim($_POST['message'] ?? '');

        if (empty($subject) || empty($message)) {
            $error = 'Please provide both a subject and your message description.';
        } else {
            $tckNumber = 'TCK-' . date('Ym') . '-' . rand(100, 999);
            $stmtTck = $db->prepare("
                INSERT INTO support_tickets (ticket_number, user_id, subject, priority, status)
                VALUES (:tn, :uid, :sub, :pr, 'open')
            ");
            $stmtTck->execute(['tn' => $tckNumber, 'uid' => $user['id'], 'sub' => $subject, 'pr' => $priority]);
            $newTckId = (int)$db->lastInsertId();

            // Insert initial message
            $stmtMsg = $db->prepare("
                INSERT INTO support_messages (ticket_id, sender_type, sender_id, message)
                VALUES (:tid, 'user', :uid, :msg)
            ");
            $stmtMsg->execute(['tid' => $newTckId, 'uid' => $user['id'], 'msg' => $message]);

            setFlash('success', 'Support ticket ' . $tckNumber . ' created successfully. Our sports support team will respond shortly.');
            header("Location: " . base_url('user/support.php?ticket_id=' . $newTckId));
            exit;
        }
    }
}

// Handle Reply to Existing Ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_ticket'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        $replyMsg = trim($_POST['reply_message'] ?? '');
        if (empty($replyMsg)) {
            $error = 'Reply message cannot be empty.';
        } else {
            $stmtRep = $db->prepare("
                INSERT INTO support_messages (ticket_id, sender_type, sender_id, message)
                VALUES (:tid, 'user', :uid, :msg)
            ");
            $stmtRep->execute(['tid' => $ticketId, 'uid' => $user['id'], 'msg' => $replyMsg]);

            // Re-open ticket if closed or resolved
            $db->prepare("UPDATE support_tickets SET status = 'open', updated_at = NOW() WHERE id = :tid AND user_id = :uid")
               ->execute(['tid' => $ticketId, 'uid' => $user['id']]);

            setFlash('success', 'Your reply has been posted.');
            header("Location: " . base_url('user/support.php?ticket_id=' . $ticketId));
            exit;
        }
    }
}

// Fetch Active Ticket Details if selected
$activeTicket = null;
$ticketMessages = [];
if ($ticketId > 0) {
    $stmtAct = $db->prepare("SELECT * FROM support_tickets WHERE id = :tid AND user_id = :uid LIMIT 1");
    $stmtAct->execute(['tid' => $ticketId, 'uid' => $user['id']]);
    $activeTicket = $stmtAct->fetch();

    if ($activeTicket) {
        $stmtMsgs = $db->prepare("SELECT * FROM support_messages WHERE ticket_id = :tid ORDER BY id ASC");
        $stmtMsgs->execute(['tid' => $ticketId]);
        $ticketMessages = $stmtMsgs->fetchAll();
    }
}

// Fetch All Customer Tickets
$stmtAll = $db->prepare("SELECT * FROM support_tickets WHERE user_id = :uid ORDER BY id DESC");
$stmtAll->execute(['uid' => $user['id']]);
$tickets = $stmtAll->fetchAll();
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('user/dashboard.php') ?>" class="text-secondary text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">Support Center</li>
            </ol>
        </nav>

        <?= displayFlash() ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left Sidebar -->
            <div class="col-lg-3 col-xl-3 col-xxl-2">
                <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
            </div>

            <!-- Right Content -->
            <div class="col-lg-9 col-xl-9 col-xxl-10">
                <?php if ($activeTicket): ?>
                    <!-- Ticket Conversation View -->
                    <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 border-bottom border-ns-dark pb-3 mb-4">
                            <div>
                                <span class="badge bg-dark border border-secondary text-ns-red mb-1"><?= e($activeTicket['ticket_number']) ?></span>
                                <h4 class="text-white fw-bold mb-1"><?= e($activeTicket['subject']) ?></h4>
                                <span class="text-secondary small">Created on <?= formatDate($activeTicket['created_at']) ?></span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <?= ticketStatusBadge($activeTicket['status']) ?>
                                <span class="badge bg-secondary text-uppercase"><?= e($activeTicket['priority']) ?> Priority</span>
                                <a href="<?= base_url('user/support.php') ?>" class="btn btn-outline-ns btn-sm ms-2">
                                    <i class="fas fa-arrow-left me-1"></i> Back
                                </a>
                            </div>
                        </div>

                        <!-- Chat Messages Thread -->
                        <div class="d-flex flex-column gap-3 mb-4" style="max-height: 480px; overflow-y: auto;">
                            <?php foreach ($ticketMessages as $msg): ?>
                                <?php $isAdmin = ($msg['sender_type'] === 'admin'); ?>
                                <div class="d-flex <?= $isAdmin ? 'justify-content-start' : 'justify-content-end' ?>">
                                    <div class="p-3 rounded-3" style="max-width: 80%; background: <?= $isAdmin ? '#27272a' : '#1c1c1c' ?>; border: 1px solid <?= $isAdmin ? 'var(--ns-secondary)' : '#3f3f46' ?>;">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="fw-bold small <?= $isAdmin ? 'text-ns-red' : 'text-white' ?>">
                                                <i class="fas <?= $isAdmin ? 'fa-headset' : 'fa-user' ?> me-1"></i>
                                                <?= $isAdmin ? 'NS Prime Support Specialist' : e($user['full_name']) ?>
                                            </span>
                                            <span class="text-secondary" style="font-size: 11px;">
                                                <?= formatDate($msg['created_at'], 'd M, h:i A') ?>
                                            </span>
                                        </div>
                                        <div class="text-white small" style="line-height: 1.6;">
                                            <?= nl2br(e($msg['message'])) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Reply Box -->
                        <?php if ($activeTicket['status'] !== 'closed'): ?>
                            <form method="POST" action="" class="border-top border-ns-dark pt-3">
                                <?= csrf_field() ?>
                                <div class="mb-3">
                                    <label class="form-label text-secondary small fw-bold">Post a Reply</label>
                                    <textarea name="reply_message" rows="3" class="form-control form-control-ns" placeholder="Type your follow-up reply..." required></textarea>
                                </div>
                                <div class="text-end">
                                    <button type="submit" name="reply_ticket" class="btn btn-ns-red px-4">
                                        <i class="fas fa-paper-plane me-1"></i> Send Reply
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-secondary mb-0 small text-center">
                                <i class="fas fa-lock me-1"></i> This support ticket has been closed. You may open a new ticket if further assistance is needed.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- Instant Gemini AI Support Banner -->
                    <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div class="d-flex align-items-start gap-3">
                            <div class="ns-feature-icon flex-shrink-0"><i class="fas fa-comments"></i></div>
                            <div>
                                <h5 class="text-white fw-bold mb-1">Need Quick Gear, Order, or Wholesale Help?</h5>
                                <p class="text-secondary small mb-0">
                                    Ask Kabir (our website-trained NS Prime Support Assistant) for instant human-like answers on willow selection, pricing, coupons, or your live order status — or reach our Ghaziabad desk at <span class="text-white fw-semibold">+91 8799793537 | +91 7678331905</span>.
                                </p>
                            </div>
                        </div>
                        <button type="button" class="btn btn-ns-red px-4 text-nowrap flex-shrink-0" onclick="if(window.nsOpenSupportChat) window.nsOpenSupportChat();">
                            <i class="fas fa-comment-dots me-2"></i> Chat with Support AI
                        </button>
                    </div>

                    <!-- Ticket Listing & New Ticket Modal Trigger -->
                    <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                            <div>
                                <h4 class="text-white fw-bold mb-1"><i class="fas fa-headset text-ns-red me-2"></i> Player Support Tickets</h4>
                                <span class="text-secondary small">Direct inquiry & gear assistance channel with our technicians</span>
                            </div>
                            <button type="button" class="btn btn-ns-red btn-sm" data-bs-toggle="collapse" data-bs-target="#newTicketForm">
                                <i class="fas fa-plus me-1"></i> Create Support Ticket
                            </button>
                        </div>

                        <!-- Collapsible Create Ticket Form -->
                        <div class="collapse mb-4 border border-ns-dark rounded-3 p-3 bg-dark" id="newTicketForm">
                            <h5 class="text-white fw-bold mb-3"><i class="fas fa-ticket me-2 text-ns-red"></i> New Support Inquiry</h5>
                            <form method="POST" action="">
                                <?= csrf_field() ?>
                                <div class="row g-3">
                                    <div class="col-md-8">
                                        <label class="form-label text-secondary small fw-bold">Subject / Concern *</label>
                                        <input type="text" name="subject" class="form-control form-control-ns" placeholder="e.g. Inquiring on willow knocking service or delivery tracking" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-secondary small fw-bold">Priority</label>
                                        <select name="priority" class="form-select form-select-ns">
                                            <option value="low">Low Priority</option>
                                            <option value="medium" selected>Medium Priority</option>
                                            <option value="high">High Priority</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label text-secondary small fw-bold">Message Description *</label>
                                        <textarea name="message" rows="4" class="form-control form-control-ns" placeholder="Please describe your question or issue in detail..." required></textarea>
                                    </div>
                                    <div class="col-12 text-end">
                                        <button type="button" class="btn btn-outline-ns me-2" data-bs-toggle="collapse" data-bs-target="#newTicketForm">Cancel</button>
                                        <button type="submit" name="create_ticket" class="btn btn-ns-red px-4">Submit Ticket</button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <!-- Tickets List -->
                        <?php if (!empty($tickets)): ?>
                            <div class="table-responsive">
                                <table class="table table-ns">
                                    <thead>
                                        <tr>
                                            <th>Ticket ID</th>
                                            <th>Subject</th>
                                            <th>Priority</th>
                                            <th>Status</th>
                                            <th>Last Updated</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tickets as $t): ?>
                                            <tr>
                                                <td class="fw-bold text-white"><?= e($t['ticket_number']) ?></td>
                                                <td>
                                                    <a href="<?= base_url('user/support.php?ticket_id=' . $t['id']) ?>" class="text-white text-decoration-none fw-semibold">
                                                        <?= e($t['subject']) ?>
                                                    </a>
                                                </td>
                                                <td><span class="badge bg-secondary text-uppercase small"><?= e($t['priority']) ?></span></td>
                                                <td><?= ticketStatusBadge($t['status']) ?></td>
                                                <td class="small text-secondary"><?= formatDate($t['updated_at'] ?: $t['created_at']) ?></td>
                                                <td class="text-end">
                                                    <a href="<?= base_url('user/support.php?ticket_id=' . $t['id']) ?>" class="btn btn-sm btn-outline-ns">
                                                        <i class="fas fa-comments me-1"></i> Open Thread
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5 text-secondary">
                                <i class="fas fa-headset fs-1 mb-3 opacity-50"></i>
                                <h5 class="text-white fw-bold">No Support Tickets Found</h5>
                                <p class="mb-3">Have a question regarding bat knocking, leather balls, or shipment? Our team is here to assist.</p>
                                <button type="button" class="btn btn-ns-red" data-bs-toggle="collapse" data-bs-target="#newTicketForm">
                                    <i class="fas fa-plus me-1"></i> Open First Ticket
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
