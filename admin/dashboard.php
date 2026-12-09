<?php
/**
 * SmartSales - Executive Sales Dashboard (Module 1)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pdo = getDBConnection();
$dateRange = resolveDateRange('30days');
$startDate = $dateRange['start'];
$endDate   = $dateRange['end'];

// 1. KPI Metrics (Completed sales only)
$kpiStmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(s.total_amount), 0) AS total_revenue,
        COALESCE(SUM(s.total_profit), 0) AS total_profit,
        COUNT(s.id) AS total_orders
    FROM sales s
    WHERE s.status = 'completed'
      AND s.sale_date BETWEEN ? AND ?
");
$kpiStmt->execute([$startDate, $endDate]);
$kpi = $kpiStmt->fetch();

$unitsStmt = $pdo->prepare("
    SELECT COALESCE(SUM(si.quantity), 0) AS products_sold
    FROM sale_items si
    INNER JOIN sales s ON s.id = si.sale_id
    WHERE s.status = 'completed'
      AND s.sale_date BETWEEN ? AND ?
");
$unitsStmt->execute([$startDate, $endDate]);
$productsSold = (int)$unitsStmt->fetchColumn();

$totalRevenue = (float)$kpi['total_revenue'];
$totalProfit  = (float)$kpi['total_profit'];
$totalOrders  = (int)$kpi['total_orders'];
$profitMargin = calculateProfitMargin($totalProfit, $totalRevenue);
$avgOrderVal  = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0.0;

// Cancelled count for insight awareness
$cancelStmt = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE status = 'cancelled' AND sale_date BETWEEN ? AND ?");
$cancelStmt->execute([$startDate, $endDate]);
$cancelledCount = (int)$cancelStmt->fetchColumn();

// 2. Monthly Revenue & Profit Trend (within selected range, or last 6 months if range is Today/7Days for trend context)
$trendStart = in_array($dateRange['preset'], ['today', '7days'], true)
    ? date('Y-m-01', strtotime('-5 months'))
    : $startDate;

$monthlyStmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(sale_date, '%Y-%m') AS ym,
        MIN(DATE_FORMAT(sale_date, '%b %Y')) AS month_label,
        COALESCE(SUM(total_amount), 0) AS revenue,
        COALESCE(SUM(total_profit), 0) AS profit
    FROM sales
    WHERE status = 'completed'
      AND sale_date BETWEEN ? AND ?
    GROUP BY ym
    ORDER BY ym ASC
");
$monthlyStmt->execute([$trendStart, $endDate]);
$monthlyData = $monthlyStmt->fetchAll();

// 3. Sales by Region
$regionStmt = $pdo->prepare("
    SELECT r.name AS region_name, COALESCE(SUM(s.total_amount), 0) AS revenue
    FROM regions r
    LEFT JOIN customers c ON c.region_id = r.id
    LEFT JOIN sales s ON s.customer_id = c.id
        AND s.status = 'completed'
        AND s.sale_date BETWEEN ? AND ?
    GROUP BY r.id, r.name
    ORDER BY revenue DESC
");
$regionStmt->execute([$startDate, $endDate]);
$regionData = $regionStmt->fetchAll();

// 4. Top 5 Products
$topProdStmt = $pdo->prepare("
    SELECT
        p.name AS product_name,
        cat.name AS category_name,
        SUM(si.quantity) AS units_sold,
        SUM(si.subtotal) AS revenue,
        SUM((si.selling_price - si.cost_price) * si.quantity) AS profit
    FROM sale_items si
    INNER JOIN sales s ON s.id = si.sale_id
    INNER JOIN products p ON p.id = si.product_id
    INNER JOIN categories cat ON cat.id = p.category_id
    WHERE s.status = 'completed'
      AND s.sale_date BETWEEN ? AND ?
    GROUP BY p.id, p.name, cat.name
    ORDER BY revenue DESC
    LIMIT 5
");
$topProdStmt->execute([$startDate, $endDate]);
$topProducts = $topProdStmt->fetchAll();

// 5. Recent Sales (latest 8)
$recentStmt = $pdo->prepare("
    SELECT s.id, s.sale_date, s.total_amount, s.total_profit, s.status,
           c.name AS customer_name, r.name AS region_name
    FROM sales s
    INNER JOIN customers c ON c.id = s.customer_id
    INNER JOIN regions r ON r.id = c.region_id
    WHERE s.sale_date BETWEEN ? AND ?
    ORDER BY s.sale_date DESC, s.id DESC
    LIMIT 8
");
$recentStmt->execute([$startDate, $endDate]);
$recentSales = $recentStmt->fetchAll();

// 6. Dynamic Business Insights
$insights = [];
if (!empty($topProducts)) {
    $bestProd = $topProducts[0];
    $insights[] = [
        'icon'  => 'fa-trophy text-primary',
        'title' => 'Top Revenue Driver',
        'text'  => $bestProd['product_name'] . ' generated ' . formatCurrency((float)$bestProd['revenue']) . ' (' . formatNumber((int)$bestProd['units_sold']) . ' units) in this period.',
    ];
}
if (!empty($regionData) && (float)$regionData[0]['revenue'] > 0) {
    $bestRegion = $regionData[0];
    $insights[] = [
        'icon'  => 'fa-location-dot text-success',
        'title' => 'Leading Region',
        'text'  => $bestRegion['region_name'] . ' leads regional sales with ' . formatCurrency((float)$bestRegion['revenue']) . ' in completed revenue.',
    ];
}
if ($totalRevenue > 0) {
    $marginNote = $profitMargin >= 30
        ? 'Healthy overall profit margin at ' . formatPercent($profitMargin) . '.'
        : 'Overall profit margin is ' . formatPercent($profitMargin) . '. Review product pricing and cost ratios.';
    $insights[] = [
        'icon'  => 'fa-percent ' . ($profitMargin >= 30 ? 'text-success' : 'text-warning'),
        'title' => 'Margin Health',
        'text'  => $marginNote,
    ];
}
if ($cancelledCount > 0) {
    $insights[] = [
        'icon'  => 'fa-circle-exclamation text-danger',
        'title' => 'Cancelled Orders',
        'text'  => $cancelledCount . ' cancelled transaction(s) in this period were automatically excluded from revenue & profit KPIs.',
    ];
}

$pageTitle = 'Sales Dashboard';
$pageDescription = 'Executive overview for ' . $dateRange['label'] . ' (' . date('M d, Y', strtotime($startDate)) . ' to ' . date('M d, Y', strtotime($endDate)) . ').';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => 'admin/dashboard.php'],
];

$preset = $dateRange['preset'];
$pageActionsHtml = '
<div class="d-flex flex-wrap gap-2 align-items-center">
    <div class="btn-group date-filter-group" role="group">
        <a href="?range=today" class="btn btn-sm btn-outline-secondary ' . ($preset === 'today' ? 'active' : '') . '">Today</a>
        <a href="?range=7days" class="btn btn-sm btn-outline-secondary ' . ($preset === '7days' ? 'active' : '') . '">Last 7 Days</a>
        <a href="?range=30days" class="btn btn-sm btn-outline-secondary ' . ($preset === '30days' ? 'active' : '') . '">Last 30 Days</a>
        <a href="?range=year" class="btn btn-sm btn-outline-secondary ' . ($preset === 'year' ? 'active' : '') . '">This Year</a>
        <button type="button" class="btn btn-sm btn-outline-secondary ' . ($preset === 'custom' ? 'active' : '') . '" data-bs-toggle="collapse" data-bs-target="#customDateBar">Custom</button>
    </div>
</div>';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Custom Date Range Bar -->
<div class="collapse <?= $preset === 'custom' ? 'show' : '' ?> mb-4 no-print" id="customDateBar">
    <div class="saas-card">
        <div class="saas-card-body py-2">
            <form method="GET" class="row g-2 align-items-center">
                <input type="hidden" name="range" value="custom">
                <div class="col-auto">
                    <span class="small fw-semibold text-muted">Custom Range:</span>
                </div>
                <div class="col-auto">
                    <input type="date" name="from_date" class="form-control form-control-sm" value="<?= e($startDate) ?>" required>
                </div>
                <div class="col-auto text-muted small">to</div>
                <div class="col-auto">
                    <input type="date" name="to_date" class="form-control form-control-sm" value="<?= e($endDate) ?>" required>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Total Revenue</span>
                <div class="kpi-icon blue"><i class="fa-solid fa-wallet"></i></div>
            </div>
            <div class="kpi-value tabular-nums" title="<?= e(formatCurrency($totalRevenue)) ?>"><?= formatCurrencyCompact($totalRevenue) ?></div>
            <div class="kpi-meta" title="<?= e(formatCurrency($avgOrderVal)) ?>">Avg. order: <?= formatCurrencyCompact($avgOrderVal) ?></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Total Profit</span>
                <div class="kpi-icon green"><i class="fa-solid fa-coins"></i></div>
            </div>
            <div class="kpi-value tabular-nums" title="<?= e(formatCurrency($totalProfit)) ?>"><?= formatCurrencyCompact($totalProfit) ?></div>
            <div class="kpi-meta">Profit Margin: <strong><?= formatPercent($profitMargin) ?></strong></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Total Orders</span>
                <div class="kpi-icon amber"><i class="fa-solid fa-receipt"></i></div>
            </div>
            <div class="kpi-value tabular-nums"><?= formatNumber($totalOrders) ?></div>
            <div class="kpi-meta">Completed transactions</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Products Sold</span>
                <div class="kpi-icon sky"><i class="fa-solid fa-boxes-stacked"></i></div>
            </div>
            <div class="kpi-value tabular-nums"><?= formatNumber($productsSold) ?></div>
            <div class="kpi-meta">Total units delivered</div>
        </div>
    </div>
</div>

<!-- Monthly Revenue & Profit Charts -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title">Monthly Revenue Trend</h2>
                <span class="badge badge-soft badge-soft-primary">Revenue (PKR)</span>
            </div>
            <div class="saas-card-body">
                <canvas id="monthlyRevenueChart" height="140"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title">Monthly Profit Trend</h2>
                <span class="badge badge-soft badge-soft-success">Profit (PKR)</span>
            </div>
            <div class="saas-card-body">
                <canvas id="monthlyProfitChart" height="140"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Sales by Region & Top 5 Products -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-4">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title">Sales by Region</h2>
                <a href="<?= e(baseUrl('admin/regions.php')) ?>" class="small text-decoration-none">Details</a>
            </div>
            <div class="saas-card-body d-flex flex-column justify-content-center">
                <canvas id="regionDoughnutChart" height="220"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title">Top 5 Performing Products</h2>
                <a href="<?= e(baseUrl('admin/analytics.php')) ?>" class="small text-decoration-none">Full Analytics</a>
            </div>
            <div class="saas-table-wrap">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th class="text-center">Units</th>
                            <th class="text-end">Revenue</th>
                            <th class="text-end">Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topProducts)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No completed sales in this date range.</td></tr>
                        <?php else: ?>
                            <?php foreach ($topProducts as $tp): ?>
                            <tr>
                                <td class="fw-semibold text-dark"><?= e($tp['product_name']) ?></td>
                                <td><span class="badge-soft badge-soft-secondary"><?= e($tp['category_name']) ?></span></td>
                                <td class="text-center tabular-nums"><?= formatNumber((int)$tp['units_sold']) ?></td>
                                <td class="text-end tabular-nums fw-semibold text-dark"><?= formatCurrency((float)$tp['revenue']) ?></td>
                                <td class="text-end tabular-nums text-success"><?= formatCurrency((float)$tp['profit']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Recent Sales & Business Insights -->
<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title">Recent Sales</h2>
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <a href="<?= e(baseUrl('admin/sales.php')) ?>" class="small text-decoration-none">View All</a>
                <?php endif; ?>
            </div>
            <div class="saas-table-wrap">
                <table class="saas-table">
                    <thead>
                        <tr>
                            <th>Sale #</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Region</th>
                            <th class="text-end">Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentSales)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">No transactions recorded in this date range.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentSales as $rs): ?>
                            <tr>
                                <td class="fw-semibold tabular-nums">#<?= (int)$rs['id'] ?></td>
                                <td class="tabular-nums"><?= e(date('M d, Y', strtotime($rs['sale_date']))) ?></td>
                                <td class="text-dark"><?= e($rs['customer_name']) ?></td>
                                <td><span class="badge-soft badge-soft-secondary"><?= e($rs['region_name']) ?></span></td>
                                <td class="text-end tabular-nums fw-semibold text-dark"><?= formatCurrency((float)$rs['total_amount']) ?></td>
                                <td>
                                    <span class="badge-soft <?= $rs['status'] === 'completed' ? 'badge-soft-success' : 'badge-soft-danger' ?>">
                                        <?= e(ucfirst($rs['status'])) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title">Business Insights</h2>
                <a href="<?= e(baseUrl('admin/recommendations.php')) ?>" class="small text-decoration-none">DSS Engine</a>
            </div>
            <div class="saas-card-body">
                <?php if (empty($insights)): ?>
                    <p class="text-muted small mb-0">No insights available for the selected range.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($insights as $ins): ?>
                        <div class="p-3 rounded bg-light border">
                            <div class="fw-semibold small text-dark mb-1">
                                <i class="fa-solid <?= e($ins['icon']) ?> me-2"></i><?= e($ins['title']) ?>
                            </div>
                            <div class="text-muted small mb-0"><?= e($ins['text']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const monthLabels  = <?= json_encode(array_column($monthlyData, 'month_label')) ?>;
    const monthRevenue = <?= json_encode(array_map('floatval', array_column($monthlyData, 'revenue'))) ?>;
    const monthProfit  = <?= json_encode(array_map('floatval', array_column($monthlyData, 'profit'))) ?>;

    const regionLabels  = <?= json_encode(array_column($regionData, 'region_name')) ?>;
    const regionRevenue = <?= json_encode(array_map('floatval', array_column($regionData, 'revenue'))) ?>;

    let revChart, profitChart, regionChart;

    function renderDashboardCharts() {
        const t = getChartTheme();
        if (revChart) revChart.destroy();
        if (profitChart) profitChart.destroy();
        if (regionChart) regionChart.destroy();

        revChart = new Chart(document.getElementById('monthlyRevenueChart'), {
            type: 'bar',
            data: {
                labels: monthLabels,
                datasets: [{
                    label: 'Revenue (PKR)',
                    data: monthRevenue,
                    backgroundColor: t.c1,
                    borderRadius: 6,
                    maxBarThickness: 40
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: t.textMuted }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: t.grid },
                        ticks: { color: t.textMuted, callback: v => formatChartPKR(v) }
                    }
                }
            }
        });

        profitChart = new Chart(document.getElementById('monthlyProfitChart'), {
            type: 'line',
            data: {
                labels: monthLabels,
                datasets: [{
                    label: 'Profit (PKR)',
                    data: monthProfit,
                    borderColor: t.c2,
                    backgroundColor: 'color-mix(in srgb, ' + t.c2 + ' 14%, transparent)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: t.c2
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: t.textMuted }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: t.grid },
                        ticks: { color: t.textMuted, callback: v => formatChartPKR(v) }
                    }
                }
            }
        });

        regionChart = new Chart(document.getElementById('regionDoughnutChart'), {
            type: 'doughnut',
            data: {
                labels: regionLabels,
                datasets: [{
                    data: regionRevenue,
                    backgroundColor: [t.c1, t.c2, t.c3, t.c4, t.c5],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: t.textMuted, boxWidth: 12, padding: 14 }
                    }
                }
            }
        });
    }

    renderDashboardCharts();
    window.addEventListener('ss:themechange', renderDashboardCharts);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
