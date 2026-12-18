<?php

declare(strict_types=1);

session_start();

if (!isset($_SESSION['auth']) || !is_array($_SESSION['auth'])) {
    header('Location: login.php');
    exit;
}

$authUser = $_SESSION['auth'];
$currentRole = (string) ($authUser['role'] ?? 'Staff');
$isAdmin = $currentRole === 'Admin';

require __DIR__ . '/src/AssetRepository.php';
require __DIR__ . '/src/Csrf.php';
require __DIR__ . '/src/Navbar.php';
require __DIR__ . '/src/bootstrap.php';

$statuses = [
    'unassigned' => 'Unassigned',
    'assigned' => 'Assigned',
    'maintenance' => 'Maintenance',
    'decommissioned' => 'Decommissioned',
    'disposed' => 'Disposed',
];

$conditions = [
    'excellent' => 'Excellent',
    'good' => 'Good',
    'fair' => 'Fair',
    'poor' => 'Poor',
];

// Company code used for generating asset tags. Update as needed.
if (!defined('COMPANY_CODE')) {
    define('COMPANY_CODE', 'COMP');
}

try {
    $repo = new AssetRepository(app_pdo());
} catch (PDOException $exception) {
    http_response_code(500);
    echo '<h2>Database connection failed.</h2>';
    echo '<p>Please import <code>database/mysql_schema.sql</code> in phpMyAdmin and check your DB credentials.</p>';
    echo '<pre>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    exit;
}

$categories = $repo->getCategories();
$locations = $repo->getLocations();
$suppliers = $repo->getSuppliers();
$users = $repo->getUsers();

if ($categories === [] || $locations === []) {
    http_response_code(500);
    echo '<h2>Reference data is missing.</h2>';
    echo '<p>Please add at least one category and one location in phpMyAdmin before using this form.</p>';
    exit;
}

if (isset($_GET['asset_tag_preview']) && (string) $_GET['asset_tag_preview'] === '1') {
    $categoryId = (int) ($_GET['category_id'] ?? 0);
    $purchaseDate = trim((string) ($_GET['purchase_date'] ?? ''));
    $companyCode = defined('COMPANY_CODE') ? COMPANY_CODE : 'COMP';
    $categoryCode = $repo->getCategoryCodeById($categoryId) ?? 'CAT';
    $year = $purchaseDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $purchaseDate)
        ? substr($purchaseDate, 0, 4)
        : date('Y');

    $sequence = $repo->getNextAssetSequence($companyCode, $categoryCode, $year);
    $tag = sprintf('%s/%s/%s/%04d', $companyCode, $categoryCode, $year, $sequence);

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'tag' => $tag,
        'sequence' => sprintf('%04d', $sequence),
        'category_code' => $categoryCode,
        'year' => $year,
    ]);
    exit;
}

$defaultCategoryId = (int) ($categories[0]['id'] ?? 0);
$defaultLocationId = (int) ($locations[0]['id'] ?? 0);

// Prefer configured defaults (from config/settings.json) when available
if (defined('DEFAULT_CATEGORY_ID') && DEFAULT_CATEGORY_ID > 0) {
    $found = false;
    foreach ($categories as $c) {
        if ((int) $c['id'] === DEFAULT_CATEGORY_ID) { $found = true; break; }
    }
    if ($found) {
        $defaultCategoryId = DEFAULT_CATEGORY_ID;
    }
}

if (defined('DEFAULT_LOCATION_ID') && DEFAULT_LOCATION_ID > 0) {
    $found = false;
    foreach ($locations as $l) {
        if ((int) $l['id'] === DEFAULT_LOCATION_ID) { $found = true; break; }
    }
    if ($found) {
        $defaultLocationId = DEFAULT_LOCATION_ID;
    }
}

$errors = [];
$flash = '';

$input = [
    'asset_tags' => '',
    'category_id' => (string) $defaultCategoryId,
    'supplier_id' => '',
    'supplier_name' => '',
    'location_id' => (string) $defaultLocationId,
    'name' => '',
    'serial_no' => '',
    'brand' => '',
    'model' => '',
    'purchase_date' => '',
    'warranty_end' => '',
    'specs' => '',
    'status' => 'unassigned',
    'asset_condition' => 'excellent',
];

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editingAsset = $editId > 0 ? $repo->findById($editId) : null;

