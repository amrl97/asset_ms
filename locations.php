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
$types = ['Onshore', 'Offshore'];
$states = [
    'Selangor',
    'W. P. Kuala Lumpur',
    'Pahang',
    'Kelantan',
    'Terengganu',
    'Kedah',
    'Perlis',
    'Pulau Pinang',
    'Perak',
    'Melaka',
    'Johor',
    'Sabah',
    'Sarawak',
];

$input = [
    'name' => '',
    'type' => 'Onshore',
    'district' => '',
    'state' => '',
    'postcode' => '',
    'address' => '',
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
$editingLocation = null;
if ($editId > 0) {
    $editingLocation = $repo->findLocationById($editId);
    if ($editingLocation) {
        $input = [
            'name' => (string) $editingLocation['name'],
            'type' => (string) $editingLocation['type'],
            'district' => (string) ($editingLocation['district'] ?? ''),
            'state' => (string) ($editingLocation['state'] ?? ''),
            'postcode' => (string) ($editingLocation['postcode'] ?? ''),
            'address' => (string) ($editingLocation['address'] ?? ''),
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
            $locationId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            if ($locationId > 0) {
                try {
                    $repo->deleteLocation($locationId);
                    header('Location: locations.php?msg=deleted');
                    exit;
                } catch (PDOException $exception) {
                    $errors[] = 'Failed to delete location: ' . $exception->getMessage();
                }
            } else {
                $errors[] = 'Invalid location ID.';
            }
        }
    } else {
        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'type' => trim((string) ($_POST['type'] ?? 'Onshore')),
            'district' => trim((string) ($_POST['district'] ?? '')),
            'state' => trim((string) ($_POST['state'] ?? '')),
            'postcode' => trim((string) ($_POST['postcode'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
        ];

        if ($input['name'] === '') {
            $errors[] = 'Location name is required.';
        }

        if (!in_array($input['type'], $types, true)) {
            $errors[] = 'Invalid location type selected.';
        }

        if ($input['state'] !== '' && !in_array($input['state'], $states, true)) {
            $errors[] = 'Invalid state selected.';
        }

        if ($errors === []) {
            try {
                if ($action === 'create') {
                    $repo->createLocation($input);
                    header('Location: locations.php?msg=created');
                    exit;
                } else if ($action === 'update') {
                    $locationId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
                    if ($locationId > 0) {
                        $repo->updateLocation($locationId, $input);
                        header('Location: locations.php?msg=updated');
                        exit;
                    } else {
                        $errors[] = 'Invalid location ID.';
                    }
                }
            } catch (PDOException $exception) {
                if ((int) $exception->getCode() === 23000 || str_contains(strtolower($exception->getMessage()), 'duplicate')) {
                    $errors[] = 'Location with same name and type already exists.';
                } else {
                    $errors[] = 'Failed to save location: ' . $exception->getMessage();
                }
            }
        }
    }
}

if ((string) ($_GET['msg'] ?? '') === 'created') {
    $flash = 'Location has been created.';
} else if ((string) ($_GET['msg'] ?? '') === 'updated') {
    $flash = 'Location has been updated.';
} else if ((string) ($_GET['msg'] ?? '') === 'deleted') {
    $flash = 'Location has been deleted.';
}

$locations = $repo->listLocations();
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
    <title>Locations | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('locations', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>Locations</h1>
        <p class="sub">Manage onshore/offshore location references.</p>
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
        <h2><?= $editId > 0 ? 'Edit Location' : 'Create Location' ?></h2>
        <form method="post" autocomplete="off">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="<?= $editId > 0 ? 'update' : 'create' ?>">
            <?php if ($editId > 0): ?>
                <input type="hidden" name="id" value="<?= $editId ?>">
            <?php endif; ?>
            <div class="grid">
                <div class="field">
                    <label for="name">Location Name<span class="req">*</span></label>
                    <input id="name" name="name" value="<?= e($input['name']) ?>" required>
                </div>
                <div class="field">
                    <label for="type">Type<span class="req">*</span></label>
                    <select id="type" name="type" required>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= e($type) ?>" <?= $input['type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="district">District</label>
                    <input id="district" name="district" value="<?= e($input['district']) ?>">
                </div>
                <div class="field">
                    <label for="state">State</label>
                    <select id="state" name="state">
                        <option value="">-</option>
                        <?php foreach ($states as $state): ?>
                            <option value="<?= e($state) ?>" <?= $input['state'] === $state ? 'selected' : '' ?>><?= e($state) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="postcode">Postcode</label>
                    <input id="postcode" name="postcode" value="<?= e($input['postcode']) ?>">
                </div>
                <div class="field full">
                    <label for="address">Address</label>
                    <textarea id="address" name="address"><?= e($input['address']) ?></textarea>
                </div>
            </div>
            <div class="actions">
                <button type="submit"><?= $editId > 0 ? 'Update Location' : 'Create Location' ?></button>
                <?php if ($editId > 0): ?>
                    <a href="locations.php" style="display: inline-block; padding: 10px 14px; background: #e8eef3; color: var(--ink); text-decoration: none; border-radius: 10px; font-weight: 600;">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Location List</h2>
        <table>
            <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Type</th>
                <th>District</th>
                <th>State</th>
                <th>Postcode</th>
                <th>Address</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($locations === []): ?>
                <tr><td colspan="8">No locations found.</td></tr>
            <?php else: ?>
                <?php foreach ($locations as $location): ?>
                    <tr>
                        <td><?= e((string) $location['name']) ?></td>
                        <td><?= e((string) $location['type']) ?></td>
                        <td><?= e((string) ($location['district'] ?? '-')) ?></td>
                        <td><?= e((string) ($location['state'] ?? '-')) ?></td>
                        <td><?= e((string) ($location['postcode'] ?? '-')) ?></td>
                        <td><?= e((string) ($location['address'] ?? '-')) ?></td>
                        <td>
                            <div class="action-cell">
                                <a class="edit-btn" href="locations.php?edit=<?= (int) $location['id'] ?>">Edit</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this location?');">
                                    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $location['id'] ?>">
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
</body>
</html>
