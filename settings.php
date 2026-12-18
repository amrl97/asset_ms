<?php

declare(strict_types=1);

session_start();

if (!isset($_SESSION['auth']) || !is_array($_SESSION['auth'])) {
    header('Location: login.php');
    exit;
}

$authUser = $_SESSION['auth'];
$currentRole = (string) ($authUser['role'] ?? 'Staff');
$isAdmin = $currentRole === 'Admin';

if (!$isAdmin) {
    http_response_code(403);
    echo '<h2>Forbidden</h2><p>Only administrators can access this page.</p>';
    exit;
}

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/Csrf.php';
require __DIR__ . '/src/Navbar.php';

$configFile = __DIR__ . '/config/settings.json';
$defaults = [
    'company_code' => 'COMP',
    'default_location_id' => 1,
    'default_category_id' => 0,
    'specs_type' => 'varchar', // or json
    'site_name' => 'Asset Management System',
];

// load existing config
$config = $defaults;
if (is_readable($configFile)) {
    $raw = file_get_contents($configFile);
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $config = array_merge($defaults, $decoded);
    }
}

$flash = '';
$errors = [];

try {
    $pdo = app_pdo();
} catch (PDOException $e) {
    $errors[] = 'DB connection failed: ' . $e->getMessage();
    $pdo = null;
}

// load reference data for selects
$locations = [];
$categories = [];
if ($pdo instanceof PDO) {
    $locations = $pdo->query('SELECT id, name FROM locations ORDER BY name ASC')->fetchAll() ?: [];
    $categories = $pdo->query('SELECT id, name, code FROM categories ORDER BY name ASC')->fetchAll() ?: [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['_token'] ?? ''))) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $companyCode = trim((string) ($_POST['company_code'] ?? ''));
        $defaultLocationId = (int) ($_POST['default_location_id'] ?? 0);
        $defaultCategoryId = (int) ($_POST['default_category_id'] ?? 0);
        $specsType = in_array($_POST['specs_type'] ?? 'varchar', ['varchar', 'json'], true) ? $_POST['specs_type'] : 'varchar';
        $siteName = trim((string) ($_POST['site_name'] ?? ''));

        if ($companyCode === '') {
            $errors[] = 'Company code is required.';
        }

        if ($errors === []) {
            $new = [
                'company_code' => $companyCode,
                'default_location_id' => $defaultLocationId,
                'default_category_id' => $defaultCategoryId,
                'specs_type' => $specsType,
                'site_name' => $siteName,
            ];

            if (!is_dir(__DIR__ . '/config')) {
                mkdir(__DIR__ . '/config', 0755, true);
            }

            $ok = file_put_contents($configFile, json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            if ($ok === false) {
                $errors[] = 'Failed to save settings. Check file permissions.';
            } else {
                $flash = 'Settings saved.';
                $config = array_merge($config, $new);
            }
        }
    }
}

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
$csrf = csrf_token();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars(defined('SITE_NAME') ? SITE_NAME : 'Asset Management System', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('settings', true, true, (string)($authUser['fullname'] ?? 'Admin'), (string)($authUser['role'] ?? 'Admin')); ?>
<div class="wrap">
    <div class="card">
        <h1>System Settings</h1>
        <p class="sub">Configure global system settings.</p>
    </div>

    <?php if ($flash): ?>
        <div class="flash"><?= e($flash) ?></div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="errors">
            <?php foreach ($errors as $err): ?>
                <div><?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="post">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">

            <label for="site_name">Site Name</label>
            <input id="site_name" name="site_name" value="<?= e((string)$config['site_name']) ?>" />

            <label for="company_code">Company Code (used in Asset Tag)</label>
            <input id="company_code" name="company_code" value="<?= e((string)$config['company_code']) ?>" />

            <label for="default_location_id">Default Location</label>
            <select id="default_location_id" name="default_location_id">
                <option value="0">-</option>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?= (int)$loc['id'] ?>" <?= ((int)$config['default_location_id'] === (int)$loc['id']) ? 'selected' : '' ?>><?= e($loc['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="default_category_id">Default Category</label>
            <select id="default_category_id" name="default_category_id">
                <option value="0">-</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= ((int)$config['default_category_id'] === (int)$c['id']) ? 'selected' : '' ?>><?= e($c['code']) ?> - <?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="specs_type">Specs Storage Type</label>
            <select id="specs_type" name="specs_type">
                <option value="varchar" <?= $config['specs_type'] === 'varchar' ? 'selected' : '' ?>>varchar (plain text)</option>
                <option value="json" <?= $config['specs_type'] === 'json' ? 'selected' : '' ?>>json (structured)</option>
            </select>

            <div class="actions">
                <button class="primary" type="submit">Save Settings</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
