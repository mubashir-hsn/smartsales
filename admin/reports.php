<?php
/**
 * SmartSales - Reports, CSV Export & Print View (Module 10)
 * Generates Sales, Revenue, Profit, Product Performance, and Regional Performance reports.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pdo = getDBConnection();

$reportType = $_GET['type'] ?? 'sales';
$validTypes = ['sales', 'revenue', 'profit', 'products', 'regions'];
if (!in_array($reportType, $validTypes, true)) {
    $reportType = 'sales';
}

$fromDate = $_GET['from_date'] ?? date('Y-01-01');
$toDate   = $_GET['to_date'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $fromDate = date('Y-01-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $toDate = date('Y-m-d');
}
if ($fromDate > $toDate) {
    [$fromDate, $toDate] = [$toDate, $fromDate];
}

// Build report dataset based on selected report type (always excluding cancelled sales)
$reportTitleMap = [
    'sales'    => 'Sales Transactions Report',
    'revenue'  => 'Monthly Revenue Report',
    'profit'   => 'Monthly Profit & Margin Report',
    'products' => 'Product Performance Report',
    'regions'  => 'Regional Performance Report',
];

$columns = [];
$rows    = [];

if ($reportType === 'sales') {
    $columns = ['Sale #', 'Date', 'Customer', 'Region', 'Revenue', 'Cost', 'Profit', 'Margin %'];
    $stmt = $pdo->prepare("
        SELECT s.id, s.sale_date, c.name AS customer_name, r.name AS region_name,
               s.total_amount, s.total_cost, s.total_profit
        FROM sales s
        INNER JOIN customers c ON c.id = s.customer_id
        INNER JOIN regions r ON r.id = c.region_id
        WHERE s.status = 'completed' AND s.sale_date BETWEEN ? AND ?
        ORDER BY s.sale_date DESC, s.id DESC
    ");
    $stmt->execute([$fromDate, $toDate]);
    foreach ($stmt->fetchAll() as $r) {
        $rev = (float)$r['total_amount'];
        $prof = (float)$r['total_profit'];
        $rows[] = [
            '#' . $r['id'],
            $r['sale_date'],
            $r['customer_name'],
            $r['region_name'],
            number_format($rev, 2, '.', ''),
            number_format((float)$r['total_cost'], 2, '.', ''),
            number_format($prof, 2, '.', ''),
            number_format(calculateProfitMargin($prof, $rev), 1, '.', '') . '%',
        ];
    }
} elseif ($reportType === 'revenue') {
    $columns = ['Month', 'Completed Orders', 'Total Revenue', 'Avg Order Value'];
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(sale_date, '%Y-%m') AS ym,
               MIN(DATE_FORMAT(sale_date, '%b %Y')) AS month_label,
               COUNT(id) AS orders_count,
               COALESCE(SUM(total_amount), 0) AS revenue
        FROM sales
        WHERE status = 'completed' AND sale_date BETWEEN ? AND ?
        GROUP BY ym
        ORDER BY ym ASC
    ");
    $stmt->execute([$fromDate, $toDate]);
    foreach ($stmt->fetchAll() as $r) {
        $orders = (int)$r['orders_count'];
        $rev = (float)$r['revenue'];
        $avg = $orders > 0 ? ($rev / $orders) : 0.0;
        $rows[] = [
            $r['month_label'],
            $orders,
            number_format($rev, 2, '.', ''),
            number_format($avg, 2, '.', ''),
        ];
    }
} elseif ($reportType === 'profit') {
    $columns = ['Month', 'Revenue', 'Total Cost', 'Net Profit', 'Profit Margin %'];
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(sale_date, '%Y-%m') AS ym,
               MIN(DATE_FORMAT(sale_date, '%b %Y')) AS month_label,
               COALESCE(SUM(total_amount), 0) AS revenue,
               COALESCE(SUM(total_cost), 0) AS cost,
               COALESCE(SUM(total_profit), 0) AS profit
        FROM sales
        WHERE status = 'completed' AND sale_date BETWEEN ? AND ?
        GROUP BY ym
        ORDER BY ym ASC
    ");
    $stmt->execute([$fromDate, $toDate]);
    foreach ($stmt->fetchAll() as $r) {
        $rev = (float)$r['revenue'];
        $prof = (float)$r['profit'];
        $rows[] = [
            $r['month_label'],
            number_format($rev, 2, '.', ''),
            number_format((float)$r['cost'], 2, '.', ''),
            number_format($prof, 2, '.', ''),
            number_format(calculateProfitMargin($prof, $rev), 1, '.', '') . '%',
        ];
    }
} elseif ($reportType === 'products') {
    $columns = ['Product', 'Category', 'Units Sold', 'Revenue', 'Total Cost', 'Profit', 'Margin %'];
    $stmt = $pdo->prepare("
        SELECT p.name AS product_name, c.name AS category_name,
               COALESCE(SUM(si.quantity), 0) AS units_sold,
               COALESCE(SUM(si.subtotal), 0) AS revenue,
               COALESCE(SUM(si.cost_price * si.quantity), 0) AS total_cost,
               COALESCE(SUM((si.selling_price - si.cost_price) * si.quantity), 0) AS profit
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        LEFT JOIN sale_items si ON si.product_id = p.id
        LEFT JOIN sales s ON s.id = si.sale_id AND s.status = 'completed' AND s.sale_date BETWEEN ? AND ?
        GROUP BY p.id, p.name, c.name
        ORDER BY revenue DESC
    ");
    $stmt->execute([$fromDate, $toDate]);
    foreach ($stmt->fetchAll() as $r) {
        $rev = (float)$r['revenue'];
        $prof = (float)$r['profit'];
        $rows[] = [
            $r['product_name'],
            $r['category_name'],
            (int)$r['units_sold'],
            number_format($rev, 2, '.', ''),
            number_format((float)$r['total_cost'], 2, '.', ''),
            number_format($prof, 2, '.', ''),
            number_format(calculateProfitMargin($prof, $rev), 1, '.', '') . '%',
        ];
    }
} elseif ($reportType === 'regions') {
    $columns = ['Region', 'City', 'Customers', 'Orders', 'Revenue', 'Profit', 'Margin %'];
    $stmt = $pdo->prepare("
        SELECT r.name AS region_name, r.city,
               COUNT(DISTINCT c.id) AS customers_count,
               COUNT(DISTINCT s.id) AS orders_count,
               COALESCE(SUM(s.total_amount), 0) AS revenue,
               COALESCE(SUM(s.total_profit), 0) AS profit
        FROM regions r
        LEFT JOIN customers c ON c.region_id = r.id
        LEFT JOIN sales s ON s.customer_id = c.id AND s.status = 'completed' AND s.sale_date BETWEEN ? AND ?
        GROUP BY r.id, r.name, r.city
        ORDER BY revenue DESC
    ");
    $stmt->execute([$fromDate, $toDate]);
    foreach ($stmt->fetchAll() as $r) {
        $rev = (float)$r['revenue'];
        $prof = (float)$r['profit'];
        $rows[] = [
            $r['region_name'],
            $r['city'],
            (int)$r['customers_count'],
            (int)$r['orders_count'],
            number_format($rev, 2, '.', ''),
            number_format($prof, 2, '.', ''),
            number_format(calculateProfitMargin($prof, $rev), 1, '.', '') . '%',
        ];
    }
}

// Handle CSV Export before rendering any HTML
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = 'smartsales_' . $reportType . '_' . $fromDate . '_to_' . $toDate . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fputcsv($output, $columns);
    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

$pageTitle = 'Reports';
$pageDescription = 'Generate filterable business reports, export CSV files, or print executive summaries.';
$breadcrumbs = [
    ['label' => 'Reporting', 'url' => ''],
    ['label' => 'Reports', 'url' => 'admin/reports.php'],
];

$csvUrl = '?type=' . urlencode($reportType) . '&from_date=' . urlencode($fromDate) . '&to_date=' . urlencode($toDate) . '&export=csv';

$pageActionsHtml = '
<div class="d-flex gap-2">
    <a href="' . e($csvUrl) . '" class="btn btn-sm btn-outline-success">
        <i class="fa-solid fa-file-csv me-1"></i>Export CSV
    </a>
    <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">
        <i class="fa-solid fa-print me-1"></i>Print Report
    </button>
</div>';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Report Filter Controls -->
<div class="saas-card mb-4 no-print">
    <div class="saas-card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Report Type</label>
                <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($reportTitleMap as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $reportType === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="<?= e($fromDate) ?>" required>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="<?= e($toDate) ?>" required>
            </div>
            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="fa-solid fa-filter me-1"></i>Generate
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Print-Only Header -->
<div class="d-none d-print-block mb-3 border-bottom pb-2">
    <h2 class="h4 mb-1"><?= e($reportTitleMap[$reportType]) ?></h2>
    <div class="small text-muted">
        Period: <?= e($fromDate) ?> to <?= e($toDate) ?> &bull; Generated by <?= e($_SESSION['user_name']) ?> on <?= date('M d, Y H:i') ?>
    </div>
</div>

<!-- Report Table -->
<div class="saas-card">
    <div class="saas-card-header flex-wrap">
        <div>
            <h2 class="saas-card-title"><?= e($reportTitleMap[$reportType]) ?> (<?= count($rows) ?> rows)</h2>
            <div class="text-muted small">Period: <?= e(date('M d, Y', strtotime($fromDate))) ?> &ndash; <?= e(date('M d, Y', strtotime($toDate))) ?> (Completed sales only)</div>
        </div>
        <div class="input-group input-group-sm no-print" style="max-width: 250px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
            <input type="text" id="reportSearch" class="form-control" placeholder="Search report...">
        </div>
    </div>

    <div class="saas-table-wrap">
        <table class="saas-table" data-smart-table data-search-input="#reportSearch" data-page-size="15" data-pagination="#reportPagination">
            <thead>
                <tr>
                    <?php foreach ($columns as $col): ?>
                        <th class="sortable"><?= e($col) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="<?= count($columns) ?>" class="text-center text-muted py-4">
                            No records found for the selected report and date range.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($row as $cell): ?>
                            <td class="tabular-nums"><?= e((string)$cell) ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-end no-print" id="reportPagination"></div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
