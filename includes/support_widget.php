<?php
/**
 * NS Prime Sports - Floating Human-Like Support Team AI Assistant (Gemini)
 * Trained on live catalog, pricing, policies, leadership, and logged-in customer orders.
 * Includes interactive Report/Complaint Category Picker + Screenshot Upload Ticket Generator.
 */
if (getSetting('gemini_api_enabled', '0') !== '1') {
    return;
}
$savedHistory = $_SESSION['ns_support_chat'] ?? [];
$supportEndpoint = base_url('api/support-ai.php');
$supportCsrf = csrf_token();
$isUserLoggedIn = !empty($_SESSION['user_id']);
$loggedUserEmail = $_SESSION['user_email'] ?? '';
$loggedUserName  = $_SESSION['user_name'] ?? '';
?>
<!-- NS Prime Sports Support Team AI Assistant -->
<div class="ns-ai-widget" id="nsAiSupportWidget" aria-live="polite">
    <!-- Floating Trigger Button -->
    <button type="button" class="ns-ai-fab" id="nsAiFabBtn" aria-label="Chat with NS Prime Sports Support Team" aria-expanded="false">
        <span class="ns-ai-fab-icon"><i class="fas fa-headset"></i></span>
        <span class="ns-ai-fab-label d-none d-sm-inline">Support Team</span>
        <span class="ns-ai-online-dot" aria-hidden="true"></span>
    </button>

    <!-- Chat Drawer -->
    <div class="ns-ai-drawer" id="nsAiDrawer" role="dialog" aria-label="NS Prime Sports Support Chat" hidden>
        <div class="ns-ai-header">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <div class="ns-ai-avatar">
                    <i class="fas fa-headset"></i>
                </div>
                <div class="min-w-0">
                    <div class="ns-ai-title text-truncate">Kabir &bull; NS Prime Support</div>
                    <div class="ns-ai-subtitle text-truncate">
                        <span class="ns-ai-status-dot"></span> Ghaziabad Desk &bull; Instant Reply
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button type="button" class="ns-ai-icon-btn" id="nsAiClearBtn" title="New conversation" aria-label="Clear chat history">
                    <i class="fas fa-rotate-right"></i>
                </button>
                <button type="button" class="ns-ai-icon-btn" id="nsAiCloseBtn" title="Close support chat" aria-label="Close support chat">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <div class="ns-ai-messages" id="nsAiMessages">
            <div class="ns-ai-msg ns-ai-msg-bot">
                <div class="ns-ai-bubble">
                    Hi! I'm <strong>Kabir</strong> from NS Prime Sports support. Ask about cricket gear, orders, or report an issue below.
                </div>
            </div>
        </div>

        <div class="ns-ai-chips" id="nsAiQuickChips">
            <button type="button" class="ns-ai-chip ns-ai-chip-report" data-action="open-report"><i class="fas fa-ticket me-1"></i> Report / Complaint</button>
            <button type="button" class="ns-ai-chip" data-q="Show me your best English Willow bats and their prices">English Willow Bats</button>
            <button type="button" class="ns-ai-chip" data-q="What are your delivery charges, dispatch time, and international shipping details?">Delivery &amp; Shipping</button>
            <button type="button" class="ns-ai-chip" data-q="What promo coupons or referral discounts are currently active?">Coupons &amp; Offers</button>
        </div>

        <form class="ns-ai-form" id="nsAiForm" autocomplete="off">
            <input type="text" class="ns-ai-input" id="nsAiInput" placeholder="Ask about bats, orders, or type 'report'..." maxlength="800" required>
            <button type="submit" class="ns-ai-send" id="nsAiSendBtn" aria-label="Send message">
                <i class="fas fa-paper-plane"></i>
            </button>
        </form>
    </div>
</div>

