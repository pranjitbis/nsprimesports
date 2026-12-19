<?php
/**
 * NS Prime Sports - Customer My Addresses Management
 */
$pageTitle = "My Addresses";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

requireUserLogin();
$user = getLoggedInUser();
$db = getDB();

$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);
$error = '';

// Handle Delete
if ($action === 'delete' && $editId > 0) {
    if (verify_csrf_token($_GET['csrf_token'] ?? '')) {
        $stmtDel = $db->prepare("DELETE FROM user_addresses WHERE id = :id AND user_id = :uid");
        $stmtDel->execute(['id' => $editId, 'uid' => $user['id']]);
        setFlash('success', 'Address deleted successfully.');
    }
    header("Location: " . base_url('user/addresses.php'));
    exit;
}

// Handle Set Default
if ($action === 'set_default' && $editId > 0) {
    if (verify_csrf_token($_GET['csrf_token'] ?? '')) {
        $db->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = :uid")->execute(['uid' => $user['id']]);
        $db->prepare("UPDATE user_addresses SET is_default = 1 WHERE id = :id AND user_id = :uid")->execute(['id' => $editId, 'uid' => $user['id']]);
        setFlash('success', 'Default delivery address updated.');
    }
    header("Location: " . base_url('user/addresses.php'));
    exit;
}

