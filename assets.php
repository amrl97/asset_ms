<?php

declare(strict_types=1);

session_start();

if (!isset($_SESSION['auth']) || !is_array($_SESSION['auth'])) {
    header('Location: login.php');
    exit;
}

$authUser = $_SESSION['auth'];
$isAdmin = (string) ($authUser['role'] ?? 'Staff') === 'Admin';

require __DIR__ . '/src/AdminRepository.php';
require __DIR__ . '/src/Navbar.php';
require __DIR__ . '/src/bootstrap.php';

try {
    $adminRepo = new AdminRepository(app_pdo());
} catch (PDOException $exception) {
    http_response_code(500);
    echo '<h2>Database connection failed.</h2>';
    echo '<pre>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    exit;
}

$userId = isset($authUser['id']) ? (int) $authUser['id'] : 0;
if ($userId <= 0) {
    http_response_code(403);
    echo '<h2>Unauthorized</h2>';
    echo '<p>Unable to resolve your account. Please log in again.</p>';
    exit;
}

$assignedAssets = $adminRepo->listAssignedAssetsForUser($userId);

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
    <title>My Assets | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('assets', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'staff')); ?>
<div class="wrap">
    <div class="card">
        <h1>My Assets</h1>
        <p class="sub">View the assets currently assigned to you.</p>
    </div>

    <?php if ($assignedAssets !== []): ?>
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Tag</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Assigned</th>
                        <th>Return</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignedAssets as $asset): ?>
                        <tr>
                            <td><?= e((string) $asset['asset_tags']) ?></td>
                            <td><?= e((string) $asset['name']) ?></td>
                            <td><?= e((string) $asset['category_name']) ?></td>
                            <td><?= e((string) $asset['location_name']) ?></td>
                            <td><?= e((string) $asset['status']) ?></td>
                            <td><?= e((string) $asset['assigned_date']) ?></td>
                            <td><?= e((string) ($asset['expected_return'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="card">
            <p class="sub">No assets are currently assigned to you.</p>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
