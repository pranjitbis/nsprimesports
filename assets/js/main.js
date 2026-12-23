/**
 * NS Prime Sports - Official Client JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Initialize Swiper Slider for Banners
    if (document.querySelector('.ns-hero-slider')) {
        new Swiper('.ns-hero-slider', {
            loop: true,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
            },
            speed: 600,
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            effect: 'slide',
        });
    }

    // 2. Initialize Independent Product Carousel Sliders
    const productSliders = [
        { selector: '.swiper-featured', prev: '.ns-nav-prev-featured', next: '.ns-nav-next-featured' },
        { selector: '.swiper-bestselling', prev: '.ns-nav-prev-bestselling', next: '.ns-nav-next-bestselling' },
        { selector: '.swiper-latest', prev: '.ns-nav-prev-latest', next: '.ns-nav-next-latest' },
        { selector: '.swiper-popular', prev: '.ns-nav-prev-popular', next: '.ns-nav-next-popular' }
    ];

    productSliders.forEach(slider => {
        const el = document.querySelector(slider.selector);
        if (!el) return;

        new Swiper(slider.selector, {
            slidesPerView: 1.3,
            spaceBetween: 16,
            grabCursor: true,
            watchOverflow: true,
            speed: 400,
            resistanceRatio: 0.85,
            navigation: {
                prevEl: slider.prev,
                nextEl: slider.next,
            },
            breakpoints: {
                576: {
                    slidesPerView: 2,
                    spaceBetween: 18,
                },
                992: {
                    slidesPerView: 3,
                    spaceBetween: 22,
                },
                1200: {
                    slidesPerView: 4,
                    spaceBetween: 24,
                }
            }
        });
    });

    // 2b. Initialize Player Reviews Carousel Slider
    if (document.querySelector('.ns-reviews-slider')) {
        new Swiper('.ns-reviews-slider', {
            slidesPerView: 1.15,
            spaceBetween: 16,
            grabCursor: true,
            watchOverflow: true,
            speed: 400,
            resistanceRatio: 0.85,
            navigation: {
                prevEl: '.ns-nav-prev-reviews',
                nextEl: '.ns-nav-next-reviews',
            },
            breakpoints: {
                576: {
                    slidesPerView: 2,
                    spaceBetween: 18,
                },
                992: {
                    slidesPerView: 3,
                    spaceBetween: 24,
                }
            }
        });
    }

    // 3. Quantity Selector Buttons
    document.querySelectorAll('.ns-qty-group').forEach(group => {
        const input = group.querySelector('.ns-qty-input');
        const btnMinus = group.querySelector('.ns-qty-minus');
        const btnPlus = group.querySelector('.ns-qty-plus');
        const max = parseInt(input.getAttribute('max')) || 99;
        const min = parseInt(input.getAttribute('min')) || 1;

        if (btnMinus && input) {
            btnMinus.addEventListener('click', () => {
                let current = parseInt(input.value) || 1;
                if (current > min) {
                    input.value = current - 1;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }

        if (btnPlus && input) {
            btnPlus.addEventListener('click', () => {
                let current = parseInt(input.value) || 1;
                if (current < max) {
                    input.value = current + 1;
                    input.dispatchEvent(new Event('change'));
                } else {
                    showToast('Max available stock reached: ' + max, 'warning');
                }
            });
        }
    });

    // 3. Product Details Image Gallery Switcher
    const mainImg = document.getElementById('mainGalleryImg');
    const thumbs = document.querySelectorAll('.ns-thumb-item');
    if (mainImg && thumbs.length > 0) {
        thumbs.forEach(thumb => {
            thumb.addEventListener('click', function () {
                thumbs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                const src = this.getAttribute('data-full-img');
                if (src) {
                    mainImg.style.opacity = '0.3';
                    setTimeout(() => {
                        mainImg.src = src;
                        mainImg.style.opacity = '1';
                    }, 150);
                }
            });
        });
    }

    // 4. AJAX Add to Cart
    document.querySelectorAll('.btn-add-to-cart').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const productId = this.getAttribute('data-product-id');
            const qtyInput = document.getElementById('productQty');
            const qty = qtyInput ? parseInt(qtyInput.value) || 1 : 1;

            const originalHtml = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Adding...';

            fetch(window.NS_BASE_URL + 'api/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'add',
                    product_id: productId,
                    quantity: qty
                })
            })
            .then(res => res.json())
            .then(data => {
                this.disabled = false;
                this.innerHTML = originalHtml;
                if (data.success) {
                    showToast(data.message || 'Added to cart!', 'success');
                    updateCartBadge(data.cart_count);
                } else {
                    showToast(data.message || 'Error adding product to cart.', 'danger');
                }
            })
            .catch(err => {
                this.disabled = false;
                this.innerHTML = originalHtml;
                showToast('Network error while adding to cart.', 'danger');
            });
        });
    });

    // 5. AJAX Buy Now Button
    const buyNowBtn = document.querySelector('.btn-buy-now');
    if (buyNowBtn) {
        buyNowBtn.addEventListener('click', function (e) {
            e.preventDefault();
            const productId = this.getAttribute('data-product-id');
            const qtyInput = document.getElementById('productQty');
            const qty = qtyInput ? parseInt(qtyInput.value) || 1 : 1;

            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Processing...';

            fetch(window.NS_BASE_URL + 'api/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'add',
                    product_id: productId,
                    quantity: qty
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = window.NS_BASE_URL + 'checkout/address.php';
                } else {
                    this.disabled = false;
                    this.innerHTML = '<i class="fas fa-bolt me-1"></i> Buy Now';
                    showToast(data.message, 'danger');
                }
            })
            .catch(() => {
                this.disabled = false;
                this.innerHTML = '<i class="fas fa-bolt me-1"></i> Buy Now';
                showToast('Failed to proceed to checkout.', 'danger');
            });
        });
    }

    // 6. Postal Pincode Verification Integration (Auto-fills District/City & State)
    const pincodeInput = document.getElementById('pincodeInput');
    const cityInput = document.getElementById('cityInput');
    const stateInput = document.getElementById('stateInput');
    const pincodeStatus = document.getElementById('pincodeStatus');

    if (pincodeInput) {
        let lastFetchedPin = '';

        const lookupPincode = function (pin, isInitialLoad = false) {
            if (pincodeStatus) {
                pincodeStatus.innerHTML = '<span class="text-info"><i class="fas fa-spinner fa-spin me-1"></i> Detecting District & State...</span>';
            }

            const localApi = (window.location.pathname.includes('/user/') || window.location.pathname.includes('/checkout/'))
                ? '../api/pincode.php?pincode=' + encodeURIComponent(pin)
                : 'api/pincode.php?pincode=' + encodeURIComponent(pin);

            fetch(localApi)
                .then(res => res.json())
                .catch(() => fetch('https://api.postalpincode.in/pincode/' + pin).then(r => r.json()))
                .then(data => {
                    if (data && data[0] && data[0].Status === 'Success') {
                        const offices = data[0].PostOffice;
                        if (offices && offices.length > 0) {
                            const primary = offices.find(o => o.DeliveryStatus === 'Delivery') || offices[0];
                            const detectedCity = (primary.District || primary.Division || (primary.Block && primary.Block !== 'NA' ? primary.Block : '') || '').trim();
                            const detectedState = (primary.State || '').trim();

                            if (cityInput && (!isInitialLoad || !cityInput.value.trim())) {
                                cityInput.value = detectedCity;
                            }
                            if (stateInput && (!isInitialLoad || !stateInput.value.trim())) {
                                stateInput.value = detectedState;
                            }

                            if (pincodeStatus) {
                                pincodeStatus.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i> Verified: ' + detectedCity + ', ' + detectedState + '</span>';
                            }
                            return;
                        }
                    }
                    if (pincodeStatus) {
                        pincodeStatus.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle me-1"></i> Invalid or unserviceable pincode.</span>';
                    }
                })
                .catch(() => {
                    if (pincodeStatus) {
                        pincodeStatus.innerHTML = '<span class="text-warning"><i class="fas fa-info-circle me-1"></i> Verification service unavailable. Please enter details manually.</span>';
                    }
                });
        };

        pincodeInput.addEventListener('input', function () {
            const pin = this.value.trim();
            if (pin.length === 6 && /^\d+$/.test(pin)) {
                if (pin !== lastFetchedPin) {
                    lastFetchedPin = pin;
                    lookupPincode(pin, false);
                }
            } else {
                lastFetchedPin = '';
                if (pin.length > 0 && pin.length < 6) {
                    if (pincodeStatus) {
                        pincodeStatus.innerHTML = '<span class="text-muted"><i class="fas fa-info-circle me-1"></i> Enter a 6-digit Indian PIN code</span>';
                    }
                } else if (pincodeStatus) {
                    pincodeStatus.innerHTML = '';
                }
            }
        });

        // Trigger gently on edit page load if 6 digits already present
        if (pincodeInput.value && pincodeInput.value.trim().length === 6 && /^\d+$/.test(pincodeInput.value.trim())) {
            lastFetchedPin = pincodeInput.value.trim();
            lookupPincode(lastFetchedPin, true);
        }
    }
});

/**
 * Toast Notification System
 */