// Handle Add / Edit Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $house = trim($_POST['house_building'] ?? '');
        $street = trim($_POST['street'] ?? '');
        $area = trim($_POST['area'] ?? '');
        $landmark = trim($_POST['landmark'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $pincode = trim($_POST['pincode'] ?? '');
        $addrType = $_POST['address_type'] ?? 'home';
        $isDefault = !empty($_POST['is_default']) ? 1 : 0;

        if (empty($fullName) || empty($mobile) || empty($house) || empty($street) || empty($city) || empty($state) || empty($pincode)) {
            $error = 'Please fill in all mandatory address fields.';
        } elseif (strlen($pincode) !== 6 || !ctype_digit($pincode)) {
            $error = 'Please enter a valid 6-digit Indian PIN Code.';
        } else {
            if ($isDefault) {
                $db->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = :uid")->execute(['uid' => $user['id']]);
            }

            if ($editId > 0) {
                // Update
                $stmtUp = $db->prepare("
                    UPDATE user_addresses 
                    SET full_name = :fn, mobile = :mob, house_building = :house, street = :st,
                        area = :ar, landmark = :lm, city = :ct, state = :sta, pincode = :pin,
                        address_type = :at, is_default = :def
                    WHERE id = :id AND user_id = :uid
                ");
                $stmtUp->execute([
                    'fn' => $fullName, 'mob' => $mobile, 'house' => $house, 'st' => $street,
                    'ar' => $area, 'lm' => $landmark, 'ct' => $city, 'sta' => $state, 'pin' => $pincode,
                    'at' => $addrType, 'def' => $isDefault, 'id' => $editId, 'uid' => $user['id']
                ]);
                setFlash('success', 'Address updated successfully.');
            } else {
                // Insert
                $stmtIns = $db->prepare("
                    INSERT INTO user_addresses (user_id, full_name, mobile, house_building, street, area, landmark, city, state, pincode, address_type, is_default)
                    VALUES (:uid, :fn, :mob, :house, :st, :ar, :lm, :ct, :sta, :pin, :at, :def)
                ");
                $stmtIns->execute([
                    'uid' => $user['id'], 'fn' => $fullName, 'mob' => $mobile, 'house' => $house,
                    'st' => $street, 'ar' => $area, 'lm' => $landmark, 'ct' => $city, 'sta' => $state,
                    'pin' => $pincode, 'at' => $addrType, 'def' => $isDefault
                ]);
                setFlash('success', 'New delivery address added successfully.');
            }
            header("Location: " . base_url('user/addresses.php'));
            exit;
        }
    }
}

// Fetch edit address if editing
$editAddr = null;
if ($action === 'edit' && $editId > 0) {
    $stmtE = $db->prepare("SELECT * FROM user_addresses WHERE id = :id AND user_id = :uid LIMIT 1");
    $stmtE->execute(['id' => $editId, 'uid' => $user['id']]);
    $editAddr = $stmtE->fetch();
}

// Fetch all addresses
$addresses = $db->prepare("SELECT * FROM user_addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC");
$addresses->execute(['uid' => $user['id']]);
$addresses = $addresses->fetchAll();
?>

<main class="py-4">
    <div class="container-fluid px-3 px-md-4 px-xl-5">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-secondary text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('user/dashboard.php') ?>" class="text-secondary text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active text-ns-red" aria-current="page">My Addresses</li>
            </ol>
        </nav>

        <?= displayFlash() ?>

        <div class="row g-4">
            <!-- Left Sidebar -->
            <div class="col-lg-3 col-xl-3 col-xxl-2">
                <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
            </div>

            <!-- Right Address Content -->
            <div class="col-lg-9 col-xl-9 col-xxl-10">
                <?php if ($action === 'add' || $action === 'edit'): ?>
                    <!-- Add / Edit Address Form -->
                    <div class="bg-ns-card border-ns-dark rounded-3 p-4 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="text-white fw-bold mb-0">
                                <i class="fas fa-map-location-dot text-ns-red me-2"></i>
                                <?= $action === 'edit' ? 'Edit Delivery Address' : 'Add New Delivery Address' ?>
                            </h4>
                            <a href="<?= base_url('user/addresses.php') ?>" class="btn btn-outline-ns btn-sm">
                                <i class="fas fa-arrow-left me-1"></i> Cancel
                            </a>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= e($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">Full Name *</label>
                                    <input type="text" name="full_name" class="form-control form-control-ns" value="<?= e($editAddr['full_name'] ?? $user['full_name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">Mobile Number *</label>
                                    <input type="tel" name="mobile" class="form-control form-control-ns" pattern="[0-9]{10}" value="<?= e($editAddr['mobile'] ?? $user['mobile']) ?>" required>
                                </div>

                                <!-- Pincode API Integration -->
                                <div class="col-md-4">
                                    <label class="form-label text-secondary small fw-bold">Pincode (6 Digits) *</label>
                                    <div class="input-group">
                                        <input type="text" name="pincode" id="pincodeInput" class="form-control form-control-ns" maxlength="6" pattern="[0-9]{6}" value="<?= e($editAddr['pincode'] ?? '') ?>" required>
                                        <span class="input-group-text bg-dark border-ns-dark text-secondary"><i class="fas fa-location-crosshairs"></i></span>
                                    </div>
                                    <div id="pincodeStatus" class="small mt-1"></div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label text-secondary small fw-bold">District / City *</label>
                                    <input type="text" name="city" id="cityInput" class="form-control form-control-ns" value="<?= e($editAddr['city'] ?? '') ?>" required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label text-secondary small fw-bold">State *</label>
                                    <input type="text" name="state" id="stateInput" class="form-control form-control-ns" value="<?= e($editAddr['state'] ?? '') ?>" required>
                                </div>

                                <div class="col-12">
                                    <label class="form-label text-secondary small fw-bold">Flat / House No. / Building *</label>
                                    <input type="text" name="house_building" class="form-control form-control-ns" value="<?= e($editAddr['house_building'] ?? '') ?>" required>
                                </div>

                                <div class="col-md-8">
                                    <label class="form-label text-secondary small fw-bold">Street Address / Road *</label>
                                    <input type="text" name="street" class="form-control form-control-ns" value="<?= e($editAddr['street'] ?? '') ?>" required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label text-secondary small fw-bold">Landmark</label>
                                    <input type="text" name="landmark" class="form-control form-control-ns" value="<?= e($editAddr['landmark'] ?? '') ?>">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label text-secondary small fw-bold">Address Type</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="address_type" id="typeHome" value="home" <?= empty($editAddr) || $editAddr['address_type'] === 'home' ? 'checked' : '' ?>>
                                            <label class="form-check-label text-white" for="typeHome">Home</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="address_type" id="typeWork" value="work" <?= isset($editAddr) && $editAddr['address_type'] === 'work' ? 'checked' : '' ?>>
                                            <label class="form-check-label text-white" for="typeWork">Work / Club</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6 d-flex align-items-center">
                                    <div class="form-check mt-3">
                                        <input class="form-check-input" type="checkbox" name="is_default" id="chkDef" value="1" <?= !empty($editAddr['is_default']) || empty($addresses) ? 'checked' : '' ?>>
                                        <label class="form-check-label text-secondary small" for="chkDef">
                                            Make this my primary / default delivery address
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-top border-ns-dark d-flex justify-content-end gap-2">
                                <a href="<?= base_url('user/addresses.php') ?>" class="btn btn-outline-ns">Cancel</a>
                                <button type="submit" class="btn btn-ns-red px-4">
                                    <i class="fas fa-floppy-disk me-1"></i> Save Address
                                </button>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- List Saved Addresses -->
                    <div class="bg-ns-card border-ns-dark rounded-3 p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h4 class="text-white fw-bold mb-1"><i class="fas fa-map-location-dot text-ns-red me-2"></i> Saved Addresses</h4>
                                <span class="text-secondary small">Manage your shipping and delivery destinations</span>
                            </div>
                            <a href="<?= base_url('user/addresses.php?action=add') ?>" class="btn btn-ns-red btn-sm">
                                <i class="fas fa-plus me-1"></i> Add New Address
                            </a>
                        </div>

                        <?php if (!empty($addresses)): ?>
                            <div class="row g-3">
                                <?php foreach ($addresses as $addr): ?>
                                    <div class="col-md-6">
                                        <div class="p-3 bg-dark border border-ns-dark rounded-3 h-100 d-flex flex-column">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <span class="fw-bold text-white fs-6"><?= e($addr['full_name']) ?></span>
                                                    <span class="badge bg-secondary ms-1 small"><?= ucfirst($addr['address_type']) ?></span>
                                                    <?php if ($addr['is_default']): ?>
                                                        <span class="badge bg-ns-red ms-1 small">Default</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-link text-secondary p-0" type="button" data-bs-toggle="dropdown">
                                                        <i class="fas fa-ellipsis-vertical"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end bg-ns-card border-ns-dark py-1">
                                                        <?php if (!$addr['is_default']): ?>
                                                            <li><a class="dropdown-item py-1 small" href="<?= base_url('user/addresses.php?action=set_default&id=' . $addr['id'] . '&csrf_token=' . csrf_token()) ?>"><i class="fas fa-check text-success me-1"></i> Set as Default</a></li>
                                                        <?php endif; ?>
                                                        <li><a class="dropdown-item py-1 small" href="<?= base_url('user/addresses.php?action=edit&id=' . $addr['id']) ?>"><i class="fas fa-pencil text-warning me-1"></i> Edit</a></li>
                                                        <li><a class="dropdown-item py-1 small text-danger" href="<?= base_url('user/addresses.php?action=delete&id=' . $addr['id'] . '&csrf_token=' . csrf_token()) ?>" onclick="return confirm('Delete this address?');"><i class="fas fa-trash me-1"></i> Delete</a></li>
                                                    </ul>
                                                </div>
                                            </div>

                                            <div class="text-secondary small mb-3 flex-grow-1">
                                                <?= e($addr['house_building']) ?>, <?= e($addr['street']) ?><br>
                                                <?= e($addr['area']) ?><?= !empty($addr['landmark']) ? ', Near ' . e($addr['landmark']) : '' ?><br>
                                                <?= e($addr['city']) ?>, <?= e($addr['state']) ?> - <strong><?= e($addr['pincode']) ?></strong><br>
                                                <i class="fas fa-phone text-ns-red me-1 mt-2"></i> <?= e($addr['mobile']) ?>
                                            </div>

                                            <div class="border-top border-ns-dark pt-2 d-flex gap-2">
                                                <a href="<?= base_url('user/addresses.php?action=edit&id=' . $addr['id']) ?>" class="btn btn-sm btn-outline-ns py-1 px-3">
                                                    <i class="fas fa-pencil me-1"></i> Edit
                                                </a>
                                                <?php if (!$addr['is_default']): ?>
                                                    <a href="<?= base_url('user/addresses.php?action=set_default&id=' . $addr['id'] . '&csrf_token=' . csrf_token()) ?>" class="btn btn-sm btn-outline-secondary py-1 px-3">
                                                        Set Default
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5 text-secondary">
                                <i class="fas fa-map-location-dot fs-1 mb-3 opacity-50"></i>
                                <h5 class="text-white fw-bold">No Addresses Added Yet</h5>
                                <p class="mb-3">Add your home or cricket ground delivery address for swift checkouts.</p>
                                <a href="<?= base_url('user/addresses.php?action=add') ?>" class="btn btn-ns-red">
                                    <i class="fas fa-plus me-1"></i> Add Delivery Address
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
