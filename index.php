<?php
/**
 * SmartSales - Application Entry Point
 */

require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectTo('admin/dashboard.php');
}

redirectTo('login.php');
