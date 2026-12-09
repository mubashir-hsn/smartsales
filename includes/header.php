<?php
/**
 * SmartSales - Shared Header, Top Navigation Bar & Breadcrumb Layout
 */

$pageTitle = $pageTitle ?? 'Dashboard';
$pageDescription = $pageDescription ?? '';
$breadcrumbs = $breadcrumbs ?? [['label' => 'Dashboard', 'url' => '']];
$pageSlug = basename($_SERVER['PHP_SELF'], '.php');

$userName = $_SESSION['user_name'] ?? 'Admin User';
$userRole = $_SESSION['user_role'] ?? 'admin';
$userInitials = strtoupper(substr($userName, 0, 1));
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <script>
    (function () {
        const saved = localStorage.getItem('ss_theme');
        const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        const theme = saved === 'dark' || saved === 'light' ? saved : (prefersDark ? 'dark' : 'light');
        if (theme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.documentElement.removeAttribute('data-theme');
        }
    })();
    </script>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6.5 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

    <!-- SmartSales Custom SaaS Theme -->
    <link href="<?= e(baseUrl('assets/css/style.css')) ?>" rel="stylesheet">
    <script>
    window.formatChartPKR = function (v) {
        const num = Number(v) || 0;
        const abs = Math.abs(num);
        const prefix = num < 0 ? '-Rs. ' : 'Rs. ';
        if (abs >= 1e9) return prefix + (abs / 1e9).toFixed(1).replace(/\.0$/, '') + 'B';
        if (abs >= 1e6) return prefix + (abs / 1e6).toFixed(1).replace(/\.0$/, '') + 'M';
        if (abs >= 1e3) return prefix + (abs / 1e3).toFixed(0) + 'K';
        return prefix + abs.toLocaleString();
    };
    window.getChartTheme = function () {
        const cs = getComputedStyle(document.documentElement);
        const get = (name) => cs.getPropertyValue(name).trim();
        return {
            c1: get('--chart-1'),
            c2: get('--chart-2'),
            c3: get('--chart-3'),
            c4: get('--chart-4'),
            c5: get('--chart-5'),
            grid: get('--grid'),
            textMuted: get('--text-muted'),
            text: get('--text'),
            surface: get('--surface'),
            border: get('--border'),
            success: get('--success')
        };
    };
    </script>
</head>
<body data-page="<?= e($pageSlug) ?>">
<div class="app-wrapper">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="app-main">
        <!-- Top Navigation Bar -->
        <header class="app-topbar no-print">
            <div class="topbar-left">
                <button type="button" class="btn-sidebar-toggle" id="sidebarToggle" title="Toggle Navigation">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <span class="d-none d-sm-inline text-muted small">
                    <i class="fa-regular fa-calendar me-1"></i>
                    <?= date('l, M d, Y') ?>
                </span>
            </div>

            <div class="topbar-right">
                <button type="button" class="btn-theme-toggle" id="themeToggleBtn" aria-label="Toggle Light/Dark theme" title="Switch Light / Dark mode">
                    <i class="fa-regular fa-moon" id="themeToggleIcon"></i>
                    <span class="d-none d-md-inline" id="themeToggleLabel">Dark</span>
                </button>
                <div class="user-pill">
                    <div class="user-avatar"><?= e($userInitials) ?></div>
                    <div class="user-meta d-none d-sm-block">
                        <div class="user-name"><?= e($userName) ?></div>
                        <div class="user-role"><?= e($userRole) ?></div>
                    </div>
                </div>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?= e(baseUrl('logout.php')) ?>" class="btn btn-sm btn-outline-secondary" title="Sign Out">
                        <i class="fa-solid fa-right-from-bracket me-1"></i>
                        <span class="d-none d-md-inline">Logout</span>
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <!-- Main Page Content -->
        <main class="app-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show alert-auto-dismiss no-print" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="page-header">
                <div>
                    <nav class="breadcrumb-nav no-print" aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="<?= e(baseUrl('admin/dashboard.php')) ?>">
                                    <i class="fa-solid fa-house me-1"></i>Home
                                </a>
                            </li>
                            <?php foreach ($breadcrumbs as $index => $crumb): ?>
                                <?php $isLast = ($index === count($breadcrumbs) - 1); ?>
                                <li class="breadcrumb-item <?= $isLast ? 'active' : '' ?>" <?= $isLast ? 'aria-current="page"' : '' ?>>
                                    <?php if (!$isLast && !empty($crumb['url'])): ?>
                                        <a href="<?= e(baseUrl($crumb['url'])) ?>"><?= e($crumb['label']) ?></a>
                                    <?php else: ?>
                                        <?= e($crumb['label']) ?>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </nav>
                    <h1 class="page-title"><?= e($pageTitle) ?></h1>
                    <?php if ($pageDescription !== ''): ?>
                        <p class="page-subtitle"><?= e($pageDescription) ?></p>
                    <?php endif; ?>
                </div>

                <?php if (!empty($pageActionsHtml)): ?>
                    <div class="no-print">
                        <?= $pageActionsHtml ?>
                    </div>
                <?php endif; ?>
            </div>
