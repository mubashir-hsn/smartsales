<?php
/**
 * SmartSales - Regional Analysis & Region Management (Module 7)
 * Displays Revenue, Profit, Orders by Region, Best/Low Performing Regions,
 * Chart.js comparisons, and Admin-only Region CRUD.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pdo = getDBConnection();
$isAdmin = ($_SESSION['user_role'] === 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['admin']);

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirectTo('admin/regions.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id   = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $city = trim($_POST['city'] ?? '');

        if ($name === '' || $city === '') {
            setFlash('danger', 'Region name and city are required.');
            redirectTo('admin/regions.php');
        }

        $dup = $pdo->prepare('SELECT id FROM regions WHERE name = ? AND city = ? AND id != ?');
        $dup->execute([$name, $city, $id]);
        if ($dup->fetch()) {
            setFlash('danger', 'That region and city combination already exists.');
            redirectTo('admin/regions.php');
        }

        if ($id === 0) {
            $stmt = $pdo->prepare('INSERT INTO regions (name, city) VALUES (?, ?)');
            $stmt->execute([$name, $city]);
            setFlash('success', 'Region added successfully.');
        } else {
            $stmt = $pdo->prepare('UPDATE regions SET name = ?, city = ? WHERE id = ?');
            $stmt->execute([$name, $city, $id]);
            setFlash('success', 'Region updated successfully.');
        }
        redirectTo('admin/regions.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare('DELETE FROM regions WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('success', 'Region deleted successfully.');
        } catch (PDOException $e) {
            setFlash('danger', 'Cannot delete this region because customers are assigned to it.');
        }
        redirectTo('admin/regions.php');
    }
}

$dateRange = resolveDateRange('year');
$startDate = $dateRange['start'];
$endDate   = $dateRange['end'];

$regStmt = $pdo->prepare("
    SELECT
        r.id,
        r.name,
        r.city,
        COUNT(DISTINCT c.id) AS customer_count,
        COUNT(DISTINCT s.id) AS orders_count,
        COALESCE(SUM(s.total_amount), 0) AS revenue,
        COALESCE(SUM(s.total_profit), 0) AS profit
    FROM regions r
    LEFT JOIN customers c ON c.region_id = r.id
    LEFT JOIN sales s ON s.customer_id = c.id
        AND s.status = 'completed'
        AND s.sale_date BETWEEN ? AND ?
    GROUP BY r.id, r.name, r.city
    ORDER BY revenue DESC
");
$regStmt->execute([$startDate, $endDate]);
$regions = $regStmt->fetchAll();

$totalRegionalRevenue = array_sum(array_map('floatval', array_column($regions, 'revenue')));
$totalRegionalOrders  = array_sum(array_map('intval', array_column($regions, 'orders_count')));

$bestRegion = $regions[0] ?? null;
$lowRegion  = !empty($regions) ? $regions[count($regions) - 1] : null;

$pageTitle = 'Regional Analysis';
$pageDescription = 'Compare revenue, profit, and order volume across cities and regions (' . $dateRange['label'] . ').';
$breadcrumbs = [
    ['label' => 'Analytics & DSS', 'url' => ''],
    ['label' => 'Regional Analysis', 'url' => 'admin/regions.php'],
];

$preset = $dateRange['preset'];
$addBtn = $isAdmin
    ? '<button type="button" class="btn btn-primary btn-sm ms-2" onclick="openRegionModal()"><i class="fa-solid fa-plus me-1"></i>Add Region</button>'
    : '';

$pageActionsHtml = '
<div class="d-flex flex-wrap align-items-center">
    <div class="btn-group date-filter-group" role="group">
        <a href="?range=30days" class="btn btn-sm btn-outline-secondary ' . ($preset === '30days' ? 'active' : '') . '">Last 30 Days</a>
        <a href="?range=year" class="btn btn-sm btn-outline-secondary ' . ($preset === 'year' ? 'active' : '') . '">This Year</a>
        <a href="?range=7days" class="btn btn-sm btn-outline-secondary ' . ($preset === '7days' ? 'active' : '') . '">Last 7 Days</a>
    </div>' . $addBtn . '
</div>';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Regional Highlight KPIs -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Best Region</span>
                <div class="kpi-icon green"><i class="fa-solid fa-award"></i></div>
            </div>
            <div class="kpi-value" style="font-size: 1.25rem;"><?= e($bestRegion['name'] ?? '—') ?></div>
            <div class="kpi-meta tabular-nums" title="<?= e(formatCurrency((float)($bestRegion['revenue'] ?? 0))) ?>">
                <?= e($bestRegion['city'] ?? '') ?> &bull; <?= formatCurrencyCompact((float)($bestRegion['revenue'] ?? 0)) ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Low Performing</span>
                <div class="kpi-icon rose"><i class="fa-solid fa-triangle-exclamation"></i></div>
            </div>
            <div class="kpi-value" style="font-size: 1.25rem;"><?= e($lowRegion['name'] ?? '—') ?></div>
            <div class="kpi-meta tabular-nums" title="<?= e(formatCurrency((float)($lowRegion['revenue'] ?? 0))) ?>">
                <?= e($lowRegion['city'] ?? '') ?> &bull; <?= formatCurrencyCompact((float)($lowRegion['revenue'] ?? 0)) ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Regional Revenue</span>
                <div class="kpi-icon blue"><i class="fa-solid fa-wallet"></i></div>
            </div>
            <div class="kpi-value tabular-nums" title="<?= e(formatCurrency($totalRegionalRevenue)) ?>"><?= formatCurrencyCompact($totalRegionalRevenue) ?></div>
            <div class="kpi-meta">Across <?= count($regions) ?> active regions</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Total Orders</span>
                <div class="kpi-icon amber"><i class="fa-solid fa-truck-fast"></i></div>
            </div>
            <div class="kpi-value tabular-nums"><?= formatNumber($totalRegionalOrders) ?></div>
            <div class="kpi-meta">Completed regional orders</div>
        </div>
    </div>
</div>

<!-- Regional Charts -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-7">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title">Revenue &amp; Profit by Region</h2>
                <span class="badge badge-soft badge-soft-primary">Comparison</span>
            </div>
            <div class="saas-card-body">
                <canvas id="regionBarChart" height="145"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="saas-card h-100">
            <div class="saas-card-header">
                <h2 class="saas-card-title">Orders Distribution by Region</h2>
                <span class="badge badge-soft badge-soft-secondary">Orders</span>
            </div>
            <div class="saas-card-body">
                <canvas id="regionOrdersChart" height="195"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Regional Comparison Table -->
<div class="saas-card">
    <div class="saas-card-header flex-wrap">
        <h2 class="saas-card-title">Regional Performance Table</h2>
        <div class="input-group input-group-sm" style="max-width: 240px;">
            <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
            <input type="text" id="regionSearch" class="form-control" placeholder="Search regions...">
        </div>
    </div>

    <div class="saas-table-wrap">
        <table class="saas-table" data-smart-table data-search-input="#regionSearch" data-page-size="10" data-pagination="#regionPagination">
            <thead>
                <tr>
                    <th class="sortable">Region</th>
                    <th class="sortable">City</th>
                    <th class="sortable text-center">Customers</th>
                    <th class="sortable text-center">Orders</th>
                    <th class="sortable text-end">Revenue</th>
                    <th class="sortable text-end">Profit</th>
                    <th class="sortable text-end">Margin</th>
                    <th class="sortable text-end">Share</th>
                    <?php if ($isAdmin): ?>
                        <th class="text-end">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($regions as $r):
                    $rev = (float)$r['revenue'];
                    $prof = (float)$r['profit'];
                    $margin = calculateProfitMargin($prof, $rev);
                    $share = $totalRegionalRevenue > 0 ? ($rev / $totalRegionalRevenue) * 100 : 0.0;
                ?>
                <tr>
                    <td class="fw-semibold text-dark"><?= e($r['name']) ?></td>
                    <td><?= e($r['city']) ?></td>
                    <td class="text-center tabular-nums"><?= (int)$r['customer_count'] ?></td>
                    <td class="text-center tabular-nums"><?= (int)$r['orders_count'] ?></td>
                    <td class="text-end tabular-nums fw-semibold text-dark"><?= formatCurrency($rev) ?></td>
                    <td class="text-end tabular-nums text-success"><?= formatCurrency($prof) ?></td>
                    <td class="text-end tabular-nums"><?= formatPercent($margin) ?></td>
                    <td class="text-end tabular-nums">
                        <span class="badge-soft badge-soft-primary"><?= formatPercent($share) ?></span>
                    </td>
                    <?php if ($isAdmin): ?>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                onclick='openRegionModal(<?= json_encode([
                                    'id'   => (int)$r['id'],
                                    'name' => $r['name'],
                                    'city' => $r['city'],
                                ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            <i class="fa-regular fa-pen-to-square"></i>
                        </button>
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                    data-confirm="Delete region <?= e($r['name']) ?>?">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-end" id="regionPagination"></div>
</div>

<?php if ($isAdmin): ?>
<div class="modal fade" id="regionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="regId" value="0">

            <div class="modal-header">
                <h5 class="modal-title" id="regModalTitle">Add Region</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Region Name</label>
                    <input type="text" name="name" id="regName" class="form-control" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">City</label>
                    <input type="text" name="city" id="regCity" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Region</button>
            </div>
        </form>
    </div>
</div>

<script>
function openRegionModal(reg = null) {
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('regionModal'));
    document.getElementById('regId').value = reg ? reg.id : 0;
    document.getElementById('regName').value = reg ? reg.name : '';
    document.getElementById('regCity').value = reg ? reg.city : '';
    document.getElementById('regModalTitle').textContent = reg ? 'Edit Region' : 'Add Region';
    modal.show();
}
</script>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const labels  = <?= json_encode(array_column($regions, 'name')) ?>;
    const revenue = <?= json_encode(array_map('floatval', array_column($regions, 'revenue'))) ?>;
    const profit  = <?= json_encode(array_map('floatval', array_column($regions, 'profit'))) ?>;
    const orders  = <?= json_encode(array_map('intval', array_column($regions, 'orders_count'))) ?>;

    let regionBarChart, regionOrdersChart;

    function renderRegionCharts() {
        const t = getChartTheme();
        if (regionBarChart) regionBarChart.destroy();
        if (regionOrdersChart) regionOrdersChart.destroy();

        regionBarChart = new Chart(document.getElementById('regionBarChart'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Revenue (PKR)',
                        data: revenue,
                        backgroundColor: t.c1,
                        borderRadius: 5
                    },
                    {
                        label: 'Profit (PKR)',
                        data: profit,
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

        regionOrdersChart = new Chart(document.getElementById('regionOrdersChart'), {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: orders,
                    backgroundColor: [t.c1, t.c2, t.c3, t.c4, t.c5],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { color: t.textMuted, boxWidth: 12, padding: 14 } }
                }
            }
        });
    }

    renderRegionCharts();
    window.addEventListener('ss:themechange', renderRegionCharts);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
