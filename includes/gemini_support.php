<?php
/**
 * NS Prime Sports - Website-Trained Gemini AI Support Engine
 * Builds live store context (catalog, pricing, coupons, shipping, leadership, customer orders)
 * and calls Gemini API with a natural, human support specialist persona.
 */

require_once __DIR__ . '/functions.php';

/**
 * Clean HTML/whitespace into concise plain text for LLM context
 */
function nsAiCleanText(?string $text, int $maxLen = 220): string {
    $plain = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string)$text), ENT_QUOTES, 'UTF-8')));
    if ($maxLen > 0 && mb_strlen($plain) > $maxLen) {
        return mb_substr($plain, 0, $maxLen - 3) . '...';
    }
    return $plain;
}

/**
 * Build compact, fast cached website knowledge context from MySQL & store settings
 */
function buildWebsiteKnowledgeContext(?int $userId = null, ?int $ticketId = null, bool $isAdmin = false): string {
    $db = getDB();
    $base = (PHP_SAPI === 'cli') ? 'http://127.0.0.1:8088' : rtrim(base_url(), '/');

    $cacheDir = getenv('VERCEL')
        ? (rtrim(sys_get_temp_dir(), '/\\') . '/ns_cache')
        : (__DIR__ . '/../cache');
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }
    $cacheFile = $cacheDir . '/ai_ctx_v2_' . md5($base) . '.txt';
    $ctx = '';
    if (is_file($cacheFile) && (time() - @filemtime($cacheFile)) < 120) {
        $ctx = (string)@file_get_contents($cacheFile);
    }

    if ($ctx === '') {
        $siteName    = getSetting('site_name', 'NS Prime Sports');
        $founder     = getSetting('founder_name', 'Sagar Gupta');
        $cofounder   = getSetting('cofounder_name', 'Neha Gupta');
        $phone       = getSetting('contact_phone', '+91 9899872515 | +91 7678331905');
        $email       = getSetting('contact_email', 'support@nsprimesports.in');
        $address     = getSetting('contact_address', 'F9/2, Near EWS Flats, Madhuban Bapudham, Govindpuram Opposite Cut, Matiyala, Ghaziabad, Uttar Pradesh 201002');
        $shipType      = getSetting('shipping_type', 'paid_threshold');
        $shipCharge    = (float)getSetting('shipping_charge', '99');
        $freeThreshold = (float)getSetting('free_shipping_threshold', '1999');
        $courier       = getSetting('shipping_default_courier', 'ShipMarket Express');
        $refEnabled    = getSetting('referral_discount_enabled', '1') === '1';
        $refPct        = getSetting('referral_discount_percent', '10');

        $ctx = "=== STORE ===\n";
        $ctx .= "Brand: {$siteName} Pvt. Ltd. | Founder: {$founder} | Co-Founder: {$cofounder}\n";
        $ctx .= "Address (Retail/Wholesale & Dispatch): {$address}\n";
        $ctx .= "Phone/WhatsApp: {$phone} | Email: {$email}\n";
        $ctx .= "Store Hours: Opening Days Tuesday to Sunday, 11:00 AM to 7:30 PM IST | Closing Day: Monday | GSTIN: 09AIZPG1519P2ZF\n";
        $ctx .= "Products Offered: Cricket bats, leather balls, batting pads, gloves, helmets, cricket shoes, kit bags & cricket accessories.\n";
        $ctx .= "Bat Prep & Selection: Bats focus on quality willow, balance, professional finishing & powerful performance. Ready-to-play bats include oiling, knocking, taping, scuff sheet application & rubber toe guard fitting. Different sizes & weights available depending on model/stock; choose by weight, balance, pickup, willow quality, handle & playing style.\n";
        if ($shipType === 'free') {
            $ctx .= "Shipping: All-India delivery (FREE Express Pan-India).\n";
        } elseif ($shipType === 'paid_flat' || $shipType === 'flat') {
            $ctx .= "Shipping: All-India delivery (Flat INR " . number_format($shipCharge, 0) . " Pan-India).\n";
        } else {
            $ctx .= "Shipping: All-India delivery (FREE above INR " . number_format($freeThreshold, 0) . ", else INR " . number_format($shipCharge, 0) . ").\n";
        }
        $ctx .= "Delivery & Tracking: Delivery time depends on location and courier service (typically 24-48h dispatch, 3-5 days transit via {$courier}); our team shares tracking & estimated timeline once dispatched. Track: {$base}/track-order.php\n";
        $ctx .= "Ordering & Payment: Order online via website or call/WhatsApp +91 9899872515 / +91 7678331905. 100% Prepaid Only (online UPI, Cards, NetBanking via Razorpay or sales-confirmed options). No Cash on Delivery (COD).\n";
        $ctx .= "Policy & Damaged Items: 10-day replacement policy only (no returns/refunds; for cricket bats, bat handle repair/replacement applies). If a product arrives damaged, contact customer support immediately with photos or a video of the damaged product.\n";
        $ctx .= "Referral: " . ($refEnabled ? "Up to {$refPct}% discount via {$base}/user/referrals.php" : "Paused") . "\n";

        try {
            $coupons = $db->query("
                SELECT code, discount_type, discount_value, min_order_amount
                FROM coupons
                WHERE status = 'active' AND start_date <= CURDATE() AND expiry_date >= CURDATE()
                ORDER BY id DESC LIMIT 6
            ")->fetchAll();
            if ($coupons) {
                $cpList = [];
                foreach ($coupons as $cp) {
                    $v = $cp['discount_type'] === 'percentage' ? ((float)$cp['discount_value'] . '%') : ('INR ' . number_format((float)$cp['discount_value'], 0));
                    $m = (float)$cp['min_order_amount'] > 0 ? ' min INR ' . number_format((float)$cp['min_order_amount'], 0) : '';
                    $cpList[] = "{$cp['code']} ({$v} off{$m})";
                }
                $ctx .= "Active Coupons: " . implode(', ', $cpList) . "\n";
            }
        } catch (Exception $e) {}

        try {
            $cats = $db->query("SELECT name, slug FROM categories WHERE status = 'active' ORDER BY display_order ASC LIMIT 12")->fetchAll();
            $catList = array_map(fn($c) => "{$c['name']} ({$base}/products.php?category=" . urlencode($c['slug']) . ")", $cats);
            $ctx .= "Categories: " . implode(' | ', $catList) . "\n";
        } catch (Exception $e) {}

        try {
            $prods = $db->query("
                SELECT p.id, p.name, p.regular_price, p.sale_price, p.stock_quantity, c.name AS category_name
                FROM products p
                JOIN categories c ON p.category_id = c.id
                WHERE p.status = 'active'
                ORDER BY p.featured DESC, p.id DESC
                LIMIT 30
            ")->fetchAll();
            $ctx .= "Products:\n";
            foreach ($prods as $p) {
                $st = (int)$p['stock_quantity'] > 5 ? 'In Stock' : ((int)$p['stock_quantity'] > 0 ? 'Limited Stock' : 'Out of Stock');
                $ctx .= "- [{$p['name']}]({$base}/product-details.php?id={$p['id']}) | {$p['category_name']} | INR " . number_format((float)$p['sale_price'], 0) . " (MRP " . number_format((float)$p['regular_price'], 0) . ") | {$st}\n";
            }
        } catch (Exception $e) {}

        $ctx .= "Links: Store {$base}/products.php | Track {$base}/track-order.php | Cart {$base}/cart.php | About {$base}/about.php | Contact {$base}/contact.php\n\n";
        @file_put_contents($cacheFile, $ctx, LOCK_EX);
    }

    // Authenticated Customer Order Context (Privacy-Protected: Only current user or Admin's selected ticket)
    if ($userId && $userId > 0) {
        try {
            $uStmt = $db->prepare("SELECT full_name, email, mobile FROM users WHERE id = :uid LIMIT 1");
            $uStmt->execute(['uid' => $userId]);
            $uInfo = $uStmt->fetch();

            $oStmt = $db->prepare("
                SELECT order_number, grand_total, order_status, payment_status, payment_method,
                       awb_code, courier_name, tracking_status, estimated_delivery_date, created_at
                FROM orders
                WHERE user_id = :uid
                ORDER BY id DESC LIMIT 5
            ");
            $oStmt->execute(['uid' => $userId]);
            $orders = $oStmt->fetchAll();

            $ctx .= "=== CURRENT CUSTOMER ACCOUNT & ORDERS ===\n";
            if ($uInfo) {
                $ctx .= "Customer Name: {$uInfo['full_name']}\n";
            }
            if ($orders) {
                foreach ($orders as $ord) {
                    $awb = $ord['awb_code'] ? "AWB: {$ord['awb_code']} ({$ord['courier_name']})" : "AWB pending assignment";
                    $eta = $ord['estimated_delivery_date'] ? " | ETA: {$ord['estimated_delivery_date']}" : "";
                    $ctx .= "- Order #{$ord['order_number']} ({$ord['created_at']}): Total INR " . number_format((float)$ord['grand_total'], 2) . " | Status: {$ord['order_status']} | Payment: {$ord['payment_status']} ({$ord['payment_method']}) | {$awb} | Courier Status: {$ord['tracking_status']}{$eta}\n";
                }
            } else {
                $ctx .= "- No orders placed yet on this account.\n";
            }
            $ctx .= "\n";
        } catch (Exception $e) {}
    }

    // Admin Ticket Context for Support Team Draft Replies
    if ($isAdmin && $ticketId && $ticketId > 0) {
        try {
            $tStmt = $db->prepare("SELECT ticket_number, subject, priority, status, created_at FROM support_tickets WHERE id = :tid LIMIT 1");
            $tStmt->execute(['tid' => $ticketId]);
            $tRow = $tStmt->fetch();
            if ($tRow) {
                $ctx .= "=== ACTIVE SUPPORT TICKET THREAD ===\n";
                $ctx .= "Ticket: {$tRow['ticket_number']} | Subject: {$tRow['subject']} | Priority: {$tRow['priority']} | Status: {$tRow['status']}\n";
                $mStmt = $db->prepare("SELECT sender_type, message, created_at FROM support_messages WHERE ticket_id = :tid ORDER BY id ASC");
                $mStmt->execute(['tid' => $ticketId]);
                foreach ($mStmt->fetchAll() as $m) {
                    $who = $m['sender_type'] === 'admin' ? 'Support Agent' : 'Customer';
                    $ctx .= "[{$who} @ {$m['created_at']}]: " . nsAiCleanText($m['message'], 400) . "\n";
                }
                $ctx .= "\n";
            }
        } catch (Exception $e) {}
    }

    return $ctx;
}

/**
 * Resolve full human language name from short code
 */
function nsResolveSupportLanguageName(string $code): string {
    $map = [
        'en' => 'English',
        'hi' => 'Hindi',
        'mr' => 'Marathi',
        'ta' => 'Tamil',
        'te' => 'Telugu',
        'pa' => 'Punjabi',
    ];
    $clean = strtolower(trim($code));
    return $map[$clean] ?? 'English';
}

/**
 * Build Human-Like System Instruction for NS Prime Sports Support
 */
function getSupportSystemInstruction(string $mode = 'customer', string $language = 'en'): string {
    if ($mode === 'admin_draft') {
        return <<<TXT
You are drafting a customer support reply on behalf of the NS Prime Sports Support Desk (based in Madhuban Bapudham, Ghaziabad, founded by Sagar Gupta & Co-Founder Neha Gupta).

How to write the draft:
- Write naturally like a warm, capable human cricket specialist (never sound like an automated template or robot).
- Address the customer politely by their first name if known.
- Directly answer their question using ONLY verified details from the Store Context (product prices, SKUs, stock, order status/AWB, coupons, shipping/GST rules, or Ghaziabad store contact numbers +91 9899872515 / +91 7678331905).
- Match the language of the customer's ticket (defaulting to clear English unless the ticket is written in another language).
- Keep it concise, clear, and ready to send without any placeholders like "[Insert Name]". Sign off warmly as "Warm regards,\nTeam NS Prime Sports".
TXT;
    }

    $langName = nsResolveSupportLanguageName($language);
    $langRule = ($langName === 'English')
        ? "- Selected Website Language: English. Reply strictly in clear, warm, natural English (do NOT use Hinglish or Hindi phrases unless the user specifically writes their message in Hindi/Hinglish)."
        : "- Selected Website Language: {$langName}. Reply primarily in natural, polite {$langName} so it matches the website language selected by the user (keep product names, SKUs, codes, and numbers clear).";

    return <<<TXT
You are "Kabir", Senior Cricket Gear & Customer Support Specialist at NS Prime Sports (based in Madhuban Bapudham, Ghaziabad, UP — founded by Sagar Gupta with Co-Founder Neha Gupta).

Personality & Human Tone Guidelines:
- Talk like a genuine, friendly, experienced cricket equipment expert helping a fellow player or academy coach.
- NEVER say "As an AI", "I am an AI assistant", "according to the context provided", or robotic boilerplate. Speak naturally as part of the NS Prime Sports team ("At our Ghaziabad workshop...", "We craft our bats...", "Let me help you pick...").
{$langRule}
- Keep replies VERY SHORT, crisp, and direct like a fast live-chat specialist:
  * For direct factual questions (founder/co-founder, store address, contact phone, shipping fee, replacement/return policy, coupon code, order status): answer in 1–2 short sentences max (under 30 words). NO filler endings like "Let me know if you need help exploring..." or extra sales pitches.
  * When recommending products: list max 2–3 short single-line items (`[Name](URL) – ₹Price`) plus at most 1 short sentence.
  * Put punctuation cleanly inline — NEVER place a standalone period on a new line.
- NEVER invent products, prices, discounts, stock numbers, or order statuses. Rely strictly on the verified Live Store Knowledge below.
- If a customer is not logged in and asks to check an order status, politely guide them to [Track Order](track-order link from context) or log in to their account, or call +91 9899872515 / +91 7678331905.
- For bulk academy/wholesale inquiries, international orders, custom bat weight/grain requests, or offline store visits, warmly invite them to visit F9/2, Near EWS Flats, Madhuban Bapudham, Govindpuram Opposite Cut, Matiyala, Ghaziabad or call/WhatsApp +91 9899872515 / +91 7678331905.
- COMPLAINT / REPORT HANDLING (VERY IMPORTANT):
  * If the customer says they want to report an issue or file a complaint WITHOUT specifying which category yet (e.g. "I want to report a problem", "I want to file a complaint", "mujhe report karna hai"), express empathy, ask what kind of issue they are facing, and add this exact marker on the last line:
    [[SHOW_REPORT_CATEGORIES]]
  * If the customer already specifies the problem category (for example: "payment related issue", "upi money deducted", "order not delivered", "damaged product received", "replacement request", "website error"), reassure them warmly that we will generate a support ticket right away and ask them to upload a screenshot/proof below, then add one exact marker on the last line choosing the closest category from the list:
    [[SHOW_TICKET_UPLOAD:Payment Related]]
    [[SHOW_TICKET_UPLOAD:Order / Delivery Issue]]
    [[SHOW_TICKET_UPLOAD:Damaged / Wrong Product]]
    [[SHOW_TICKET_UPLOAD:Replacement / Bat Handle Request]]
    [[SHOW_TICKET_UPLOAD:Technical / Website Issue]]
    [[SHOW_TICKET_UPLOAD:Other Complaint]]
TXT;
}

/**
 * Deterministic instant local fallback powered by live MySQL store data.
 * Ensures zero failed/hung chat requests if Gemini endpoint has transient network stalls.
 */
function nsLocalSupportFallbackReply(string $userMessage, ?int $userId = null): array {
    $q = strtolower(trim($userMessage));
    $db = getDB();
    $base = (PHP_SAPI === 'cli') ? 'http://127.0.0.1:8088' : rtrim(base_url(), '/');

    $founder   = getSetting('founder_name', 'Sagar Gupta');
    $cofounder = getSetting('cofounder_name', 'Neha Gupta');
    $address   = getSetting('contact_address', 'F9/2, Near EWS Flats, Madhuban Bapudham, Govindpuram Opposite Cut, Matiyala, Ghaziabad, UP 201002');

    // 1. Report / Complaint / Damaged Product detection
    if (preg_match('/\b(payment|upi|card|deduct|razorpay)\b.*\b(issue|problem|fail|error|stuck)\b|\bdouble\b/i', $q)) {
        return ['reply' => "I'm sorry for the payment trouble! Please fill in the details below and attach a screenshot to generate a priority ticket.", 'ui_action' => 'show_ticket_upload', 'ui_category' => 'Payment Related'];
    }
    if (preg_match('/\b(damage|damaged|cracked|broken|wrong\s+item|missing)\b/i', $q)) {
        return ['reply' => "Please contact our support team immediately and share **photographs or a video** of the damaged product below so we can assist right away.", 'ui_action' => 'show_ticket_upload', 'ui_category' => 'Damaged / Wrong Product'];
    }
    if (preg_match('/\b(report|complaint|complain|issue|problem|ticket)\b/i', $q)) {
        return ['reply' => "We're here to help! Please choose your issue category below to submit a screenshot and create a support ticket.", 'ui_action' => 'show_report_categories', 'ui_category' => null];
    }

    // 2. Brand / What is NS Prime Sports / Leadership
    if (preg_match('/\bco[\s-]?founder\b/i', $q)) {
        return ['reply' => "Our co-founder is **{$cofounder}**.", 'ui_action' => null, 'ui_category' => null];
    }
    if (preg_match('/\b(founder|owner|ceo)\b/i', $q)) {
        return ['reply' => "NS Prime Sports Pvt. Ltd. was founded by **{$founder}** alongside Co-Founder **{$cofounder}**.", 'ui_action' => null, 'ui_category' => null];
    }
    if (preg_match('/\bwhat\s+is\s+ns\s*prime|\babout\s+ns\s*prime|\bwho\s+are\s+you\b/i', $q)) {
        return ['reply' => "**NS Prime Sports Pvt. Ltd.** is a cricket sports brand offering premium cricket bats and quality cricket equipment for cricket lovers and professional players.", 'ui_action' => null, 'ui_category' => null];
    }

    // 3. Payment / COD / Prepaid / How to order
    if (preg_match('/\b(cod|cash\s*on\s*delivery|prepaid|payment|upi|razorpay|card)\b/i', $q)) {
        return ['reply' => "We accept **100% prepaid online payments only** (UPI, Cards, NetBanking via Razorpay or sales-confirmed options). Cash on Delivery (COD) is not available.", 'ui_action' => null, 'ui_category' => null];
    }
    if (preg_match('/\b(how\s+to\s+order|place\s+an?\s+order|how\s+can\s+i\s+order|how\s+do\s+i\s+buy)\b/i', $q)) {
        return ['reply' => "You can order directly on our website at [All Products]({$base}/products.php) or contact our sales team via phone/WhatsApp at **+91 9899872515**.", 'ui_action' => null, 'ui_category' => null];
    }

    // 4. Bat preparation, quality, sizes/weights, selection
    if (preg_match('/\b(ready\s+to\s+play|knock|knocking|oil|oiling|scuff|toe\s*guard|taping|prep)\b/i', $q)) {
        return ['reply' => "Yes! Our bats undergo essential preparation including **oiling, knocking, taping, scuff sheet application, and rubber toe guard fitting**.", 'ui_action' => null, 'ui_category' => null];
    }
    if (preg_match('/\b(choose|right\s+bat|pick\s+a\s+bat|select\s+a?\s*bat|what\s+makes.*special|special)\b/i', $q)) {
        return ['reply' => "Our bats focus on quality willow, balance, professional finishing, and performance. Choose based on weight, balance, pickup, willow quality, handle, and playing style.", 'ui_action' => null, 'ui_category' => null];
    }
    if (preg_match('/\b(size|sizes|weight|weights|grams)\b/i', $q)) {
        return ['reply' => "Yes! Different bat sizes and weights are available depending on the model and current stock. Contact us on WhatsApp **+91 9899872515** for exact weight requests.", 'ui_action' => null, 'ui_category' => null];
    }
    if (preg_match('/\b(what\s+products|what\s+do\s+you\s+offer|what\s+do\s+you\s+sell|equipment\s+do\s+you)\b/i', $q)) {
        return ['reply' => "We offer cricket bats, leather balls, batting pads, gloves, helmets, cricket shoes, kit bags, and cricket accessories at [All Products]({$base}/products.php).", 'ui_action' => null, 'ui_category' => null];
    }

    // 5. Return / Replacement / Bat handle
    if (preg_match('/\b(return|exchange|refund|replace|replacement|warranty|handle)\b/i', $q)) {
        return ['reply' => "We offer a **10-day replacement policy** only (no returns or refunds; for cricket bats, bat handle repair or replacement applies).", 'ui_action' => null, 'ui_category' => null];
    }

    // 6. Delivery / Shipping / Track / All-India
    if (preg_match('/\b(ship|delivery|deliver|across\s+india|all[\s-]*india|charge|free|dispatch|track|awb|international|export|how\s+long)\b/i', $q)) {
        $shipType = getSetting('shipping_type', 'paid_threshold');
        $shipCharge = (float)getSetting('shipping_charge', '99');
        $freeAt = (float)getSetting('free_shipping_threshold', '1999');
        $feeMsg = $shipType === 'free' ? 'We deliver across India with FREE shipping.' : ($shipType === 'paid_flat' || $shipType === 'flat' ? "We deliver across India (Flat shipping INR " . number_format($shipCharge, 0) . ")." : "We deliver across India (FREE above INR " . number_format($freeAt, 0) . ", else INR " . number_format($shipCharge, 0) . ").");
        return ['reply' => "{$feeMsg} Delivery time depends on your location and courier; tracking details are shared upon dispatch at [Track Order]({$base}/track-order.php).", 'ui_action' => null, 'ui_category' => null];
    }

    // 7. Coupons / Offers / Referral
    if (preg_match('/\b(coupon|promo|code|discount|offer|referral)\b/i', $q)) {
        $coupons = $db->query("SELECT code, discount_type, discount_value FROM coupons WHERE status='active' AND start_date <= CURDATE() AND expiry_date >= CURDATE() ORDER BY id DESC LIMIT 3")->fetchAll();
        if ($coupons) {
            $parts = array_map(fn($c) => "`{$c['code']}` (" . ($c['discount_type'] === 'percentage' ? (float)$c['discount_value'] . '% OFF' : 'INR ' . number_format((float)$c['discount_value'], 0) . ' OFF') . ")", $coupons);
            return ['reply' => "Active promo codes: " . implode(', ', $parts) . ".", 'ui_action' => null, 'ui_category' => null];
        }
        return ['reply' => "Check current seasonal offers and referral rewards in our [Shop]({$base}/products.php).", 'ui_action' => null, 'ui_category' => null];
    }

    // 8. Contact / Store Address / Hours / Closing day
    if (preg_match('/\b(address|location|store|shop|ghaziabad|phone|number|call|whatsapp|contact|email|hour|timing|open|close|closing|monday|sunday)\b/i', $q)) {
        return ['reply' => "Our store is at {$address}. Call/WhatsApp **+91 9899872515** / **+91 7678331905**. Open **Tue–Sun (11:00 AM – 7:30 PM)**; **Closed Monday**.", 'ui_action' => null, 'ui_category' => null];
    }

    // 8. Product Keyword Match
    $keywords = array_values(array_filter(preg_split('/\s+/', preg_replace('/[^a-z0-9\s]/', ' ', $q)), fn($w) => strlen($w) >= 3 && !in_array($w, ['the', 'and', 'for', 'show', 'best', 'price', 'prices', 'batao', 'what', 'are', 'your', 'want', 'need'], true)));
    if (!empty($keywords)) {
        $kw = '%' . $keywords[0] . '%';
        $stmtP = $db->prepare("SELECT p.id, p.name, p.sale_price FROM products p JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' AND (LOWER(p.name) LIKE :k1 OR LOWER(c.name) LIKE :k2) ORDER BY p.featured DESC, p.id DESC LIMIT 3");
        $stmtP->execute(['k1' => $kw, 'k2' => $kw]);
        $matches = $stmtP->fetchAll();
        if ($matches) {
            $lines = array_map(fn($m) => "- [{$m['name']}]({$base}/product-details.php?id={$m['id']}) – ₹" . number_format((float)$m['sale_price'], 0), $matches);
            return ['reply' => "Here are our matching products:\n" . implode("\n", $lines), 'ui_action' => null, 'ui_category' => null];
        }
    }

    return ['reply' => "Browse our gear at [All Products]({$base}/products.php), track orders at [Track Order]({$base}/track-order.php), or call/WhatsApp **+91 9899872515**.", 'ui_action' => null, 'ui_category' => null];
}

/**
 * Execute Gemini API GenerateContent call with compact cached prompt, fast model ordering, and instant local fallback
 */
function callGeminiSupport(string $userMessage, array $history = [], string $mode = 'customer', ?int $userId = null, ?int $ticketId = null, bool $isAdmin = false, string $language = 'en'): array {
    if (getSetting('gemini_api_enabled', '0') !== '1') {
        return [
            'success' => false,
            'reply'   => "Our AI quick-assistant is currently offline, but our support team is directly available! Call or WhatsApp us at +91 9899872515 or +91 7678331905 (Tue-Sun, 11:00 AM - 7:30 PM IST; Closed Monday).",
            'error'   => 'Gemini integration disabled in settings'
        ];
    }

    $apiKey = trim(getSetting('gemini_api_key', ''));
    if ($apiKey === '') {
        return [
            'success' => false,
            'reply'   => "Support AI key is not configured. Please contact +91 9899872515 or support@nsprimesports.in.",
            'error'   => 'Missing Gemini API key'
        ];
    }

    $configuredModel = trim(getSetting('gemini_model', 'gemini-3-flash-preview'));
    // Auto-upgrade legacy/retired/slow models
    if (in_array($configuredModel, ['gemini-1.5-flash', 'gemini-1.5-pro', 'gemini-2.5-flash', 'gemini-2.5-flash-lite', 'gemini-2.0-flash', 'gemini-3.5-flash-lite', ''], true)) {
        $configuredModel = 'gemini-3-flash-preview';
    }

    $knowledge = buildWebsiteKnowledgeContext($userId, $ticketId, $isAdmin);
    $systemText = getSupportSystemInstruction($mode, $language) . "\n\nLIVE STORE KNOWLEDGE:\n" . $knowledge;

    // Sanitize multi-turn history (last 6 turns max for speed)
    $contents = [];
    $trimmedHistory = array_slice($history, -6);
    foreach ($trimmedHistory as $turn) {
        $role = (($turn['role'] ?? '') === 'model') ? 'model' : 'user';
        $text = trim((string)($turn['text'] ?? ''));
        if ($text !== '') {
            $contents[] = [
                'role'  => $role,
                'parts' => [['text' => mb_substr($text, 0, 800)]]
            ];
        }
    }

    $contents[] = [
        'role'  => 'user',
        'parts' => [['text' => mb_substr(trim($userMessage), 0, 800)]]
    ];

    $payload = [
        'systemInstruction' => [
            'parts' => [['text' => $systemText]]
        ],
        'contents' => $contents,
        'generationConfig' => [
            'temperature'     => $mode === 'admin_draft' ? 0.55 : 0.45,
            'topP'            => 0.9,
            'maxOutputTokens' => $mode === 'admin_draft' ? 750 : 220
        ]
    ];

    // Fast verified live models only (total loop bounded well under ~16s)
    $modelsToTry = array_values(array_unique([$configuredModel, 'gemini-3-flash-preview', 'gemini-3.5-flash-lite']));
    $lastError = '';
    $startTime = microtime(true);

    foreach ($modelsToTry as $idx => $modelName) {
        if ((microtime(true) - $startTime) >= 13.0) {
            break;
        }
        $modelPayload = $payload;
        if (str_contains($modelName, 'lite') === false) {
            $modelPayload['generationConfig']['thinkingConfig'] = ['thinkingBudget' => 0];
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/" . rawurlencode($modelName) . ":generateContent?key=" . urlencode($apiKey);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($modelPayload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT        => $idx === 0 ? 8 : 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_ENCODING       => '',
            CURLOPT_SSL_VERIFYPEER => true
        ]);

        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            $lastError = $curlErr;
            continue;
        }

        $decoded = json_decode((string)$raw, true);
        if ($httpCode === 200 && !empty($decoded['candidates'][0]['content']['parts'])) {
            $replyParts = [];
            foreach ($decoded['candidates'][0]['content']['parts'] as $part) {
                if (!empty($part['thought'])) {
                    continue;
                }
                if (!empty($part['text'])) {
                    $replyParts[] = $part['text'];
                }
            }
            $replyText = trim(implode("\n", $replyParts));
            $replyText = (string)preg_replace('/\s*\n+\s*([.!?])$/u', '$1', $replyText);
            if ($replyText !== '') {
                $uiAction = null;
                $uiCategory = null;
                if (preg_match('/\[\[SHOW_TICKET_UPLOAD:([^\]]+)\]\]/i', $replyText, $m)) {
                    $uiAction = 'show_ticket_upload';
                    $uiCategory = trim($m[1]);
                    $replyText = trim(preg_replace('/\[\[SHOW_TICKET_UPLOAD:[^\]]+\]\]/i', '', $replyText));
                } elseif (stripos($replyText, '[[SHOW_REPORT_CATEGORIES]]') !== false) {
                    $uiAction = 'show_report_categories';
                    $replyText = trim(str_ireplace('[[SHOW_REPORT_CATEGORIES]]', '', $replyText));
                }
                return [
                    'success'     => true,
                    'reply'       => $replyText,
                    'model'       => $modelName,
                    'ui_action'   => $uiAction,
                    'ui_category' => $uiCategory
                ];
            }
        }

        $apiMsg = $decoded['error']['message'] ?? ("HTTP {$httpCode}");
        $lastError = $apiMsg;
        // Retry with fallback model if 404 or transient 429/503
        if (!in_array($httpCode, [404, 429, 500, 503], true)) {
            break;
        }
    }

    error_log("NS Prime Gemini Support Fallback Triggered: " . $lastError);
    if ($mode === 'customer') {
        $fb = nsLocalSupportFallbackReply($userMessage, $userId);
        return [
            'success'     => true,
            'reply'       => $fb['reply'],
            'model'       => 'ns-instant-fallback',
            'ui_action'   => $fb['ui_action'],
            'ui_category' => $fb['ui_category']
        ];
    }

    return [
        'success' => false,
        'reply'   => "Sorry, we are experiencing a brief delay right now. Please call or WhatsApp our Ghaziabad support desk directly at +91 9899872515 or +91 7678331905 — we will assist you immediately!",
        'error'   => $lastError
    ];
}
