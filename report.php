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
    echo '<h2>Access denied</h2><p>Report download limited to administrators.</p>';
    exit;
}

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/AdminRepository.php';

// Check for TCPDF
if (!is_readable(__DIR__ . '/vendor/autoload.php')) {
    echo '<h2>Missing dependency</h2><p>Please install dependencies: <code>composer require tecnickcom/tcpdf</code></p>';
    exit;
}

require __DIR__ . '/vendor/autoload.php';

// Prefer Dompdf. If not available, instruct user to install it.
if (!class_exists('Dompdf\\Dompdf')) {
    echo '<h2>Dompdf not found</h2><p>Install with <code>composer require dompdf/dompdf</code> and try again.</p>';
    exit;
}

try {
    $repo = new AdminRepository(app_pdo());
} catch (PDOException $e) {
    http_response_code(500);
    echo '<h2>Database error</h2><pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
    exit;
}

$assetCount = $repo->countAssets();
$assetStatusCounts = $repo->countAssetsByStatus();
$assetConditionCounts = $repo->countAssetsByCondition();
$assetCategoryCounts = $repo->countAssetsByCategory();
$assetLocationCounts = $repo->countAssetsByLocation();
$assetDepartmentCounts = $repo->countAssetsByDepartment();
$assetPurchaseMonthCounts = $repo->countAssetsByPurchaseMonth();
$activeUserCount = $repo->countActiveUsers();
$assignmentCount = $repo->countAssignments();
$maintenanceCount = $repo->countMaintenances();

$siteName = (string) (defined("SITE_NAME") ? SITE_NAME : "Asset Management System");
$generatedAt = date('F j, Y \a\t g:i A');

// ---------------------------------------------------------------------
// Stylesheet
// Dompdf supports a solid subset of CSS 2.1 + parts of CSS3, so we keep
// selectors simple (no flex/grid) and rely on table/box layout instead.
// ---------------------------------------------------------------------
$css = <<<CSS
@page {
    margin: 90px 40px 70px 40px;
}

* {
    box-sizing: border-box;
}

body {
    font-family: "Helvetica", "Arial", sans-serif;
    color: #2b2f38;
    font-size: 11px;
    line-height: 1.5;
}

.report-header {
    position: fixed;
    top: -70px;
    left: 0;
    right: 0;
    height: 60px;
    border-bottom: 2px solid #2f6feb;
    padding-bottom: 8px;
}

.report-header .site-name {
    font-size: 16px;
    font-weight: bold;
    color: #1b2a4a;
}

.report-header .subtitle {
    font-size: 10px;
    color: #6b7280;
    margin-top: 2px;
}

.report-footer {
    position: fixed;
    bottom: -50px;
    left: 0;
    right: 0;
    height: 30px;
    border-top: 1px solid #e2e5eb;
    padding-top: 6px;
    font-size: 9px;
    color: #9aa1ad;
    text-align: center;
}

.cover {
    text-align: center;
    padding-top: 60px;
    page-break-inside: avoid;
    page-break-after: avoid;
}

.cover .eyebrow {
    font-size: 11px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: #2f6feb;
    font-weight: bold;
}

.cover h1 {
    font-size: 28px;
    color: #1b2a4a;
    margin: 10px 0 6px 0;
}

.cover .generated {
    font-size: 11px;
    color: #6b7280;
}

.section-title {
    font-size: 14px;
    font-weight: bold;
    color: #1b2a4a;
    margin: 26px 0 10px 0;
    padding-bottom: 6px;
    border-bottom: 1px solid #dde2ea;
    page-break-after: avoid;   /* never leave a heading orphaned at the bottom of a page */
}

.section-title:first-of-type {
    margin-top: 10px;
}

/* Each "section" (heading + its table) is kept together as one block so a
   table isn't split away from its title, and short tables aren't cut mid-row. */
.report-section {
    page-break-inside: avoid;
}

/* Summary metric cards, built with a table since Dompdf lacks flexbox */
.summary-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 8px;
    margin-bottom: 4px;
}

.summary-table td {
    width: 25%;
    background: #f4f7fd;
    border: 1px solid #e2e8f5;
    border-radius: 4px;
    padding: 12px 10px;
    text-align: center;
}

.summary-table,
.summary-table tr {
    page-break-inside: avoid;
}

.summary-table .metric-value {
    display: block;
    font-size: 18px;
    font-weight: bold;
    color: #2f6feb;
}

.summary-table .metric-label {
    display: block;
    margin-top: 4px;
    font-size: 9px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6b7280;
}

table.data-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 6px;
}

table.data-table th {
    background: #1b2a4a;
    color: #ffffff;
    font-size: 9.5px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    text-align: left;
    padding: 7px 10px;
}

table.data-table td {
    padding: 6px 10px;
    border-bottom: 1px solid #e9ecf2;
    font-size: 10.5px;
}

table.data-table tr:nth-child(even) td {
    background: #f7f9fc;
}

table.data-table td.num {
    text-align: right;
    font-variant-numeric: tabular-nums;
    font-weight: bold;
    color: #1b2a4a;
}

/* Keep individual rows intact if a table has to split across pages,
   and repeat the header row on the new page. */
