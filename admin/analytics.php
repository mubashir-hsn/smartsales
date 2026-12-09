<?php
/**
 * SmartSales - Sales Analytics (Module 6)
 * Analyzes revenue, profit, monthly trends, category performance,
 * best-selling products, and low-performing products.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pdo = getDBConnection();
$dateRange = resolveDateRange('year');
$startDate = $dateRange['start'];
$endDate   = $dateRange['end'];

// 1. Summary Totals (Completed sales only)
$sumStmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(total_amount), 0) AS revenue,
        COALESCE(SUM(total_cost), 0)   AS cost,
        COALESCE(SUM(total_profit), 0) AS profit,
        COUNT(id) AS orders
    FROM sales
    WHERE status = 'completed'
      AND sale_date BETWEEN ? AND ?
");
$sumStmt->execute([$startDate, $endDate]);
$summary = $sumStmt->fetch();

$totalRevenue = (float)$summary['revenue'];
$totalCost    = (float)$summary['cost'];
$totalProfit  = (float)$summary['profit'];
$totalOrders  = (int)$summary['orders'];
$profitMargin = calculateProfitMargin($totalProfit, $totalRevenue);

// 2. Monthly Sales Trends
$monthlyStmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(sale_date, '%Y-%m') AS ym,
        MIN(DATE_FORMAT(sale_date, '%b %Y')) AS month_label,
        COALESCE(SUM(total_amount), 0) AS revenue,
        COALESCE(SUM(total_profit), 0) AS profit,
        COUNT(id) AS orders
    FROM sales
    WHERE status = 'completed'
      AND sale_date BETWEEN ? AND ?
    GROUP BY ym
    ORDER BY ym ASC
");
$monthlyStmt->execute([$startDate, $endDate]);
$monthlyTrends = $monthlyStmt->fetchAll();

// 3. Category Performance
$catStmt = $pdo->prepare("
    SELECT
        c.id,
        c.name AS category_name,
        COALESCE(SUM(si.quantity), 0) AS units_sold,
        COALESCE(SUM(si.subtotal), 0) AS revenue,
        COALESCE(SUM(si.cost_price * si.quantity), 0) AS total_cost,
        COALESCE(SUM((si.selling_price - si.cost_price) * si.quantity), 0) AS profit
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    LEFT JOIN sale_items si ON si.product_id = p.id
    LEFT JOIN sales s ON s.id = si.sale_id
        AND s.status = 'completed'
        AND s.sale_date BETWEEN ? AND ?
    GROUP BY c.id, c.name
    ORDER BY revenue DESC
");
$catStmt->execute([$startDate, $endDate]);
$categoryPerf = $catStmt->fetchAll();

// 4. Full Product Performance (including zero-sale products via LEFT JOIN)
$prodStmt = $pdo->prepare("
    SELECT
        p.id,
        p.name AS product_name,
        c.name AS category_name,
        p.cost_price,
        p.selling_price,
        COALESCE(SUM(CASE WHEN s.id IS NOT NULL THEN si.quantity ELSE 0 END), 0) AS units_sold,
        COALESCE(SUM(CASE WHEN s.id IS NOT NULL THEN si.subtotal ELSE 0 END), 0) AS revenue,
        COALESCE(SUM(CASE WHEN s.id IS NOT NULL THEN (si.selling_price - si.cost_price) * si.quantity ELSE 0 END), 0) AS profit
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    LEFT JOIN sale_items si ON si.product_id = p.id
    LEFT JOIN sales s ON s.id = si.sale_id
        AND s.status = 'completed'
        AND s.sale_date BETWEEN ? AND ?
    GROUP BY p.id, p.name, c.name, p.cost_price, p.selling_price
    ORDER BY revenue DESC
");
$prodStmt->execute([$startDate, $endDate]);
$productPerf = $prodStmt->fetchAll();

$bestProducts = array_slice($productPerf, 0, 5);
$lowProducts  = array_slice(array_reverse($productPerf), 0, 5);

$pageTitle = 'Sales Analytics';
$pageDescription = 'Deep-dive analysis of monthly trends, category contribution, and product performance (' . $dateRange['label'] . ').';
$breadcrumbs = [
    ['label' => 'Analytics & DSS', 'url' => ''],
    ['label' => 'Sales Analytics', 'url' => 'admin/analytics.php'],
];

$preset = $dateRange['preset'];
$pageActionsHtml = '
<div class="btn-group date-filter-group" role="group">
    <a href="?range=30days" class="btn btn-sm btn-outline-secondary ' . ($preset === '30days' ? 'active' : '') . '">Last 30 Days</a>
    <a href="?range=year" class="btn btn-sm btn-outline-secondary ' . ($preset === 'year' ? 'active' : '') . '">This Year</a>
    <a href="?range=7days" class="btn btn-sm btn-outline-secondary ' . ($preset === '7days' ? 'active' : '') . '">Last 7 Days</a>
</div>';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Summary KPI Strip -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Period Revenue</span>
                <div class="kpi-icon blue"><i class="fa-solid fa-chart-line"></i></div>
            </div>
            <div class="kpi-value tabular-nums" title="<?= e(formatCurrency($totalRevenue)) ?>"><?= formatCurrencyCompact($totalRevenue) ?></div>
            <div class="kpi-meta"><?= formatNumber($totalOrders) ?> completed orders</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Period Cost</span>
                <div class="kpi-icon amber"><i class="fa-solid fa-coins"></i></div>
            </div>
            <div class="kpi-value tabular-nums" title="<?= e(formatCurrency($totalCost)) ?>"><?= formatCurrencyCompact($totalCost) ?></div>
            <div class="kpi-meta">Cost of goods sold</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Period Profit</span>
                <div class="kpi-icon green"><i class="fa-solid fa-coins"></i></div>
            </div>
            <div class="kpi-value tabular-nums" title="<?= e(formatCurrency($totalProfit)) ?>"><?= formatCurrencyCompact($totalProfit) ?></div>
            <div class="kpi-meta">Margin: <strong><?= formatPercent($profitMargin) ?></strong></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Top Category</span>
                <div class="kpi-icon sky"><i class="fa-solid fa-tags"></i></div>
            </div>
            <div class="kpi-value" style="font-size: 1.25rem;"><?= e($categoryPerf[0]['category_name'] ?? '—') ?></div>
            <div class="kpi-meta tabular-nums" title="<?= e(formatCurrency((float)($categoryPerf[0]['revenue'] ?? 0))) ?>"><?= formatCurrencyCompact((float)($categoryPerf[0]['revenue'] ?? 0)) ?> revenue</div>
        </div>
    </div>
</div>

<!-- Monthly Trends & Category Performance Charts -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title">Monthly Revenue vs. Profit</h2>
                <span class="badge badge-soft badge-soft-primary">Trend</span>
            </div>
            <div class="saas-card-body">
                <canvas id="analyticsMonthlyChart" height="145"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title">Category Revenue Breakdown</h2>
                <span class="badge badge-soft badge-soft-secondary">Categories</span>
            </div>
            <div class="saas-card-body">
                <canvas id="analyticsCategoryChart" height="195"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Best-Selling vs Low-Performing Products -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title"><i class="fa-solid fa-arrow-trend-up text-success me-2"></i>Best-Selling Products</h2>
                <span class="badge badge-soft badge-soft-success">Top 5</span>
            </div>
            <div class="saas-table-wrap">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="text-center">Units</th>
                            <th class="text-end">Revenue</th>
                            <th class="text-end">Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bestProducts as $bp): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($bp['product_name']) ?></div>
                                <div class="text-muted small"><?= e($bp['category_name']) ?></div>
                            </td>
                            <td class="text-center tabular-nums"><?= formatNumber((int)$bp['units_sold']) ?></td>
                            <td class="text-end tabular-nums fw-semibold"><?= formatCurrency((float)$bp['revenue']) ?></td>
                            <td class="text-end tabular-nums text-success"><?= formatCurrency((float)$bp['profit']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title"><i class="fa-solid fa-arrow-trend-down text-danger me-2"></i>Low-Performing Products</h2>
                <span class="badge badge-soft badge-soft-warning">Bottom 5</span>
            </div>
            <div class="saas-table-wrap">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="text-center">Units</th>
                            <th class="text-end">Revenue</th>
                            <th class="text-end">Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lowProducts as $lp): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($lp['product_name']) ?></div>
                                <div class="text-muted small"><?= e($lp['category_name']) ?></div>
                            </td>
                            <td class="text-center tabular-nums"><?= formatNumber((int)$lp['units_sold']) ?></td>
                            <td class="text-end tabular-nums fw-semibold"><?= formatCurrency((float)$lp['revenue']) ?></td>
                            <td class="text-end tabular-nums text-muted"><?= formatCurrency((float)$lp['profit']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Full Product Performance Table -->
<div class="saas-card">
    <div class="saas-card-header flex-wrap">
        <h2 class="saas-card-title">All Products Performance</h2>
        <div class="input-group input-group-sm" style="max-width: 260px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
            <input type="text" id="analyticsProdSearch" class="form-control" placeholder="Search products...">
        </div>
    </div>
    <div class="saas-table-wrap">
        <table class="saas-table" data-smart-table data-search-input="#analyticsProdSearch" data-page-size="10" data-pagination="#analyticsProdPagination">
            <thead>
                <tr>
                    <th class="sortable">Product</th>
                    <th class="sortable">Category</th>
                    <th class="sortable text-center">Units Sold</th>
                    <th class="sortable text-end">Revenue</th>
                    <th class="sortable text-end">Profit</th>
                    <th class="sortable text-end">Margin</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productPerf as $pp):
                    $rev = (float)$pp['revenue'];
                    $prof = (float)$pp['profit'];
                    $m = calculateProfitMargin($prof, $rev);
                ?>
                <tr>
                    <td class="fw-semibold text-dark"><?= e($pp['product_name']) ?></td>
                    <td><span class="badge-soft badge-soft-secondary"><?= e($pp['category_name']) ?></span></td>
                    <td class="text-center tabular-nums"><?= formatNumber((int)$pp['units_sold']) ?></td>
                    <td class="text-end tabular-nums fw-semibold"><?= formatCurrency($rev) ?></td>
                    <td class="text-end tabular-nums text-success"><?= formatCurrency($prof) ?></td>
                    <td class="text-end tabular-nums"><?= formatPercent($m) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-end" id="analyticsProdPagination"></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const mLabels  = <?= json_encode(array_column($monthlyTrends, 'month_label')) ?>;
    const mRevenue = <?= json_encode(array_map('floatval', array_column($monthlyTrends, 'revenue'))) ?>;
    const mProfit  = <?= json_encode(array_map('floatval', array_column($monthlyTrends, 'profit'))) ?>;

    const cLabels  = <?= json_encode(array_column($categoryPerf, 'category_name')) ?>;
    const cRevenue = <?= json_encode(array_map('floatval', array_column($categoryPerf, 'revenue'))) ?>;

    let monthlyChart, categoryChart;

    function renderAnalyticsCharts() {
        const t = getChartTheme();
        if (monthlyChart) monthlyChart.destroy();
        if (categoryChart) categoryChart.destroy();

        monthlyChart = new Chart(document.getElementById('analyticsMonthlyChart'), {
            type: 'bar',
            data: {
                labels: mLabels,
                datasets: [
                    {
                        label: 'Revenue (PKR)',
                        data: mRevenue,
                        backgroundColor: t.c1,
                        borderRadius: 5
                    },
                    {
                        label: 'Profit (PKR)',
                        data: mProfit,
                        backgroundColor: t.c2,
                        borderRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { labels: { color: t.textMuted } }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: t.textMuted } },
                    y: { beginAtZero: true, grid: { color: t.grid }, ticks: { color: t.textMuted, callback: v => formatChartPKR(v) } }
                }
            }
        });

        categoryChart = new Chart(document.getElementById('analyticsCategoryChart'), {
            type: 'bar',
            data: {
                labels: cLabels,
                datasets: [{
                    label: 'Category Revenue (PKR)',
                    data: cRevenue,
                    backgroundColor: [t.c1, t.c2, t.c3, t.c4, t.c5, t.c1],
                    borderRadius: 5
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { color: t.grid }, ticks: { color: t.textMuted, callback: v => formatChartPKR(v) } },
                    y: { grid: { display: false }, ticks: { color: t.textMuted } }
                }
            }
        });
    }

    renderAnalyticsCharts();
    window.addEventListener('ss:themechange', renderAnalyticsCharts);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
