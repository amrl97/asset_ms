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
require __DIR__ . '/src/TOTP.php';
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

// Check if 2FA is already enabled
if ((int) ($user['two_factor_enabled'] ?? 0) === 1) {
    // User has already enabled 2FA, redirect to appropriate page
    $normalizedRole = strtolower(trim((string) ($user['role'] ?? 'Staff')));
    $redirectTarget = $normalizedRole === 'admin' ? 'index.php' : 'assets.php';
    header('Location: ' . $redirectTarget);
    exit;
}

$errors = [];
$flash = '';
$showSetup = true;
$secret = $_SESSION['2fa_setup_secret'] ?? '';
$qrCodeURL = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'generate');

    if (!verify_csrf_token((string) ($_POST['_token'] ?? ''))) {
        $errors[] = 'Invalid request token. Please refresh and try again.';
    }

    if ($action === 'generate') {
        if ($errors === []) {
            $secret = TOTP::generateSecret();
            $_SESSION['2fa_setup_secret'] = $secret;
            $showSetup = true;
        }
    } elseif ($action === 'verify') {
        $secret = $_SESSION['2fa_setup_secret'] ?? '';
        $code = (string) ($_POST['2fa_code'] ?? '');

        if ($secret === '') {
            $errors[] = 'Setup session expired. Please start again.';
        } elseif ($code === '') {
            $errors[] = '2FA code is required.';
        } elseif (!preg_match('/^\d{6}$/', $code)) {
            $errors[] = '2FA code must be 6 digits.';
        }

        if ($errors === []) {
            if (!TOTP::verify($secret, $code)) {
                $errors[] = 'Invalid 2FA code. Please try again.';
            }
        }

        if ($errors === []) {
            try {
                $repo->enable2FA($userId, $secret);
                unset($_SESSION['2fa_setup_secret']);
                
                // Redirect to main page
                $normalizedRole = strtolower(trim((string) ($user['role'] ?? 'Staff')));
                $redirectTarget = $normalizedRole === 'admin' ? 'index.php' : 'assets.php';
                header('Location: ' . $redirectTarget);
                exit;
            } catch (PDOException $exception) {
                $errors[] = 'Failed to enable 2FA: ' . $exception->getMessage();
            }
        }
    }
}

if ($showSetup && $secret === '') {
    $secret = TOTP::generateSecret();
    $_SESSION['2fa_setup_secret'] = $secret;
}

if ($showSetup && $secret !== '') {
    $qrCodeURL = TOTP::getQRCodeURL($secret, (string) ($user['username'] ?? 'user'));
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
    <title>Setup 2FA | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
    <style>
        .qr-code-container {
            text-align: center;
            margin: 20px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .qr-code-container img {
            max-width: 250px;
            height: auto;
        }

        .secret-key {
            background: #f0f0f0;
            padding: 15px;
            border-radius: 8px;
            font-family: monospace;
            word-break: break-all;
            margin: 15px 0;
            font-size: 0.9rem;
        }

        .setup-instruction {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin: 15px 0;
            border-radius: 4px;
        }

        .code-input {
            font-size: 1.2rem;
            letter-spacing: 0.5rem;
            text-align: center;
            width: 100%;
            max-width: 200px;
        }
    </style>
</head>
<body>
<?php render_navbar('setup-2fa', true, false, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'Staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>Set Up Two-Factor Authentication</h1>
        <p class="sub">Secure your account with two-factor authentication using an authenticator app.</p>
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

    <?php if ($showSetup): ?>
        <div class="card">
            <h2>Step 1: Download an Authenticator App</h2>
            <p>You'll need an authenticator app to generate codes. Download one of these:</p>
            <ul>
                <li><strong>Google Authenticator</strong> (iOS, Android, Web)</li>
                <li><strong>Microsoft Authenticator</strong> (iOS, Android)</li>
                <li><strong>Authy</strong> (iOS, Android, Desktop, Browser)</li>
                <li><strong>FreeOTP</strong> (iOS, Android)</li>
            </ul>
        </div>

        <div class="card">
            <h2>Step 2: Scan QR Code</h2>
            <p>Open your authenticator app and scan this QR code:</p>
            <div class="qr-code-container">
                <img src="<?= e($qrCodeURL) ?>" alt="2FA QR Code">
            </div>
            <p>If you can't scan the code, enter this key manually:</p>
            <div class="secret-key"><?= e($secret) ?></div>
        </div>

        <div class="card">
            <h2>Step 3: Verify 2FA Code</h2>
            <p>Enter the 6-digit code from your authenticator app:</p>
            <form method="post" autocomplete="off">
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action" value="verify">
                <div style="text-align: center;">
                    <input
                        class="code-input"
                        name="2fa_code"
                        type="text"
                        inputmode="numeric"
                        placeholder="000000"
                        maxlength="6"
                        pattern="[0-9]{6}"
                        required
                    >
                </div>
                <div class="actions" style="justify-content: center;">
                    <button class="btn primary" type="submit">Verify & Enable 2FA</button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="card">
            <h2>2FA Setup Complete</h2>
            <p>Your two-factor authentication has been successfully enabled. You will be asked to enter a code from your authenticator app when you log in.</p>
            <div class="actions">
                <a class="btn primary" href="<?= $authUser['role'] === 'Admin' ? 'index.php' : 'assets.php' ?>">Continue to Dashboard</a>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
