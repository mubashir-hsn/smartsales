<?php
/**
 * SmartSales - Deep Navy Sidebar Navigation
 */

$currentPage = basename($_SERVER['PHP_SELF']);
$currentRole = $_SESSION['user_role'] ?? 'admin';
?>
<aside class="app-sidebar" id="appSidebar">
    <a href="<?= e(baseUrl('admin/dashboard.php')) ?>" class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <i class="fa-solid fa-chart-line"></i>
        </div>
        <div class="sidebar-brand-text">
            <span class="sidebar-brand-title">SmartSales</span>
            <span class="sidebar-brand-sub">Sales DSS</span>
        </div>
    </a>

    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Overview</div>
        <a href="<?= e(baseUrl('admin/dashboard.php')) ?>"
           class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-gauge-high"></i>
            <span>Dashboard</span>
        </a>

        <?php if ($currentRole === 'admin'): ?>
        <div class="sidebar-section-label">Operations</div>
        <a href="<?= e(baseUrl('admin/sales.php')) ?>"
           class="sidebar-link <?= $currentPage === 'sales.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-cart-shopping"></i>
            <span>Sales</span>
        </a>
        <a href="<?= e(baseUrl('admin/products.php')) ?>"
           class="sidebar-link <?= $currentPage === 'products.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-box-open"></i>
            <span>Products</span>
        </a>
        <a href="<?= e(baseUrl('admin/categories.php')) ?>"
           class="sidebar-link <?= $currentPage === 'categories.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-tags"></i>
            <span>Categories</span>
        </a>
        <a href="<?= e(baseUrl('admin/customers.php')) ?>"
           class="sidebar-link <?= $currentPage === 'customers.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-users"></i>
            <span>Customers</span>
        </a>
        <?php endif; ?>

        <div class="sidebar-section-label">Analytics &amp; DSS</div>
        <a href="<?= e(baseUrl('admin/analytics.php')) ?>"
           class="sidebar-link <?= $currentPage === 'analytics.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-chart-column"></i>
            <span>Sales Analytics</span>
        </a>
        <a href="<?= e(baseUrl('admin/regions.php')) ?>"
           class="sidebar-link <?= $currentPage === 'regions.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-map-location-dot"></i>
            <span>Regional Analysis</span>
        </a>
        <a href="<?= e(baseUrl('admin/forecasting.php')) ?>"
           class="sidebar-link <?= $currentPage === 'forecasting.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-arrow-trend-up"></i>
            <span>Sales Forecasting</span>
        </a>
        <a href="<?= e(baseUrl('admin/recommendations.php')) ?>"
           class="sidebar-link <?= $currentPage === 'recommendations.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-lightbulb"></i>
            <span>Recommendations</span>
        </a>

        <div class="sidebar-section-label">Reporting &amp; System</div>
        <a href="<?= e(baseUrl('admin/reports.php')) ?>"
           class="sidebar-link <?= $currentPage === 'reports.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-file-export"></i>
            <span>Reports</span>
        </a>

        <?php if ($currentRole === 'admin'): ?>
        <a href="<?= e(baseUrl('admin/users.php')) ?>"
           class="sidebar-link <?= $currentPage === 'users.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-user-shield"></i>
            <span>User Management</span>
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <i class="fa-solid fa-circle text-success me-1" style="font-size: 0.55rem;"></i>
        <span class="sidebar-footer-text">SmartSales v<?= e(APP_VERSION) ?></span>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