if (!$isAdmin) {
    $editId = 0;
    $editingAsset = null;
}

if ($editingAsset !== null) {
    // populate supplier and owner names for the edit form
    $supplierName = '';
    if (!empty($editingAsset['supplier_id'])) {
        $s = $repo->getSupplierById((int) $editingAsset['supplier_id']);
        $supplierName = $s['name'] ?? '';
    }
    $input = [
        'asset_tags' => $editingAsset['asset_tags'],
        'category_id' => (string) $editingAsset['category_id'],
        'supplier_id' => (string) ($editingAsset['supplier_id'] ?? ''),
        'supplier_name' => (string) $supplierName,
        'location_id' => (string) $editingAsset['location_id'],
        'name' => $editingAsset['name'],
        'serial_no' => (string) ($editingAsset['serial_no'] ?? ''),
        'brand' => (string) ($editingAsset['brand'] ?? ''),
        'model' => (string) ($editingAsset['model'] ?? ''),
        'purchase_date' => $editingAsset['purchase_date'] ?? '',
        'warranty_end' => $editingAsset['warranty_end'] ?? '',
        'specs' => (string) ($editingAsset['specs'] ?? ''),
        'status' => $editingAsset['status'],
        'asset_condition' => $editingAsset['asset_condition'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if (!in_array($action, ['save', 'delete'], true)) {
        $action = '';
    }

    if (!verify_csrf_token((string) ($_POST['_token'] ?? '')) && $action !== '') {
        $errors[] = 'Invalid request token. Please refresh and try again.';
        $action = '';
    }

    if ($action !== '' && !$isAdmin) {
        http_response_code(403);
        $errors[] = 'Only admin can modify asset data.';
        $action = '';
    }

    if ($action === 'save') {
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

        $input = [
            'category_id' => trim((string) ($_POST['category_id'] ?? '')),
            'supplier_id' => trim((string) ($_POST['supplier_id'] ?? '')),
            'supplier_name' => trim((string) ($_POST['supplier_name'] ?? '')),
            'location_id' => trim((string) ($_POST['location_id'] ?? '')),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'serial_no' => trim((string) ($_POST['serial_no'] ?? '')),
            'brand' => trim((string) ($_POST['brand'] ?? '')),
            'model' => trim((string) ($_POST['model'] ?? '')),
            'purchase_date' => trim((string) ($_POST['purchase_date'] ?? '')),
            'warranty_end' => trim((string) ($_POST['warranty_end'] ?? '')),
            'specs' => trim((string) ($_POST['specs'] ?? '')),
            'status' => trim((string) ($_POST['status'] ?? 'unassigned')),
            'asset_condition' => trim((string) ($_POST['asset_condition'] ?? 'excellent')),
        ];

        foreach (['name', 'category_id', 'location_id'] as $requiredField) {
            if ($input[$requiredField] === '') {
                $errors[] = ucfirst(str_replace('_', ' ', $requiredField)) . ' is required.';
            }
        }

        if (!array_key_exists($input['status'], $statuses)) {
            $errors[] = 'Invalid status selected.';
        }

        if (!array_key_exists($input['asset_condition'], $conditions)) {
            $errors[] = 'Invalid asset condition selected.';
        }

        if ($input['purchase_date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['purchase_date'])) {
            $errors[] = 'Purchase date must use YYYY-MM-DD format.';
        }

        if ($input['warranty_end'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['warranty_end'])) {
            $errors[] = 'Warranty end must use YYYY-MM-DD format.';
        }

        // Specs stored as varchar; accept any string (no JSON validation)

        $input['assigned_by'] = 1;

        if ($errors === []) {
            try {
                // Preserve existing tags on edit; generate a new sequence only for new assets.
                if ($id > 0 && $editingAsset !== null) {
                    $input['asset_tags'] = (string) $editingAsset['asset_tags'];
                } else {
                    $input['asset_tags'] = '';
                }

                // Handle supplier name / creation
                $supplierId = '';
                $registerNewSupplier = isset($_POST['register_supplier']) && $_POST['register_supplier'] === '1';
                $supplierName = $input['supplier_name'];
                if ($supplierName !== '') {
                    $existing = $repo->findSupplierByName($supplierName);
                    if ($registerNewSupplier) {
                        if ($existing !== null) {
                            $errors[] = 'Supplier already exists.';
                        } else {
                            $contact = trim((string) ($_POST['supplier_contact'] ?? ''));
                            $email = trim((string) ($_POST['supplier_email'] ?? ''));
                            $supplierId = $repo->createSupplier($supplierName, $contact, $email);
                        }
                    } else {
                        $supplierId = $existing['id'] ?? '';
                    }
                }

                if ($id > 0) {
                    $input['supplier_id'] = $supplierId !== '' ? $supplierId : $input['supplier_id'];
                    $repo->update($id, $input);
                    header('Location: index.php?msg=updated');
                } else {
                    $input['supplier_id'] = $supplierId !== '' ? $supplierId : $input['supplier_id'];
                    $repo->create($input);
                    header('Location: index.php?msg=created');
                }
                exit;
            } catch (PDOException $exception) {
                if ((int) $exception->getCode() === 23000 || str_contains(strtolower($exception->getMessage()), 'unique')) {
                    $errors[] = 'Asset tag or serial number already exists. Please use unique values.';
                } else {
                    $errors[] = 'Failed to save asset: ' . $exception->getMessage();
                }
            }
        }
            
    }

    if ($action === 'delete') {
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id > 0) {
            $repo->delete($id);
            header('Location: index.php?msg=deleted');
            exit;
        }
    }
}

$msg = $_GET['msg'] ?? '';
if ($msg === 'created') {
    $flash = 'Asset has been added.';
}
if ($msg === 'updated') {
    $flash = 'Asset has been updated.';
}
if ($msg === 'deleted') {
    $flash = 'Asset has been removed.';
}

$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$assets = $repo->list($search, $statusFilter);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$csrfToken = csrf_token();

// Compute asset tag preview using current inputs
$companyForTag = defined('COMPANY_CODE') ? COMPANY_CODE : 'COMP';
$categoryCodes = [];
foreach ($categories as $c) { $categoryCodes[(int) $c['id']] = $c['code']; }
$selectedCategoryCode = $repo->getCategoryCodeById((int) $input['category_id']) ?? 'CAT';
$yearForTag = '';
if (!empty($input['purchase_date'])) { $yearForTag = substr($input['purchase_date'], 0, 4); }
if ($yearForTag === '') { $yearForTag = date('Y'); }
$nextSequenceForPreview = $editingAsset ? null : $repo->getNextAssetSequence($companyForTag, $selectedCategoryCode, $yearForTag);
$assetTagPreview = $editingAsset
    ? (string) $editingAsset['asset_tags']
    : sprintf('%s/%s/%s/%04d', $companyForTag, $selectedCategoryCode, $yearForTag, $nextSequenceForPreview ?? 1);
$categoryCodesJson = json_encode($categoryCodes, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
$isEditingJson = json_encode($editingAsset !== null);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars(defined('SITE_NAME') ? SITE_NAME : 'Asset Management System', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('assets', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'staff')); ?>
<div class="wrap">
    <div class="card">
        <h1><?= htmlspecialchars(defined('SITE_NAME') ? SITE_NAME : 'Asset Management System', ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="sub">Track company assets, ownership, and lifecycle status.</p>
    </div>

    <?php if ($flash !== ''): ?>
        <div class="flash"><?= e($flash) ?></div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="errors">
            <?php foreach ($errors as $error): ?>
                <div><?= e($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
        <div class="card">
            <h2><?= $editingAsset ? 'Edit Asset' : 'Add New Asset' ?></h2>
            <form method="post" id="asset_form">
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= $editingAsset ? (int) $editingAsset['id'] : 0 ?>">
                    <input type="hidden" id="supplier_id" name="supplier_id" value="<?= e($input['supplier_id']) ?>">

            <div class="field-row"> <!-- First row -->
                <div class="field tag-stamp">
                    <label for="asset_tags">Asset Tag</label>
                    <div class="tag-stamp-inner">
                        <input id="asset_tags" name="asset_tags" value="<?= e($assetTagPreview) ?>" readonly aria-readonly="true" tabindex="-1">
                    </div>
                    <div id="asset_tag_example" aria-hidden="true" style="display:none;"></div>
                </div>

                <div class="field">
                    <label for="category_id">Asset Category<span class="req">*</span></label>
                    <select id="category_id" name="category_id" required>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= $input['category_id'] === (string) $category['id'] ? 'selected' : '' ?>>
                                <?= e($category['code']) ?> - <?= e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="name">Asset Name<span class="req">*</span></label>
                    <input id="name" name="name" value="<?= e($input['name']) ?>" required>
                </div>

            </div>

            <div class="field-row"> <!-- Second row-->
                <div class="field">
                    <label for="serial_no">Serial No</label>
                    <input id="serial_no" name="serial_no" value="<?= e($input['serial_no']) ?>" required>
                </div>

                <div class="field">
                    <label for="brand">Brand</label>
                    <input id="brand" name="brand" value="<?= e($input['brand']) ?>" required>
                </div>

                <div class="field">
                    <label for="model">Model</label>
                    <input id="model" name="model" value="<?= e($input['model']) ?>" required>
                </div>

            </div>

            <div class="field-row"> <!-- Third row -->
                <div class="field">
                    <label for="location_id">Location<span class="req">*</span></label>
                    <select id="location_id" name="location_id" required>
                        <?php foreach ($locations as $location): ?>
                            <option value="<?= (int) $location['id'] ?>" <?= $input['location_id'] === (string) $location['id'] ? 'selected' : '' ?>>
                                <?= e($location['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

                <div class="field">
                    <label for="supplier_name">Supplier</label>
                    <div class="input-with-btn">
                        <input id="supplier_name" name="supplier_name" list="suppliers_list" value="<?= e($input['supplier_name']) ?>" placeholder="Click icon to search existing suppliers" required>
                        <div class="input-actions">
                            <button type="button" id="supplier_search_btn" class="icon-btn" aria-label="Search suppliers">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true">
                                    <!--!Font Awesome Free v7.2.0 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2026 Fonticons, Inc.-->
                                    <path d="M480 272C480 317.9 465.1 360.3 440 394.7L566.6 521.4C579.1 533.9 579.1 554.2 566.6 566.7C554.1 579.2 533.8 579.2 521.3 566.7L394.7 440C360.3 465.1 317.9 480 272 480C157.1 480 64 386.9 64 272C64 157.1 157.1 64 272 64C386.9 64 480 157.1 480 272zM272 416C351.5 416 416 351.5 416 272C416 192.5 351.5 128 272 128C192.5 128 128 192.5 128 272C128 351.5 192.5 416 272 416z"/>
                                </svg>
                            </button>
                            <button type="button" id="supplier_register_toggle" class="icon-btn" aria-label="Register a new supplier" title="Register a new supplier" aria-pressed="false">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true">
                                    <path d="M352 128c0-17.7-14.3-32-32-32s-32 14.3-32 32l0 160-160 0c-17.7 0-32 14.3-32 32s14.3 32 32 32l160 0 0 160c0 17.7 14.3 32 32 32s32-14.3 32-32l0-160 160 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l-160 0 0-160z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <input type="hidden" id="register_supplier" name="register_supplier" value="0">
                    <div id="new_supplier_fields" class="new-supplier-fields" aria-hidden="true">
                        <input id="supplier_contact" name="supplier_contact" placeholder="Contact Number" value="<?= e((string) ($_POST['supplier_contact'] ?? '')) ?>">
                        <input id="supplier_email" name="supplier_email" placeholder="Email" value="<?= e((string) ($_POST['supplier_email'] ?? '')) ?>">
                    </div>
                </div>


                <div class="field-row"> <!-- Fourth row -->
                <div class="field">
                    <label for="purchase_date">Purchase Date</label>
                    <input id="purchase_date" name="purchase_date" type="date" value="<?= e($input['purchase_date']) ?>" required>
                </div>

                <div class="field">
                    <label for="warranty_end">Warranty or Subscription End Date</label>
                    <input id="warranty_end" name="warranty_end" type="date" value="<?= e($input['warranty_end']) ?>" required>
                </div>

                <div class="field full">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach ($statuses as $code => $label): ?>
                            <option value="<?= e($code) ?>" <?= $input['status'] === $code ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field full">
                    <label for="asset_condition">Condition</label>
                    <select id="asset_condition" name="asset_condition">
                        <?php foreach ($conditions as $code => $label): ?>
                            <option value="<?= e($code) ?>" <?= $input['asset_condition'] === $code ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field full">
                    <label for="specs">Specs</label>
                    <textarea id="specs" name="specs"><?= e($input['specs']) ?></textarea>
                </div>
            </div>

                <div class="actions">
                    <button class="primary" type="submit"><?= $editingAsset ? 'Update Asset' : 'Save Asset' ?></button>
                    <?php if ($editingAsset): ?>
                        <a class="btn neutral" href="index.php">Cancel Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="card">
            <h2>Asset Editor</h2>
            <p class="sub">You are signed in as staff. Asset create/update/delete is limited to admin.</p>
        </div>
    <?php endif; ?>

    <div class="card">
        <h2>Assets</h2>

        <form method="get" class="toolbar">
            <input name="q" placeholder="Search by tag, serial, name, category, location, owner, supplier" value="<?= e($search) ?>">
            <select name="status">
                <option value="">All Status</option>
                <?php foreach ($statuses as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $statusFilter === $code ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="primary" type="submit">Filter</button>
        </form>

        <table>
            <thead>
            <tr>
                <th>Tag</th>
                <th>Name</th>
                <th>Category</th>
                <th>Location</th>
                <th>Owner</th>
                <th>Status</th>
                <?php if ($isAdmin): ?>
                    <th>Actions</th>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php if ($assets === []): ?>
                <tr>
                    <td colspan="<?= $isAdmin ? '9' : '8' ?>">No assets found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($assets as $asset): ?>
                    <tr>
                        <td><?= e($asset['asset_tags']) ?></td>
                        <td><?= e($asset['name']) ?></td>
                        <td><?= e((string) ($asset['category_name'] ?? '-')) ?></td>
                        <td><?= e((string) ($asset['location_name'] ?? '-')) ?></td>
                        <td><?= e((string) ($asset['owner_name'] ?? '-')) ?></td>
                        <td><span class="pill pill-<?= e((string) $asset['status']) ?>"><?= e($statuses[$asset['status']] ?? $asset['status']) ?></span></td>
                        <?php if ($isAdmin): ?>
                            <td>
                                <div class="row-actions">
                                    <a class="btn neutral" href="index.php?edit=<?= (int) $asset['id'] ?>">Edit</a>
                                    <form method="post" class="inline-form" onsubmit="return confirm('Delete this asset?');">
                                        <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $asset['id'] ?>">
                                        <button class="danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
</div>

<!-- Supplier Search Modal -->
<div id="supplier_modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.4); align-items:center; justify-content:center;">
    <div style="background:#fff; max-width:600px; width:95%; padding:16px; border-radius:10px; max-height:80vh; overflow:auto;">
        <h3 style="margin-top:0;">Search Supplier</h3>
        <input id="supplier_modal_search" placeholder="Type to filter suppliers" style="width:100%; padding:8px; margin-bottom:8px;">
        <div id="supplier_list" style="display:flex; flex-direction:column; gap:6px;">
            <?php foreach ($suppliers as $s): ?>
                <div class="supplier_item" data-id="<?= (int) $s['id'] ?>" style="padding:8px; border:1px solid #eee; cursor:pointer;"><?= e($s['name']) ?> <span style="color:#888; font-size:0.9rem;"><?= e((string) ($s['contact'] ?? '')) ?></span></div>
            <?php endforeach; ?>
        </div>
        <div style="text-align:right; margin-top:10px;"><button type="button" class="btn neutral" id="supplier_modal_close">Close</button></div>
    </div>
</div>

<script>
    (function(){
        // Supplier registration toggle
        var chk = document.getElementById('register_supplier');
        var fields = document.getElementById('new_supplier_fields');
        var toggle = document.getElementById('supplier_register_toggle');
        if (chk && fields && toggle) {
            function syncSupplierRegistrationState() {
                var isActive = chk.value === '1';
                fields.classList.toggle('visible', isActive);
                fields.setAttribute('aria-hidden', isActive ? 'false' : 'true');
                toggle.classList.toggle('active', isActive);
                toggle.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            }

            syncSupplierRegistrationState();
            toggle.addEventListener('click', function(){
                chk.value = chk.value === '1' ? '0' : '1';
                syncSupplierRegistrationState();
            });
        }

        // Supplier modal logic
        var supplierBtn = document.getElementById('supplier_search_btn');
        var supplierModal = document.getElementById('supplier_modal');
        var supplierClose = document.getElementById('supplier_modal_close');
        var supplierSearch = document.getElementById('supplier_modal_search');
        var supplierList = document.getElementById('supplier_list');
        var supplierNameInput = document.getElementById('supplier_name');
        var supplierIdHidden = document.getElementById('supplier_id');

        if (supplierBtn) {
            supplierBtn.addEventListener('click', function(){
                supplierModal.style.display = 'flex';
                supplierSearch.value = '';
                filterSupplierList('');
                supplierSearch.focus();
            });
        }
        if (supplierClose) {
            supplierClose.addEventListener('click', function(){ supplierModal.style.display = 'none'; });
        }
        function filterSupplierList(q) {
            var items = supplierList.querySelectorAll('.supplier_item');
            q = (q||'').toLowerCase();
            items.forEach(function(it){
                var txt = it.textContent.toLowerCase();
                it.style.display = txt.indexOf(q) !== -1 ? 'block' : 'none';
            });
        }
        supplierSearch && supplierSearch.addEventListener('input', function(){ filterSupplierList(this.value); });
        supplierList && supplierList.addEventListener('click', function(e){
            var it = e.target.closest('.supplier_item');
            if (!it) return;
            var id = it.getAttribute('data-id');
            var name = it.textContent.trim();
            supplierNameInput.value = name;
            if (supplierIdHidden) supplierIdHidden.value = id;
            supplierModal.style.display = 'none';
        });

    })();
</script>
<script>
    // Asset tag placeholder live update: updates when category or purchase year change
    (function(){
        var categoryEl = document.getElementById('category_id');
        var purchaseEl = document.getElementById('purchase_date');
        var assetInput = document.getElementById('asset_tags');
        var exampleDiv = document.getElementById('asset_tag_example');
        if (!categoryEl || !assetInput || !exampleDiv) return;

        var __categoryCodes = <?= $categoryCodesJson ?>;
        var __companyCode = <?= json_encode($companyForTag, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
        var __isEditing = <?= $isEditingJson ?>;

        if (__isEditing) {
            return;
        }

        function updatePreview(){
            var params = new URLSearchParams();
            params.set('asset_tag_preview', '1');
            params.set('category_id', categoryEl.value || '0');
            params.set('purchase_date', purchaseEl && purchaseEl.value ? purchaseEl.value : '');

            fetch('index.php?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            })
                .then(function(response){ return response.json(); })
                .then(function(payload){
                    if (!payload || !payload.tag) return;
                    assetInput.value = payload.tag;
                    exampleDiv.textContent = 'Will be saved as: ' + payload.tag;
                })
                .catch(function(){
                    var catId = categoryEl.value;
                    var catCode = __categoryCodes[catId] || 'CAT';
                    var year = (purchaseEl && purchaseEl.value) ? purchaseEl.value.substr(0,4) : (new Date()).getFullYear();
                    var fallback = __companyCode + '/' + catCode + '/' + year + '/0001';
                    assetInput.value = fallback;
                    exampleDiv.textContent = 'Will be saved as: ' + fallback;
                });
        }

        categoryEl.addEventListener('change', updatePreview);
        if (purchaseEl) purchaseEl.addEventListener('input', updatePreview);
        // init
        updatePreview();
    })();
</script>
</body>
</html>
