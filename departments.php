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
    'role' => '',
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
$editingDepartment = null;
if ($editId > 0) {
    $editingDepartment = $repo->findDepartmentById($editId);
    if ($editingDepartment) {
        $input = [
            'name' => (string) $editingDepartment['name'],
            'role' => (string) ($editingDepartment['role'] ?? ''),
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
            $departmentId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            if ($departmentId > 0) {
                try {
                    $repo->deleteDepartment($departmentId);
                    header('Location: departments.php?msg=deleted');
                    exit;
                } catch (PDOException $exception) {
                    $errors[] = 'Failed to delete department: ' . $exception->getMessage();
                }
            } else {
                $errors[] = 'Invalid department ID.';
            }
        }
    } else {
        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'role' => trim((string) ($_POST['role'] ?? '')),
        ];

        if ($input['name'] === '') {
            $errors[] = 'Department name is required.';
        }

        if ($errors === []) {
            try {
                if ($action === 'create') {
                    $repo->createDepartment($input);
                    header('Location: departments.php?msg=created');
                    exit;
                } else if ($action === 'update') {
                    $departmentId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
                    if ($departmentId > 0) {
                        $repo->updateDepartment($departmentId, $input);
                        header('Location: departments.php?msg=updated');
                        exit;
                    } else {
                        $errors[] = 'Invalid department ID.';
                    }
                }
            } catch (PDOException $exception) {
                if ((int) $exception->getCode() === 23000 || str_contains(strtolower($exception->getMessage()), 'duplicate')) {
                    $errors[] = 'Department name already exists.';
                } else {
                    $errors[] = 'Failed to save department: ' . $exception->getMessage();
                }
            }
        }
    }
}

if ((string) ($_GET['msg'] ?? '') === 'created') {
    $flash = 'Department has been created.';
} else if ((string) ($_GET['msg'] ?? '') === 'updated') {
    $flash = 'Department has been updated.';
} else if ((string) ($_GET['msg'] ?? '') === 'deleted') {
    $flash = 'Department has been deleted.';
}

$departments = $repo->listDepartments();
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
    <title>Departments | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('departments', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>Departments</h1>
        <p class="sub">Manage departments and their role descriptions.</p>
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
        <h2><?= $editId > 0 ? 'Edit Department' : 'Create Department' ?></h2>
        <form method="post" autocomplete="off">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="<?= $editId > 0 ? 'update' : 'create' ?>">
            <?php if ($editId > 0): ?>
                <input type="hidden" name="id" value="<?= $editId ?>">
            <?php endif; ?>
            <div class="grid">
                <div class="field">
                    <label for="name">Department Name<span class="req">*</span></label>
                    <input id="name" name="name" value="<?= e($input['name']) ?>" required>
                </div>
                <div class="field full">
                    <label for="role">Role Description</label>
                    <textarea id="role" name="role"><?= e($input['role']) ?></textarea>
                </div>
            </div>
            <div class="actions">
                <button type="submit"><?= $editId > 0 ? 'Update Department' : 'Create Department' ?></button>
                <?php if ($editId > 0): ?>
                    <a href="departments.php" style="display: inline-block; padding: 10px 14px; background: #e8eef3; color: var(--ink); text-decoration: none; border-radius: 10px; font-weight: 600;">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Department List</h2>
        <table>
            <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Role Description</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($departments === []): ?>
                <tr><td colspan="4">No departments found.</td></tr>
            <?php else: ?>
                <?php foreach ($departments as $department): ?>
                    <tr>
                        <td><?= e((string) $department['name']) ?></td>
                        <td><?= e((string) ($department['role'] ?? '-')) ?></td>
                        <td>
                            <div class="action-cell">
                                <a class="edit-btn" href="departments.php?edit=<?= (int) $department['id'] ?>">Edit</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this department?');">
                                    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $department['id'] ?>">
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
