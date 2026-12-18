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
    'contact' => '',
    'email' => '',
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
$editingSupplier = null;
if ($editId > 0) {
    $editingSupplier = $repo->findSupplierById($editId);
    if ($editingSupplier) {
        $input = [
            'name' => (string) $editingSupplier['name'],
            'contact' => (string) ($editingSupplier['contact'] ?? ''),
            'email' => (string) ($editingSupplier['email'] ?? ''),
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
            $supplierId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            if ($supplierId > 0) {
                try {
                    $repo->deleteSupplier($supplierId);
                    header('Location: suppliers.php?msg=deleted');
                    exit;
                } catch (PDOException $exception) {
                    $errors[] = 'Failed to delete supplier: ' . $exception->getMessage();
                }
            } else {
                $errors[] = 'Invalid supplier ID.';
            }
        }
    } else {
        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'contact' => trim((string) ($_POST['contact'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
        ];

        if ($input['name'] === '') {
            $errors[] = 'Supplier name is required.';
        }

        if ($input['email'] !== '' && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email format is invalid.';
        }

        if ($errors === []) {
            try {
                if ($action === 'create') {
                    $repo->createSupplier($input);
                    header('Location: suppliers.php?msg=created');
                    exit;
                } else if ($action === 'update') {
                    $supplierId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
                    if ($supplierId > 0) {
                        $repo->updateSupplier($supplierId, $input);
                        header('Location: suppliers.php?msg=updated');
                        exit;
                    } else {
                        $errors[] = 'Invalid supplier ID.';
                    }
                }
            } catch (PDOException $exception) {
                $errors[] = 'Failed to save supplier: ' . $exception->getMessage();
            }
        }
    }
}

if ((string) ($_GET['msg'] ?? '') === 'created') {
    $flash = 'Supplier has been created.';
} else if ((string) ($_GET['msg'] ?? '') === 'updated') {
    $flash = 'Supplier has been updated.';
} else if ((string) ($_GET['msg'] ?? '') === 'deleted') {
    $flash = 'Supplier has been deleted.';
}

$suppliers = $repo->listSuppliers();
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
    <title>Suppliers | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('suppliers', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>Suppliers</h1>
        <p class="sub">Manage vendor and supplier references.</p>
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
        <h2><?= $editId > 0 ? 'Edit Supplier' : 'Create Supplier' ?></h2>
        <form method="post" autocomplete="off">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="<?= $editId > 0 ? 'update' : 'create' ?>">
            <?php if ($editId > 0): ?>
                <input type="hidden" name="id" value="<?= $editId ?>">
            <?php endif; ?>
            <div class="grid">
                <div class="field">
                    <label for="name">Supplier Name<span class="req">*</span></label>
                    <input id="name" name="name" value="<?= e($input['name']) ?>" required>
                </div>
                <div class="field">
                    <label for="contact">Contact</label>
                    <input id="contact" name="contact" value="<?= e($input['contact']) ?>">
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" value="<?= e($input['email']) ?>">
                </div>
            </div>
            <div class="actions">
                <button type="submit"><?= $editId > 0 ? 'Update Supplier' : 'Create Supplier' ?></button>
                <?php if ($editId > 0): ?>
                    <a href="suppliers.php" style="display: inline-block; padding: 10px 14px; background: #e8eef3; color: var(--ink); text-decoration: none; border-radius: 10px; font-weight: 600;">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Supplier List</h2>
        <table>
            <thead>
            <tr>
                <th>Name</th>
                <th>Contact</th>
                <th>Email</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($suppliers === []): ?>
                <tr><td colspan="5">No suppliers found.</td></tr>
            <?php else: ?>
                <?php foreach ($suppliers as $supplier): ?>
                    <tr>
                        <td><?= e((string) $supplier['name']) ?></td>
                        <td><?= e((string) ($supplier['contact'] ?? '-')) ?></td>
                        <td><?= e((string) ($supplier['email'] ?? '-')) ?></td>
                        <td>
                            <div class="action-cell">
                                <a class="edit-btn" href="suppliers.php?edit=<?= (int) $supplier['id'] ?>">Edit</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this supplier?');">
                                    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $supplier['id'] ?>">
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
