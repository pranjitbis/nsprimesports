<?php
/**
 * NS Prime Sports - Checkout Step 1: Delivery Address
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$summary = getCartSummary();
if (empty($summary['items'])) {
    header("Location: " . base_url('cart.php'));
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'] ?? null;
$savedAddresses = [];

if ($userId) {
    $stmt = $db->prepare("SELECT * FROM user_addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC");
    $stmt->execute(['uid' => $userId]);
    $savedAddresses = $stmt->fetchAll();
}

$error = '';

// Handle Address Selection or New Address Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $selectedAddressId = $_POST['selected_address_id'] ?? 'new';

        if ($selectedAddressId !== 'new' && $userId) {
            // Use saved address
            $stmtAddr = $db->prepare("SELECT * FROM user_addresses WHERE id = :id AND user_id = :uid LIMIT 1");
            $stmtAddr->execute(['id' => (int)$selectedAddressId, 'uid' => $userId]);
            $addr = $stmtAddr->fetch();
            if ($addr) {
                $_SESSION['checkout_address'] = [
                    'full_name'      => $addr['full_name'],
                    'mobile'         => $addr['mobile'],
                    'house_building' => $addr['house_building'],
                    'street'         => $addr['street'],
                    'area'           => $addr['area'],
                    'landmark'       => $addr['landmark'],
                    'city'           => $addr['city'],
                    'state'          => $addr['state'],
                    'pincode'        => $addr['pincode'],
                    'address_type'   => $addr['address_type']
                ];
                header("Location: " . base_url('checkout/summary.php'));
                exit;
            } else {
                $error = 'Selected address could not be found.';
            }
        } else {
            // New Address Form Validation
            $fullName = trim($_POST['full_name'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $house = trim($_POST['house_building'] ?? '');
            $street = trim($_POST['street'] ?? '');
            $area = trim($_POST['area'] ?? '');
            $landmark = trim($_POST['landmark'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $state = trim($_POST['state'] ?? '');
            $pincode = trim($_POST['pincode'] ?? '');
            $saveToProfile = !empty($_POST['save_to_profile']);

            if (empty($fullName) || empty($mobile) || empty($house) || empty($street) || empty($city) || empty($state) || empty($pincode)) {
                $error = 'Please fill in all required delivery address fields.';
            } elseif (strlen($pincode) !== 6 || !ctype_digit($pincode)) {
                $error = 'Please enter a valid 6-digit Indian Postal PIN Code.';
            } else {
                $addressData = [
                    'full_name'      => $fullName,
                    'mobile'         => $mobile,
                    'house_building' => $house,
                    'street'         => $street,
                    'area'           => $area,
                    'landmark'       => $landmark,
                    'city'           => $city,
                    'state'          => $state,
                    'pincode'        => $pincode,
                    'address_type'   => $_POST['address_type'] ?? 'home'
                ];

                // If user is logged in and requested save to profile
                if ($userId && $saveToProfile) {
                    $stmtIns = $db->prepare("
                        INSERT INTO user_addresses (user_id, full_name, mobile, house_building, street, area, landmark, city, state, pincode, address_type, is_default)
                        VALUES (:uid, :fn, :mob, :house, :street, :area, :lm, :city, :st, :pin, :at, :def)
                    ");
                    $stmtIns->execute([
                        'uid'    => $userId,
                        'fn'     => $fullName,
                        'mob'    => $mobile,
                        'house'  => $house,
                        'street' => $street,
                        'area'   => $area,
                        'lm'     => $landmark,
                        'city'   => $city,
                        'st'     => $state,
                        'pin'    => $pincode,
                        'at'     => $_POST['address_type'] ?? 'home',
                        'def'    => empty($savedAddresses) ? 1 : 0
                    ]);
                }

                $_SESSION['checkout_address'] = $addressData;
                header("Location: " . base_url('checkout/summary.php'));
                exit;
            }
        }
    }
}

// Render Header & Navigation
$pageTitle = "Checkout - Delivery Address";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="py-4">
    <div class="container">
        <!-- Checkout Steps Progress Bar -->
        <?php $checkoutStep = 1; require __DIR__ . '/_stepper.php'; ?>

        <div class="row g-4 justify-content-center">
            <div class="col-lg-8">
                <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                    <h4 class="text-white fw-bold mb-4">
                        <i class="fas fa-location-dot text-ns-red me-2"></i> Step 1: Select or Add Delivery Address
                    </h4>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <?= csrf_field() ?>

                        <!-- Saved Addresses (if customer is logged in and has saved addresses) -->
                        <?php if (!empty($savedAddresses)): ?>
                            <h6 class="text-secondary text-uppercase small fw-bold mb-3">Saved Addresses</h6>
                            <div class="row g-3 mb-4">
                                <?php foreach ($savedAddresses as $idx => $addr): ?>
                                    <div class="col-md-6">
                                        <label class="p-3 bg-dark border border-ns-dark rounded-3 d-block cursor-pointer position-relative h-100" style="cursor: pointer;">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="selected_address_id" value="<?= $addr['id'] ?>" <?= $idx === 0 ? 'checked' : '' ?> onchange="toggleNewAddressForm(this)">
                                                <span class="fw-bold text-white"><?= e($addr['full_name']) ?></span>
                                                <span class="badge bg-secondary ms-2 small"><?= ucfirst($addr['address_type']) ?></span>
                                                <?php if ($addr['is_default']): ?>
                                                    <span class="badge bg-ns-red ms-1 small">Default</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mt-2 text-secondary small ps-4">
                                                <?= e($addr['house_building']) ?>, <?= e($addr['street']) ?><br>
                                                <?= e($addr['area']) ?><?= !empty($addr['landmark']) ? ', Near ' . e($addr['landmark']) : '' ?><br>
                                                <?= e($addr['city']) ?>, <?= e($addr['state']) ?> - <strong><?= e($addr['pincode']) ?></strong><br>
                                                <i class="fas fa-phone text-ns-red me-1 mt-1"></i> <?= e($addr['mobile']) ?>
                                            </div>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="radio" name="selected_address_id" id="radioNewAddress" value="new" onchange="toggleNewAddressForm(this)">
                                <label class="form-check-label text-white fw-bold" for="radioNewAddress">
                                    <i class="fas fa-plus text-ns-red me-1"></i> Deliver to a New Address
                                </label>
                            </div>
                        <?php endif; ?>

                        <!-- New Address Form Fields -->
                        <?php $showNewByDefault = empty($savedAddresses); ?>
                        <div id="newAddressSection" style="<?= !$showNewByDefault ? 'display: none;' : '' ?>">
                            <h6 class="text-white fw-bold mb-3 border-bottom border-ns-dark pb-2">
                                Enter Delivery Details
                            </h6>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">Full Recipient Name *</label>
                                    <input type="text" name="full_name" class="form-control form-control-ns" placeholder="e.g. Rahul Sharma" value="<?= e($user['full_name'] ?? '') ?>" data-req="1" <?= $showNewByDefault ? 'required' : '' ?>>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">Mobile Number (10 Digits) *</label>
                                    <input type="tel" name="mobile" class="form-control form-control-ns" placeholder="e.g. 9876543210" pattern="[0-9]{10}" value="<?= e($user['mobile'] ?? '') ?>" data-req="1" <?= $showNewByDefault ? 'required' : '' ?>>
                                </div>

                                <!-- Pincode API Verification Field -->
                                <div class="col-md-4">
                                    <label class="form-label text-secondary small fw-bold">Postal Pincode (6 Digits) *</label>
                                    <div class="input-group">
                                        <input type="text" name="pincode" id="pincodeInput" class="form-control form-control-ns" placeholder="e.g. 110001" maxlength="6" pattern="[0-9]{6}" data-req="1" <?= $showNewByDefault ? 'required' : '' ?>>
                                        <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-location-crosshairs"></i></span>
                                    </div>
                                    <div id="pincodeStatus" class="small mt-1"></div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label text-secondary small fw-bold">District / City *</label>
                                    <input type="text" name="city" id="cityInput" class="form-control form-control-ns" placeholder="City / District" data-req="1" <?= $showNewByDefault ? 'required' : '' ?>>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label text-secondary small fw-bold">State *</label>
                                    <input type="text" name="state" id="stateInput" class="form-control form-control-ns" placeholder="State" data-req="1" <?= $showNewByDefault ? 'required' : '' ?>>
                                </div>

                                <div class="col-12">
                                    <label class="form-label text-secondary small fw-bold">Flat / House No. / Building *</label>
                                    <input type="text" name="house_building" class="form-control form-control-ns" placeholder="e.g. Flat 402, Sunshine Towers" data-req="1" <?= $showNewByDefault ? 'required' : '' ?>>
                                </div>

                                <div class="col-md-8">
                                    <label class="form-label text-secondary small fw-bold">Street Address / Road *</label>
                                    <input type="text" name="street" class="form-control form-control-ns" placeholder="e.g. MG Road, Near Cricket Ground" data-req="1" <?= $showNewByDefault ? 'required' : '' ?>>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label text-secondary small fw-bold">Landmark (Optional)</label>
                                    <input type="text" name="landmark" class="form-control form-control-ns" placeholder="e.g. Near Metro Gate 2">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">Address Type</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="address_type" id="typeHome" value="home" checked>
                                            <label class="form-check-label text-white" for="typeHome">Home</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="address_type" id="typeWork" value="work">
                                            <label class="form-check-label text-white" for="typeWork">Work / Club</label>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($userId): ?>
                                    <div class="col-md-6 d-flex align-items-center">
                                        <div class="form-check mt-3">
                                            <input class="form-check-input" type="checkbox" name="save_to_profile" id="chkSaveProfile" value="1" checked>
                                            <label class="form-check-label text-secondary small" for="chkSaveProfile">
                                                Save this address to my profile for future orders
                                            </label>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top border-ns-dark">
                            <a href="<?= base_url('cart.php') ?>" class="btn btn-outline-ns">
                                <i class="fas fa-arrow-left me-1"></i> Back to Cart
                            </a>
                            <button type="submit" class="btn btn-ns-red btn-lg px-4">
                                Continue to Summary <i class="fas fa-arrow-right ms-2"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function toggleNewAddressForm(radio) {
    const section = document.getElementById('newAddressSection');
    if (!section) return;
    const isNew = !radio || radio.value === 'new';
    section.style.display = isNew ? 'block' : 'none';
    section.querySelectorAll('[data-req="1"]').forEach(function (inp) {
        inp.required = isNew;
    });
}
document.addEventListener('DOMContentLoaded', function () {
    const checkedRadio = document.querySelector('input[name="selected_address_id"]:checked');
    if (checkedRadio) {
        toggleNewAddressForm(checkedRadio);
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
