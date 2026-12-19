<?php
/**
 * Shared Product Regular Price, Offer % OFF & Sale Price Calculator Component
 */

if (!function_exists('resolveProductOfferPricing')) {
    function resolveProductOfferPricing(array $post): array {
        $reg = round((float)($post['regular_price'] ?? 0), 2);
        $sale = round((float)($post['sale_price'] ?? 0), 2);
        $rawOffer = trim((string)($post['offer_discount_percent'] ?? ''));

        if ($reg > 0 && $sale <= 0 && $rawOffer !== '') {
            $pct = max(0.0, min(99.99, (float)$rawOffer));
            $sale = round($reg * (1 - ($pct / 100.0)), 2);
        }

        return [
            'regular_price' => $reg,
            'sale_price'    => $sale
        ];
    }
}

if (!function_exists('renderProductPricingFields')) {
    function renderProductPricingFields(float $pRegVal = 0.0, float $pSaleVal = 0.0): void {
        $pOfferPctVal = ($pRegVal > 0 && $pSaleVal > 0 && $pSaleVal <= $pRegVal)
            ? round((($pRegVal - $pSaleVal) / $pRegVal) * 100, 2)
            : 0;
        ?>
        <div class="col-md-4">
            <label class="form-label text-secondary small fw-bold" for="nsRegPrice">Regular / MRP Price (₹) *</label>
            <input type="number" step="0.01" min="0.01" name="regular_price" id="nsRegPrice" class="form-control form-control-ns" placeholder="18999.00" value="<?= $pRegVal > 0 ? e((string)$pRegVal) : '' ?>" required>
        </div>

        <div class="col-md-4">
            <label class="form-label text-secondary small fw-bold" for="nsOfferPct">
                Offer Discount (% OFF)
            </label>
            <div class="input-group">
                <input type="number" step="0.01" min="0" max="99.99" name="offer_discount_percent" id="nsOfferPct" class="form-control form-control-ns fw-bold text-white" placeholder="e.g. 25" value="<?= $pRegVal > 0 ? e((string)$pOfferPctVal) : '' ?>">
                <span class="input-group-text bg-dark border-ns-dark text-ns-red fw-bold">% OFF</span>
            </div>
            <div class="d-flex flex-wrap gap-1 mt-1">
                <?php foreach ([0, 10, 15, 20, 25, 30, 40, 50] as $preset): ?>
                    <button type="button" class="badge bg-dark border border-secondary text-light px-2 py-1 ns-offer-preset-btn" data-pct="<?= $preset ?>" style="cursor:pointer; font-size: 10.5px;">
                        <?= $preset ?>%
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-md-4">
            <label class="form-label text-secondary small fw-bold" for="nsSalePrice">Sale / Offer Price (₹) *</label>
            <input type="number" step="0.01" min="0.01" name="sale_price" id="nsSalePrice" class="form-control form-control-ns fw-bold text-white" placeholder="14999.00" value="<?= $pSaleVal > 0 ? e((string)$pSaleVal) : '' ?>" required>
            <div class="mt-1 small" id="nsOfferPreviewChip"></div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const regEl = document.getElementById('nsRegPrice');
            const pctEl = document.getElementById('nsOfferPct');
            const saleEl = document.getElementById('nsSalePrice');
            const previewEl = document.getElementById('nsOfferPreviewChip');
            if (!regEl || !pctEl || !saleEl) return;

            function updatePreview() {
                if (!previewEl) return;
                const reg = parseFloat(regEl.value) || 0;
                const sale = parseFloat(saleEl.value) || 0;
                if (reg > 0 && sale > 0 && sale < reg) {
                    const pct = Math.round(((reg - sale) / reg) * 100);
                    const save = (reg - sale).toFixed(2);
                    previewEl.innerHTML = '<span class="badge bg-ns-red me-1">' + pct + '% OFF</span><span class="text-secondary" style="font-size:11.5px;">Customer saves ₹' + save + '</span>';
                } else if (reg > 0 && sale >= reg) {
                    previewEl.innerHTML = '<span class="text-secondary" style="font-size:11.5px;">No discount offer (Full MRP)</span>';
                } else {
                    previewEl.innerHTML = '<span class="text-secondary" style="font-size:11.5px;">Enter MRP &amp; % OFF or Sale Price</span>';
                }
            }

            function applyOfferPct() {
                const reg = parseFloat(regEl.value) || 0;
                let pct = parseFloat(pctEl.value);
                if (isNaN(pct) || reg <= 0) {
                    updatePreview();
                    return;
                }
                pct = Math.max(0, Math.min(99.99, pct));
                const sale = Math.max(0.01, reg * (1 - pct / 100));
                saleEl.value = sale.toFixed(2);
                updatePreview();
            }

            function syncPctFromSale() {
                const reg = parseFloat(regEl.value) || 0;
                const sale = parseFloat(saleEl.value) || 0;
                if (reg > 0 && sale > 0 && sale <= reg) {
                    const pct = ((reg - sale) / reg) * 100;
                    pctEl.value = pct.toFixed(2).replace(/\.00$/, '');
                } else if (sale > reg) {
                    pctEl.value = '0';
                }
                updatePreview();
            }

            regEl.addEventListener('input', function () {
                if (pctEl.value !== '') applyOfferPct();
                else updatePreview();
            });
            pctEl.addEventListener('input', applyOfferPct);
            saleEl.addEventListener('input', syncPctFromSale);

            document.querySelectorAll('.ns-offer-preset-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    pctEl.value = this.getAttribute('data-pct');
                    applyOfferPct();
                });
            });

            updatePreview();
        });
        </script>
        <?php
    }
}
