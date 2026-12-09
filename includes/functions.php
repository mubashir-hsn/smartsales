<?php
/**
 * SmartSales - Shared Helper Functions
 *
 * Contains formatting, escaping, business calculation, and flash message helpers.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Escape output to prevent XSS attacks.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Build a URL relative to the SmartSales root folder.
 * Works cleanly at http://localhost/smartsales/
 */
function baseUrl(string $path = ''): string
{
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $base = '/smartsales';

    // Detect if running inside /smartsales or another subfolder
    if (preg_match('#^(.*?/smartsales)(?:/|$)#i', $scriptName, $matches)) {
        $base = $matches[1];
    } elseif (strpos($scriptName, '/admin/') !== false) {
        $base = rtrim(dirname(dirname($scriptName)), '/\\');
    } else {
        $dir = rtrim(dirname($scriptName), '/\\');
        $base = ($dir === '' || $dir === '.') ? '' : $dir;
    }

    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base ?: '/') : $base . '/' . $cleanPath;
}

/**
 * Format a number as currency (PKR).
 */
function formatCurrency(float $amount): string
{
    $prefix = $amount < 0 ? '-Rs. ' : 'Rs. ';
    return $prefix . number_format(abs($amount), 0);
}

/**
 * Format a large currency amount compactly using K, M, B suffixes (PKR).
 * Prevents text overflow in KPI cards and summary widgets.
 */
function formatCurrencyCompact(float $amount): string
{
    $prefix = $amount < 0 ? '-Rs. ' : 'Rs. ';
    $abs = abs($amount);

    if ($abs >= 1_000_000_000) {
        $val = rtrim(rtrim(number_format($abs / 1_000_000_000, 2, '.', ''), '0'), '.');
        return $prefix . $val . 'B';
    }
    if ($abs >= 1_000_000) {
        $val = rtrim(rtrim(number_format($abs / 1_000_000, 2, '.', ''), '0'), '.');
        return $prefix . $val . 'M';
    }
    if ($abs >= 1_000) {
        $decimals = $abs >= 100_000 ? 0 : 1;
        $val = rtrim(rtrim(number_format($abs / 1_000, $decimals, '.', ''), '0'), '.');
        return $prefix . $val . 'K';
    }

    return $prefix . number_format($abs, 0);
}

/**
 * Format an integer or decimal count.
 */
function formatNumber(float $number, int $decimals = 0): string
{
    return number_format($number, $decimals);
}

/**
 * Format a percentage value.
 */
function formatPercent(float $value, int $decimals = 1): string
{
    return number_format($value, $decimals) . '%';
}

/**
 * Business Formula: Profit = Revenue - Total Cost
 */
function calculateProfit(float $revenue, float $totalCost): float
{
    return round($revenue - $totalCost, 2);
}

/**
 * Business Formula: Profit Margin = (Profit / Revenue) * 100
 */
function calculateProfitMargin(float $profit, float $revenue): float
{
    if ($revenue <= 0) {
        return 0.0;
    }
    return round(($profit / $revenue) * 100, 2);
}

/**
 * Store a one-time flash message in the session.
 * Supported types: success, danger, warning, info
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message.
 */
function getFlash(): ?array
{
    if (!empty($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

/**
 * Redirect to a path within the application and exit.
 */
function redirectTo(string $path): void
{
    header('Location: ' . baseUrl($path));
    exit;
}

/**
 * Resolve preset or custom date range into ['start' => Y-m-d, 'end' => Y-m-d, 'preset' => string, 'label' => string].
 */
function resolveDateRange(string $defaultPreset = '30days'): array
{
    $preset = $_GET['range'] ?? $defaultPreset;
    $today  = date('Y-m-d');

    switch ($preset) {
        case 'today':
            return ['start' => $today, 'end' => $today, 'preset' => 'today', 'label' => 'Today'];
        case '7days':
            return ['start' => date('Y-m-d', strtotime('-6 days')), 'end' => $today, 'preset' => '7days', 'label' => 'Last 7 Days'];
        case '30days':
            return ['start' => date('Y-m-d', strtotime('-29 days')), 'end' => $today, 'preset' => '30days', 'label' => 'Last 30 Days'];
        case 'year':
            return ['start' => date('Y-01-01'), 'end' => $today, 'preset' => 'year', 'label' => 'This Year'];
        case 'custom':
            $start = $_GET['from_date'] ?? date('Y-m-d', strtotime('-29 days'));
            $end   = $_GET['to_date'] ?? $today;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
                $start = date('Y-m-d', strtotime('-29 days'));
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
                $end = $today;
            }
            if ($start > $end) {
                [$start, $end] = [$end, $start];
            }
            return [
                'start'  => $start,
                'end'    => $end,
                'preset' => 'custom',
                'label'  => date('M d, Y', strtotime($start)) . ' - ' . date('M d, Y', strtotime($end)),
            ];
        default:
            return ['start' => date('Y-m-d', strtotime('-29 days')), 'end' => $today, 'preset' => '30days', 'label' => 'Last 30 Days'];
    }
}
