<?php

declare(strict_types=1);

session_start();

// Check if user has pending 2FA verification
if (!isset($_SESSION['pending_2fa']) || $_SESSION['pending_2fa'] !== true) {
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['pending_user']) || !is_array($_SESSION['pending_user'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

require __DIR__ . '/src/TOTP.php';
require __DIR__ . '/src/Csrf.php';
require __DIR__ . '/src/Navbar.php';
require __DIR__ . '/src/bootstrap.php';

$pendingUser = $_SESSION['pending_user'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['_token'] ?? ''))) {
        $error = 'Invalid request token. Please refresh and try again.';
    }

    $code = (string) ($_POST['2fa_code'] ?? '');

    if ($error === '' && $code === '') {
        $error = '2FA code is required.';
    } elseif ($error === '' && !preg_match('/^\d{6}$/', $code)) {
        $error = '2FA code must be 6 digits.';
    }

    if ($error === '') {
        $secret = (string) ($pendingUser['two_factor_secret'] ?? '');
        if ($secret === '') {
            $error = '2FA is not properly configured. Please contact support.';
        } elseif (!TOTP::verify($secret, $code)) {
            $error = 'Invalid 2FA code. Please try again.';
        }
    }

    if ($error === '') {
        // 2FA verification successful
        session_regenerate_id(true);
        $_SESSION['auth'] = [
            'id' => (int) $pendingUser['id'],
            'username' => (string) $pendingUser['username'],
            'fullname' => (string) $pendingUser['fullname'],
            'role' => (string) $pendingUser['role'],
            'password_changed' => (int) ($pendingUser['password_changed'] ?? 1),
        ];
        unset($_SESSION['pending_2fa']);
        unset($_SESSION['pending_user']);

        $redirectTarget = $pendingUser['role'] === 'Admin' ? 'index.php' : 'assets.php';
        header('Location: ' . $redirectTarget);
        exit;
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
    <title>Verify 2FA | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
    <style>
        .code-input {
            font-size: 1.2rem;
            letter-spacing: 0.5rem;
            text-align: center;
            width: 100%;
            max-width: 200px;
            margin: 20px auto;
        }

        .code-input-wrapper {
            text-align: center;
        }
    </style>
</head>
<body class="login-page">
<?php render_navbar('login'); ?>
<div class="login-wrap">
    <div class="card">
        <h1>Enter 2FA Code</h1>
        <p>Enter the 6-digit code from your authenticator app.</p>

        <?php if ($error !== ''): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            <div class="code-input-wrapper">
                <input
                    class="code-input"
                    name="2fa_code"
                    type="text"
                    inputmode="numeric"
                    placeholder="000000"
                    maxlength="6"
                    pattern="[0-9]{6}"
                    required
                    autofocus
                >
            </div>
            <button type="submit">Verify</button>
        </form>

        <div class="hint">
            <a href="login.php">Back to login</a>
        </div>
    </div>
</div>
</body>
</html>
