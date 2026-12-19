<?php
/**
 * Shared Category-Wise & Product-Wise Coupon Scope Selector Component & Helper
 */

if (!function_exists('parseCouponScopeFromPost')) {
    function parseCouponScopeFromPost(array $post): array {
        $scope = $post['applicable_scope'] ?? 'all';
        if (!in_array($scope, ['all', 'categories', 'products'], true)) {
            $scope = 'all';
        }
        $catIds = array_values(array_unique(array_filter(array_map('intval', (array)($post['applicable_category_ids'] ?? [])), fn($id) => $id > 0)));
        $prodIds = array_values(array_unique(array_filter(array_map('intval', (array)($post['applicable_product_ids'] ?? [])), fn($id) => $id > 0)));

        $error = '';
        if ($scope === 'categories' && empty($catIds)) {
            $error = 'Please select at least one category for a Category-Wise coupon.';
        } elseif ($scope === 'products' && empty($prodIds)) {
            $error = 'Please select at least one product for a Product-Wise coupon.';
        }

        return [
            'scope'          => $scope,
            'category_ids'   => $scope === 'categories' ? json_encode($catIds) : null,
            'product_ids'    => $scope === 'products' ? json_encode($prodIds) : null,
            'error'          => $error,
            'selected_cats'  => $catIds,
            'selected_prods' => $prodIds
        ];
    }
}

