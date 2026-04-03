<?php
/**
 * Database Configuration
 * 
 * Environment-specific database credentials
 * Update these values according to your environment
 */

// Prevent direct access
defined('APP_ROOT') or define('APP_ROOT', dirname(__DIR__));

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'pipe_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// PDO Options
define('PDO_OPTIONS', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_PERSISTENT         => false
]);

// Alternative: DSN string
function getDSN(): string {
    return "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
}

// Environment Detection (for future use)
function getEnvironment(): string {
    return getenv('APP_ENV') ?: 'production';
}

// Check if database constants are properly set
function validateDbConfig(): bool {
    return !empty(DB_HOST) && !empty(DB_NAME) && !empty(DB_USER);
}
