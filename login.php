<?php

declare(strict_types=1);

session_start();

if (isset($_SESSION['auth']) && is_array($_SESSION['auth'])) {
    $currentRole = (string) ($_SESSION['auth']['role'] ?? 'Staff');
    $redirectTarget = $currentRole === 'Admin' ? 'index.php' : 'assets.php';
    header('Location: ' . $redirectTarget);
    exit;
}

require __DIR__ . '/src/AuthRepository.php';
require __DIR__ . '/src/Csrf.php';
require __DIR__ . '/src/bootstrap.php';

$error = '';
$username = '';

try {
    $authRepo = new AuthRepository(app_pdo());
} catch (PDOException $exception) {
    http_response_code(500);
    echo '<h2>Database connection failed.</h2>';
    echo '<p>Please import <code>database/mysql_schema.sql</code> and check your DB credentials.</p>';
    echo '<pre>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['_token'] ?? ''))) {
        $error = 'Invalid request token. Please refresh and try again.';
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($error === '' && ($username === '' || $password === '')) {
        $error = 'Username and password are required.';
    } elseif ($error === '') {
        $user = $authRepo->authenticate($username, $password);

        if ($user === null) {
            $error = 'Invalid credentials or inactive account.';
        } else {
            // Check if password has been changed; if not, force password change
            if ((int) ($user['password_changed'] ?? 0) === 0) {
                session_regenerate_id(true);
                $_SESSION['auth'] = $user;
                header('Location: force-password-change.php');
                exit;
            }

            // Check if 2FA is enabled
            if ((int) ($user['two_factor_enabled'] ?? 0) === 1) {
                session_regenerate_id(true);
                $_SESSION['pending_2fa'] = true;
                $_SESSION['pending_user'] = $user;
                header('Location: verify-2fa.php');
                exit;
            }

            // Normal login (2FA not yet set up)
            session_regenerate_id(true);
            $_SESSION['auth'] = $user;
            
            $redirectTarget = $user['role'] === 'Admin' ? 'index.php' : 'assets.php';
            header('Location: ' . $redirectTarget);
            exit;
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
    <title>Login | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
    <style>
        .login-card {
            width: 100%;
            max-width: 380px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 40px 32px;
            box-shadow: 0 12px 48px rgba(16, 42, 67, 0.12);
            transition: box-shadow 0.3s ease, transform 0.3s ease;
        }

        .login-card:hover {
            box-shadow: 0 16px 64px rgba(16, 42, 67, 0.15);
        }

        .login-header {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-header h1 {
            font-size: 3rem;
            margin: 0 0 8px 0;
            color: var(--accent-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .brand-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
            color: #fff;
            font-size: 1.8rem;
        }

        .login-header p {
            font-size: 0.92rem;
            color: var(--muted);
            margin: 0;
        }

        .login-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .login-form .field {
            margin-bottom: 0;
        }

        .login-form input {
            height: 44px;
            font-size: 0.95rem;
            border: 2px solid var(--border);
            padding: 11px 14px;
        }

        .login-form input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-tint);
        }

        .login-form input::placeholder {
            color: #999;
        }

        .login-form label {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.035em;
            color: var(--ink);
        }

        .login-button {
            height: 48px;
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            border: 0;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--accent) 0%, #1a4a5f 100%);
            color: #fff;
            cursor: pointer;
            transition: all 0.25s ease;
            margin-top: 8px;
            box-shadow: 0 4px 12px rgba(31, 92, 115, 0.2);
        }

        .login-button:hover:not(:disabled) {
            background: linear-gradient(135deg, #1a4a5f 0%, var(--accent-dark) 100%);
            box-shadow: 0 6px 20px rgba(31, 92, 115, 0.3);
            transform: translateY(-2px);
        }

        .login-button:active:not(:disabled) {
            transform: translateY(0);
            box-shadow: 0 2px 8px rgba(31, 92, 115, 0.2);
        }

        .login-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .login-error {
            border: 1px solid var(--danger);
            background: #fff5f5;
            color: var(--danger);
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 16px;
            font-size: 0.92rem;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .login-error::before {
            content: '⚠';
            flex-shrink: 0;
            font-size: 1.2rem;
            line-height: 1.3;
        }

        .login-footer {
            margin-top: 20px;
            text-align: center;
        }

        .login-footer p {
            font-size: 0.82rem;
            color: var(--muted);
            margin: 0;
            line-height: 1.5;
        }
    </style>
</head>
<body class="login-page">

<div class="login-wrap">
    <div class="login-card">
        <div class="login-header">
            <h1><span class="brand-mark">◉</span></h1>
            <p>Asset Management System</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="login-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off" class="login-form">
            <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
            
            <div class="field">
                <label for="username">Username</label>
                <input 
                    id="username" 
                    name="username" 
                    type="text"
                    value="<?= e($username) ?>" 
                    placeholder="PPB-EMP001" 
                    required
                    autofocus
                >
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input 
                    id="password" 
                    name="password" 
                    type="password" 
                    placeholder="••••••••"
                    required
                >
            </div>

            <button type="submit" class="login-button">Sign In</button>
        </form>

        <div class="login-footer">
            <p>Only active users can access the system.</p>
        </div>
    </div>
</div>
</body>
</html>
