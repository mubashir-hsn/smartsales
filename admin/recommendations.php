<?php
/**
 * SmartSales - Rule-Based Decision Recommendation Engine (Module 9 - DSS)
 * Evaluates live database metrics across products, margins, regions, and monthly
 * trends to generate actionable business recommendations.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pdo = getDBConnection();

/**
 * Runs the PHP rule-based DSS engine against live database records
 * and saves the resulting recommendations into the `recommendations` table.
 */
function runRecommendationEngine(PDO $pdo): int
{
    $generated = [];
    $today = date('Y-m-d');

    // ------------------------------------------------------------------------
    // RULE 1 & RULE 4: Product Sales Trend (Last 30 Days vs Previous 30 Days)
    // ------------------------------------------------------------------------
    $trendStmt = $pdo->query("
        SELECT
            p.id,
            p.name,
            COALESCE(SUM(CASE
                WHEN s.status = 'completed' AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                THEN si.quantity ELSE 0 END), 0) AS recent_qty,
            COALESCE(SUM(CASE
                WHEN s.status = 'completed'
                 AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
                 AND s.sale_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                THEN si.quantity ELSE 0 END), 0) AS prev_qty
        FROM products p
        LEFT JOIN sale_items si ON si.product_id = p.id
        LEFT JOIN sales s ON s.id = si.sale_id
        GROUP BY p.id, p.name
    ");

    foreach ($trendStmt->fetchAll() as $row) {
        $recent = (int)$row['recent_qty'];
        $prev   = (int)$row['prev_qty'];

        if ($prev >= 3) {
            $changePct = (($recent - $prev) / $prev) * 100;

            if ($changePct <= -25) {
                $dropPct = round(abs($changePct), 1);
                $generated[] = [
                    'title'    => 'Declining Sales: ' . $row['name'],
                    'desc'     => $row['name'] . ' sales decreased by ' . $dropPct . '% (from ' . $prev . ' to ' . $recent . ' units over the last 30 days). Review its promotion strategy, bundle offers, or customer feedback.',
                    'priority' => $recent === 0 ? 'high' : 'medium',
                    'rule_key' => 'product_decline_' . $row['id'],
                ];
            } elseif ($changePct >= 25 && $recent >= 5) {
                $risePct = round($changePct, 1);
                $generated[] = [
                    'title'    => 'Surge in Demand: ' . $row['name'],
                    'desc'     => $row['name'] . ' sales increased by ' . $risePct . '% (from ' . $prev . ' to ' . $recent . ' units in the last 30 days). Maintain sufficient stock levels to prevent stockouts.',
                    'priority' => 'medium',
                    'rule_key' => 'product_growth_' . $row['id'],
                ];
            }
        }
    }

    // ------------------------------------------------------------------------
    // RULE 2: Low Profit Margin Products (< 20% margin)
    // ------------------------------------------------------------------------
    $marginStmt = $pdo->query("SELECT id, name, cost_price, selling_price FROM products WHERE selling_price > 0");
    foreach ($marginStmt->fetchAll() as $prod) {
        $cost = (float)$prod['cost_price'];
        $sell = (float)$prod['selling_price'];
        $margin = calculateProfitMargin(calculateProfit($sell, $cost), $sell);

        if ($margin < 20.0) {
            $generated[] = [
                'title'    => 'Low Profit Margin: ' . $prod['name'],
                'desc'     => $prod['name'] . ' currently has a profit margin of ' . formatPercent($margin) . ' (Cost: ' . formatCurrency($cost) . ', Price: ' . formatCurrency($sell) . '). Review supplier cost or adjust the selling price.',
                'priority' => 'high',
                'rule_key' => 'low_margin_' . $prod['id'],
            ];
        }
    }

    // ------------------------------------------------------------------------
    // RULE 3: Low Performing Regions (< 70% of Average Regional Revenue, 90d)
    // ------------------------------------------------------------------------
    $regStmt = $pdo->query("
        SELECT
            r.id,
            r.name,
            r.city,
            COALESCE(SUM(s.total_amount), 0) AS revenue
        FROM regions r
        LEFT JOIN customers c ON c.region_id = r.id
        LEFT JOIN sales s ON s.customer_id = c.id
            AND s.status = 'completed'
            AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
        GROUP BY r.id, r.name, r.city
    ");
    $regions = $regStmt->fetchAll();

    if (count($regions) > 1) {
        $avgRegionalRev = array_sum(array_map('floatval', array_column($regions, 'revenue'))) / count($regions);
        foreach ($regions as $reg) {
            $rev = (float)$reg['revenue'];
            if ($avgRegionalRev > 0 && $rev < ($avgRegionalRev * 0.70)) {
                $generated[] = [
                    'title'    => 'Underperforming Region: ' . $reg['name'] . ' (' . $reg['city'] . ')',
                    'desc'     => $reg['name'] . ' generated ' . formatCurrency($rev) . ' over the last 90 days, which is below the regional average of ' . formatCurrency($avgRegionalRev) . '. Recommend targeted regional marketing and customer outreach.',
                    'priority' => 'medium',
                    'rule_key' => 'low_region_' . $reg['id'],
                ];
            }
        }
    }

    // ------------------------------------------------------------------------
    // RULE 5: Overall Monthly Revenue Trajectory (Last 3 Completed Months)
    // ------------------------------------------------------------------------
    $revTrendStmt = $pdo->query("
        SELECT
            DATE_FORMAT(sale_date, '%Y-%m') AS ym,
            MIN(DATE_FORMAT(sale_date, '%b %Y')) AS label,
            COALESCE(SUM(total_amount), 0) AS revenue
        FROM sales
        WHERE status = 'completed'
        GROUP BY ym
        ORDER BY ym DESC
        LIMIT 3
    ");
    $last3 = array_reverse($revTrendStmt->fetchAll());

    if (count($last3) === 3) {
        $m1 = (float)$last3[0]['revenue'];
        $m2 = (float)$last3[1]['revenue'];
        $m3 = (float)$last3[2]['revenue'];

        if ($m3 > $m2 && $m2 > $m1) {
            $generated[] = [
                'title'    => 'Consistent Revenue Growth',
                'desc'     => 'Monthly revenue grew consecutively across ' . $last3[0]['label'] . ' (' . formatCurrency($m1) . '), ' . $last3[1]['label'] . ' (' . formatCurrency($m2) . '), and ' . $last3[2]['label'] . ' (' . formatCurrency($m3) . '). Continue the current sales and retention strategy.',
                'priority' => 'low',
                'rule_key' => 'revenue_growth_streak',
            ];
        } elseif ($m3 < $m2 && $m2 < $m1) {
            $generated[] = [
                'title'    => 'Consecutive Revenue Decline',
                'desc'     => 'Monthly revenue declined across the last 3 months (' . formatCurrency($m1) . ' → ' . formatCurrency($m2) . ' → ' . formatCurrency($m3) . '). Launch a promotional campaign and review customer churn immediately.',
                'priority' => 'high',
                'rule_key' => 'revenue_decline_streak',
            ];
        }
    }

    // Persist fresh recommendations in database
    $pdo->beginTransaction();
    $pdo->exec('DELETE FROM recommendations');

    $insert = $pdo->prepare('
        INSERT INTO recommendations (title, description, priority, rule_key, generated_date)
        VALUES (?, ?, ?, ?, ?)
    ');
    foreach ($generated as $rec) {
        $insert->execute([
            $rec['title'],
            $rec['desc'],
            $rec['priority'],
            $rec['rule_key'],
            $today,
        ]);
    }
    $pdo->commit();

    return count($generated);
}

// Handle manual refresh
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'refresh') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid security token.');
        redirectTo('admin/recommendations.php');
    }
    $count = runRecommendationEngine($pdo);
    setFlash('success', 'DSS Recommendation Engine analyzed live sales data and generated ' . $count . ' recommendation(s).');
    redirectTo('admin/recommendations.php');
}

// Auto-generate on first visit if table is empty
$existingCount = (int)$pdo->query('SELECT COUNT(*) FROM recommendations')->fetchColumn();
if ($existingCount === 0) {
    runRecommendationEngine($pdo);
}

$priorityFilter = $_GET['priority'] ?? 'all';
$sql = 'SELECT * FROM recommendations';
$params = [];
if (in_array($priorityFilter, ['high', 'medium', 'low'], true)) {
    $sql .= ' WHERE priority = ?';
    $params[] = $priorityFilter;
}
$sql .= " ORDER BY FIELD(priority, 'high', 'medium', 'low'), id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recommendations = $stmt->fetchAll();

// Pagination
$perPage = 6;
$totalRecs = count($recommendations);
$totalPages = max(1, (int)ceil($totalRecs / $perPage));
$currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
$offset = ($currentPage - 1) * $perPage;
$pagedRecommendations = array_slice($recommendations, $offset, $perPage);

// Count by priority
$counts = ['high' => 0, 'medium' => 0, 'low' => 0];
foreach ($pdo->query('SELECT priority, COUNT(*) AS cnt FROM recommendations GROUP BY priority')->fetchAll() as $c) {
    $counts[$c['priority']] = (int)$c['cnt'];
}

$pageTitle = 'Decision Recommendations (DSS)';
$pageDescription = 'Automated rule-based recommendations generated from live sales, margin, and regional data.';
$breadcrumbs = [
    ['label' => 'Analytics & DSS', 'url' => ''],
    ['label' => 'Recommendations', 'url' => 'admin/recommendations.php'],
];

$pageActionsHtml = '
<form method="POST" class="d-inline">
    ' . csrfField() . '
    <input type="hidden" name="action" value="refresh">
    <button type="submit" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-rotate me-1"></i>Refresh DSS Analysis
    </button>
</form>';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Priority Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">High Priority</span>
                <div class="kpi-icon rose"><i class="fa-solid fa-circle-exclamation"></i></div>
            </div>
            <div class="kpi-value tabular-nums text-danger"><?= $counts['high'] ?></div>
            <div class="kpi-meta">Immediate margin or sales action needed</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Medium Priority</span>
                <div class="kpi-icon amber"><i class="fa-solid fa-lightbulb"></i></div>
            </div>
            <div class="kpi-value tabular-nums text-warning"><?= $counts['medium'] ?></div>
            <div class="kpi-meta">Stock &amp; regional marketing opportunities</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Low Priority / Positive</span>
                <div class="kpi-icon green"><i class="fa-solid fa-circle-check"></i></div>
            </div>
            <div class="kpi-value tabular-nums text-success"><?= $counts['low'] ?></div>
            <div class="kpi-meta">Strategic strengths to maintain</div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="btn-group date-filter-group" role="group">
        <a href="?priority=all" class="btn btn-sm btn-outline-secondary <?= $priorityFilter === 'all' ? 'active' : '' ?>">All (<?= array_sum($counts) ?>)</a>
        <a href="?priority=high" class="btn btn-sm btn-outline-secondary <?= $priorityFilter === 'high' ? 'active' : '' ?>">High (<?= $counts['high'] ?>)</a>
        <a href="?priority=medium" class="btn btn-sm btn-outline-secondary <?= $priorityFilter === 'medium' ? 'active' : '' ?>">Medium (<?= $counts['medium'] ?>)</a>
        <a href="?priority=low" class="btn btn-sm btn-outline-secondary <?= $priorityFilter === 'low' ? 'active' : '' ?>">Low (<?= $counts['low'] ?>)</a>
    </div>
    <span class="text-muted small">
        <i class="fa-solid fa-microchip me-1"></i>Generated dynamically from live MySQL records
    </span>
</div>

<!-- Recommendations List -->
<div class="row g-3">
    <?php if (empty($pagedRecommendations)): ?>
        <div class="col-12">
            <div class="saas-card">
                <div class="saas-card-body text-center py-5 text-muted">
                    No recommendations match this priority filter.
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($pagedRecommendations as $rec):
            $badgeClass = $rec['priority'] === 'high'
                ? 'badge-soft-danger'
                : ($rec['priority'] === 'medium' ? 'badge-soft-warning' : 'badge-soft-success');
        ?>
        <div class="col-12 col-lg-6">
            <div class="saas-card h-100">
                <div class="saas-card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <h3 class="h6 fw-semibold text-dark mb-0"><?= e($rec['title']) ?></h3>
                        <span class="badge-soft <?= $badgeClass ?>"><?= e(ucfirst($rec['priority'])) ?></span>
                    </div>
                    <p class="text-muted small mb-3"><?= e($rec['description']) ?></p>
                    <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 0.75rem;">
                        <span><i class="fa-regular fa-calendar me-1"></i>Generated: <?= e(date('M d, Y', strtotime($rec['generated_date']))) ?></span>
                        <span>Rule: <code><?= e($rec['rule_key']) ?></code></span>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if ($totalPages > 1): ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">
    <span class="text-muted small">
        Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRecs) ?> of <?= $totalRecs ?> recommendations
    </span>
    <nav aria-label="Recommendations pagination">
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="?priority=<?= urlencode($priorityFilter) ?>&page=<?= $currentPage - 1 ?>">Prev</a>
            </li>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="?priority=<?= urlencode($priorityFilter) ?>&page=<?= $p ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="?priority=<?= urlencode($priorityFilter) ?>&page=<?= $currentPage + 1 ?>">Next</a>
            </li>
        </ul>
    </nav>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
