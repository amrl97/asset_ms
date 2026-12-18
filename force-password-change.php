<?php

declare(strict_types=1);

session_start();

if (!isset($_SESSION['auth']) || !is_array($_SESSION['auth'])) {
    header('Location: login.php');
    exit;
}

$authUser = $_SESSION['auth'];
$userId = (int) ($authUser['id'] ?? 0);

if ($userId <= 0) {
    session_destroy();
    header('Location: login.php');
    exit;
}

require __DIR__ . '/src/UserRepository.php';
require __DIR__ . '/src/Csrf.php';
require __DIR__ . '/src/Navbar.php';
require __DIR__ . '/src/bootstrap.php';

try {
    $repo = new UserRepository(app_pdo());
} catch (PDOException $exception) {
    http_response_code(500);
    echo '<h2>Database connection failed.</h2>';
    echo '<pre>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    exit;
}

$user = $repo->findById($userId);
if ($user === null) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Check if password has already been changed
if ((int) ($user['password_changed'] ?? 0) === 1) {
    // User has already changed password, redirect to appropriate page
    $normalizedRole = strtolower(trim((string) ($user['role'] ?? 'Staff')));
    $redirectTarget = $normalizedRole === 'admin' ? 'index.php' : 'assets.php';
    header('Location: ' . $redirectTarget);
    exit;
}

$errors = [];
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['_token'] ?? ''))) {
        $errors[] = 'Invalid request token. Please refresh and try again.';
    }

    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $errors[] = 'All fields are required.';
    }

    if ($errors === []) {
        $storedPassword = (string) ($user['password'] ?? '');
        $isHashValid = password_verify($currentPassword, $storedPassword);
        $isLegacyPasswordValid = hash_equals($storedPassword, $currentPassword);

        if (!$isHashValid && !$isLegacyPasswordValid) {
            $errors[] = 'Current password is incorrect.';
        }
    }

    if ($errors === []) {
        if (strlen($newPassword) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }

        if ($newPassword !== $confirmPassword) {
            $errors[] = 'Password confirmation does not match.';
        }

        if ($newPassword === $currentPassword) {
            $errors[] = 'New password must be different from current password.';
        }
    }

    if ($errors === []) {
        try {
            $repo->markPasswordChanged($userId, password_hash($newPassword, PASSWORD_DEFAULT));
            $flash = 'Password changed successfully. Redirecting to setup 2FA...';

            // Redirect to 2FA setup
            header('Refresh: 1; url=setup-2fa.php');
        } catch (PDOException $exception) {
            $errors[] = 'Failed to update password: ' . $exception->getMessage();
        }
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$csrfToken = csrf_token();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change Password | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('force-password-change', true, false, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'Staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>Change Your Password</h1>
        <p class="sub">Your account was just created. You must change your password before continuing.</p>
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
        <form method="post" autocomplete="off">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            <div class="grid">
                <div class="field full">
                    <label for="current_password">Current Password<span class="req">*</span></label>
                    <input id="current_password" name="current_password" type="password" required>
                </div>
                <div class="field full">
                    <label for="new_password">New Password<span class="req">*</span></label>
                    <input id="new_password" name="new_password" type="password" required>
                    <small>Minimum 8 characters</small>
                </div>
                <div class="field full">
                    <label for="confirm_password">Confirm New Password<span class="req">*</span></label>
                    <input id="confirm_password" name="confirm_password" type="password" required>
                </div>
            </div>
            <div class="actions">
                <button class="btn primary" type="submit">Change Password</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
