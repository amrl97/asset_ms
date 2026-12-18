<?php

declare(strict_types=1);

session_start();

if (!isset($_SESSION['auth']) || !is_array($_SESSION['auth'])) {
    header('Location: login.php');
    exit;
}

$authUser = $_SESSION['auth'];
$currentRole = (string) ($authUser['role'] ?? 'Staff');
$isAdminOrManagement = $currentRole === 'Admin' || $currentRole === 'Management';

require __DIR__ . '/src/AdminRepository.php';
require __DIR__ . '/src/Csrf.php';
require __DIR__ . '/src/Navbar.php';
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/UserRepository.php';

$errors = [];
$flash = '';

try {
    $userRepo = new UserRepository(app_pdo());
    $adminRepo = new AdminRepository(app_pdo());
} catch (PDOException $exception) {
    http_response_code(500);
    echo '<h2>Database connection failed.</h2>';
    echo '<pre>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    exit;
}

if (!$isAdminOrManagement) {
    http_response_code(403);
    echo '<h2>Forbidden</h2>';
    echo '<p>Only administrators and management can access this page.</p>';
    exit;
}

$userId = isset($authUser['id']) ? (int) $authUser['id'] : 0;
if ($userId <= 0) {
    http_response_code(403);
    echo '<h2>Unauthorized</h2>';
    echo '<p>Unable to resolve your account. Please log in again.</p>';
    exit;
}

$user = $userRepo->findById($userId);
if ($user === null) {
    http_response_code(404);
    echo '<h2>User not found.</h2>';
    exit;
}

$input = [
    'username' => (string) ($user['username'] ?? ''),
    'fullname' => (string) ($user['fullname'] ?? ''),
    'department' => (string) ($user['department'] ?? ''),
    'email' => (string) ($user['email'] ?? ''),
    'phone' => (string) ($user['phone'] ?? ''),
    'role' => (string) ($user['role'] ?? 'Staff'),
    'password' => '',
    'password_confirm' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = [
        'username' => (string) ($_POST['username'] ?? $input['username']),
        'fullname' => trim((string) ($_POST['fullname'] ?? '')),
        'department' => (string) ($user['department'] ?? ''),
        'email' => trim((string) ($_POST['email'] ?? '')),
        'phone' => trim((string) ($_POST['phone'] ?? '')),
        'role' => (string) ($user['role'] ?? 'Staff'),
        'password' => (string) ($_POST['password'] ?? ''),
        'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
    ];

    if ($input['fullname'] === '') {
        $errors[] = 'Full name is required.';
    }

    if ($input['phone'] === '') {
        $errors[] = 'Phone number is required.';
    }

    if ($input['email'] !== '' && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email format is invalid.';
    }

    if ($input['password'] !== '') {
        if (strlen($input['password']) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }

        if ($input['password'] !== $input['password_confirm']) {
            $errors[] = 'Password confirmation does not match.';
        }
    }

    if ($errors === []) {
        try {
            $userRepo->updateProfile($userId, [
                'fullname' => $input['fullname'],
                'email' => $input['email'],
                'phone' => $input['phone'],
                'password' => $input['password'],
            ]);

            $_SESSION['auth']['fullname'] = $input['fullname'];

            $flash = $input['password'] !== '' ? 'Profile updated and password reset successfully.' : 'Profile updated successfully.';
            $input['password'] = '';
            $input['password_confirm'] = '';
        } catch (PDOException $exception) {
            $errors[] = 'Failed to update profile: ' . $exception->getMessage();
        }
    }
}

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
    <title>Profile | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php $isAdmin = $currentRole === 'Admin'; render_navbar('profile', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>My Profile</h1>
        <p class="sub">Update your contact details and reset your password. Assigned assets appear below if you have any.</p>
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
        <h2>Edit Profile</h2>
        <form method="post" autocomplete="off">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            <div class="grid">
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" value="<?= e($input['username']) ?>" readonly>
                </div>
                <div class="field">
                    <label for="role">Role</label>
                    <input id="role" name="role" value="<?= e($input['role']) ?>" readonly>
                </div>
                <div class="field">
                    <label for="fullname">Full Name<span class="req">*</span></label>
                    <input id="fullname" name="fullname" value="<?= e($input['fullname']) ?>" required>
                </div>
                <div class="field">
                    <label for="department">Department</label>
                    <input id="department" name="department" value="<?= e($input['department']) ?>" readonly>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="<?= e($input['email']) ?>">
                </div>
                <div class="field">
                    <label for="phone">Phone<span class="req">*</span></label>
                    <input id="phone" name="phone" value="<?= e($input['phone']) ?>" required>
                </div>
                <div class="field">
                    <label for="password">Reset Password</label>
                    <input id="password" name="password" type="password" placeholder="Leave blank to keep current">
                </div>
                <div class="field">
                    <label for="password_confirm">Confirm New Password</label>
                    <input id="password_confirm" name="password_confirm" type="password" placeholder="Leave blank to keep current">
                </div>
            </div>
            <div class="actions">
                <button type="submit">Save Profile</button>
            </div>
        </form>
    </div>

</div>
</body>
</html>