<script>
(function () {
    const endpoint = <?= json_encode($supportEndpoint) ?>;
    let csrfToken = <?= json_encode($supportCsrf) ?>;
    const isLoggedIn = <?= $isUserLoggedIn ? 'true' : 'false' ?>;
    const loggedEmail = <?= json_encode($loggedUserEmail) ?>;
    const loggedName = <?= json_encode($loggedUserName) ?>;
    let chatHistory = <?= json_encode($savedHistory, JSON_UNESCAPED_UNICODE) ?>;

    function getActiveSupportLang() {
        if (typeof window.nsGetActiveLanguage === 'function') {
            return window.nsGetActiveLanguage() || 'en';
        }
        return localStorage.getItem('ns_active_lang') || 'en';
    }

    function syncSupportDomLanguage() {
        const lang = getActiveSupportLang();
        if (lang !== 'en' && typeof window.nsTranslateSupportNow === 'function') {
            window.nsTranslateSupportNow(lang);
        }
    }

    async function refreshSupportToken() {
        try {
            const r = await fetch(endpoint + '?action=token', { method: 'GET', credentials: 'same-origin' });
            const d = await r.json();
            if (d && d.success && d.csrf_token) {
                csrfToken = d.csrf_token;
                return true;
            }
        } catch (_) {}
        return false;
    }

    async function callSupportEndpoint(makeOptionsFn) {
        for (let attempt = 0; attempt < 2; attempt++) {
            const ctrl = new AbortController();
            const timer = setTimeout(() => ctrl.abort(), 35000);
            try {
                const opts = makeOptionsFn(csrfToken);
                opts.credentials = 'same-origin';
                opts.signal = ctrl.signal;
                const resp = await fetch(endpoint, opts);
                clearTimeout(timer);

                const rawText = await resp.text();
                let data = null;
                try {
                    data = JSON.parse(rawText);
                } catch (_) {
                    const braceIdx = rawText.indexOf('{');
                    if (braceIdx >= 0) {
                        try { data = JSON.parse(rawText.slice(braceIdx)); } catch (__) {}
                    }
                }

                if (resp.status === 403 && attempt === 0) {
                    const refreshed = await refreshSupportToken();
                    if (refreshed) continue;
                }
                return { resp, data };
            } catch (err) {
                clearTimeout(timer);
                if (attempt === 1 || err.name === 'AbortError') throw err;
            }
        }
    }

    const REPORT_CATEGORIES = [
        { id: 'Payment Related', icon: 'fa-credit-card', sub: 'UPI / Card / NetBanking / Double deduction' },
        { id: 'Order / Delivery Issue', icon: 'fa-truck-fast', sub: 'Delay / Tracking / AWB mismatch' },
        { id: 'Damaged / Wrong Product', icon: 'fa-box-open', sub: 'Cracked bat / Size / Missing item' },
        { id: 'Replacement / Bat Handle Request', icon: 'fa-rotate-left', sub: '7-day replacement or bat handle repair' },
        { id: 'Technical / Website Issue', icon: 'fa-bug', sub: 'Cart / Coupon / Checkout error' },
        { id: 'Other Complaint', icon: 'fa-circle-exclamation', sub: 'General service feedback' }
    ];

    const fab = document.getElementById('nsAiFabBtn');
    const drawer = document.getElementById('nsAiDrawer');
    const closeBtn = document.getElementById('nsAiCloseBtn');
    const clearBtn = document.getElementById('nsAiClearBtn');
    const msgList = document.getElementById('nsAiMessages');
    const form = document.getElementById('nsAiForm');
    const input = document.getElementById('nsAiInput');
    const sendBtn = document.getElementById('nsAiSendBtn');
    const chipsWrap = document.getElementById('nsAiQuickChips');

    if (!fab || !drawer || !form) return;

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatSupportReply(raw) {
        const cleaned = String(raw || '').trim().replace(/\s*\n+\s*([.!?])$/, '$1');
        let safe = escapeHtml(cleaned);
        safe = safe.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, function (_, label, url) {
            const cleanUrl = url.replace(/&amp;/g, '&');
            if (/^(https?:\/\/|\/|[a-zA-Z0-9_-]+\.php)/i.test(cleanUrl)) {
                return '<a href="' + cleanUrl + '" class="ns-ai-link">' + label + '</a>';
            }
            return label;
        });
        safe = safe.replace(/`([^`]+)`/g, '<code class="px-1 rounded bg-black text-white border border-secondary">$1</code>');
        safe = safe.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        safe = safe.replace(/(^|\s)\*([^*\n]+)\*/g, '$1<em>$2</em>');
        safe = safe.replace(/\n/g, '<br>');
        return safe;
    }

    function appendMessage(role, text, isHtml) {
        const wrap = document.createElement('div');
        wrap.className = 'ns-ai-msg ' + (role === 'user' ? 'ns-ai-msg-user' : 'ns-ai-msg-bot');
        const bubble = document.createElement('div');
        bubble.className = 'ns-ai-bubble';
        bubble.innerHTML = isHtml ? text : (role === 'user' ? escapeHtml(text).replace(/\n/g, '<br>') : formatSupportReply(text));
        wrap.appendChild(bubble);
        msgList.appendChild(wrap);
        msgList.scrollTop = msgList.scrollHeight;
        return wrap;
    }

    function removeExistingInteractiveCards() {
        msgList.querySelectorAll('.ns-ai-interactive-card').forEach(function (el) { el.remove(); });
    }

    function appendReportCategoryCard() {
        removeExistingInteractiveCards();
        const card = document.createElement('div');
        card.className = 'ns-ai-interactive-card ns-ai-cat-card';
        let btnsHtml = REPORT_CATEGORIES.map(function (c) {
            return '<button type="button" class="ns-ai-cat-btn" data-cat="' + escapeHtml(c.id) + '">'
                + '<span class="ns-ai-cat-ic"><i class="fas ' + escapeHtml(c.icon) + '"></i></span>'
                + '<span class="min-w-0 text-start">'
                + '<span class="d-block fw-bold text-white" style="font-size:12.5px;">' + escapeHtml(c.id) + '</span>'
                + '<span class="d-block text-secondary" style="font-size:10.5px;">' + escapeHtml(c.sub) + '</span>'
                + '</span>'
                + '<i class="fas fa-chevron-right ms-auto text-secondary" style="font-size:10px;"></i>'
                + '</button>';
        }).join('');

        card.innerHTML = '<div class="ns-ai-card-head"><i class="fas fa-list-check me-1"></i> Select Problem Category</div>'
            + '<div class="ns-ai-cat-grid">' + btnsHtml + '</div>';

        card.addEventListener('click', function (e) {
            const btn = e.target.closest('.ns-ai-cat-btn');
            if (!btn) return;
            const selectedCat = btn.getAttribute('data-cat');
            appendMessage('user', selectedCat, false);
            appendMessage('model', 'Got it! For your **' + selectedCat + '** issue, please fill in the details below and attach a screenshot if available — we will generate your ticket ID right away.', false);
            appendTicketUploadForm(selectedCat);
            syncSupportDomLanguage();
        });

        msgList.appendChild(card);
        msgList.scrollTop = msgList.scrollHeight;
        syncSupportDomLanguage();
    }

    function appendTicketUploadForm(category) {
        removeExistingInteractiveCards();
        const cleanCat = category || 'General Complaint';
        const card = document.createElement('div');
        card.className = 'ns-ai-interactive-card ns-ai-ticket-card';

        const guestFieldsHtml = (isLoggedIn ? '' : (
            '<div class="ns-ai-row-2">'
            + '<input type="text" name="guest_name" class="ns-ai-field" placeholder="Your Name *" required>'
            + '<input type="tel" name="guest_phone" class="ns-ai-field" placeholder="Phone (Optional)">'
            + '</div>'
        ))
        + '<input type="email" name="ticket_email" class="ns-ai-field" value="' + escapeHtml(loggedEmail) + '" placeholder="Your Email ID (for ticket updates) *" required>';

        card.innerHTML = ''
            + '<div class="ns-ai-card-head d-flex justify-content-between align-items-center">'
            + '<span><i class="fas fa-file-circle-plus me-1"></i> ' + escapeHtml(cleanCat) + '</span>'
            + '<button type="button" class="ns-ai-change-cat">Change</button>'
            + '</div>'
            + '<form class="ns-ai-ticket-form">'
            + guestFieldsHtml
            + '<input type="text" name="order_number" class="ns-ai-field" placeholder="Order No. (Optional, e.g. NS-2026...)">'
            + '<textarea name="description" rows="2" class="ns-ai-field" placeholder="Reason / Describe your problem (e.g. payment debited) *" required></textarea>'
            + '<label class="ns-ai-upload-drop">'
            + '<input type="file" name="screenshot" accept="image/jpeg,image/png,image/webp" class="d-none ns-ai-file-input">'
            + '<i class="fas fa-cloud-arrow-up me-1"></i> <span class="ns-ai-upload-label">Upload Screenshot / Proof (JPG, PNG, WebP)</span>'
            + '</label>'
            + '<div class="ns-ai-preview-box d-none">'
            + '<img src="" alt="Screenshot preview" class="ns-ai-preview-img">'
            + '<span class="ns-ai-preview-name text-truncate"></span>'
            + '<button type="button" class="ns-ai-preview-remove" title="Remove image" aria-label="Remove screenshot">&times;</button>'
            + '</div>'
            + '<div class="ns-ai-form-err text-danger small d-none"></div>'
            + '<button type="submit" class="ns-ai-ticket-submit"><i class="fas fa-paper-plane me-1"></i> Submit &amp; Generate Ticket</button>'
            + '</form>';

        const changeBtn = card.querySelector('.ns-ai-change-cat');
        changeBtn.addEventListener('click', function () {
            appendReportCategoryCard();
        });

        const fileInp = card.querySelector('.ns-ai-file-input');
        const previewBox = card.querySelector('.ns-ai-preview-box');
        const previewImg = card.querySelector('.ns-ai-preview-img');
        const previewName = card.querySelector('.ns-ai-preview-name');
        const removeFileBtn = card.querySelector('.ns-ai-preview-remove');
        const uploadLabel = card.querySelector('.ns-ai-upload-label');

        fileInp.addEventListener('change', function () {
            const file = fileInp.files && fileInp.files[0];
            if (!file) {
                previewBox.classList.add('d-none');
                uploadLabel.textContent = 'Upload Screenshot / Proof (JPG, PNG, WebP)';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
                previewImg.src = ev.target.result;
                previewName.textContent = file.name;
                previewBox.classList.remove('d-none');
                uploadLabel.textContent = 'Change Screenshot';
            };
            reader.readAsDataURL(file);
        });

        removeFileBtn.addEventListener('click', function () {
            fileInp.value = '';
            previewImg.src = '';
            previewBox.classList.add('d-none');
            uploadLabel.textContent = 'Upload Screenshot / Proof (JPG, PNG, WebP)';
        });

        const ticketForm = card.querySelector('.ns-ai-ticket-form');
        const submitBtn = card.querySelector('.ns-ai-ticket-submit');
        const errBox = card.querySelector('.ns-ai-form-err');

        ticketForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            errBox.classList.add('d-none');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Generating Ticket...';

            const buildFormBody = function (tok) {
                const fd = new FormData(ticketForm);
                fd.append('action', 'create_ticket');
                fd.append('category', cleanCat);
                fd.append('language', getActiveSupportLang());
                fd.append('csrf_token', tok);
                return { method: 'POST', body: fd };
            };

            try {
                const { data } = await callSupportEndpoint(buildFormBody);
                if (!data || !data.success) {
                    errBox.textContent = (data && (data.message || data.reply)) ? (data.message || data.reply) : 'Unable to submit ticket right now. Please try again.';
                    errBox.classList.remove('d-none');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Submit & Generate Ticket';
                    return;
                }

                card.remove();
                let confirmHtml = formatSupportReply(data.reply);
                if (data.attachment_url) {
                    confirmHtml += '<div class="mt-2"><a href="' + escapeHtml(data.attachment_url) + '" target="_blank" rel="noopener">'
                        + '<img src="' + escapeHtml(data.attachment_url) + '" alt="Ticket screenshot" class="ns-ai-sent-thumb">'
                        + '</a></div>';
                }
                appendMessage('model', confirmHtml, true);
                syncSupportDomLanguage();
                chatHistory.push({ role: 'user', text: 'Reported ' + cleanCat });
                chatHistory.push({ role: 'model', text: data.reply });
            } catch (err) {
                errBox.textContent = 'Connection timeout. Please check your internet or try again.';
                errBox.classList.remove('d-none');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane me-1"></i> Submit & Generate Ticket';
            }
        });

        msgList.appendChild(card);
        msgList.scrollTop = msgList.scrollHeight;
        syncSupportDomLanguage();
    }

    // Hydrate saved session turns
    if (Array.isArray(chatHistory) && chatHistory.length > 0) {
        chatHistory.forEach(function (item) {
            if (item && item.text) {
                appendMessage(item.role === 'user' ? 'user' : 'model', item.text, false);
            }
        });
    }

    function openChat() {
        drawer.hidden = false;
        fab.setAttribute('aria-expanded', 'true');
        syncSupportDomLanguage();
        setTimeout(function () {
            msgList.scrollTop = msgList.scrollHeight;
            input.focus();
        }, 60);
    }

    function closeChat() {
        drawer.hidden = true;
        fab.setAttribute('aria-expanded', 'false');
    }

    window.nsOpenSupportChat = openChat;

    fab.addEventListener('click', function () {
        if (drawer.hidden) openChat();
        else closeChat();
    });

    closeBtn.addEventListener('click', closeChat);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !drawer.hidden) closeChat();
    });

    clearBtn.addEventListener('click', function () {
        chatHistory = [];
        msgList.innerHTML = '';
        appendMessage('model', 'Fresh chat started! How can I help you today with cricket equipment, order tracking, or a support request?', false);
        syncSupportDomLanguage();
        input.focus();
    });

    async function sendPrompt(text) {
        const trimmed = text.trim();
        if (!trimmed) return;

        appendMessage('user', trimmed, false);
        input.value = '';
        input.disabled = true;
        sendBtn.disabled = true;

        const typingEl = appendMessage('model', '<span class="ns-ai-typing"><span></span><span></span><span></span></span>', true);

        try {
            const { data } = await callSupportEndpoint(function (tok) {
                return {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'chat',
                        message: trimmed,
                        language: getActiveSupportLang(),
                        history: chatHistory,
                        csrf_token: tok
                    })
                };
            });
            typingEl.remove();

            const reply = (data && (data.reply || data.message)) ? (data.reply || data.message) : 'We are experiencing a brief delay right now — please call or WhatsApp +91 8799793537 or +91 7678331905.';
            appendMessage('model', reply, false);

            if (data && (data.ui_action === 'show_report_categories' || data.ui_action === 'show_ticket_upload')) {
                if (data.ui_action === 'show_report_categories') appendReportCategoryCard();
                else appendTicketUploadForm(data.ui_category || 'General Complaint');
            } else {
                syncSupportDomLanguage();
            }

            if (data && data.success) {
                chatHistory.push({ role: 'user', text: trimmed });
                chatHistory.push({ role: 'model', text: reply });
                if (chatHistory.length > 16) chatHistory = chatHistory.slice(-16);
            }
        } catch (err) {
            typingEl.remove();
            appendMessage('model', 'Connection error occurred. Please call or WhatsApp us directly at +91 8799793537 or +91 7678331905.', false);
            syncSupportDomLanguage();
        } finally {
            input.disabled = false;
            sendBtn.disabled = false;
            input.focus();
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendPrompt(input.value);
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            sendPrompt(input.value);
        }
    });

    if (chipsWrap) {
        chipsWrap.addEventListener('wheel', function (e) {
            if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                e.preventDefault();
                chipsWrap.scrollLeft += e.deltaY;
            }
        }, { passive: false });

        chipsWrap.addEventListener('click', function (e) {
            const btn = e.target.closest('.ns-ai-chip');
            if (!btn) return;
            if (btn.getAttribute('data-action') === 'open-report') {
                appendMessage('user', 'I want to report a complaint / issue', false);
                appendMessage('model', 'No problem — we are here to help! Please choose the category below that matches your issue, then upload a screenshot to generate a ticket right away:', false);
                appendReportCategoryCard();
                return;
            }
            const q = btn.getAttribute('data-q') || btn.textContent;
            sendPrompt(q);
        });
    }

    window.addEventListener('ns:languageChanged', function () {
        syncSupportDomLanguage();
    });
})();
</script>
