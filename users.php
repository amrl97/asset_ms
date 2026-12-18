<?php

declare(strict_types=1);

session_start();

if (!isset($_SESSION['auth']) || !is_array($_SESSION['auth'])) {
    header('Location: login.php');
    exit;
}

$authUser = $_SESSION['auth'];
$currentRole = trim((string) ($authUser['role'] ?? 'Staff'));
$normalizedRole = strtolower($currentRole);
$isAdmin = $normalizedRole === 'admin';
$isManager = in_array($normalizedRole, ['manager', 'head of department', 'hod'], true);
$isManagement = $normalizedRole === 'management';

if (!$isAdmin && !$isManager && !$isManagement) {
    http_response_code(403);
    echo '<h2>Forbidden</h2><p>Only admins, management, and head of department users can access this page.</p>';
    exit;
}

require __DIR__ . '/src/UserRepository.php';
require __DIR__ . '/src/Csrf.php';
require __DIR__ . '/src/Navbar.php';
require __DIR__ . '/src/bootstrap.php';

$errors = [];
$flash = '';

$input = [
    'username' => '',
    'fullname' => '',
    'department' => '',
    'email' => '',
    'phone' => '',
    'role' => 'Staff',
    'password' => '',
    'password_confirm' => '',
    'is_active' => '1',
];

try {
    $repo = new UserRepository(app_pdo());
} catch (PDOException $exception) {
    http_response_code(500);
    echo '<h2>Database connection failed.</h2>';
    echo '<pre>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    exit;
}

$managerDepartment = '';
if ($isManager) {
    $managerUser = $repo->findById((int) ($authUser['id'] ?? 0));
    $managerDepartment = (string) ($managerUser['department'] ?? '');
    if ($managerDepartment === '') {
        http_response_code(403);
        echo '<h2>Forbidden</h2><p>Your department could not be resolved.</p>';
        exit;
    }
}

$departmentOptions = $isManager ? [$managerDepartment] : $repo->listDepartmentNames();
if ($departmentOptions !== [] && !in_array($input['department'], $departmentOptions, true)) {
    $input['department'] = $departmentOptions[0];
}

