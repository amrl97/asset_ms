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

if (!$isAdminOrManagement) {
    http_response_code(403);
    echo '<h2>Access denied</h2>';
    echo '<p>Dashboard access is restricted to administrators and management.</p>';
    exit;
}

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

$assetCount = $adminRepo->countAssets();
$assetStatusCounts = $adminRepo->countAssetsByStatus();
$assetConditionCounts = $adminRepo->countAssetsByCondition();
$assetCategoryCounts = $adminRepo->countAssetsByCategory();
$assetLocationCounts = $adminRepo->countAssetsByLocation();
$assetDepartmentCounts = $adminRepo->countAssetsByDepartment();
$assetPurchaseMonthCounts = $adminRepo->countAssetsByPurchaseMonth();
$activeUserCount = $adminRepo->countActiveUsers();
$assignmentCount = $adminRepo->countAssignments();
$maintenanceCount = $adminRepo->countMaintenances();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function formatCount(int $value): string
{
    return number_format($value);
}

function renderStatTable(array $rows, string $labelKey, string $countKey): string
{
    if ($rows === []) {
        return '<p class="sub">No records available.</p>';
    }

    $html = '<table><thead><tr><th>' . e(ucfirst($labelKey)) . '</th><th>Count</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr><td>' . e((string) $row[$labelKey]) . '</td><td>' . e((string) $row[$countKey]) . '</td></tr>';
    }
    $html .= '</tbody></table>';
    return $html;
}

$isAdmin = $currentRole === 'Admin';
?>
<!doctype html>
<html lang="en">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Asset Management System</title>
    <link rel="stylesheet" href="webroot/css/style.css">
