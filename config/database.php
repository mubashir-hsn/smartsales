<?php
/**
 * SmartSales - Database Configuration & PDO Connection
 *
 * Uses PDO with prepared statements enabled for security.
 * Compatible with XAMPP (MySQL/MariaDB) at http://localhost/smartsales/
 */

define('APP_NAME', 'SmartSales');
define('APP_VERSION', '1.0.0');

// Database credentials (default XAMPP settings)
define('DB_HOST', 'localhost');
define('DB_NAME', 'smartsales');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a single shared PDO database connection.
 *
 * @return PDO
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Friendly message for local XAMPP setup without exposing credentials
            die(
                '<div style="font-family: sans-serif; max-width: 600px; margin: 40px auto; padding: 24px; border: 1px solid #fecaca; background: #fef2f2; color: #991b1b; border-radius: 8px;">'
                . '<h3 style="margin-top: 0;">Database Connection Failed</h3>'
                . '<p>Could not connect to the <strong>' . htmlspecialchars(DB_NAME) . '</strong> database. Please check that:</p>'
                . '<ul>'
                . '<li>MySQL is running in your XAMPP Control Panel.</li>'
                . '<li>The database <code>' . htmlspecialchars(DB_NAME) . '</code> has been created in phpMyAdmin.</li>'
                . '</ul>'
                . '</div>'
            );
        }
    }

    return $pdo;
}
