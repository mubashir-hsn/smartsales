<?php
/**
 * SmartSales - Session Authentication, Role Access & CSRF Protection
 */

require_once __DIR__ . '/functions.php';

/**
 * Check if a user is currently logged in.
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

/**
 * Require an authenticated session; redirect to login.php otherwise.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please sign in to access SmartSales.');
        redirectTo('login.php');
    }
}

/**
 * Require the logged-in user to have one of the allowed roles.
 *
 * @param array $allowedRoles e.g. ['admin'] or ['admin', 'manager']
 */
function requireRole(array $allowedRoles): void
{
    requireLogin();

    if (!in_array($_SESSION['user_role'], $allowedRoles, true)) {
        setFlash('danger', 'Access denied. You do not have permission to view that page.');
        redirectTo('admin/dashboard.php');
    }
}

/**
 * Generate or return the current session CSRF token.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field for HTML forms.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Validate a submitted CSRF token.
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Initialize demo user password hashes with PHP password_hash() on first run
 * if the SQL seed left them as 'PENDING_HASH'.
 */
function ensureDemoUserHashes(PDO $pdo): void
{
    $demoAccounts = [
        'admin@smartsales.com'   => 'Admin@123',
        'manager@smartsales.com' => 'Manager@123',
    ];

    $checkStmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ? LIMIT 1');
    $updateStmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');

    foreach ($demoAccounts as $email => $plainPassword) {
        $checkStmt->execute([$email]);
        $row = $checkStmt->fetch();
        if ($row && $row['password_hash'] === 'PENDING_HASH') {
            $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
            $updateStmt->execute([$hash, $row['id']]);
        }
    }
}
