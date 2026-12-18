<?php

declare(strict_types=1);

session_start();

if (!isset($_SESSION['auth']) || !is_array($_SESSION['auth'])) {
    header('Location: login.php');
    exit;
}

$authUser = $_SESSION['auth'];
$isAdmin = (string) ($authUser['role'] ?? 'Staff') === 'Admin';

if (!$isAdmin) {
    http_response_code(403);
    echo '<h2>Forbidden</h2><p>Only admin can access this page.</p>';
    exit;
}

require __DIR__ . '/src/AdminRepository.php';
require __DIR__ . '/src/Csrf.php';
require __DIR__ . '/src/Navbar.php';
require __DIR__ . '/src/bootstrap.php';

$errors = [];
$flash = '';

$input = [
    'asset_id' => '',
    'description' => '',
    'cost' => '',
    'date_performed' => date('Y-m-d'),
    'performed_by' => '',
    'performed_by_name' => '',
    'supplier_contact' => '',
    'supplier_email' => '',
    'next_due' => '',
];

try {
    $repo = new AdminRepository(app_pdo());
} catch (PDOException $exception) {
    http_response_code(500);
    echo '<h2>Database connection failed.</h2>';
    echo '<pre>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    exit;
}

// Check if editing
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editingMaintenance = null;
if ($editId > 0) {
    $editingMaintenance = $repo->findMaintenanceById($editId);
    if ($editingMaintenance) {
        $input = [
            'asset_id' => (string) $editingMaintenance['asset_id'],
            'description' => (string) $editingMaintenance['description'],
            'cost' => (string) ($editingMaintenance['cost'] ?? ''),
            'date_performed' => (string) $editingMaintenance['date_performed'],
            'performed_by' => (string) ($editingMaintenance['performed_by'] ?? ''),
            'performed_by_name' => '',
            'supplier_contact' => '',
            'supplier_email' => '',
            'next_due' => (string) ($editingMaintenance['next_due'] ?? ''),
        ];
    } else {
        $editId = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'create');

    if (!verify_csrf_token((string) ($_POST['_token'] ?? ''))) {
        $errors[] = 'Invalid request token. Please refresh and try again.';
    }

    if ($action === 'delete') {
        if ($errors === []) {
            $maintenanceId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            if ($maintenanceId > 0) {
                try {
                    $repo->deleteMaintenance($maintenanceId);
                    header('Location: maintenances.php?msg=deleted');
                    exit;
                } catch (PDOException $exception) {
                    $errors[] = 'Failed to delete maintenance record: ' . $exception->getMessage();
                }
            } else {
                $errors[] = 'Invalid maintenance ID.';
            }
        }
    } else {
        $input = [
            'asset_id' => trim((string) ($_POST['asset_id'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'cost' => trim((string) ($_POST['cost'] ?? '')),
            'date_performed' => trim((string) ($_POST['date_performed'] ?? '')),
            'performed_by' => trim((string) ($_POST['performed_by'] ?? '')),
            'performed_by_name' => trim((string) ($_POST['performed_by_name'] ?? '')),
            'supplier_contact' => trim((string) ($_POST['supplier_contact'] ?? '')),
            'supplier_email' => trim((string) ($_POST['supplier_email'] ?? '')),
            'next_due' => trim((string) ($_POST['next_due'] ?? '')),
        ];

        if ($input['asset_id'] === '' || $input['description'] === '' || $input['date_performed'] === '') {
            $errors[] = 'Asset, description, and date performed are required.';
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['date_performed'])) {
            $errors[] = 'Date performed must use YYYY-MM-DD format.';
        }

        if ($input['next_due'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['next_due'])) {
            $errors[] = 'Next due must use YYYY-MM-DD format.';
        }

        if ($input['cost'] !== '' && !preg_match('/^\d+(\.\d{1,2})?$/', $input['cost'])) {
            $errors[] = 'Cost must be numeric with up to 2 decimal places.';
        }

        if ($errors === []) {
            try {
                if ($action === 'create') {
                    $supplierName = trim($input['performed_by_name']);
                    $registerNewSupplier = isset($_POST['register_supplier']) && $_POST['register_supplier'] === '1';
                    if ($supplierName !== '') {
                        $pdo = app_pdo();
                        $existingStmt = $pdo->prepare('SELECT id, name FROM suppliers WHERE name = :name LIMIT 1');
                        $existingStmt->execute([':name' => $supplierName]);
                        $existingSupplier = $existingStmt->fetch();

                        if ($registerNewSupplier) {
                            if ($existingSupplier !== false) {
                                $errors[] = 'Supplier already exists.';
                            } else {
                                $insertStmt = $pdo->prepare(
                                    'INSERT INTO suppliers (name, contact, email, created_at, updated_at)
                                     VALUES (:name, :contact, :email, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)'
                                );
                                $insertStmt->execute([
                                    ':name' => $supplierName,
                                    ':contact' => $input['supplier_contact'] !== '' ? $input['supplier_contact'] : null,
                                    ':email' => $input['supplier_email'] !== '' ? $input['supplier_email'] : null,
                                ]);
                                $input['performed_by'] = (string) $pdo->lastInsertId();
                            }
                        } elseif ($existingSupplier !== false) {
                            $input['performed_by'] = (string) ($existingSupplier['id'] ?? '');
                        }
                    }

                    $repo->createMaintenance([
                        'asset_id' => (int) $input['asset_id'],
                        'description' => $input['description'],
                        'cost' => $input['cost'],
                        'date_performed' => $input['date_performed'],
                        'performed_by' => $input['performed_by'],
                        'next_due' => $input['next_due'],
                    ]);

                    header('Location: maintenances.php?msg=created');
                    exit;
                } else if ($action === 'update') {
                    $maintenanceId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
                    if ($maintenanceId > 0) {
                        $repo->updateMaintenance($maintenanceId, [
                            'description' => $input['description'],
                            'cost' => $input['cost'],
                            'date_performed' => $input['date_performed'],
                            'performed_by' => $input['performed_by'],
                            'next_due' => $input['next_due'],
                        ]);

                        header('Location: maintenances.php?msg=updated');
                        exit;
                    } else {
                        $errors[] = 'Invalid maintenance ID.';
                    }
                }
            } catch (PDOException $exception) {
                $errors[] = 'Failed to save maintenance record: ' . $exception->getMessage();
            }
        }
    }
}

if ((string) ($_GET['msg'] ?? '') === 'created') {
    $flash = 'Maintenance record has been created.';
} else if ((string) ($_GET['msg'] ?? '') === 'updated') {
    $flash = 'Maintenance record has been updated.';
} else if ((string) ($_GET['msg'] ?? '') === 'deleted') {
    $flash = 'Maintenance record has been deleted.';
}

$assets = $repo->listAssetsForSelect();
$suppliers = $repo->listSuppliers();
$selectedAssetName = '';
foreach ($assets as $asset) {
    if ((string) ($asset['id'] ?? '') === $input['asset_id']) {
        $selectedAssetName = (string) ($asset['asset_tags'] ?? '') . ' - ' . (string) ($asset['name'] ?? '');
        break;
    }
}
$selectedPerformerName = '';
foreach ($suppliers as $supplier) {
    if ((string) ($supplier['id'] ?? '') === $input['performed_by']) {
        $selectedPerformerName = (string) ($supplier['name'] ?? '');
        break;
    }
}
$maintenances = $repo->listMaintenances();
$csrfToken = csrf_token();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Maintenances | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('maintenances', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>Maintenances</h1>
        <p class="sub">Log maintenance jobs and future due dates.</p>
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

    <div class="card">
        <h2><?= $editId > 0 ? 'Edit Maintenance' : 'Create Maintenance' ?></h2>
        <form method="post" autocomplete="off">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="<?= $editId > 0 ? 'update' : 'create' ?>">
            <?php if ($editId > 0): ?>
                <input type="hidden" name="id" value="<?= $editId ?>">
            <?php endif; ?>
            <div class="grid">
                <div class="field">
                    <label for="asset_search">Asset<span class="req">*</span></label>
                    <div class="user-picker">
                        <input id="asset_search" name="asset_search" type="text" value="<?= e($selectedAssetName) ?>" placeholder="Search asset..." autocomplete="off" required <?= $editId > 0 ? 'disabled' : '' ?>>
                        <div id="asset_results" class="user-results" role="listbox">
                            <?php foreach ($assets as $asset): ?>
                                <button type="button" class="user-result-item" data-id="<?= (int) $asset['id'] ?>" data-name="<?= e((string) $asset['asset_tags'] . ' - ' . (string) $asset['name']) ?>">
                                    <?= e((string) $asset['asset_tags']) ?> - <?= e((string) $asset['name']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <input type="hidden" id="asset_id" name="asset_id" value="<?= e($input['asset_id']) ?>" required>
                </div>
                <div class="field">
                    <label for="date_performed">Date Performed<span class="req">*</span></label>
                    <input id="date_performed" name="date_performed" type="date" value="<?= e($input['date_performed']) ?>" required>
                </div>
                <div class="field">
                    <label for="next_due">Next Due</label>
                    <input id="next_due" name="next_due" type="date" value="<?= e($input['next_due']) ?>">
                </div>
                <div class="field">
                    <label for="cost">Cost</label>
                    <input id="cost" name="cost" value="<?= e($input['cost']) ?>" placeholder="0.00">
                </div>
                <div class="field">
                    <label for="performed_by_name">Performed By</label>
                    <div class="input-with-btn">
                        <input id="performed_by_name" name="performed_by_name" value="<?= e($selectedPerformerName) ?>" placeholder="Click icon to search performer" autocomplete="off">
                        <div class="input-actions">
                            <button type="button" id="performed_by_search_btn" class="icon-btn" aria-label="Search performer">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true">
                                    <path d="M480 272C480 317.9 465.1 360.3 440 394.7L566.6 521.4C579.1 533.9 579.1 554.2 566.6 566.7C554.1 579.2 533.8 579.2 521.3 566.7L394.7 440C360.3 465.1 317.9 480 272 480C157.1 480 64 386.9 64 272C64 157.1 157.1 64 272 64C386.9 64 480 157.1 480 272zM272 416C351.5 416 416 351.5 416 272C416 192.5 351.5 128 272 128C192.5 128 128 192.5 128 272C128 351.5 192.5 416 272 416z"/>
                                </svg>
                            </button>
                            <button type="button" id="performed_by_register_toggle" class="icon-btn" aria-label="Register a new supplier" title="Register a new supplier" aria-pressed="false">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" aria-hidden="true">
                                    <path d="M352 128c0-17.7-14.3-32-32-32s-32 14.3-32 32l0 160-160 0c-17.7 0-32 14.3-32 32s14.3 32 32 32l160 0 0 160c0 17.7 14.3 32 32 32s32-14.3 32-32l0-160 160 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l-160 0 0-160z"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <input type="hidden" id="register_supplier" name="register_supplier" value="0">
                    <div id="new_supplier_fields" class="new-supplier-fields" aria-hidden="true">
                        <input id="supplier_contact" name="supplier_contact" placeholder="Contact Number" value="<?= e((string) ($input['supplier_contact'] ?? '')) ?>">
                        <input id="supplier_email" name="supplier_email" placeholder="Email" value="<?= e((string) ($input['supplier_email'] ?? '')) ?>">
                    </div>
                    <input type="hidden" id="performed_by" name="performed_by" value="<?= e($input['performed_by']) ?>">
                </div>
                <div class="field full">
                    <label for="description">Description<span class="req">*</span></label>
                    <textarea id="description" name="description" required><?= e($input['description']) ?></textarea>
                </div>
            </div>
            <div class="actions">
                <button type="submit"><?= $editId > 0 ? 'Update Maintenance' : 'Create Maintenance' ?></button>
                <?php if ($editId > 0): ?>
                    <a href="maintenances.php" style="display: inline-block; padding: 10px 14px; background: #e8eef3; color: var(--ink); text-decoration: none; border-radius: 10px; font-weight: 600;">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Maintenance List</h2>
        <table>
            <thead>
            <tr>
                <th>Asset</th>
                <th>Description</th>
                <th>Cost</th>
                <th>Date Performed</th>
                <th>Performed By</th>
                <th>Next Due</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($maintenances === []): ?>
                <tr><td colspan="8">No maintenance records found.</td></tr>
            <?php else: ?>
                <?php foreach ($maintenances as $maintenance): ?>
                    <tr>
                        <td><?= e((string) $maintenance['asset_tags']) ?> - <?= e((string) $maintenance['asset_name']) ?></td>
                        <td><?= e((string) $maintenance['description']) ?></td>
                        <td><?= e((string) ($maintenance['cost'] ?? '-')) ?></td>
                        <td><?= e((string) $maintenance['date_performed']) ?></td>
                        <td><?= e((string) ($maintenance['performed_by_name'] ?? '-')) ?></td>
                        <td><?= e((string) ($maintenance['next_due'] ?? '-')) ?></td>
                        <td>
                            <div class="action-cell">
                                <a class="edit-btn" href="maintenances.php?edit=<?= (int) $maintenance['id'] ?>">Edit</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this maintenance record?');">
                                    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $maintenance['id'] ?>">
                                    <button class="delete-btn" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div id="performed_by_modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.4); align-items:center; justify-content:center; z-index:50;">
    <div style="background:#fff; max-width:600px; width:95%; padding:16px; border-radius:10px; max-height:80vh; overflow:auto;">
        <h3 style="margin-top:0;">Search Performer</h3>
        <input id="performed_by_modal_search" placeholder="Type to filter performers" style="width:100%; padding:8px; margin-bottom:8px;">
        <div id="performed_by_list" style="display:flex; flex-direction:column; gap:6px;">
            <?php foreach ($suppliers as $supplier): ?>
                <div class="performed_by_item" data-id="<?= (int) $supplier['id'] ?>" style="padding:8px; border:1px solid #eee; cursor:pointer;">
                    <?= e((string) $supplier['name']) ?> <span style="color:#888; font-size:0.9rem;"><?= e((string) ($supplier['contact'] ?? '')) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div style="text-align:right; margin-top:10px;"><button type="button" class="btn neutral" id="performed_by_modal_close">Close</button></div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        function setupSearchPicker(searchId, hiddenId, resultsId) {
            const searchInput = document.getElementById(searchId);
            const hiddenInput = document.getElementById(hiddenId);
            const results = document.getElementById(resultsId);
            if (!searchInput || !hiddenInput || !results) {
                return;
            }

            const items = Array.from(results.querySelectorAll('.user-result-item'));

            function filterResults() {
                const query = searchInput.value.trim().toLowerCase();
                let visibleCount = 0;

                items.forEach(function (item) {
                    const name = (item.getAttribute('data-name') || '').toLowerCase();
                    const visible = query === '' || name.includes(query);
                    item.style.display = visible ? 'flex' : 'none';
                    if (visible) {
                        visibleCount++;
                    }
                });

                results.style.display = visibleCount > 0 ? 'block' : 'none';
            }

            function selectValue(item) {
                searchInput.value = item.getAttribute('data-name') || '';
                hiddenInput.value = item.getAttribute('data-id') || '';
                results.style.display = 'none';
            }

            searchInput.addEventListener('focus', function () {
                filterResults();
                results.style.display = items.some(function (item) { return item.style.display !== 'none'; }) ? 'block' : 'none';
            });

            searchInput.addEventListener('input', filterResults);

            items.forEach(function (item) {
                item.addEventListener('click', function () {
                    selectValue(item);
                });
            });

            document.addEventListener('click', function (event) {
                if (!searchInput.contains(event.target) && !results.contains(event.target)) {
                    results.style.display = 'none';
                }
            });

            if (hiddenInput.value !== '') {
                const selectedItem = items.find(function (item) {
                    return item.getAttribute('data-id') === hiddenInput.value;
                });
                if (selectedItem) {
                    searchInput.value = selectedItem.getAttribute('data-name') || '';
                }
            }
        }

        setupSearchPicker('asset_search', 'asset_id', 'asset_results');

        var performerSearchBtn = document.getElementById('performed_by_search_btn');
        var performerModal = document.getElementById('performed_by_modal');
        var performerClose = document.getElementById('performed_by_modal_close');
        var performerSearch = document.getElementById('performed_by_modal_search');
        var performerList = document.getElementById('performed_by_list');
        var performerNameInput = document.getElementById('performed_by_name');
        var performerIdHidden = document.getElementById('performed_by');
        var supplierRegisterToggle = document.getElementById('performed_by_register_toggle');
        var registerSupplierHidden = document.getElementById('register_supplier');
        var supplierFields = document.getElementById('new_supplier_fields');

        if (supplierRegisterToggle && registerSupplierHidden && supplierFields) {
            function syncSupplierRegistrationState() {
                var isActive = registerSupplierHidden.value === '1';
                supplierFields.classList.toggle('visible', isActive);
                supplierFields.setAttribute('aria-hidden', isActive ? 'false' : 'true');
                supplierRegisterToggle.classList.toggle('active', isActive);
                supplierRegisterToggle.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            }

            syncSupplierRegistrationState();
            supplierRegisterToggle.addEventListener('click', function () {
                registerSupplierHidden.value = registerSupplierHidden.value === '1' ? '0' : '1';
                syncSupplierRegistrationState();
            });
        }

        if (performerSearchBtn) {
            performerSearchBtn.addEventListener('click', function () {
                performerModal.style.display = 'flex';
                performerSearch.value = '';
                filterPerformerList('');
                performerSearch.focus();
            });
        }
        if (performerClose) {
            performerClose.addEventListener('click', function () { performerModal.style.display = 'none'; });
        }
        function filterPerformerList(q) {
            var items = performerList.querySelectorAll('.performed_by_item');
            q = (q || '').toLowerCase();
            items.forEach(function (it) {
                var txt = it.textContent.toLowerCase();
                it.style.display = txt.indexOf(q) !== -1 ? 'block' : 'none';
            });
        }
        performerSearch && performerSearch.addEventListener('input', function () { filterPerformerList(this.value); });
        performerList && performerList.addEventListener('click', function (e) {
            var it = e.target.closest('.performed_by_item');
            if (!it) return;
            var id = it.getAttribute('data-id');
            var name = it.textContent.trim();
            if (performerNameInput) performerNameInput.value = name;
            if (performerIdHidden) performerIdHidden.value = id;
            performerModal.style.display = 'none';
        });
    });
</script>
</body>
</html>
