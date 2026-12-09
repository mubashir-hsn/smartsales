<?php
/**
 * SmartSales - Sales Forecasting (Module 8)
 * Implements the Simple Moving Average (SMA) method on historical monthly completed sales.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pdo = getDBConnection();

// Allow user to select Moving Average window (3, 4, or 6 months)
$window = (int)($_GET['window'] ?? 3);
if (!in_array($window, [3, 4, 6], true)) {
    $window = 3;
}

// Fetch historical monthly completed sales (ordered chronologically)
$monthlyStmt = $pdo->query("
    SELECT
        DATE_FORMAT(sale_date, '%Y-%m') AS ym,
        MIN(DATE_FORMAT(sale_date, '%b %Y')) AS month_label,
        COUNT(id) AS orders_count,
        COALESCE(SUM(total_amount), 0) AS revenue,
        COALESCE(SUM(total_profit), 0) AS profit
    FROM sales
    WHERE status = 'completed'
    GROUP BY ym
    ORDER BY ym ASC
");
$history = $monthlyStmt->fetchAll();

$totalMonths = count($history);
$nextMonthLabel = date('M Y', strtotime('first day of next month'));

// Simple Moving Average Forecast for Next Month
$forecastRevenue = 0.0;
$forecastProfit  = 0.0;
$usedMonths      = [];

if ($totalMonths > 0) {
    $slice = array_slice($history, -$window);
    $usedMonths = $slice;
    $countSlice = count($slice);
    $forecastRevenue = round(array_sum(array_map('floatval', array_column($slice, 'revenue'))) / $countSlice, 2);
    $forecastProfit  = round(array_sum(array_map('floatval', array_column($slice, 'profit'))) / $countSlice, 2);
}

$lastMonthRevenue = $totalMonths > 0 ? (float)$history[$totalMonths - 1]['revenue'] : 0.0;
$lastMonthLabel   = $totalMonths > 0 ? $history[$totalMonths - 1]['month_label'] : '—';
$diffAmount       = $forecastRevenue - $lastMonthRevenue;
$diffPercent      = $lastMonthRevenue > 0 ? (($diffAmount / $lastMonthRevenue) * 100) : 0.0;

// Backtest comparison: compute SMA forecast for each historical month where enough prior months exist
$comparisonRows = [];
for ($i = 0; $i < $totalMonths; $i++) {
    $actualRev = (float)$history[$i]['revenue'];
    $smaRev = null;
    $variancePct = null;

    if ($i >= $window) {
        $prevSlice = array_slice($history, $i - $window, $window);
        $smaRev = round(array_sum(array_map('floatval', array_column($prevSlice, 'revenue'))) / $window, 2);
        if ($actualRev > 0) {
            $variancePct = round((($actualRev - $smaRev) / $actualRev) * 100, 1);
        }
    }

    $comparisonRows[] = [
        'month_label'  => $history[$i]['month_label'],
        'orders_count' => (int)$history[$i]['orders_count'],
        'actual_rev'   => $actualRev,
        'actual_prof'  => (float)$history[$i]['profit'],
        'sma_rev'      => $smaRev,
        'variance_pct' => $variancePct,
    ];
}

$pageTitle = 'Sales Forecasting';
$pageDescription = 'Estimate next month\'s sales revenue using the Simple Moving Average (SMA) method.';
$breadcrumbs = [
    ['label' => 'Analytics & DSS', 'url' => ''],
    ['label' => 'Sales Forecasting', 'url' => 'admin/forecasting.php'],
];

$pageActionsHtml = '
<div class="btn-group date-filter-group" role="group">
    <a href="?window=3" class="btn btn-sm btn-outline-secondary ' . ($window === 3 ? 'active' : '') . '">3-Month SMA</a>
    <a href="?window=4" class="btn btn-sm btn-outline-secondary ' . ($window === 4 ? 'active' : '') . '">4-Month SMA</a>
    <a href="?window=6" class="btn btn-sm btn-outline-secondary ' . ($window === 6 ? 'active' : '') . '">6-Month SMA</a>
</div>';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Estimate Disclaimer Banner -->
<div class="alert alert-warning d-flex align-items-start gap-2 mb-4" role="alert">
    <i class="fa-solid fa-circle-info mt-1"></i>
    <div class="small">
        <strong>Forecasting Disclaimer:</strong> Sales forecasts are statistical estimates calculated from historical completed transactions using a
        <strong><?= $window ?>-Month Simple Moving Average (SMA)</strong>. Actual future results may vary due to seasonality, market shifts, and promotional campaigns.
    </div>
</div>

<!-- Forecast KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Forecasted Revenue</span>
                <div class="kpi-icon blue"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
            </div>
            <div class="kpi-value tabular-nums text-primary" title="<?= e(formatCurrency($forecastRevenue)) ?>"><?= formatCurrencyCompact($forecastRevenue) ?></div>
            <div class="kpi-meta">Estimate for <strong><?= e($nextMonthLabel) ?></strong></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Forecasted Profit</span>
                <div class="kpi-icon green"><i class="fa-solid fa-coins"></i></div>
            </div>
            <div class="kpi-value tabular-nums" title="<?= e(formatCurrency($forecastProfit)) ?>"><?= formatCurrencyCompact($forecastProfit) ?></div>
            <div class="kpi-meta">Based on <?= count($usedMonths) ?>-month average</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Last Month Actual</span>
                <div class="kpi-icon sky"><i class="fa-regular fa-calendar-check"></i></div>
            </div>
            <div class="kpi-value tabular-nums" title="<?= e(formatCurrency($lastMonthRevenue)) ?>"><?= formatCurrencyCompact($lastMonthRevenue) ?></div>
            <div class="kpi-meta"><?= e($lastMonthLabel) ?></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Projected Change</span>
                <div class="kpi-icon <?= $diffAmount >= 0 ? 'green' : 'amber' ?>">
                    <i class="fa-solid <?= $diffAmount >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' ?>"></i>
                </div>
            </div>
            <div class="kpi-value tabular-nums <?= $diffAmount >= 0 ? 'text-success' : 'text-danger' ?>">
                <?= ($diffAmount >= 0 ? '+' : '') . formatPercent($diffPercent) ?>
            </div>
            <div class="kpi-meta tabular-nums" title="<?= e(($diffAmount >= 0 ? '+' : '') . formatCurrency($diffAmount)) ?>"><?= ($diffAmount >= 0 ? '+' : '') . formatCurrencyCompact($diffAmount) ?> vs. <?= e($lastMonthLabel) ?></div>
        </div>
    </div>
</div>

<!-- Historical + Forecast Chart -->
<div class="saas-card mb-4">
    <div class="saas-card-header">
        <h2 class="saas-card-title">Historical Sales &amp; <?= e($nextMonthLabel) ?> Forecast</h2>
        <span class="badge badge-soft badge-soft-primary"><?= $window ?>-Month Moving Average</span>
    </div>
    <div class="saas-card-body">
        <canvas id="forecastChart" height="110"></canvas>
    </div>
</div>

<!-- Historical vs Forecast Comparison Table -->
<div class="saas-card">
    <div class="saas-card-header">
        <h2 class="saas-card-title">Historical Monthly Sales &amp; Moving Average Comparison</h2>
        <span class="text-muted small">Formula: SMA = Sum of last <?= $window ?> months &divide; <?= $window ?></span>
    </div>
    <div class="saas-table-wrap">
        <table class="saas-table">
            <thead>
                <tr>
                    <th>Month</th>
                    <th class="text-center">Orders</th>
                    <th class="text-end">Actual Revenue</th>
                    <th class="text-end">Actual Profit</th>
                    <th class="text-end"><?= $window ?>-Mo SMA Estimate</th>
                    <th class="text-end">Variance</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($comparisonRows as $row): ?>
                <tr>
                    <td class="fw-semibold text-dark"><?= e($row['month_label']) ?></td>
                    <td class="text-center tabular-nums"><?= formatNumber($row['orders_count']) ?></td>
                    <td class="text-end tabular-nums fw-semibold"><?= formatCurrency($row['actual_rev']) ?></td>
                    <td class="text-end tabular-nums text-success"><?= formatCurrency($row['actual_prof']) ?></td>
                    <td class="text-end tabular-nums">
                        <?= $row['sma_rev'] !== null ? formatCurrency($row['sma_rev']) : '<span class="text-muted">—</span>' ?>
                    </td>
                    <td class="text-end tabular-nums">
                        <?php if ($row['variance_pct'] !== null): ?>
                            <span class="badge-soft <?= $row['variance_pct'] >= 0 ? 'badge-soft-success' : 'badge-soft-warning' ?>">
                                <?= ($row['variance_pct'] >= 0 ? '+' : '') . formatPercent($row['variance_pct']) ?>
                            </span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>

                <!-- Next Month Forecast Row -->
                <tr class="table-primary">
                    <td class="fw-bold"><?= e($nextMonthLabel) ?> <span class="badge bg-primary ms-1">Forecast</span></td>
                    <td class="text-center text-muted">—</td>
                    <td class="text-end tabular-nums text-muted">Estimate</td>
                    <td class="text-end tabular-nums fw-semibold text-success"><?= formatCurrency($forecastProfit) ?></td>
                    <td class="text-end tabular-nums fw-bold text-primary"><?= formatCurrency($forecastRevenue) ?></td>
                    <td class="text-end text-muted">Projected</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const histLabels   = <?= json_encode(array_column($comparisonRows, 'month_label')) ?>;
    const histActuals  = <?= json_encode(array_column($comparisonRows, 'actual_rev')) ?>;
    const histSma      = <?= json_encode(array_column($comparisonRows, 'sma_rev')) ?>;
    const nextLabel    = <?= json_encode($nextMonthLabel . ' (Forecast)') ?>;
    const nextForecast = <?= json_encode($forecastRevenue) ?>;

    const labels = [...histLabels, nextLabel];
    const actualSeries = [...histActuals, null];

    // Connect last actual point to forecast point on the forecast series
    const forecastSeries = histSma.map((v, idx) => (idx === histSma.length - 1 ? histActuals[idx] : v));
    forecastSeries.push(nextForecast);

    let forecastChart;

    function renderForecastChart() {
        const t = getChartTheme();
        if (forecastChart) forecastChart.destroy();

        forecastChart = new Chart(document.getElementById('forecastChart'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Actual Monthly Revenue (PKR)',
                        data: actualSeries,
                        borderColor: t.c1,
                        backgroundColor: 'color-mix(in srgb, ' + t.c1 + ' 12%, transparent)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 4,
                        pointBackgroundColor: t.c1
                    },
                    {
                        label: 'Moving Average & Forecast (PKR)',
                        data: forecastSeries,
                        borderColor: t.c3,
                        borderDash: [6, 5],
                        backgroundColor: 'transparent',
                        tension: 0.3,
                        pointRadius: 4,
                        pointBackgroundColor: t.c3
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
                    y: {
                        beginAtZero: true,
                        grid: { color: t.grid },
                        ticks: { color: t.textMuted, callback: v => formatChartPKR(v) }
                    }
                }
            }
        });
    }

    renderForecastChart();
    window.addEventListener('ss:themechange', renderForecastChart);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
