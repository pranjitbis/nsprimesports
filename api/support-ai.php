<?php
/**
 * NS Prime Sports - AI Support Team API Endpoint
 * Handles:
 *  - GET  ?action=token   (Same-origin CSRF token refresh after session expiry/restart)
 *  - POST action=chat          (Storefront & Customer human-like Gemini responses + complaint UI triggers)
 *  - POST action=create_ticket (Complaint / Report submission with screenshot upload -> Ticket ID)
 *  - POST action=admin_draft   (Super Admin ticket suggested reply generator)
 */

ob_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function nsSupportJsonExit(array $payload, int $status = 200): void {
    if (ob_get_length() !== false && ob_get_length() > 0) {
        ob_clean();
    }
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    require_once __DIR__ . '/../includes/gemini_support.php';
    require_once __DIR__ . '/../includes/email.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'token') {
        nsSupportJsonExit([
            'success'    => true,
            'csrf_token' => csrf_token()
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        nsSupportJsonExit(['success' => false, 'message' => 'Method not allowed'], 405);
    }

    // Accept JSON body or multipart/form-data POST
    $rawInput = file_get_contents('php://input');
    $jsonBody = (!empty($_POST)) ? null : json_decode((string)$rawInput, true);
    $input = is_array($jsonBody) ? $jsonBody : $_POST;

    $csrf = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf_token($csrf)) {
        nsSupportJsonExit([
            'success' => false,
            'code'    => 'CSRF_EXPIRED',
            'message' => 'Security session refreshed. Please try again.',
            'reply'   => 'Your session expired — please refresh the page and try again.'
        ], 403);
    }

    $action = trim((string)($input['action'] ?? 'chat'));
    $language = strtolower(trim((string)($input['language'] ?? 'en')));

    // Basic session rate limiting (max 30 calls per 5 minutes per session)
    $now = time();
    $bucket = $_SESSION['ai_support_rate'] ?? [];
    $bucket = array_values(array_filter($bucket, fn($ts) => ($now - (int)$ts) < 300));
    if (count($bucket) >= 30) {
        nsSupportJsonExit([
            'success' => false,
            'reply'   => 'You have sent many messages in a short time. Please wait a moment or call us at +91 9899872515 / +91 7678331905.'
        ], 429);
    }
    $bucket[] = $now;
    $_SESSION['ai_support_rate'] = $bucket;

    if ($action === 'admin_draft') {
        if (empty($_SESSION['admin_id'])) {
            nsSupportJsonExit(['success' => false, 'message' => 'Admin authentication required.'], 401);
        }

        $ticketId = (int)($input['ticket_id'] ?? 0);
        if ($ticketId <= 0) {
            nsSupportJsonExit(['success' => false, 'message' => 'Invalid ticket ID.']);
        }

        $db = getDB();
        $tStmt = $db->prepare("SELECT user_id, subject FROM support_tickets WHERE id = :id LIMIT 1");
        $tStmt->execute(['id' => $ticketId]);
        $ticketRow = $tStmt->fetch();
        if (!$ticketRow) {
            nsSupportJsonExit(['success' => false, 'message' => 'Ticket not found.']);
        }

        session_write_close();

        $prompt = "Please draft a warm, helpful, human-sounding support reply for this customer ticket based on the full conversation thread, their order history (if any), and NS Prime Sports catalog/policies.";
        $customHint = trim((string)($input['instruction'] ?? ''));
        if ($customHint !== '') {
            $prompt .= "\nAgent note/focus: " . $customHint;
        }

        $res = callGeminiSupport($prompt, [], 'admin_draft', (int)$ticketRow['user_id'], $ticketId, true);
        nsSupportJsonExit([
            'success' => $res['success'],
            'reply'   => $res['reply'],
            'model'   => $res['model'] ?? null
        ]);
    }

    if ($action === 'create_ticket') {
        $db = getDB();
        $category    = trim((string)($input['category'] ?? 'General Complaint'));
        $orderNumber = trim((string)($input['order_number'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $guestName   = trim((string)($input['guest_name'] ?? ''));
        $ticketEmail = trim((string)($input['ticket_email'] ?? $input['guest_email'] ?? ($_SESSION['user_email'] ?? '')));
        $guestPhone  = trim((string)($input['guest_phone'] ?? ''));

        if (!filter_var($ticketEmail, FILTER_VALIDATE_EMAIL)) {
            nsSupportJsonExit(['success' => false, 'message' => 'Please enter a valid Email ID so we can send your ticket confirmation from support@nsprimesports.in.']);
        }

        if ($description === '') {
            nsSupportJsonExit(['success' => false, 'message' => 'Please enter your reason / problem description before submitting.']);
        }

        // Resolve user ID (authenticated customer OR lightweight guest user record so Admin Ticket Join works cleanly)
        $userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
        $customerName = !empty($_SESSION['user_name']) ? trim((string)$_SESSION['user_name']) : $guestName;
        if ($userId <= 0) {
            if ($guestName === '') {
                $guestName = ucfirst(strstr($ticketEmail, '@', true) ?: 'Customer');
            }
            $customerName = $guestName;
            $uFind = $db->prepare("SELECT id, full_name FROM users WHERE LOWER(email) = LOWER(:em) LIMIT 1");
            $uFind->execute(['em' => $ticketEmail]);
            $uRow = $uFind->fetch();
            if ($uRow) {
                $userId = (int)$uRow['id'];
                if (!empty($uRow['full_name'])) {
                    $customerName = $uRow['full_name'];
                }
            } else {
                $randPass = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
                $mobileClean = preg_replace('/[^0-9+]/', '', $guestPhone) ?: 'N/A';
                $uIns = $db->prepare("
                    INSERT INTO users (full_name, email, mobile, password, status)
                    VALUES (:fn, :em, :mob, :pw, 'active')
                ");
                $uIns->execute([
                    'fn'  => mb_substr($guestName, 0, 100),
                    'em'  => mb_substr($ticketEmail, 0, 100),
                    'mob' => mb_substr($mobileClean, 0, 20),
                    'pw'  => $randPass
                ]);
                $userId = (int)$db->lastInsertId();
            }
        }

        // Optional Screenshot Upload
        $attachmentPath = null;
        if (!empty($_FILES['screenshot']['name'])) {
            $up = uploadFile($_FILES['screenshot'], 'tickets');
            if (!$up['success']) {
                nsSupportJsonExit(['success' => false, 'message' => $up['error'] ?? 'Invalid screenshot image. Please use JPG, PNG, or WebP (max 5MB).']);
            }
            $attachmentPath = $up['relative_path'];
        }

        $highPriorityCats = ['Payment Related', 'Damaged / Wrong Product', 'Replacement / Bat Handle Request', 'Refund / Return Request'];
        $priority = in_array($category, $highPriorityCats, true) ? 'high' : 'medium';

        // Generate unique Ticket Number
        $tckNumber = 'TCK-' . date('Ym') . '-' . random_int(1000, 9999);
        $subjectText = '[' . $category . '] ' . ($orderNumber !== '' ? "Order #{$orderNumber} - " : '') . mb_substr(preg_replace('/\s+/', ' ', $description), 0, 80);

        $stmtTck = $db->prepare("
            INSERT INTO support_tickets (ticket_number, user_id, subject, priority, status)
            VALUES (:tn, :uid, :sub, :pr, 'open')
        ");
        $stmtTck->execute([
            'tn'  => $tckNumber,
            'uid' => $userId,
            'sub' => mb_substr($subjectText, 0, 250),
            'pr'  => $priority
        ]);
        $ticketId = (int)$db->lastInsertId();

        $fullMsg = "Issue Category: {$category}\n";
        if ($orderNumber !== '') {
            $fullMsg .= "Order / Ref No: {$orderNumber}\n";
        }
        if (empty($_SESSION['user_id']) && $guestPhone !== '') {
            $fullMsg .= "Contact Phone: {$guestPhone}\n";
        }
        $fullMsg .= "\nCustomer Details:\n" . $description;

        $stmtMsg = $db->prepare("
            INSERT INTO support_messages (ticket_id, sender_type, sender_id, message, attachment)
            VALUES (:tid, 'user', :uid, :msg, :att)
        ");
        $stmtMsg->execute([
            'tid' => $ticketId,
            'uid' => $userId,
            'msg' => "Contact Email: {$ticketEmail}\n" . $fullMsg,
            'att' => $attachmentPath
        ]);

        if (!isset($_SESSION['ns_support_chat']) || !is_array($_SESSION['ns_support_chat'])) {
            $_SESSION['ns_support_chat'] = [];
        }

        // Send confirmation email FROM support@nsprimesports.in (with fast 5s timeout in email.php)
        session_write_close();
        $emailSent = sendSupportTicketEmail(
            $ticketEmail,
            $tckNumber,
            $category,
            $description,
            $orderNumber !== '' ? $orderNumber : null,
            $customerName,
            !empty($attachmentPath)
        );

        $confirmReply = "Done! Your **{$category}** complaint ticket has been generated:\n\n"
            . "**Ticket ID:** `{$tckNumber}`\n"
            . ($emailSent ? "**Email Sent:** Confirmation has been sent from `support@nsprimesports.in` to `{$ticketEmail}`." : "**Email:** `{$ticketEmail}` has been linked to this ticket.")
            . ($attachmentPath ? "\n**Screenshot:** Successfully attached & shared with our support team." : "")
            . "\n\nOur Ghaziabad support team (Sagar & Neha's desk) is reviewing your request on priority. For urgent assistance, call or WhatsApp **+91 9899872515** / **+91 7678331905** and quote `{$tckNumber}`.";

        // Re-open session briefly to save chat history cleanly
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $_SESSION['ns_support_chat'][] = ['role' => 'user', 'text' => "Reported {$category}: " . mb_substr($description, 0, 140)];
        $_SESSION['ns_support_chat'][] = ['role' => 'model', 'text' => $confirmReply];
        $_SESSION['ns_support_chat'] = array_slice($_SESSION['ns_support_chat'], -16);

        nsSupportJsonExit([
            'success'        => true,
            'ticket_id'      => $ticketId,
            'ticket_number'  => $tckNumber,
            'category'       => $category,
            'email_sent'     => $emailSent,
            'attachment_url' => $attachmentPath ? upload_url($attachmentPath) : null,
            'reply'          => $confirmReply
        ]);
    }

    // Storefront / Customer Chat Action
    $message = trim((string)($input['message'] ?? ''));
    if ($message === '') {
        nsSupportJsonExit(['success' => false, 'message' => 'Please enter a message.', 'reply' => 'Please enter your question or message.']);
    }

    $history = is_array($input['history'] ?? null) ? $input['history'] : [];
    $userId  = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    // Unlock session during external API call so navigation isn't blocked
    session_write_close();
    $res = callGeminiSupport($message, $history, 'customer', $userId, null, false, $language);

    if ($res['success']) {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if (!isset($_SESSION['ns_support_chat']) || !is_array($_SESSION['ns_support_chat'])) {
            $_SESSION['ns_support_chat'] = [];
        }
        $_SESSION['ns_support_chat'][] = ['role' => 'user', 'text' => $message];
        $_SESSION['ns_support_chat'][] = ['role' => 'model', 'text' => $res['reply']];
        $_SESSION['ns_support_chat'] = array_slice($_SESSION['ns_support_chat'], -16);
    }

    nsSupportJsonExit([
        'success'     => $res['success'],
        'reply'       => $res['reply'],
        'model'       => $res['model'] ?? null,
        'ui_action'   => $res['ui_action'] ?? null,
        'ui_category' => $res['ui_category'] ?? null
    ]);
} catch (Throwable $e) {
    error_log('NS Support AI Endpoint Error: ' . $e->getMessage());
    nsSupportJsonExit([
        'success' => false,
        'reply'   => 'A temporary server issue occurred. Please call or WhatsApp +91 9899872515 or +91 7678331905 for immediate assistance.',
        'message' => 'Support endpoint error. Please try again.'
    ], 500);
}
