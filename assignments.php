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
$conditions = ['', 'excellent', 'good', 'fair', 'poor'];

$input = [
    'asset_id' => '',
    'user_id' => '',
    'assigned_date' => date('Y-m-d'),
    'expected_return' => '',
    'handover_condition' => '',
    'notes' => '',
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
$editingAssignment = null;
if ($editId > 0) {
    $editingAssignment = $repo->findAssignmentById($editId);
    if ($editingAssignment) {
        $input = [
            'asset_id' => (string) $editingAssignment['asset_id'],
            'user_id' => (string) $editingAssignment['user_id'],
            'assigned_date' => (string) $editingAssignment['assigned_date'],
            'expected_return' => (string) ($editingAssignment['expected_return'] ?? ''),
            'handover_condition' => (string) ($editingAssignment['handover_condition'] ?? ''),
            'notes' => (string) ($editingAssignment['notes'] ?? ''),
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
            $assignmentId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            if ($assignmentId > 0) {
                try {
                    $repo->deleteAssignment($assignmentId);
                    header('Location: assignments.php?msg=deleted');
                    exit;
                } catch (PDOException $exception) {
                    $errors[] = 'Failed to delete assignment: ' . $exception->getMessage();
                }
            } else {
                $errors[] = 'Invalid assignment ID.';
            }
        }
    } else {
        $input = [
            'asset_id' => trim((string) ($_POST['asset_id'] ?? '')),
            'user_id' => trim((string) ($_POST['user_id'] ?? '')),
            'assigned_date' => trim((string) ($_POST['assigned_date'] ?? '')),
            'expected_return' => trim((string) ($_POST['expected_return'] ?? '')),
            'handover_condition' => trim((string) ($_POST['handover_condition'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];

        if ($input['asset_id'] === '' || $input['user_id'] === '' || $input['assigned_date'] === '') {
            $errors[] = 'Asset, assigned user, and assign date are required.';
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['assigned_date'])) {
            $errors[] = 'Assign date must use YYYY-MM-DD format.';
        }

        if ($input['expected_return'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['expected_return'])) {
            $errors[] = 'Expected return must use YYYY-MM-DD format.';
        }

        if (!in_array($input['handover_condition'], $conditions, true)) {
            $errors[] = 'Invalid handover condition selected.';
        }

        if ($errors === []) {
            try {
                if ($action === 'create') {
                    $repo->createAssignment([
                        'asset_id' => (int) $input['asset_id'],
                        'assigned_to' => (int) $input['user_id'],
                        'assigned_by' => (int) ($authUser['id'] ?? 0),
                        'assigned_date' => $input['assigned_date'],
                        'expected_return' => $input['expected_return'],
                        'handover_condition' => $input['handover_condition'],
                        'notes' => $input['notes'],
                    ]);

                    header('Location: assignments.php?msg=created');
                    exit;
                } else if ($action === 'update') {
                    $assignmentId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
                    if ($assignmentId > 0) {
                        $repo->updateAssignment($assignmentId, [
                            'assigned_to' => (int) $input['user_id'],
                            'assigned_date' => $input['assigned_date'],
                            'expected_return' => $input['expected_return'],
                            'handover_condition' => $input['handover_condition'],
                            'notes' => $input['notes'],
                        ]);

                        header('Location: assignments.php?msg=updated');
                        exit;
                    } else {
                        $errors[] = 'Invalid assignment ID.';
                    }
                }
            } catch (PDOException $exception) {
                $errors[] = 'Failed to save assignment: ' . $exception->getMessage();
            }
        }
    }
}

if ((string) ($_GET['msg'] ?? '') === 'created') {
    $flash = 'Assignment has been created.';
} else if ((string) ($_GET['msg'] ?? '') === 'updated') {
    $flash = 'Assignment has been updated.';
} else if ((string) ($_GET['msg'] ?? '') === 'deleted') {
    $flash = 'Assignment has been deleted.';
}

$assets = $repo->listAssetsForSelect();
$users = $repo->listActiveUsersForSelect();
$selectedUserName = '';
foreach ($users as $user) {
    if ((string) ($user['id'] ?? '') === $input['user_id']) {
        $selectedUserName = (string) ($user['fullname'] ?? '');
        break;
    }
}
$selectedAssetName = '';
foreach ($assets as $asset) {
    if ((string) ($asset['id'] ?? '') === $input['asset_id']) {
        $selectedAssetName = (string) ($asset['asset_tags'] ?? '') . ' - ' . (string) ($asset['name'] ?? '');
        break;
    }
}
$assignments = $repo->listAssignments();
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
    <title>Assignments | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('assignments', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>Assignments</h1>
        <p class="sub">Assign assets to users and track handover details.</p>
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
        <h2><?= $editId > 0 ? 'Edit Assignment' : 'Create Assignment' ?></h2>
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
                    <label for="user_search">Assigned User<span class="req">*</span></label>
                    <div class="user-picker">
                        <input id="user_search" name="user_search" type="text" value="<?= e($selectedUserName) ?>" placeholder="Search user..." autocomplete="off" required>
                        <div id="user_results" class="user-results" role="listbox">
                            <?php foreach ($users as $user): ?>
                                <button type="button" class="user-result-item" data-id="<?= (int) $user['id'] ?>" data-name="<?= e((string) $user['fullname']) ?>">
                                    <?= e((string) $user['fullname']) ?> (<?= e((string) $user['username']) ?>)
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <input type="hidden" id="user_id" name="user_id" value="<?= e($input['user_id']) ?>" required>
                </div>
                <div class="field">
                    <label for="assigned_date">Assign Date<span class="req">*</span></label>
                    <input id="assigned_date" name="assigned_date" type="date" value="<?= e($input['assigned_date']) ?>" required>
                </div>
                <div class="field">
                    <label for="expected_return">Expected Return</label>
                    <input id="expected_return" name="expected_return" type="date" value="<?= e($input['expected_return']) ?>">
                </div>
                <div class="field">
                    <label for="handover_condition">Handover Condition</label>
                    <select id="handover_condition" name="handover_condition">
                        <option value="">-</option>
                        <?php foreach ($conditions as $condition): ?>
                            <?php if ($condition !== ''): ?>
                                <option value="<?= e($condition) ?>" <?= $input['handover_condition'] === $condition ? 'selected' : '' ?>><?= e($condition) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field full">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes"><?= e($input['notes']) ?></textarea>
                </div>
            </div>
            <div class="actions">
                <button type="submit"><?= $editId > 0 ? 'Update Assignment' : 'Create Assignment' ?></button>
                <?php if ($editId > 0): ?>
                    <a href="assignments.php" style="display: inline-block; padding: 10px 14px; background: #e8eef3; color: var(--ink); text-decoration: none; border-radius: 10px; font-weight: 600;">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Assignment List</h2>
        <table>
            <thead>
            <tr>
                <th>ID</th>
                <th>Asset</th>
                <th>Assigned To</th>
                <th>Assigned By</th>
                <th>Assign Date</th>
                <th>Expected Return</th>
                <th>Actual Return</th>
                <th>Condition</th>
                <th>Notes</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($assignments === []): ?>
                <tr><td colspan="10">No assignments found.</td></tr>
            <?php else: ?>
                <?php foreach ($assignments as $assignment): ?>
                    <tr>
                        <td><?= (int) $assignment['id'] ?></td>
                        <td><?= e((string) $assignment['asset_tags']) ?> - <?= e((string) $assignment['asset_name']) ?></td>
                        <td><?= e((string) $assignment['assigned_to']) ?></td>
                        <td><?= e((string) $assignment['assigned_by_name']) ?></td>
                        <td><?= e((string) $assignment['assigned_date']) ?></td>
                        <td><?= e((string) ($assignment['expected_return'] ?? '-')) ?></td>
                        <td><?= e((string) ($assignment['actual_return'] ?? '-')) ?></td>
                        <td><?= e((string) ($assignment['handover_condition'] ?? '-')) ?></td>
                        <td><?= e((string) ($assignment['notes'] ?? '-')) ?></td>
                        <td>
                            <div class="action-cell">
                                <a class="edit-btn" href="assignments.php?edit=<?= (int) $assignment['id'] ?>">Edit</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this assignment?');">
                                    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $assignment['id'] ?>">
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

        setupSearchPicker('user_search', 'user_id', 'user_results');
        setupSearchPicker('asset_search', 'asset_id', 'asset_results');
    });
</script>
</body>
</html>