if (!function_exists('renderCouponScopeFields')) {
    function renderCouponScopeFields(PDO $db, string $couponScopeVal = 'all', array $selectedCatIds = [], array $selectedProdIds = []): void {
        $scopeCategories = $db->query("SELECT id, name, status FROM categories ORDER BY display_order ASC, name ASC")->fetchAll();
        $scopeProducts = $db->query("SELECT p.id, p.name, p.sku, p.sale_price, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
        ?>
        <div class="col-12 mt-2">
            <div class="p-3 rounded-3" style="background: #14161D; border: 1px solid rgba(255, 255, 255, 0.12);">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <label class="form-label text-white fw-bold small mb-0">
                            <i class="fas fa-bullseye text-ns-red me-1"></i> Coupon Applicability (Target Rule)
                        </label>
                        <div class="text-secondary x-small">Choose whether this coupon applies to the entire store, specific categories, or specific products.</div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <label class="d-flex align-items-center gap-2 p-2 px-3 rounded-2 border border-ns-dark bg-dark text-white small fw-semibold cursor-pointer h-100" style="cursor:pointer;">
                            <input class="form-check-input mt-0 ns-coupon-scope-radio" type="radio" name="applicable_scope" value="all" <?= $couponScopeVal === 'all' ? 'checked' : '' ?>>
                            <span><i class="fas fa-globe text-ns-red me-1"></i> All Store Products</span>
                        </label>
                    </div>
                    <div class="col-md-4">
                        <label class="d-flex align-items-center gap-2 p-2 px-3 rounded-2 border border-ns-dark bg-dark text-white small fw-semibold cursor-pointer h-100" style="cursor:pointer;">
                            <input class="form-check-input mt-0 ns-coupon-scope-radio" type="radio" name="applicable_scope" value="categories" <?= $couponScopeVal === 'categories' ? 'checked' : '' ?>>
                            <span><i class="fas fa-layer-group text-ns-red me-1"></i> Category-Wise</span>
                        </label>
                    </div>
                    <div class="col-md-4">
                        <label class="d-flex align-items-center gap-2 p-2 px-3 rounded-2 border border-ns-dark bg-dark text-white small fw-semibold cursor-pointer h-100" style="cursor:pointer;">
                            <input class="form-check-input mt-0 ns-coupon-scope-radio" type="radio" name="applicable_scope" value="products" <?= $couponScopeVal === 'products' ? 'checked' : '' ?>>
                            <span><i class="fas fa-box-open text-ns-red me-1"></i> Product-Wise</span>
                        </label>
                    </div>
                </div>

                <!-- Category-Wise Selector Panel -->
                <div id="couponScopeCategoriesBox" class="<?= $couponScopeVal === 'categories' ? '' : 'd-none' ?>">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="small fw-bold text-white">Select Eligible Categories <span class="badge bg-ns-red ms-1" id="catSelectedCount"><?= count($selectedCatIds) ?> selected</span></span>
                        <input type="text" class="form-control form-control-sm form-control-ns" id="searchCouponCategories" placeholder="Search categories..." style="max-width: 240px;">
                    </div>
                    <div class="row g-2 p-2 rounded-2 bg-dark border border-ns-dark" style="max-height: 220px; overflow-y: auto;">
                        <?php foreach ($scopeCategories as $sc): ?>
                            <?php $isChecked = in_array((int)$sc['id'], $selectedCatIds, true); ?>
                            <div class="col-md-4 col-sm-6 ns-scope-cat-item" data-search="<?= e(strtolower($sc['name'])) ?>">
                                <label class="d-flex align-items-center gap-2 p-2 rounded border border-secondary border-opacity-25 text-light small mb-0" style="cursor:pointer; background: rgba(255,255,255,0.03);">
                                    <input type="checkbox" class="form-check-input mt-0 ns-scope-cat-chk" name="applicable_category_ids[]" value="<?= (int)$sc['id'] ?>" <?= $isChecked ? 'checked' : '' ?>>
                                    <span class="text-truncate"><?= e($sc['name']) ?></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Product-Wise Selector Panel -->
                <div id="couponScopeProductsBox" class="<?= $couponScopeVal === 'products' ? '' : 'd-none' ?>">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="small fw-bold text-white">Select Eligible Products <span class="badge bg-ns-red ms-1" id="prodSelectedCount"><?= count($selectedProdIds) ?> selected</span></span>
                        <input type="text" class="form-control form-control-sm form-control-ns" id="searchCouponProducts" placeholder="Search by product name or SKU..." style="max-width: 260px;">
                    </div>
                    <div class="row g-2 p-2 rounded-2 bg-dark border border-ns-dark" style="max-height: 260px; overflow-y: auto;">
                        <?php foreach ($scopeProducts as $sp): ?>
                            <?php $isPChecked = in_array((int)$sp['id'], $selectedProdIds, true); ?>
                            <div class="col-md-6 ns-scope-prod-item" data-search="<?= e(strtolower($sp['name'] . ' ' . $sp['sku'] . ' ' . ($sp['category_name'] ?? ''))) ?>">
                                <label class="d-flex align-items-start gap-2 p-2 rounded border border-secondary border-opacity-25 text-light small mb-0 h-100" style="cursor:pointer; background: rgba(255,255,255,0.03);">
                                    <input type="checkbox" class="form-check-input mt-1 ns-scope-prod-chk flex-shrink-0" name="applicable_product_ids[]" value="<?= (int)$sp['id'] ?>" <?= $isPChecked ? 'checked' : '' ?>>
                                    <span class="min-w-0">
                                        <span class="d-block fw-semibold text-white text-truncate"><?= e($sp['name']) ?></span>
                                        <span class="x-small text-secondary"><?= e($sp['category_name'] ?? 'Product') ?> &bull; <?= e($sp['sku']) ?> &bull; <?= formatPrice($sp['sale_price']) ?></span>
                                    </span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const radios = document.querySelectorAll('.ns-coupon-scope-radio');
            const catBox = document.getElementById('couponScopeCategoriesBox');
            const prodBox = document.getElementById('couponScopeProductsBox');

            function syncScopePanels() {
                const checked = document.querySelector('.ns-coupon-scope-radio:checked');
                const val = checked ? checked.value : 'all';
                if (catBox) catBox.classList.toggle('d-none', val !== 'categories');
                if (prodBox) prodBox.classList.toggle('d-none', val !== 'products');
            }

            radios.forEach(r => r.addEventListener('change', syncScopePanels));
            syncScopePanels();

            function bindFilterAndCount(searchId, itemSel, chkSel, countId) {
                const searchEl = document.getElementById(searchId);
                const countEl = document.getElementById(countId);
                const chks = document.querySelectorAll(chkSel);

                function updateCount() {
                    if (!countEl) return;
                    const n = Array.from(chks).filter(c => c.checked).length;
                    countEl.textContent = n + ' selected';
                }
                chks.forEach(c => c.addEventListener('change', updateCount));
                updateCount();

                if (searchEl) {
                    searchEl.addEventListener('input', function () {
                        const q = this.value.trim().toLowerCase();
                        document.querySelectorAll(itemSel).forEach(el => {
                            const hay = el.getAttribute('data-search') || '';
                            el.classList.toggle('d-none', q !== '' && !hay.includes(q));
                        });
                    });
                }
            }

            bindFilterAndCount('searchCouponCategories', '.ns-scope-cat-item', '.ns-scope-cat-chk', 'catSelectedCount');
            bindFilterAndCount('searchCouponProducts', '.ns-scope-prod-item', '.ns-scope-prod-chk', 'prodSelectedCount');
        });
        </script>
        <?php
    }
}
