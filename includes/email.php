<?php
/**
 * NS Prime Sports - Hostinger SSL SMTP & Multi-Alias Email System
 * Primary Auth: info@nsprimesports.in (smtp.hostinger.com:465 SSL)
 * Aliases:
 *   - support@nsprimesports.in : Support tickets & complaint confirmations
 *   - info@nsprimesports.in    : New product drop broadcasts (with signed Unsubscribe)
 *   - verify@nsprimesports.in  : 6-digit OTP verification (Register & Forgot Password)
 */

require_once __DIR__ . '/functions.php';

/**
 * Resolve stable base URL even when invoked from CLI scripts
 */
function nsEmailBaseUrl(string $path = ''): string {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isLocalWeb = (PHP_SAPI !== 'cli') && $host !== '' && (str_contains($host, '127.0.0.1') || str_contains($host, 'localhost'));
    $base = $isLocalWeb ? rtrim(base_url(), '/') : getLiveSiteUrl();
    return $path !== '' ? ($base . '/' . ltrim($path, '/')) : ($base . '/');
}

/**
 * Signed HMAC Unsubscribe Token Helpers
 */
function getEmailUnsubscribeToken(string $email): string {
    $secret = hash('sha256', DB_NAME . '|' . DB_PASS . '|ns_prime_unsub_v1');
    return hash_hmac('sha256', strtolower(trim($email)), $secret);
}

function verifyEmailUnsubscribeToken(string $email, string $token): bool {
    if ($email === '' || $token === '') return false;
    return hash_equals(getEmailUnsubscribeToken($email), $token);
}

function getUnsubscribeUrl(string $email): string {
    $clean = strtolower(trim($email));
    return nsEmailBaseUrl('unsubscribe.php')
        . '?email=' . urlencode($clean)
        . '&token=' . urlencode(getEmailUnsubscribeToken($clean));
}

/**
 * Check if an email address has unsubscribed from promotional / info emails
 */
function isEmailUnsubscribed(string $email, ?int $userId = null): bool {
    $db = getDB();
    $clean = strtolower(trim($email));
    if ($clean !== '') {
        $stmt = $db->prepare("SELECT id FROM email_unsubscribes WHERE LOWER(email) = :em LIMIT 1");
        $stmt->execute(['em' => $clean]);
        if ($stmt->fetch()) return true;
    }
    if ($userId && $userId > 0) {
        $stmtP = $db->prepare("SELECT promotional_emails FROM notification_preferences WHERE user_id = :uid LIMIT 1");
        $stmtP->execute(['uid' => $userId]);
        $row = $stmtP->fetch();
        if ($row && isset($row['promotional_emails']) && !(bool)$row['promotional_emails']) {
            return true;
        }
    }
    return false;
}

/**
 * Record an Unsubscribe event so Super Admin immediately sees it
 */