table.data-table tr {
    page-break-inside: avoid;
}

table.data-table thead {
    display: table-header-group;
}

table.data-table tbody {
    display: table-row-group;
}

.empty-note {
    font-size: 10px;
    color: #9aa1ad;
    font-style: italic;
    margin-bottom: 6px;
}

.chart-block {
    margin: 10px 0 4px 0;
    text-align: center;
    page-break-inside: avoid;
}

.chart-block img {
    max-width: 100%;
    height: auto;
    border: 1px solid #e2e5eb;
    border-radius: 4px;
    padding: 6px;
}

.page-break {
    page-break-before: always;
}
CSS;

// Build HTML for the PDF
$html = '<html><head><meta charset="utf-8"><style>' . $css . '</style></head><body>';

// Fixed header/footer shown on every page
$html .= '<div class="report-header">'
    . '<div class="site-name">' . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . '</div>'
    . '<div class="subtitle">Asset Report</div>'
    . '</div>';
$html .= '<div class="report-footer">' . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . ' &middot; Generated ' . htmlspecialchars($generatedAt, ENT_QUOTES, 'UTF-8') . '</div>';

// Cover / title block
$html .= '<div class="cover">'
    . '<div class="eyebrow">Administrative Report</div>'
    . '<h1>Asset Report</h1>'
    . '<div class="generated">Generated on ' . htmlspecialchars($generatedAt, ENT_QUOTES, 'UTF-8') . '</div>'
    . '</div>';

// Summary metric cards
$html .= '<div class="report-section">';
$html .= '<div class="section-title">Summary</div>';
$html .= '<table class="summary-table"><tr>'
    . '<td><span class="metric-value">' . number_format((int) $assetCount) . '</span><span class="metric-label">Total Assets</span></td>'
    . '<td><span class="metric-value">' . number_format((int) $activeUserCount) . '</span><span class="metric-label">Active Users</span></td>'
    . '<td><span class="metric-value">' . number_format((int) $assignmentCount) . '</span><span class="metric-label">Assignments</span></td>'
    . '<td><span class="metric-value">' . number_format((int) $maintenanceCount) . '</span><span class="metric-label">Maintenance</span></td>'
    . '</tr></table>';
$html .= '</div>';

$renderTable = function (string $title, array $rows, string $labelKey, string $countKey) {
    $h = '<div class="report-section">';
    $h .= '<div class="section-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</div>';
    if (empty($rows)) {
        $h .= '<p class="empty-note">No records.</p>';
        $h .= '</div>';
        return $h;
    }
    $h .= '<table class="data-table">';
    $h .= '<thead><tr><th>' . htmlspecialchars(ucfirst($labelKey), ENT_QUOTES, 'UTF-8') . '</th><th style="text-align:right">Count</th></tr></thead>';
    $h .= '<tbody>';
    foreach ($rows as $r) {
        $label = htmlspecialchars((string) ($r[$labelKey] ?? ''), ENT_QUOTES, 'UTF-8');
        $count = htmlspecialchars((string) ($r[$countKey] ?? '0'), ENT_QUOTES, 'UTF-8');
        $h .= "<tr><td>{$label}</td><td class=\"num\">{$count}</td></tr>";
    }
    $h .= '</tbody></table>';
    $h .= '</div>';
    return $h;
};

$html .= $renderTable('Assets by Status', $assetStatusCounts, 'status', 'count');
$html .= $renderTable('Assets by Condition', $assetConditionCounts, 'asset_condition', 'count');
$html .= $renderTable('Assets by Category', $assetCategoryCounts, 'category_name', 'count');
$html .= $renderTable('Assets by Location', $assetLocationCounts, 'location_name', 'count');
$html .= $renderTable('Assets by Department', $assetDepartmentCounts, 'department_name', 'count');
$html .= $renderTable('Monthly Asset Purchases', $assetPurchaseMonthCounts, 'month', 'count');

// If chart images were POSTed (base64 without data: prefix), embed them into the PDF HTML.
$imageKeys = [
    'status_chart_img' => 'Assets by Status (Chart)',
    'condition_chart_img' => 'Assets by Condition (Chart)',
    'category_chart_img' => 'Assets by Category (Chart)',
    'location_chart_img' => 'Assets by Location (Chart)',
    'department_chart_img' => 'Assets by Department (Chart)',
    'purchase_chart_img' => 'Monthly Asset Purchases (Chart)',
];
foreach ($imageKeys as $key => $title) {
    if (!empty($_POST[$key]) && is_string($_POST[$key])) {
        // sanitize base64 payload
        $payload = preg_replace('/[^A-Za-z0-9+\/=]/', '', $_POST[$key]);
        if ($payload !== '') {
            $html .= '<div class="report-section">';
            $html .= '<div class="section-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</div>';
            $html .= '<div class="chart-block"><img src="data:image/png;base64,' . $payload . '" alt="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '"></div>';
            $html .= '</div>';
        }
    }
}

$html .= '</body></html>';

// Generate PDF using Dompdf
$options = new \Dompdf\Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Helvetica');
$dompdf = new \Dompdf\Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Stream the PDF to the browser for download
$dompdf->stream('asset-report.pdf', ['Attachment' => true]);

exit;