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
$assetTypes = [];

$input = [
    'name' => '',
    'code' => '',
    'type' => '1',
    'description' => '',
];

try {
    $repo = new AdminRepository(app_pdo());
    $assetTypes = $repo->listAssetTypes();
} catch (PDOException $exception) {
    http_response_code(500);
    echo '<h2>Database connection failed.</h2>';
    echo '<pre>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    exit;
}

// Check if editing
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editingCategory = null;
if ($editId > 0) {
    $editingCategory = $repo->findCategoryById($editId);
    if ($editingCategory) {
        $input = [
            'name' => (string) $editingCategory['name'],
            'code' => (string) $editingCategory['code'],
            'type' => (string) $editingCategory['type'],
            'description' => (string) ($editingCategory['description'] ?? ''),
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
            $categoryId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            if ($categoryId > 0) {
                try {
                    $repo->deleteCategory($categoryId);
                    header('Location: categories.php?msg=deleted');
                    exit;
                } catch (PDOException $exception) {
                    $errors[] = 'Failed to delete category: ' . $exception->getMessage();
                }
            } else {
                $errors[] = 'Invalid category ID.';
            }
        }
    } else {
        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'code' => trim((string) ($_POST['code'] ?? '')),
            'type' => trim((string) ($_POST['type'] ?? '1')),
            'description' => trim((string) ($_POST['description'] ?? '')),
        ];

        if ($input['name'] === '') {
            $errors[] = 'Category name is required.';
        }

        if ($input['code'] === '') {
            $errors[] = 'Category code is required.';
        }

        $validTypeIds = array_map(static fn (array $type): string => (string) $type['id'], $assetTypes);
        if (!in_array($input['type'], $validTypeIds, true)) {
            $errors[] = 'Invalid asset type selected.';
        }

        if ($errors === []) {
            try {
                if ($action === 'create') {
                    $repo->createCategory($input);
                    header('Location: categories.php?msg=created');
                    exit;
                } else if ($action === 'update') {
                    $categoryId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
                    if ($categoryId > 0) {
                        $repo->updateCategory($categoryId, $input);
                        header('Location: categories.php?msg=updated');
                        exit;
                    } else {
                        $errors[] = 'Invalid category ID.';
                    }
                }
            } catch (PDOException $exception) {
                if ((int) $exception->getCode() === 23000 || str_contains(strtolower($exception->getMessage()), 'duplicate')) {
                    $errors[] = 'Category name or code already exists.';
                } else {
                    $errors[] = 'Failed to save category: ' . $exception->getMessage();
                }
            }
        }
    }
}

if ((string) ($_GET['msg'] ?? '') === 'created') {
    $flash = 'Category has been created.';
} else if ((string) ($_GET['msg'] ?? '') === 'updated') {
    $flash = 'Category has been updated.';
} else if ((string) ($_GET['msg'] ?? '') === 'deleted') {
    $flash = 'Category has been deleted.';
}

$categories = $repo->listCategories();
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
    <title>Categories | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('categories', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>Categories</h1>
        <p class="sub">Manage asset categories used in asset records.</p>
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
        <h2><?= $editId > 0 ? 'Edit Category' : 'Create Category' ?></h2>
        <form method="post" autocomplete="off">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="<?= $editId > 0 ? 'update' : 'create' ?>">
            <?php if ($editId > 0): ?>
                <input type="hidden" name="id" value="<?= $editId ?>">
            <?php endif; ?>
            <div class="grid">
                <div class="field">
                    <label for="name">Category Name<span class="req">*</span></label>
                    <input id="name" name="name" value="<?= e($input['name']) ?>" required>
                </div>
                <div class="field">
                    <label for="code">Category Code<span class="req">*</span></label>
                    <input id="code" name="code" value="<?= e($input['code']) ?>" maxlength="20" placeholder="LAP" required>
                </div>
                <div class="field">
                    <label for="type">Asset Type<span class="req">*</span></label>
                    <select id="type" name="type" required>
                        <?php foreach ($assetTypes as $type): ?>
                            <option value="<?= (int) $type['id'] ?>" <?= $input['type'] === (string) $type['id'] ? 'selected' : '' ?>><?= e((string) $type['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field full">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"><?= e($input['description']) ?></textarea>
                </div>
            </div>
            <div class="actions">
                <button type="submit"><?= $editId > 0 ? 'Update Category' : 'Create Category' ?></button>
                <?php if ($editId > 0): ?>
                    <a href="categories.php" style="display: inline-block; padding: 10px 14px; background: #e8eef3; color: var(--ink); text-decoration: none; border-radius: 10px; font-weight: 600;">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Category List</h2>
        <table>
            <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Code</th>
                <th>Type</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($categories === []): ?>
                <tr><td colspan="6">No categories found.</td></tr>
            <?php else: ?>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?= e((string) $category['name']) ?></td>
                        <td><?= e((string) $category['code']) ?></td>
                        <td><?= e((string) $category['type_name']) ?></td>
                        <td><?= e((string) ($category['description'] ?? '-')) ?></td>
                        <td>
                            <div class="action-cell">
                                <a class="edit-btn" href="categories.php?edit=<?= (int) $category['id'] ?>">Edit</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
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
