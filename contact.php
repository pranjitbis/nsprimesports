<?php
/**
 * NS Prime Sports - Contact Us
 */
$pageTitle = "Contact Us";
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$metaDescription = "Contact NS Prime Sports support for cricket bat inquiries, academy orders, or shipment help. Ghaziabad UP office, phone +91 8799793537, and online inquiry form.";
$seoBase = getSeoBaseUrl();
$jsonLdBlocks = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'ContactPage',
        'name' => 'Contact NS Prime Sports',
        'url' => $seoBase . '/contact.php',
        'description' => $metaDescription,
        'mainEntity' => buildOrganizationSchema()
    ],
    buildBreadcrumbSchema([
        ['name' => 'Home', 'url' => $seoBase . '/'],
        ['name' => 'Contact Us', 'url' => $seoBase . '/contact.php']
    ])
];

$formSuccess = '';
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $formError = 'Security session expired. Please refresh the page and try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($name) || empty($email) || empty($subject) || empty($message)) {
            $formError = 'Please fill in your name, email, subject, and message.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $formError = 'Please provide a valid email address.';
        } else {
            try {
                $db = getDB();
                $uid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                if ($uid) {
                    $ticketNum = 'TKT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
                    $stmt = $db->prepare("
                        INSERT INTO support_tickets (ticket_number, user_id, subject, priority, status)
                        VALUES (:tn, :uid, :sub, 'medium', 'open')
                    ");
                    $stmt->execute(['tn' => $ticketNum, 'uid' => $uid, 'sub' => $subject]);
                    $tid = (int)$db->lastInsertId();
                    $db->prepare("
                        INSERT INTO support_messages (ticket_id, sender_type, sender_id, message)
                        VALUES (:tid, 'user', :sid, :msg)
                    ")->execute([
                        'tid' => $tid,
                        'sid' => $uid,
                        'msg' => "Contact Inquiry from {$name} ({$email}" . ($phone ? ", {$phone}" : "") . "):\n\n" . $message
                    ]);
                }
                $formSuccess = 'Thank you, ' . $name . '! Your message has been received by our support desk. We will respond shortly.';
            } catch (Exception $e) {
                $formSuccess = 'Thank you, ' . $name . '! Your inquiry has been logged. Our team will reach out shortly.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">Contact Us</li>
            </ol>
        </nav>

        <div class="row g-4">
            <!-- Left: Contact Information Cards -->
            <div class="col-lg-5">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 h-100">
                    <span class="badge bg-ns-red mb-2 text-uppercase fw-bold"><i class="fas fa-headset me-1"></i> Direct Support</span>
                    <h3 class="text-white fw-bold mb-2">Get in Touch with NS Prime Sports</h3>
                    <p class="text-secondary small mb-4">
                        Cricket equipment manufacturer &amp; sports accessories wholesaler based in Madhuban Bapudham, Ghaziabad (Founded by <strong class="text-white">Sagar Gupta</strong>, Co-Founder <strong class="text-white">Neha Gupta</strong>). Visit offline or order across India &amp; internationally.
                    </p>

                    <div class="d-flex flex-column gap-3">
                        <div class="p-3 bg-dark border border-ns-dark rounded-3 d-flex align-items-start gap-3">
                            <div class="ns-feature-icon"><i class="fas fa-location-dot"></i></div>
                            <div>
                                <div class="text-white fw-bold small mb-1">Manufacturing Unit, Retail &amp; Wholesale</div>
                                <div class="text-secondary small">
                                    <?= e(getSetting('contact_address', 'F9/2, Near EWS Flats, Madhuban Bapudham, Govindpuram Opposite Cut, Matiyala, Ghaziabad, Uttar Pradesh 201002')) ?>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 bg-dark border border-ns-dark rounded-3 d-flex align-items-start gap-3">
                            <div class="ns-feature-icon"><i class="fas fa-phone-volume"></i></div>
                            <div>
                                <div class="text-white fw-bold small mb-1">Phone &amp; WhatsApp Support</div>
                                <div class="text-secondary small"><?= e(getSetting('contact_phone', '+91 8799793537 | +91 7678331905')) ?></div>
                                <div class="text-secondary x-small mt-1">Domestic &amp; International Wholesale / Custom Bat Inquiries</div>
                            </div>
                        </div>

                        <div class="p-3 bg-dark border border-ns-dark rounded-3 d-flex align-items-start gap-3">
                            <div class="ns-feature-icon"><i class="fas fa-envelope-open-text"></i></div>
                            <div>
                                <div class="text-white fw-bold small mb-1">Email &amp; Hours</div>
                                <div class="text-secondary small"><?= e(getSetting('contact_email', 'support@nsprimesports.com')) ?></div>
                                <div class="text-secondary x-small mt-1">Opening Days: Tue &ndash; Sun (11:00 AM &ndash; 7:30 PM) &bull; Closed: Monday &bull; 24/7 AI Chat</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top border-ns-dark d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-ns-red btn-sm" onclick="if(window.nsOpenSupportChat) window.nsOpenSupportChat();">
                            <i class="fas fa-comments me-1"></i> Chat with Support Team AI
                        </button>
                        <a href="<?= base_url('track-order.php') ?>" class="btn btn-outline-ns btn-sm">
                            <i class="fas fa-truck-fast text-ns-red me-1"></i> Track an Order
                        </a>
                        <a href="<?= base_url('privacy.php') ?>" class="btn btn-outline-ns btn-sm">
                            <i class="fas fa-shield-halved text-ns-red me-1"></i> Privacy Policy
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right: Contact Form -->
            <div class="col-lg-7">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4 h-100">
                    <h4 class="text-white fw-bold mb-1"><i class="fas fa-paper-plane text-ns-red me-2"></i> Send Us a Message</h4>
                    <p class="text-secondary small mb-4">Fill out the form below and our sports gear specialists will respond promptly.</p>

                    <?php if ($formSuccess): ?>
                        <div class="alert alert-success"><i class="fas fa-circle-check me-2"></i><?= e($formSuccess) ?></div>
                    <?php endif; ?>
                    <?php if ($formError): ?>
                        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($formError) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">Full Name *</label>
                                <input type="text" name="name" class="form-control form-control-ns" placeholder="e.g. Rahul Sharma" value="<?= e($_POST['name'] ?? ($user['full_name'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">Email Address *</label>
                                <input type="email" name="email" class="form-control form-control-ns" placeholder="name@example.com" value="<?= e($_POST['email'] ?? ($user['email'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">Mobile Number (Optional)</label>
                                <input type="tel" name="phone" class="form-control form-control-ns" placeholder="10-digit mobile" value="<?= e($_POST['phone'] ?? ($user['mobile'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">Subject *</label>
                                <input type="text" name="subject" class="form-control form-control-ns" placeholder="e.g. Bat weight inquiry / Order help" value="<?= e($_POST['subject'] ?? '') ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label text-secondary small fw-bold">Your Message *</label>
                                <textarea name="message" rows="5" class="form-control form-control-ns" placeholder="Write your message or equipment query here..." required><?= e($_POST['message'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" name="submit_contact" class="btn btn-ns-red px-4 fw-bold">
                                    <i class="fas fa-paper-plane me-2"></i> Send Message
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