// Check if editing an existing user
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editingUser = null;
if ($editId > 0) {
    $editingUser = $repo->findById($editId);
    if ($editingUser) {
        if ($isManager && (string) ($editingUser['department'] ?? '') !== $managerDepartment) {
            http_response_code(403);
            echo '<h2>Forbidden</h2><p>You can only manage users from your department.</p>';
            exit;
        }

        $input = [
            'username' => (string) $editingUser['username'],
            'fullname' => (string) $editingUser['fullname'],
            'department' => (string) ($editingUser['department'] ?? ''),
            'email' => (string) ($editingUser['email'] ?? ''),
            'phone' => (string) ($editingUser['phone'] ?? ''),
            'role' => (string) $editingUser['role'],
            'password' => '',
            'password_confirm' => '',
            'is_active' => ((int) $editingUser['is_active'] === 1) ? '1' : '0',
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
            $userId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
            if ($userId > 0) {
                $targetUser = $repo->findById($userId);
                if ($isManager && ($targetUser === null || (string) ($targetUser['department'] ?? '') !== $managerDepartment)) {
                    $errors[] = 'You can only manage users from your department.';
                }

                if ($errors === []) {
                    try {
                        $repo->delete($userId);
                        header('Location: users.php?msg=deleted');
                        exit;
                    } catch (PDOException $exception) {
                        $errors[] = 'Failed to delete user: ' . $exception->getMessage();
                    }
                }
            } else {
                $errors[] = 'Invalid user ID.';
            }
        }
    } else {
        // Create or Update action
        $input = [
            'username' => trim((string) ($_POST['username'] ?? '')),
            'fullname' => trim((string) ($_POST['fullname'] ?? '')),
            'department' => trim((string) ($_POST['department'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'role' => trim((string) ($_POST['role'] ?? 'Staff')),
            'password' => (string) ($_POST['password'] ?? ''),
            'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
            'is_active' => ((string) ($_POST['is_active'] ?? '1')) === '1' ? '1' : '0',
        ];

        if ($input['fullname'] === '' || $input['department'] === '' || $input['phone'] === '') {
            $errors[] = 'Full name, department, and phone are required.';
        }

        if ($departmentOptions === []) {
            $errors[] = 'No departments found. Please create at least one department first.';
        } elseif (!in_array($input['department'], $departmentOptions, true)) {
            $errors[] = 'Invalid department selected.';
        }

        if ($isManager && $input['department'] !== $managerDepartment) {
            $errors[] = 'You can only manage users from your department.';
        }

        if (($isManager || $isManagement) && $input['role'] !== 'Staff') {
            $errors[] = 'Head of Department and Management users can only manage staff accounts.';
        }

        $allowedRoles = ['Admin', 'Staff'];
        if ($currentRole === 'Head of Department' || $currentRole === 'Manager' || $currentRole === 'hod' || $currentRole === 'Management') {
            $allowedRoles = ['Staff'];
        } elseif ($currentRole === 'Admin') {
            $allowedRoles = ['Admin', 'Staff', 'Head of Department', 'Management'];
        }

        if (!in_array($input['role'], $allowedRoles, true)) {
            $errors[] = 'Invalid role selected.';
        }

        if ($action === 'create' && $input['username'] === '') {
            $errors[] = 'Username is required.';
        }

        if ($action === 'create') {
            if (strlen($input['password']) < 8) {
                $errors[] = 'Password must be at least 8 characters.';
            }

            if ($input['password'] !== $input['password_confirm']) {
                $errors[] = 'Password confirmation does not match.';
            }
        }

        if ($input['email'] !== '' && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email format is invalid.';
        }

        if ($errors === []) {
            try {
                if ($action === 'create') {
                    $repo->create([
                        'username' => $input['username'],
                        'fullname' => $input['fullname'],
                        'department' => $input['department'],
                        'email' => $input['email'],
                        'phone' => $input['phone'],
                        'role' => $input['role'],
                        'password' => password_hash($input['password'], PASSWORD_DEFAULT),
                        'is_active' => $input['is_active'] === '1' ? 1 : 0,
                    ]);

                    header('Location: users.php?msg=created');
                    exit;
                } else if ($action === 'update') {
                    $userId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
                    if ($userId > 0) {
                        $targetUser = $repo->findById($userId);
                        if ($isManager && ($targetUser === null || (string) ($targetUser['department'] ?? '') !== $managerDepartment)) {
                            $errors[] = 'You can only manage users from your department.';
                        }

                        if ($errors === []) {
                            $repo->update($userId, [
                                'fullname' => $input['fullname'],
                                'department' => $input['department'],
                                'email' => $input['email'],
                                'phone' => $input['phone'],
                                'role' => $input['role'],
                                'is_active' => $input['is_active'] === '1' ? 1 : 0,
                            ]);

                            header('Location: users.php?msg=updated');
                            exit;
                        }
                    } else {
                        $errors[] = 'Invalid user ID.';
                    }
                }
            } catch (PDOException $exception) {
                if ((int) $exception->getCode() === 23000 || str_contains(strtolower($exception->getMessage()), 'unique')) {
                    $errors[] = 'Username already exists.';
                } else {
                    $errors[] = 'Failed to save user: ' . $exception->getMessage();
                }
            }
        }
    }
}

$msg = (string) ($_GET['msg'] ?? '');
if ($msg === 'created') {
    $flash = 'User account has been created.';
} else if ($msg === 'updated') {
    $flash = 'User account has been updated.';
} else if ($msg === 'deleted') {
    $flash = 'User account has been deleted.';
}

$users = $isManager
    ? $repo->listForDepartment($managerDepartment)
    : $repo->listAll();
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
    <title>Manage Users | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('users', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>Manage Users</h1>
        <p class="sub">Create staff/admin accounts and view user status.</p>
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
        <h2><?= $editId > 0 ? 'Edit User' : 'Create User' ?></h2>
        <form method="post" autocomplete="off">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="<?= $editId > 0 ? 'update' : 'create' ?>">
            <?php if ($editId > 0): ?>
                <input type="hidden" name="id" value="<?= $editId ?>">
            <?php endif; ?>
            <div class="grid">
                <div class="field">
                    <label for="username">Username<span class="req">*</span></label>
                    <input id="username" name="username" value="<?= e($input['username']) ?>" <?= $editId > 0 ? 'readonly' : 'required' ?>>
                </div>
                <div class="field">
                    <label for="fullname">Full Name<span class="req">*</span></label>
                    <input id="fullname" name="fullname" value="<?= e($input['fullname']) ?>" required>
                </div>
                <div class="field">
                    <label for="department">Department<span class="req">*</span></label>
                    <select id="department" name="department" required>
                        <option value="">-</option>
                        <?php foreach ($departmentOptions as $department): ?>
                            <option value="<?= e($department) ?>" <?= $input['department'] === $department ? 'selected' : '' ?>>
                                <?= e($department) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" value="<?= e($input['email']) ?>">
                </div>
                <div class="field">
                    <label for="phone">Phone<span class="req">*</span></label>
                    <input id="phone" name="phone" value="<?= e($input['phone']) ?>" required>
                </div>
                <div class="field">
                    <label for="role">Role</label>
                    <select id="role" name="role">
                        <?php if ($isManager): ?>
                            <option value="Staff" <?= $input['role'] === 'Staff' ? 'selected' : '' ?>>Staff</option>
                        <?php else: ?>
                            <option value="Staff" <?= $input['role'] === 'Staff' ? 'selected' : '' ?>>Staff</option>
                            <option value="Admin" <?= $input['role'] === 'Admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="Head of Department" <?= $input['role'] === 'Head of Department' ? 'selected' : '' ?>>Head of Department</option>
                            <option value="Management" <?= $input['role'] === 'Management' ? 'selected' : '' ?>>Management</option>
                        <?php endif; ?>
                    </select>
                </div>
                <?php if ($editId === 0): ?>
                    <div class="field">
                        <label for="password">Password<span class="req">*</span></label>
                        <input id="password" name="password" type="password" required>
                    </div>
                    <div class="field">
                        <label for="password_confirm">Confirm Password<span class="req">*</span></label>
                        <input id="password_confirm" name="password_confirm" type="password" required>
                    </div>
                <?php endif; ?>
                <div class="field">
                    <label for="is_active">Active</label>
                    <select id="is_active" name="is_active">
                        <option value="1" <?= $input['is_active'] === '1' ? 'selected' : '' ?>>Yes</option>
                        <option value="0" <?= $input['is_active'] === '0' ? 'selected' : '' ?>>No</option>
                    </select>
                </div>
            </div>
            <div class="actions">
                <button class="btn primary" type="submit"><?= $editId > 0 ? 'Update User' : 'Create User' ?></button>
                <?php if ($editId > 0): ?>
                    <a class="btn neutral" href="users.php">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Users</h2>
        <table>
            <thead>
            <tr>
                <th>Username</th>
                <th>Full Name</th>
                <th>Department</th>
                <th>Role</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($users === []): ?>
                <tr>
                    <td colspan="8">No users found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= e((string) $user['username']) ?></td>
                        <td><?= e((string) $user['fullname']) ?></td>
                        <td><?= e((string) ($user['department'] ?? '-')) ?></td>
                        <td><?= e((string) $user['role']) ?></td>
                        <td><?= ((int) $user['is_active'] === 1) ? 'active' : 'inactive' ?></td>
                        <td><?= e((string) $user['created_at']) ?></td>
                        <td>
                            <div class="action-cell">
                                <a class="edit-btn" href="users.php?edit=<?= (int) $user['id'] ?>">Edit</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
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