</head>
<body>
<?php render_navbar('dashboard', true, $isAdmin, (string) ($authUser['fullname'] ?? 'User'), (string) ($authUser['role'] ?? 'Staff')); ?>
<div class="wrap">
    <div class="card topbar">
        <div>
            <h1>Admin Dashboard</h1>
            <p class="sub">Quick overview of asset counts, assignments, maintenance, and active users.</p>
        </div>
        <div>
            <button id="download_pdf_btn" type="button" class="input-button">Download Report (PDF)</button>
        </div>
    </div>

    <div class="dashboard-summary">
        <div class="card stat-card">
            <h2>Total Assets</h2>
            <p class="dashboard-value"><?= formatCount($assetCount) ?></p>
        </div>
        <div class="card stat-card">
            <h2>Active Users</h2>
            <p class="dashboard-value"><?= formatCount($activeUserCount) ?></p>
        </div>
        <div class="card stat-card">
            <h2>Total Assignments</h2>
            <p class="dashboard-value"><?= formatCount($assignmentCount) ?></p>
        </div>
        <div class="card stat-card">
            <h2>Maintenance Records</h2>
            <p class="dashboard-value"><?= formatCount($maintenanceCount) ?></p>
        </div>
    </div>

    <div class="card filter-card">
        <h2>Visualization Filters</h2>
        <div class="field-row">
            <div class="field">
                <label for="status_filter">Asset Status</label>
                <select id="status_filter">
                    <option value="all">All Statuses</option>
                    <?php foreach ($assetStatusCounts as $statusRow): ?>
                        <option value="<?= e((string) $statusRow['status']) ?>"><?= e((string) ucfirst($statusRow['status'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="chart_style">Chart Style</label>
                <select id="chart_style">
                    <option value="doughnut">Doughnut</option>
                    <option value="bar">Bar</option>
                </select>
            </div>
        </div>
        <p class="sub">Use the filters to explore asset distribution and focus the graphs on a specific status.</p>
    </div>

    <div class="breadcrumb-row" role="navigation" aria-label="Chart navigation">
        <button class="breadcrumb-button active" data-target="statusChartCard">Assets by Status</button>
        <button class="breadcrumb-button" data-target="conditionChartCard">Assets by Condition</button>
        <button class="breadcrumb-button" data-target="categoryChartCard">Assets by Category</button>
        <button class="breadcrumb-button" data-target="locationChartCard">Assets by Location</button>
        <button class="breadcrumb-button" data-target="departmentChartCard">Assets by Department</button>

        <div class="breadcrumb-select-wrapper">
            <label for="chart_selector" class="visually-hidden"></label>
            <select id="chart_selector" class="breadcrumb-select" aria-label="Select chart to display">
                <option value="statusChartCard">Assets by Status</option>
                <option value="conditionChartCard">Assets by Condition</option>
                <option value="categoryChartCard">Assets by Category</option>
                <option value="locationChartCard">Assets by Location</option>
                <option value="departmentChartCard">Assets by Department</option>
            </select>
        </div>
    </div>

    <div class="dashboard-report-grid">
        <div id="statusChartCard" class="card chart-card toggle-chart-card chart-visible">
            <h2>Assets by Status</h2>
            <canvas id="statusChart" height="280"></canvas>
        </div>

        <div id="conditionChartCard" class="card chart-card toggle-chart-card chart-hidden">
            <h2>Assets by Condition</h2>
            <canvas id="conditionChart" height="280"></canvas>
        </div>

        <div id="categoryChartCard" class="card chart-card toggle-chart-card chart-hidden">
            <h2>Assets by Category</h2>
            <canvas id="categoryChart" height="280"></canvas>
        </div>

        <div id="locationChartCard" class="card chart-card toggle-chart-card chart-hidden">
            <h2>Assets by Location</h2>
            <canvas id="locationChart" height="280"></canvas>
        </div>

        <div id="departmentChartCard" class="card chart-card toggle-chart-card chart-hidden">
            <h2>Assets by Department</h2>
            <canvas id="departmentChart" height="280"></canvas>
        </div>
    </div>

    <div class="card chart-card full-width-chart">
        <h2>Monthly Asset Purchases</h2>
        <canvas id="purchaseMonthChart" height="280"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const statusLabels = <?= json_encode(array_column($assetStatusCounts, 'status'), JSON_HEX_TAG) ?>;
    const statusValues = <?= json_encode(array_map('intval', array_column($assetStatusCounts, 'count')), JSON_HEX_TAG) ?>;
    const conditionLabels = <?= json_encode(array_column($assetConditionCounts, 'asset_condition'), JSON_HEX_TAG) ?>;
    const conditionValues = <?= json_encode(array_map('intval', array_column($assetConditionCounts, 'count')), JSON_HEX_TAG) ?>;

    const statusColors = [
        '#1f5c73', '#1f8f73', '#f5a623', '#d64545', '#6c5ce7', '#10ac84'
    ];

    const statusCtx = document.getElementById('statusChart').getContext('2d');
    const conditionCtx = document.getElementById('conditionChart').getContext('2d');

    const statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusValues,
                backgroundColor: statusColors.slice(0, statusLabels.length),
                borderWidth: 1,
                borderColor: '#fff',
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: {
                    mode: 'nearest',
                    intersect: false,
                    callbacks: {
                        label: function (context) {
                            const value = context.parsed || 0;
                            return `${context.label}: ${value}`;
                        }
                    }
                }
            }
        }
    });

    const conditionChart = new Chart(conditionCtx, {
        type: 'bar',
        data: {
            labels: conditionLabels,
            datasets: [{
                label: 'Asset Count',
                data: conditionValues,
                backgroundColor: conditionLabels.map((_, idx) => statusColors[idx % statusColors.length]),
                borderWidth: 1,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function (context) {
                            const value = context.parsed.y || 0;
                            return `Assets: ${value}`;
                        }
                    }
                }
            }
        }
    });

    const categoryLabels = <?= json_encode(array_column($assetCategoryCounts, 'category_name'), JSON_HEX_TAG) ?>;
    const categoryValues = <?= json_encode(array_map('intval', array_column($assetCategoryCounts, 'count')), JSON_HEX_TAG) ?>;
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    const locationLabels = <?= json_encode(array_column($assetLocationCounts, 'location_name'), JSON_HEX_TAG) ?>;
    const locationValues = <?= json_encode(array_map('intval', array_column($assetLocationCounts, 'count')), JSON_HEX_TAG) ?>;
    const locationCtx = document.getElementById('locationChart').getContext('2d');
    const departmentLabels = <?= json_encode(array_column($assetDepartmentCounts, 'department_name'), JSON_HEX_TAG) ?>;
    const departmentValues = <?= json_encode(array_map('intval', array_column($assetDepartmentCounts, 'count')), JSON_HEX_TAG) ?>;
    const departmentCtx = document.getElementById('departmentChart').getContext('2d');
    const purchaseMonthLabels = <?= json_encode(array_column($assetPurchaseMonthCounts, 'month'), JSON_HEX_TAG) ?>;
    const purchaseMonthValues = <?= json_encode(array_map('intval', array_column($assetPurchaseMonthCounts, 'count')), JSON_HEX_TAG) ?>;
    const purchaseMonthCtx = document.getElementById('purchaseMonthChart').getContext('2d');

    const categoryChart = new Chart(categoryCtx, {
        type: 'bar',
        data: {
            labels: categoryLabels,
            datasets: [{
                label: 'Asset Count',
                data: categoryValues,
                backgroundColor: categoryLabels.map((_, idx) => statusColors[idx % statusColors.length]),
                borderWidth: 1,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { grid: { display: false }, ticks: { autoSkip: false } },
                y: { beginAtZero: true }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function (context) {
                            const value = context.parsed.y || 0;
                            return `Assets: ${value}`;
                        }
                    }
                }
            }
        }
    });

    const locationChart = new Chart(locationCtx, {
        type: 'bar',
        data: {
            labels: locationLabels,
            datasets: [{
                label: 'Asset Count',
                data: locationValues,
                backgroundColor: locationLabels.map((_, idx) => statusColors[idx % statusColors.length]),
                borderWidth: 1,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { grid: { display: false }, ticks: { autoSkip: false } },
                y: { beginAtZero: true }
            },
            plugins: {
                legend: { display: false },
                tooltip: { mode: 'index', intersect: false }
            }
        }
    });

    const departmentChart = new Chart(departmentCtx, {
        type: 'bar',
        data: {
            labels: departmentLabels,
            datasets: [{
                label: 'Asset Count',
                data: departmentValues,
                backgroundColor: departmentLabels.map((_, idx) => statusColors[idx % statusColors.length]),
                borderWidth: 1,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { grid: { display: false }, ticks: { autoSkip: false } },
                y: { beginAtZero: true }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function (context) {
                            const value = context.parsed.y || 0;
                            return `Assets: ${value}`;
                        }
                    }
                }
            }
        }
    });

    const purchaseMonthChart = new Chart(purchaseMonthCtx, {
        type: 'line',
        data: {
            labels: purchaseMonthLabels,
            datasets: [{
                label: 'Assets Purchased',
                data: purchaseMonthValues,
                backgroundColor: 'rgba(31, 92, 115, 0.12)',
                borderColor: '#1f5c73',
                borderWidth: 2,
                fill: true,
                tension: 0.3
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function (context) {
                            const value = context.parsed.y || 0;
                            return `Assets Purchased: ${value}`;
                        }
                    }
                }
            }
        }
    });

    const statusFilter = document.getElementById('status_filter');
    const chartStyle = document.getElementById('chart_style');

    function updateCharts() {
        const selectedStatus = statusFilter.value;

        if (selectedStatus === 'all') {
            statusChart.data.labels = statusLabels;
            statusChart.data.datasets[0].data = statusValues;
            statusChart.update();
        } else {
            const index = statusLabels.indexOf(selectedStatus);
            if (index === -1) {
                statusChart.data.labels = statusLabels;
                statusChart.data.datasets[0].data = statusValues;
            } else {
                statusChart.data.labels = [statusLabels[index]];
                statusChart.data.datasets[0].data = [statusValues[index]];
            }
            statusChart.update();
        }

        const selectedStyle = chartStyle.value;
        statusChart.config.type = selectedStyle;
        statusChart.update();
    }

    statusFilter.addEventListener('change', updateCharts);
    chartStyle.addEventListener('change', updateCharts);

    const breadcrumbButtons = document.querySelectorAll('.breadcrumb-button');
    const chartSelector = document.getElementById('chart_selector');
    const chartCards = document.querySelectorAll('.toggle-chart-card');

    function showChartCard(targetId) {
        chartCards.forEach((card) => {
            card.classList.toggle('chart-visible', card.id === targetId);
            card.classList.toggle('chart-hidden', card.id !== targetId);
        });

        breadcrumbButtons.forEach((button) => {
            button.classList.toggle('active', button.dataset.target === targetId);
        });

        if (chartSelector) {
            chartSelector.value = targetId;
        }
    }

    breadcrumbButtons.forEach((button) => {
        button.addEventListener('click', () => {
            showChartCard(button.dataset.target);
        });
    });

    if (chartSelector) {
        chartSelector.addEventListener('change', () => {
            showChartCard(chartSelector.value);
        });
    }

    // PDF download: capture canvases and submit to report.php
    const downloadBtn = document.getElementById('download_pdf_btn');
    // create hidden form
    const pdfForm = document.createElement('form');
    pdfForm.method = 'POST';
    pdfForm.action = 'report.php';
    pdfForm.target = '_blank';
    pdfForm.style.display = 'none';
    pdfForm.id = 'pdf_form';
    const names = ['status_chart_img','condition_chart_img','category_chart_img','location_chart_img','department_chart_img','purchase_chart_img','status_filter'];
    names.forEach(n => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = n;
        inp.id = n;
        pdfForm.appendChild(inp);
    });
    document.body.appendChild(pdfForm);

    function captureCanvasBase64(id) {
        const c = document.getElementById(id);
        if (!c || !c.toDataURL) return '';
        try {
            const dataUrl = c.toDataURL('image/png');
            return dataUrl.split(',')[1] || '';
        } catch (e) {
            return '';
        }
    }

    downloadBtn.addEventListener('click', () => {
        downloadBtn.disabled = true;
        // capture all charts
        document.getElementById('status_chart_img').value = captureCanvasBase64('statusChart');
        document.getElementById('condition_chart_img').value = captureCanvasBase64('conditionChart');
        document.getElementById('category_chart_img').value = captureCanvasBase64('categoryChart');
        document.getElementById('location_chart_img').value = captureCanvasBase64('locationChart');
        document.getElementById('department_chart_img').value = captureCanvasBase64('departmentChart');
        document.getElementById('purchase_chart_img').value = captureCanvasBase64('purchaseMonthChart');
        document.getElementById('status_filter').value = document.getElementById('status_filter').value;
        // submit form
        pdfForm.submit();
        setTimeout(() => { downloadBtn.disabled = false; }, 1200);
    });
</script>
</body>
</html>