function showToast(message, type = 'info') {
    let container = document.getElementById('nsToastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'nsToastContainer';
        container.style.position = 'fixed';
        container.style.top = '25px';
        container.style.right = '25px';
        container.style.zIndex = '9999';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    const bgClass = type === 'success' ? 'bg-success text-white' : 
                   type === 'danger' ? 'bg-danger text-white' : 
                   type === 'warning' ? 'bg-warning text-dark' : 'bg-dark text-white border border-secondary';

    const icon = type === 'success' ? 'fa-check-circle' :
                 type === 'danger' ? 'fa-exclamation-circle' :
                 type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';

    toast.className = `toast align-items-center ${bgClass} border-0 show shadow-lg mb-2`;
    toast.role = 'alert';
    toast.innerHTML = `
        <div class="d-flex p-2">
            <div class="toast-body d-flex align-items-center">
                <i class="fas ${icon} me-2 fs-5"></i>
                <div style="font-size:14px;font-weight:500;">${message}</div>
            </div>
            <button type="button" class="btn-close ${type !== 'warning' ? 'btn-close-white' : ''} me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;

    container.appendChild(toast);
    setTimeout(() => {
        toast.remove();
    }, 4000);
}

/**
 * Update Cart Badge Live
 */
function updateCartBadge(count) {
    const badges = document.querySelectorAll('.ns-cart-badge');
    badges.forEach(b => {
        b.textContent = count;
        b.classList.add('animate__animated', 'animate__pulse');
        setTimeout(() => b.classList.remove('animate__animated', 'animate__pulse'), 600);
    });
}

/**
 * Universal High-Definition Lightbox Modal
 * Allows enlarging any customer review photo or product gallery image on click
 */
function ensureNsLightbox() {
    let lb = document.getElementById('nsUniversalLightbox');
    if (!lb) {
        lb = document.createElement('div');
        lb.id = 'nsUniversalLightbox';
        lb.className = 'ns-lightbox-backdrop';
        lb.setAttribute('onclick', 'closeNsLightbox(event)');
        lb.innerHTML = `
            <div class="ns-lightbox-container" onclick="event.stopPropagation()">
                <button type="button" class="ns-lightbox-close" onclick="closeNsLightbox()" aria-label="Close image">
                    <i class="fas fa-xmark"></i>
                </button>
                <div class="ns-lightbox-image-box">
                    <img id="nsLightboxImg" class="ns-lightbox-img" src="" alt="Enlarged View">
                </div>
                <div id="nsLightboxCaption" class="ns-lightbox-caption"></div>
            </div>
        `;
        document.body.appendChild(lb);
    }
    return lb;
}

window.openNsLightbox = function(src, caption = '') {
    if (!src) return;
    const lb = ensureNsLightbox();
    const img = document.getElementById('nsLightboxImg');
    const cap = document.getElementById('nsLightboxCaption');
    
    if (img) img.src = src;
    if (cap) {
        if (caption) {
            cap.textContent = caption;
            cap.style.display = 'inline-block';
        } else {
            cap.style.display = 'none';
        }
    }
    
    // Smooth activation
    requestAnimationFrame(() => {
        lb.classList.add('active');
        document.body.style.overflow = 'hidden';
    });
};

window.closeNsLightbox = function(event) {
    if (event && event.target && event.target.closest('.ns-lightbox-image-box')) {
        return; // Don't close if user clicked inside the image
    }
    const lb = document.getElementById('nsUniversalLightbox');
    if (lb) {
        lb.classList.remove('active');
        document.body.style.overflow = '';
    }
};

// Close on Escape Key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        window.closeNsLightbox();
    }
});

/* ==========================================================================
   Multi-Language Translator System (Google Translate + Same-Origin DOM Fallback)
   Supports: English (en), Hindi (hi), Marathi (mr), Tamil (ta), Telugu (te), Punjabi (pa)
   ========================================================================== */

const NS_LANGUAGES = {
    'en': { name: 'English', native: 'English', short: 'EN', flag: '🇬🇧' },
    'hi': { name: 'Hindi', native: 'हिन्दी', short: 'HI', flag: '🇮🇳' },
    'mr': { name: 'Marathi', native: 'मराठी', short: 'MR', flag: '🇮🇳' },
    'ta': { name: 'Tamil', native: 'தமிழ்', short: 'TA', flag: '🇮🇳' },
    'te': { name: 'Telugu', native: 'తెలుగు', short: 'TE', flag: '🇮🇳' },
    'pa': { name: 'Punjabi', native: 'ਪੰਜਾਬੀ', short: 'PA', flag: '🇮🇳' }
};

const nsOriginalTextMap = new WeakMap();
const nsTranslatedNodes = new Set();
let nsDomTranslationSeq = 0;

function getNsCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(';').shift();
    return null;
}

function setGoogTransCookie(langCode) {
    const host = window.location.hostname;
    const isIpOrLocal = /^(\d{1,3}\.){3}\d{1,3}$/.test(host) || host === 'localhost';
    document.cookie = "googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
    if (!isIpOrLocal) {
        document.cookie = "googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=" + host + ";";
    }
    if (langCode && langCode !== 'en') {
        document.cookie = "googtrans=/en/" + langCode + "; path=/;";
        if (!isIpOrLocal) {
            document.cookie = "googtrans=/en/" + langCode + "; path=/; domain=" + host + ";";
        }
    }
}

function getActiveLanguage() {
    const saved = localStorage.getItem('ns_active_lang');
    if (saved && NS_LANGUAGES[saved]) {
        return saved;
    }
    const transCookie = getNsCookie('googtrans');
    if (transCookie) {
        const match = transCookie.match(/\/en\/([a-z]{2})/i);
        if (match && match[1] && NS_LANGUAGES[match[1]]) {
            return match[1];
        }
    }
    return 'en';
}

function updateLanguageUI(langCode) {
    if (!NS_LANGUAGES[langCode]) langCode = 'en';
    const lang = NS_LANGUAGES[langCode];

    const labelEl = document.getElementById('nsCurrentLangText');
    const badgeEl = document.getElementById('nsCurrentLangBadge');
    if (labelEl) labelEl.textContent = lang.native;
    if (badgeEl) badgeEl.textContent = lang.short;

    document.querySelectorAll('.ns-lang-check').forEach(check => {
        if (check.getAttribute('data-lang') === langCode) {
            check.classList.remove('d-none');
        } else {
            check.classList.add('d-none');
        }
    });

    document.querySelectorAll('.ns-lang-item').forEach(item => {
        const check = item.querySelector('.ns-lang-check');
        if (check && check.getAttribute('data-lang') === langCode) {
            item.classList.add('active');
        } else {
            item.classList.remove('active');
        }
    });

    document.querySelectorAll('.ns-mob-lang-btn').forEach(btn => {
        if (btn.getAttribute('data-lang') === langCode) {
            btn.classList.add('active', 'btn-ns-red');
            btn.classList.remove('btn-outline-ns');
        } else {
            btn.classList.remove('active', 'btn-ns-red');
            btn.classList.add('btn-outline-ns');
        }
    });
}

function restoreNsOriginalDomText() {
    nsTranslatedNodes.forEach(node => {
        if (nsOriginalTextMap.has(node)) {
            node.nodeValue = nsOriginalTextMap.get(node);
        }
    });
}

function collectTranslatableNodes() {
    const nodes = [];
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
        acceptNode: function(node) {
            const parent = node.parentElement;
            if (!parent) return NodeFilter.FILTER_REJECT;
            const tag = parent.tagName;
            if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'TEXTAREA' || tag === 'CODE' || tag === 'PRE') {
                return NodeFilter.FILTER_REJECT;
            }
            if (parent.closest('.notranslate, #google_translate_element, .skiptranslate')) {
                return NodeFilter.FILTER_REJECT;
            }
            const raw = nsOriginalTextMap.has(node) ? nsOriginalTextMap.get(node) : node.nodeValue;
            const trimmed = (raw || '').trim();
            if (!trimmed || trimmed.length < 2) return NodeFilter.FILTER_REJECT;
            // Skip pure numbers, symbols, currency values, punctuation
            if (/^[\d\s₹$€£%.,:/+\-()|•&@#!?*]+$/.test(trimmed)) {
                return NodeFilter.FILTER_REJECT;
            }
            return NodeFilter.FILTER_ACCEPT;
        }
    });
    let current;
    while ((current = walker.nextNode())) {
        if (!nsOriginalTextMap.has(current)) {
            nsOriginalTextMap.set(current, current.nodeValue);
            nsTranslatedNodes.add(current);
        }
        nodes.push(current);
    }
    return nodes;
}

async function nsRunDomTranslation(langCode) {
    if (!langCode || langCode === 'en') {
        restoreNsOriginalDomText();
        return true;
    }

    const seq = ++nsDomTranslationSeq;
    const nodes = collectTranslatableNodes();
    if (!nodes.length) return false;

    const uniqueTexts = [];
    const seen = new Set();
    nodes.forEach(n => {
        const orig = nsOriginalTextMap.get(n);
        const trimmed = (orig || '').trim();
        if (trimmed && !seen.has(trimmed)) {
            seen.add(trimmed);
            uniqueTexts.push(trimmed);
        }
    });

    if (!uniqueTexts.length) return false;

    try {
        const base = (window.NS_BASE_URL || '/');
        const res = await fetch(base + 'api/translate.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ target: langCode, texts: uniqueTexts })
        });
        const data = await res.json();
        if (seq !== nsDomTranslationSeq) return false;
        if (!data || !data.success || !data.translations) return false;

        const map = data.translations;
        nodes.forEach(n => {
            const orig = nsOriginalTextMap.get(n);
            const trimmed = (orig || '').trim();
            if (trimmed && map[trimmed]) {
                const leading = orig.match(/^\s*/)[0];
                const trailing = orig.match(/\s*$/)[0];
                n.nodeValue = leading + map[trimmed] + trailing;
            }
        });
        return true;
    } catch (e) {
        return false;
    }
}

window.nsGetActiveLanguage = getActiveLanguage;
window.nsTranslateSupportNow = function (lang) {
    const target = lang || getActiveLanguage();
    if (!target || target === 'en') return;
    if (document.documentElement.classList.contains('translated-ltr')) return;
    nsRunDomTranslation(target);
};

window.changeAppLanguage = function(langCode, langName) {
    if (!NS_LANGUAGES[langCode]) langCode = 'en';

    localStorage.setItem('ns_active_lang', langCode);
    setGoogTransCookie(langCode);
    updateLanguageUI(langCode);

    if (langCode === 'en') {
        restoreNsOriginalDomText();
        window.dispatchEvent(new CustomEvent('ns:languageChanged', { detail: { lang: 'en' } }));
        if (document.documentElement.classList.contains('translated-ltr') || document.querySelector('font[style], .goog-te-combo')?.value) {
            setTimeout(() => window.location.reload(), 120);
        }
        return;
    }

    // Attempt Google Translate Widget first
    let triggeredWidget = false;
    const combo = document.querySelector('.goog-te-combo');
    if (combo && combo.options && combo.options.length > 0) {
        combo.value = langCode;
        combo.dispatchEvent(new Event('change', { bubbles: true }));
        triggeredWidget = true;
    }

    // Always verify translation took effect; if widget was blocked/slow/absent, run reliable DOM translator
    const delayMs = triggeredWidget ? 1100 : 150;
    setTimeout(() => {
        if (getActiveLanguage() !== langCode) return;
        const gtActive = document.documentElement.classList.contains('translated-ltr') &&
                         document.querySelector('.goog-te-combo')?.value === langCode;
        if (!gtActive) {
            nsRunDomTranslation(langCode).finally(() => {
                window.dispatchEvent(new CustomEvent('ns:languageChanged', { detail: { lang: langCode } }));
            });
        } else {
            window.dispatchEvent(new CustomEvent('ns:languageChanged', { detail: { lang: langCode } }));
        }
    }, delayMs);
};

// Initialize language + Category Menu Slider + Mobile Hamburger X Toggle on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    // 1. Mobile Hamburger Icon Swap (Bars <-> X Close)
    const mobileCollapse = document.getElementById('nsMobileCollapsible');
    const mobileIcon = document.getElementById('nsMobileNavIcon');
    if (mobileCollapse && mobileIcon) {
        mobileCollapse.addEventListener('show.bs.collapse', function () {
            mobileIcon.classList.remove('fa-bars');
            mobileIcon.classList.add('fa-xmark', 'text-ns-red');
        });
        mobileCollapse.addEventListener('hide.bs.collapse', function () {
            mobileIcon.classList.remove('fa-xmark', 'text-ns-red');
            mobileIcon.classList.add('fa-bars');
        });
    }

    // 2. Category Menu Bar Horizontal Slider (Mouse Drag + Finger Touch Swipe + Right-Side Arrows)
    const subSlider = document.getElementById('nsSubnavSlider');
    const subControls = document.getElementById('nsSubnavControls');
    const subPrev = document.getElementById('nsSubnavPrev');
    const subNext = document.getElementById('nsSubnavNext');
    if (subSlider) {
        let isDown = false;
        let startX = 0;
        let startScroll = 0;
        let hasDragged = false;

        const updateArrows = () => {
            if (!subControls || !subPrev || !subNext) return;
            const maxScroll = subSlider.scrollWidth - subSlider.clientWidth;
            if (maxScroll <= 4) {
                subControls.classList.add('d-none');
                return;
            }
            subControls.classList.remove('d-none');
            subPrev.disabled = (subSlider.scrollLeft <= 2);
            subNext.disabled = (subSlider.scrollLeft >= maxScroll - 2);
        };

        subSlider.addEventListener('mousedown', (e) => {
            if (e.button !== 0) return;
            isDown = true;
            hasDragged = false;
            startX = e.pageX;
            startScroll = subSlider.scrollLeft;
            subSlider.classList.add('is-dragging');
        });

        window.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            const dx = e.pageX - startX;
            if (Math.abs(dx) > 5) {
                hasDragged = true;
            }
            if (hasDragged) {
                e.preventDefault();
                subSlider.scrollLeft = startScroll - dx * 1.15;
            }
        });

        window.addEventListener('mouseup', () => {
            if (!isDown) return;
            isDown = false;
            subSlider.classList.remove('is-dragging');
            setTimeout(() => { hasDragged = false; }, 50);
        });

        subSlider.addEventListener('click', (e) => {
            if (hasDragged) {
                e.preventDefault();
                e.stopPropagation();
                hasDragged = false;
            }
        }, true);

        subSlider.addEventListener('scroll', updateArrows, { passive: true });
        window.addEventListener('resize', updateArrows);
        window.addEventListener('load', updateArrows);

        if (subPrev) {
            subPrev.addEventListener('click', () => {
                subSlider.scrollBy({ left: -240, behavior: 'smooth' });
            });
        }
        if (subNext) {
            subNext.addEventListener('click', () => {
                subSlider.scrollBy({ left: 240, behavior: 'smooth' });
            });
        }

        // Keep active category centered/visible on load
        const activeLink = subSlider.querySelector('.ns-subnav-link.active');
        if (activeLink && activeLink.offsetLeft > subSlider.clientWidth * 0.65) {
            subSlider.scrollLeft = activeLink.offsetLeft - 80;
        }
        updateArrows();
    }

    const activeLang = getActiveLanguage();
    updateLanguageUI(activeLang);

    if (activeLang !== 'en') {
        setGoogTransCookie(activeLang);
        let attempts = 0;
        const interval = setInterval(() => {
            attempts++;
            const combo = document.querySelector('.goog-te-combo');
            if (combo && combo.options && combo.options.length > 0) {
                if (combo.value !== activeLang) {
                    combo.value = activeLang;
                    combo.dispatchEvent(new Event('change', { bubbles: true }));
                }
                clearInterval(interval);
                // Verify widget actually translated DOM, otherwise run DOM fallback
                setTimeout(() => {
                    if (getActiveLanguage() === activeLang && !document.documentElement.classList.contains('translated-ltr')) {
                        nsRunDomTranslation(activeLang);
                    }
                }, 1000);
            } else if (attempts >= 8) {
                clearInterval(interval);
                nsRunDomTranslation(activeLang);
            }
        }, 180);
    }
});