function recordEmailUnsubscribe(string $email, ?string $reason = null, string $fromAddr = 'info@nsprimesports.in'): bool {
    $clean = strtolower(trim($email));
    if (!filter_var($clean, FILTER_VALIDATE_EMAIL)) return false;

    $db = getDB();
    $uStmt = $db->prepare("SELECT id FROM users WHERE LOWER(email) = :em LIMIT 1");
    $uStmt->execute(['em' => $clean]);
    $uRow = $uStmt->fetch();
    $uid = $uRow ? (int)$uRow['id'] : null;

    $stmt = $db->prepare("
        INSERT INTO email_unsubscribes (user_id, email, unsubscribed_from, reason, unsubscribed_at)
        VALUES (:uid, :em, :fr, :rs, NOW())
        ON DUPLICATE KEY UPDATE
            user_id = COALESCE(:uid2, user_id),
            unsubscribed_from = :fr2,
            reason = COALESCE(:rs2, reason),
            unsubscribed_at = NOW()
    ");
    $stmt->execute([
        'uid'  => $uid,
        'em'   => $clean,
        'fr'   => $fromAddr,
        'rs'   => $reason,
        'uid2' => $uid,
        'fr2'  => $fromAddr,
        'rs2'  => $reason
    ]);

    if ($uid) {
        $db->prepare("
            INSERT INTO notification_preferences (user_id, order_emails, order_status_emails, promotional_emails, coupon_emails)
            VALUES (:uid, 1, 1, 0, 0)
            ON DUPLICATE KEY UPDATE promotional_emails = 0, coupon_emails = 0
        ")->execute(['uid' => $uid]);
    }
    return true;
}

/**
 * Re-subscribe an email address
 */
function resubscribeEmail(string $email): bool {
    $clean = strtolower(trim($email));
    if (!filter_var($clean, FILTER_VALIDATE_EMAIL)) return false;

    $db = getDB();
    $db->prepare("DELETE FROM email_unsubscribes WHERE LOWER(email) = :em")->execute(['em' => $clean]);

    $uStmt = $db->prepare("SELECT id FROM users WHERE LOWER(email) = :em LIMIT 1");
    $uStmt->execute(['em' => $clean]);
    $uRow = $uStmt->fetch();
    if ($uRow) {
        $uid = (int)$uRow['id'];
        $db->prepare("
            INSERT INTO notification_preferences (user_id, order_emails, order_status_emails, promotional_emails, coupon_emails)
            VALUES (:uid, 1, 1, 1, 1)
            ON DUPLICATE KEY UPDATE promotional_emails = 1, coupon_emails = 1
        ")->execute(['uid' => $uid]);
    }
    return true;
}

/**
 * Branded HTML Email Shell
 */
function wrapEmailTemplate(string $htmlContent, ?string $unsubscribeUrl = null, string $footerNote = 'Authentic Cricket & Professional Sports Gear Store'): string {
    $siteName = getSetting('site_name', 'NS Prime Sports');
    $address  = getSetting('contact_address', 'F9/2, Near EWS Flats, Madhuban Bapudham, Govindpuram Opposite Cut, Matiyala, Ghaziabad, UP 201002');
    $unsubHtml = '';
    if ($unsubscribeUrl) {
        $unsubHtml = '<p style="margin-top:12px; padding-top:12px; border-top:1px solid #e5e7eb; font-size:12px; color:#6b7280;">'
            . 'Receiving this because you registered at ' . e($siteName) . '. '
            . '<a href="' . e($unsubscribeUrl) . '" style="color:#E50914; text-decoration:underline; font-weight:600;">Unsubscribe from product alerts</a></p>';
    }

    return '<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; background-color: #0e0f13; color: #222; margin: 0; padding: 20px; }
.container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 10px; overflow: hidden; box-shadow: 0 8px 24px rgba(0,0,0,0.35); }
.header { background: #08090B; padding: 22px 20px; text-align: center; border-bottom: 3px solid #E50914; }
.header h1 { color: #ffffff; margin: 0; font-size: 22px; letter-spacing: 1px; font-weight: 800; }
.header span { color: #E50914; }
.content { padding: 28px 26px; font-size: 15px; line-height: 1.6; color: #1f2937; }
.footer { background: #f8fafc; padding: 18px 20px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
.btn { display: inline-block; padding: 12px 24px; background: #E50914; color: #ffffff !important; text-decoration: none; border-radius: 6px; font-weight: 700; margin-top: 12px; }
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>NS PRIME <span>SPORTS</span></h1>
    </div>
    <div class="content">' . $htmlContent . '</div>
    <div class="footer">
        <p style="margin:0 0 4px;">&copy; ' . date('Y') . ' <strong>' . e($siteName) . '</strong>. All rights reserved.</p>
        <p style="margin:0 0 4px;">' . e($footerNote) . '</p>
        <p style="margin:0; font-size:11px; color:#94a3b8;">' . e($address) . '</p>
        ' . $unsubHtml . '
    </div>
</div>
</body>
</html>';
}

/**
 * Low-level SMTP read helper
 */
function nsSmtpReadResponse($fp): array {
    $response = '';
    $code = 0;
    while ($line = fgets($fp, 515)) {
        $response .= $line;
        $code = (int)substr($line, 0, 3);
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return ['code' => $code, 'raw' => trim($response)];
}

/**
 * Send 1 or N Emails over a single Authenticated Hostinger SSL SMTP session
 * Prevents anti-flood rapid-reconnect throttles on bulk notifications.
 */
function sendSmtpMailBatch(array $messages): array {
    if (empty($messages)) {
        return ['sent' => 0, 'failed' => 0];
    }

    $host = trim(getSetting('smtp_host', 'smtp.hostinger.com'));
    $port = (int)getSetting('smtp_port', '465');
    $user = trim(getSetting('smtp_username', 'info@nsprimesports.in'));
    $pass = getSetting('smtp_password', '93151ashmitAa#');
    $enc  = strtolower(trim(getSetting('smtp_encryption', ($port === 465 ? 'ssl' : 'tls'))));

    if ($host === '' || $user === '' || $pass === '') {
        return ['sent' => 0, 'failed' => count($messages)];
    }

    $remote = ($enc === 'ssl' || $port === 465) ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";
    $ctx = stream_context_create([
        'ssl' => [
            'verify_peer'       => true,
            'verify_peer_name'  => true,
            'allow_self_signed' => false
        ]
    ]);

    $fp = @stream_socket_client($remote, $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        error_log("NS SMTP Connect Error ({$remote}): {$errno} {$errstr}");
        return ['sent' => 0, 'failed' => count($messages)];
    }
    stream_set_timeout($fp, 12);

    $cmd = function (string $command, array $expectedCodes) use ($fp): bool {
        fwrite($fp, $command . "\r\n");
        $res = nsSmtpReadResponse($fp);
        if (!in_array($res['code'], $expectedCodes, true)) {
            error_log("NS SMTP Command [{$command}] Failed ({$res['code']}): {$res['raw']}");
            return false;
        }
        return true;
    };

    $sentCount = 0;
    $failCount = 0;

    try {
        $banner = nsSmtpReadResponse($fp);
        if ($banner['code'] !== 220 || !$cmd("EHLO nsprimesports.in", [250])) {
            fclose($fp);
            return ['sent' => 0, 'failed' => count($messages)];
        }

        if ($enc === 'tls' && $port === 587) {
            if (!$cmd("STARTTLS", [220]) || !@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT) || !$cmd("EHLO nsprimesports.in", [250])) {
                fclose($fp);
                return ['sent' => 0, 'failed' => count($messages)];
            }
        }

        if (!$cmd("AUTH LOGIN", [334]) || !$cmd(base64_encode($user), [334]) || !$cmd(base64_encode($pass), [235])) {
            fclose($fp);
            return ['sent' => 0, 'failed' => count($messages)];
        }

        foreach ($messages as $idx => $msg) {
            $toEmail        = (string)($msg['to'] ?? '');
            $subject        = (string)($msg['subject'] ?? '');
            $htmlBody       = (string)($msg['html'] ?? '');
            $fromEmail      = (string)($msg['from'] ?? $user);
            $fromName       = (string)($msg['from_name'] ?? 'NS Prime Sports');
            $replyTo        = $msg['reply_to'] ?? $fromEmail;
            $unsubscribeUrl = $msg['unsubscribe_url'] ?? null;
            $attachments    = is_array($msg['attachments'] ?? null) ? $msg['attachments'] : [];

            if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                $failCount++;
                continue;
            }

            if ($idx > 0) {
                if (!$cmd("RSET", [250])) {
                    $failCount++;
                    continue;
                }
            }

            if (!$cmd("MAIL FROM:<{$fromEmail}>", [250]) || !$cmd("RCPT TO:<{$toEmail}>", [250, 251]) || !$cmd("DATA", [354])) {
                $cmd("RSET", [250, 221]);
                $failCount++;
                continue;
            }

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $safeFromName   = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $msgId          = '<' . bin2hex(random_bytes(8)) . '.' . time() . '@nsprimesports.in>';

            $headers = [
                "Date: " . date('r'),
                "Message-ID: {$msgId}",
                "From: {$safeFromName} <{$fromEmail}>",
                "Reply-To: {$replyTo}",
                "To: <{$toEmail}>",
                "Subject: {$encodedSubject}",
                "MIME-Version: 1.0",
                "X-Mailer: NS-Prime-Sports-Mailer"
            ];
            if ($unsubscribeUrl) {
                $headers[] = "List-Unsubscribe: <{$unsubscribeUrl}>";
                $headers[] = "List-Unsubscribe-Post: List-Unsubscribe=One-Click";
            }

            $bodyB64 = rtrim(chunk_split(base64_encode($htmlBody), 76, "\r\n"));
            $validAtts = array_values(array_filter($attachments, function ($att) {
                return is_array($att) && !empty($att['filename']) && isset($att['content']) && $att['content'] !== '';
            }));

            if (!empty($validAtts)) {
                $boundary = '==NS_MIXED_' . bin2hex(random_bytes(12));
                $headers[] = "Content-Type: multipart/mixed; boundary=\"{$boundary}\"";

                $mimeParts = [];
                $mimeParts[] = "--{$boundary}\r\n"
                    . "Content-Type: text/html; charset=UTF-8\r\n"
                    . "Content-Transfer-Encoding: base64\r\n\r\n"
                    . $bodyB64;

                foreach ($validAtts as $att) {
                    $safeFile = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string)$att['filename']));
                    $mimeType = preg_replace('/[^A-Za-z0-9\/+.-]/', '', (string)($att['mime'] ?? 'application/pdf')) ?: 'application/pdf';
                    $attB64   = rtrim(chunk_split(base64_encode((string)$att['content']), 76, "\r\n"));
                    $mimeParts[] = "--{$boundary}\r\n"
                        . "Content-Type: {$mimeType}; name=\"{$safeFile}\"\r\n"
                        . "Content-Transfer-Encoding: base64\r\n"
                        . "Content-Disposition: attachment; filename=\"{$safeFile}\"\r\n\r\n"
                        . $attB64;
                }

                $mimeBody = implode("\r\n\r\n", $mimeParts) . "\r\n\r\n--{$boundary}--";
                $data = implode("\r\n", $headers) . "\r\n\r\n" . $mimeBody . "\r\n.";
            } else {
                $headers[] = "Content-Type: text/html; charset=UTF-8";
                $headers[] = "Content-Transfer-Encoding: base64";
                $data = implode("\r\n", $headers) . "\r\n\r\n" . $bodyB64 . "\r\n.";
            }

            fwrite($fp, $data . "\r\n");
            $endRes = nsSmtpReadResponse($fp);
            if ($endRes['code'] === 250) {
                $sentCount++;
            } else {
                $failCount++;
            }
        }

        fwrite($fp, "QUIT\r\n");
        fclose($fp);
    } catch (Throwable $e) {
        error_log("NS SMTP Batch Exception: " . $e->getMessage());
        @fclose($fp);
    }

    return ['sent' => $sentCount, 'failed' => $failCount];
}

/**
 * Send Single Email over Authenticated Hostinger SSL SMTP
 */
function sendSmtpMail(string $toEmail, string $subject, string $htmlBody, string $fromEmail, string $fromName = 'NS Prime Sports', ?string $replyTo = null, ?string $unsubscribeUrl = null, array $attachments = []): bool {
    $res = sendSmtpMailBatch([[
        'to'              => $toEmail,
        'subject'         => $subject,
        'html'            => $htmlBody,
        'from'            => $fromEmail,
        'from_name'       => $fromName,
        'reply_to'        => $replyTo ?: $fromEmail,
        'unsubscribe_url' => $unsubscribeUrl,
        'attachments'     => $attachments,
    ]]);
    return $res['sent'] > 0;
}

/**
 * General Notification Email (Order confirmations, Order status, Promo/Coupons)
 */
function sendNotificationEmail(
    string $toEmail,
    string $subject,
    string $htmlContent,
    string $notificationType = 'order_emails',
    ?int $userId = null,
    ?string $fromOverride = null,
    ?string $fromNameOverride = null,
    ?string $unsubscribeUrl = null,
    array $attachments = []
): bool {
    if ($notificationType === 'promotional_emails' || $notificationType === 'coupon_emails') {
        if (isEmailUnsubscribed($toEmail, $userId)) {
            return false;
        }
    } elseif ($userId) {
        $db = getDB();
        $stmt = $db->prepare("SELECT order_emails, order_status_emails, promotional_emails, coupon_emails FROM notification_preferences WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $pref = $stmt->fetch();
        if ($pref && isset($pref[$notificationType]) && !(bool)$pref[$notificationType]) {
            return false;
        }
    }

    $senderEmail = $fromOverride ?: getSetting('smtp_sender_email', 'info@nsprimesports.in');
    $senderName  = $fromNameOverride ?: getSetting('smtp_sender_name', 'NS Prime Sports');
    $fullBody    = wrapEmailTemplate($htmlContent, $unsubscribeUrl);

    return sendSmtpMail($toEmail, $subject, $fullBody, $senderEmail, $senderName, $senderEmail, $unsubscribeUrl, $attachments);
}

/**
 * 1. Send 6-Digit OTP Verification Email via verify@nsprimesports.in
 */
function sendOtpEmail(string $toEmail, string $otpCode, string $purpose, string $recipientName = ''): bool {
    $verifyEmail = getSetting('smtp_verify_email', 'verify@nsprimesports.in');
    $greeting = $recipientName !== '' ? 'Hi ' . e($recipientName) . ',' : 'Hello,';
    $title = $purpose === 'forgot_password'
        ? 'Password Reset Verification OTP'
        : 'Account Registration Verification OTP';
    $desc = $purpose === 'forgot_password'
        ? 'We received a request to reset your NS Prime Sports account password. Enter the 6-digit verification code below to set a new password:'
        : 'Thank you for registering with NS Prime Sports! Use the 6-digit verification code below to verify your email address and activate your account:';

    $html = "
        <h2 style='margin:0 0 12px; color:#08090B; font-size:20px;'>{$title}</h2>
        <p>{$greeting}</p>
        <p>{$desc}</p>
        <div style='margin:22px 0; padding:18px; background:#08090B; border-left:4px solid #E50914; border-radius:8px; text-align:center;'>
            <div style='font-size:11px; text-transform:uppercase; letter-spacing:2px; color:#94a3b8; margin-bottom:6px;'>Your 6-Digit OTP Code</div>
            <div style='font-size:34px; font-weight:800; letter-spacing:8px; color:#ffffff; font-family:monospace;'>" . e($otpCode) . "</div>
        </div>
        <p style='font-size:13px; color:#475569;'>This OTP is valid for <strong>10 minutes</strong>. For security, please do not share this code with anyone.</p>
    ";

    $subject = ($purpose === 'forgot_password' ? 'Password Reset OTP: ' : 'Email Verification OTP: ') . $otpCode . ' - NS Prime Sports';
    $fullBody = wrapEmailTemplate($html, null, 'Account Verification & Security - verify@nsprimesports.in');

    return sendSmtpMail($toEmail, $subject, $fullBody, $verifyEmail, 'NS Prime Sports Verification', $verifyEmail);
}

/**
 * Generate, store, and email a 6-digit OTP via verify@nsprimesports.in
 */
function createAndSendOtp(string $email, string $purpose, string $recipientName = ''): array {
    $cleanEmail = strtolower(trim($email));
    if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'otp_sent' => false, 'message' => 'Invalid email address.'];
    }

    $otpCode = (string)random_int(100000, 999999);
    $otpHash = password_hash($otpCode, PASSWORD_BCRYPT);
    $db = getDB();

    // Clean only expired unverified OTPs; keep recent unverified OTPs so rapid double-clicks or delayed emails don't break verification
    $db->prepare("DELETE FROM email_otps WHERE LOWER(email) = :em AND purpose = :pr AND verified_at IS NULL AND expires_at < NOW()")
       ->execute(['em' => $cleanEmail, 'pr' => $purpose]);

    $db->prepare("
        INSERT INTO email_otps (email, purpose, otp_hash, expires_at)
        VALUES (:em, :pr, :oh, DATE_ADD(NOW(), INTERVAL 15 MINUTE))
    ")->execute(['em' => $cleanEmail, 'pr' => $purpose, 'oh' => $otpHash]);

    $sent = sendOtpEmail($cleanEmail, $otpCode, $purpose, $recipientName);
    return [
        'success'  => true,
        'otp_sent' => $sent,
        'email'    => $cleanEmail
    ];
}

/**
 * Verify submitted 6-digit OTP
 */
function verifyStoredOtp(string $email, string $purpose, string $otpCode): bool {
    $cleanEmail = strtolower(trim($email));
    $cleanCode  = preg_replace('/\D/', '', trim($otpCode));
    if (strlen($cleanCode) !== 6) return false;

    $db = getDB();
    $stmt = $db->prepare("
        SELECT id, otp_hash
        FROM email_otps
        WHERE LOWER(email) = :em
          AND purpose = :pr
          AND verified_at IS NULL
          AND expires_at >= NOW()
        ORDER BY id DESC
        LIMIT 5
    ");
    $stmt->execute(['em' => $cleanEmail, 'pr' => $purpose]);
    $rows = $stmt->fetchAll();

    $matchedId = null;
    foreach ($rows as $row) {
        if (!empty($row['otp_hash']) && password_verify($cleanCode, $row['otp_hash'])) {
            $matchedId = (int)$row['id'];
            break;
        }
    }

    if (!$matchedId) {
        return false;
    }

    $db->prepare("UPDATE email_otps SET verified_at = NOW() WHERE id = :id")->execute(['id' => $matchedId]);
    $db->prepare("DELETE FROM email_otps WHERE LOWER(email) = :em AND purpose = :pr AND verified_at IS NULL AND id != :id")
       ->execute(['em' => $cleanEmail, 'pr' => $purpose, 'id' => $matchedId]);
    return true;
}

/**
 * 2. Send Support Ticket Confirmation Email via support@nsprimesports.in
 */
function sendSupportTicketEmail(
    string $toEmail,
    string $ticketNumber,
    string $category,
    string $description,
    ?string $orderNumber = null,
    string $customerName = 'Player',
    bool $hasScreenshot = false
): bool {
    $supportEmail = getSetting('smtp_support_email', 'support@nsprimesports.in');
    $cleanName = $customerName !== '' ? $customerName : 'Valued Customer';
    $orderLine = $orderNumber ? "<tr><td style='padding:6px 0; color:#64748b;'>Order / Ref:</td><td style='padding:6px 0; font-weight:600;'>" . e($orderNumber) . "</td></tr>" : '';
    $imgNote   = $hasScreenshot ? "<tr><td style='padding:6px 0; color:#64748b;'>Attachment:</td><td style='padding:6px 0; color:#16a34a; font-weight:600;'>Screenshot received &amp; attached</td></tr>" : '';

    $html = "
        <h2 style='margin:0 0 12px; color:#08090B; font-size:20px;'>Support Ticket Confirmed</h2>
        <p>Hi <strong>" . e($cleanName) . "</strong>,</p>
        <p>We have received your support request and assigned it to our Ghaziabad desk team. Our specialist will review it shortly and get back to you.</p>
        <div style='margin:18px 0; padding:16px; background:#f8fafc; border:1px solid #e2e8f0; border-left:4px solid #E50914; border-radius:8px;'>
            <table style='width:100%; border-collapse:collapse; font-size:14px;'>
                <tr><td style='padding:6px 0; color:#64748b; width:135px;'>Ticket Number:</td><td style='padding:6px 0; font-weight:800; color:#E50914;'>" . e($ticketNumber) . "</td></tr>
                <tr><td style='padding:6px 0; color:#64748b;'>Category:</td><td style='padding:6px 0; font-weight:700;'>" . e($category) . "</td></tr>
                {$orderLine}
                {$imgNote}
            </table>
            <div style='margin-top:10px; padding-top:10px; border-top:1px solid #e2e8f0; font-size:13.5px; color:#334155;'>
                <strong>Your Reason / Message:</strong><br>" . nl2br(e($description)) . "
            </div>
        </div>
        <p style='font-size:13px; color:#475569;'>For urgent assistance, reply directly to this email or call/WhatsApp us at <strong>+91 9899872515</strong> / <strong>+91 7678331905</strong> (Tue-Sun, 11:00 AM - 7:30 PM IST | Closed Monday) with Ticket ID <strong>" . e($ticketNumber) . "</strong>.</p>
    ";

    $subject = "[Ticket {$ticketNumber}] {$category} - NS Prime Sports Support";
    $fullBody = wrapEmailTemplate($html, null, 'NS Prime Sports Support Desk - support@nsprimesports.in');

    return sendSmtpMail($toEmail, $subject, $fullBody, $supportEmail, 'NS Prime Sports Support', $supportEmail);
}

/**
 * 3. Broadcast New Product Arrival Emails via info@nsprimesports.in (with signed Unsubscribe)
 */
function sendNewProductLaunchEmails(array $product): array {
    if (getSetting('promotional_email_enabled', '1') !== '1') {
        return ['sent' => 0, 'skipped' => 0, 'total' => 0];
    }

    $db = getDB();
    $subscribers = $db->query("
        SELECT u.id, u.full_name, u.email,
               COALESCE(np.promotional_emails, 1) AS promo_opt_in,
               eu.id AS unsub_id
        FROM users u
        LEFT JOIN notification_preferences np ON np.user_id = u.id
        LEFT JOIN email_unsubscribes eu ON LOWER(eu.email) = LOWER(u.email)
        WHERE u.status = 'active'
          AND u.email IS NOT NULL
          AND u.email <> ''
    ")->fetchAll();

    $infoEmail  = getSetting('smtp_sender_email', 'info@nsprimesports.in');
    $productUrl = nsEmailBaseUrl('product-details.php?id=' . (int)$product['id']);
    $prodName   = (string)($product['name'] ?? 'New Cricket Equipment');
    $salePrice  = formatPrice((float)($product['sale_price'] ?? 0));
    $regPrice   = formatPrice((float)($product['regular_price'] ?? 0));
    $shortDesc  = trim((string)($product['short_description'] ?? 'Hand-selected cricket gear now available online & at our Ghaziabad store.'));

    $batch = [];
    $skipCount = 0;

    foreach ($subscribers as $sub) {
        if (!(bool)$sub['promo_opt_in'] || !empty($sub['unsub_id']) || !filter_var($sub['email'], FILTER_VALIDATE_EMAIL)) {
            $skipCount++;
            continue;
        }

        $unsubUrl = getUnsubscribeUrl($sub['email']);
        $firstName = explode(' ', trim((string)$sub['full_name']))[0] ?: 'Player';

        $html = "
            <p style='margin:0 0 6px; font-size:12px; text-transform:uppercase; letter-spacing:1.2px; color:#E50914; font-weight:700;'>New Arrival Drop</p>
            <h2 style='margin:0 0 14px; color:#08090B; font-size:22px;'>" . e($prodName) . "</h2>
            <p>Hi <strong>" . e($firstName) . "</strong>, we just added fresh tournament-grade gear to NS Prime Sports!</p>
            <div style='margin:18px 0; padding:18px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;'>
                <p style='margin:0 0 10px; color:#334155;'>" . e($shortDesc) . "</p>
                <div style='font-size:20px; font-weight:800; color:#08090B;'>
                    {$salePrice}
                    <span style='font-size:14px; color:#94a3b8; text-decoration:line-through; font-weight:400; margin-left:6px;'>{$regPrice}</span>
                </div>
                <a href='" . e($productUrl) . "' class='btn'>View Product &amp; Order Now &rarr;</a>
            </div>
            <p style='font-size:13px; color:#475569;'>Visit us at F9/2, Madhuban Bapudham, Ghaziabad or order online across India &amp; internationally.</p>
        ";

        $batch[] = [
            'to'              => $sub['email'],
            'subject'         => "New Arrival: {$prodName} - Now at NS Prime Sports",
            'html'            => wrapEmailTemplate($html, $unsubUrl, 'NS Prime Sports Announcements - info@nsprimesports.in'),
            'from'            => $infoEmail,
            'from_name'       => 'NS Prime Sports',
            'reply_to'        => $infoEmail,
            'unsubscribe_url' => $unsubUrl
        ];
    }

    $batchRes = sendSmtpMailBatch($batch);
    return [
        'sent'    => $batchRes['sent'],
        'skipped' => $skipCount + $batchRes['failed'],
        'total'   => count($subscribers)
    ];
}
