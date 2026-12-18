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
    'name' => '',
];

try {
    $repo = new AdminRepository(app_pdo());
    $types = $repo->listAssetTypes();
} catch (PDOException $exception) {
    http_response_code(500);
    echo '<h2>Database connection failed.</h2>';
    echo '<pre>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    exit;
}

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId > 0) {
    $editing = $repo->findAssetTypeById($editId);
    if ($editing) {
        $input['name'] = (string) $editing['name'];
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
            $typeId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            if ($typeId > 0) {
                try {
                    $repo->deleteAssetType($typeId);
                    header('Location: asset_types.php?msg=deleted');
                    exit;
                } catch (PDOException $exception) {
                    $errors[] = 'Failed to delete asset type: ' . $exception->getMessage();
                }
            } else {
                $errors[] = 'Invalid asset type ID.';
            }
        }
    } else {
        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
        ];

        if ($input['name'] === '') {
            $errors[] = 'Name is required.';
        }

        if ($errors === []) {
            try {
                if ($action === 'create') {
                    $repo->createAssetType($input);
                    header('Location: asset_types.php?msg=created');
                    exit;
                } else if ($action === 'update') {
                    $typeId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
                    if ($typeId > 0) {
                        $repo->updateAssetType($typeId, $input);
                        header('Location: asset_types.php?msg=updated');
                        exit;
                    } else {
                        $errors[] = 'Invalid asset type ID.';
                    }
                }
            } catch (PDOException $exception) {
                if ((int) $exception->getCode() === 23000 || str_contains(strtolower($exception->getMessage()), 'duplicate')) {
                    $errors[] = 'Asset type already exists.';
                } else {
                    $errors[] = 'Failed to save asset type: ' . $exception->getMessage();
                }
            }
        }
    }
}

if ((string) ($_GET['msg'] ?? '') === 'created') {
    $flash = 'Asset type has been created.';
} else if ((string) ($_GET['msg'] ?? '') === 'updated') {
    $flash = 'Asset type has been updated.';
} else if ((string) ($_GET['msg'] ?? '') === 'deleted') {
    $flash = 'Asset type has been deleted.';
}

$types = $repo->listAssetTypes();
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
    <title>Asset Types | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('asset_types', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>Asset Types</h1>
        <p class="sub">Manage the asset type lookup values.</p>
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
        <h2><?= $editId > 0 ? 'Edit Type' : 'Create Type' ?></h2>
        <form method="post" autocomplete="off">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="<?= $editId > 0 ? 'update' : 'create' ?>">
            <?php if ($editId > 0): ?>
                <input type="hidden" name="id" value="<?= $editId ?>">
            <?php endif; ?>
            <div class="grid">
                <div class="field full">
                    <label for="name">Name<span class="req">*</span></label>
                    <input id="name" name="name" value="<?= e($input['name']) ?>" required>
                </div>
            </div>
            <div class="actions">
                <button type="submit"><?= $editId > 0 ? 'Update Type' : 'Create Type' ?></button>
                <?php if ($editId > 0): ?>
                    <a href="asset_types.php" style="display: inline-block; padding: 10px 14px; background: #e8eef3; color: var(--ink); text-decoration: none; border-radius: 10px; font-weight: 600;">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Type List</h2>
        <table>
            <thead>
            <tr>
                <th>Name</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($types === []): ?>
                <tr><td colspan="3">No types found.</td></tr>
            <?php else: ?>
                <?php foreach ($types as $type): ?>
                    <tr>
                        <td><?= e((string) $type['name']) ?></td>
                        <td>
                            <div class="action-cell">
                                <a class="edit-btn" href="asset_types.php?edit=<?= (int) $type['id'] ?>">Edit</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this type?');">
                                    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $type['id'] ?>">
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
