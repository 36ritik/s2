<?php
/**
 * Application Configuration
 * 
 * Core application settings and constants
 */

// Prevent direct access
defined('APP_ROOT') or define('APP_ROOT', dirname(__DIR__));

// Application Info
define('APP_NAME', 'Pipe Management System');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/pipe-management-system/public');

// Paths
define('PATH_ROOT', APP_ROOT);
define('PATH_APP', APP_ROOT . '/app');
define('PATH_CONFIG', APP_ROOT . '/config');
define('PATH_PUBLIC', APP_ROOT . '/public');
define('PATH_UPLOADS', APP_ROOT . '/uploads');
define('PATH_STORAGE', APP_ROOT . '/storage');
define('PATH_LOGS', PATH_STORAGE . '/logs');
define('PATH_SESSIONS', PATH_STORAGE . '/sessions');

// URL Paths
define('URL_ASSETS', APP_URL . '/assets');
define('URL_CSS', URL_ASSETS . '/css');
define('URL_JS', URL_ASSETS . '/js');
define('URL_IMAGES', URL_ASSETS . '/images');
define('URL_UPLOADS', APP_URL . '/../uploads');

// Session Configuration
define('SESSION_NAME', 'pms_session');
define('SESSION_LIFETIME', 7200); // 2 hours in seconds
define('SESSION_PATH', PATH_SESSIONS);

// Security Settings
define('CSRF_TOKEN_NAME', 'csrf_token');
define('HASH_ALGO', PASSWORD_ARGON2ID);
define('HASH_OPTIONS', [
    'memory_cost' => 65536,
    'time_cost'   => 4,
    'threads'     => 1
]);

// Pagination
define('DEFAULT_PER_PAGE', 10);
define('MAX_PER_PAGE', 100);

// File Upload Settings
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);
define('UPLOAD_DIR', PATH_UPLOADS . '/dpr_photos');

// Date & Time
define('TIMEZONE', 'UTC');
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('DISPLAY_DATE_FORMAT', 'M d, Y');
define('DISPLAY_DATETIME_FORMAT', 'M d, Y h:i A');

// Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_ENGINEER', 'engineer');
define('ROLE_VIEWER', 'viewer');

// DPR Status
define('DPR_STATUS_DRAFT', 'draft');
define('DPR_STATUS_SUBMITTED', 'submitted');
define('DPR_STATUS_APPROVED', 'approved');
define('DPR_STATUS_REJECTED', 'rejected');

// Assignment Status
define('ASSIGN_STATUS_PENDING', 'pending');
define('ASSIGN_STATUS_ACTIVE', 'active');
define('ASSIGN_STATUS_COMPLETED', 'completed');
define('ASSIGN_STATUS_CANCELLED', 'cancelled');

// Error Reporting (adjust for production)
if (getenv('APP_ENV') === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone
date_default_timezone_set(TIMEZONE);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.save_path', PATH_SESSIONS);
    ini_set('session.name', SESSION_NAME);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
    ini_set('session.use_strict_mode', 1);
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    session_start();
}

// Autoloader
spl_autoload_register(function ($class) {
    $paths = [
        PATH_APP . '/core/',
        PATH_APP . '/models/',
        PATH_APP . '/controllers/'
    ];
    
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Helper function to get config value
function config($key, $default = null) {
    $configs = [
        'app.name' => APP_NAME,
        'app.version' => APP_VERSION,
        'app.url' => APP_URL,
    ];
    
    return $configs[$key] ?? $default;
}

// Check if user is logged in
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Get current user ID
function getCurrentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

// Get current user role
function getCurrentUserRole(): ?string {
    return $_SESSION['user_role'] ?? null;
}

// Check if user has role
function hasRole(string $role): bool {
    return isLoggedIn() && getCurrentUserRole() === $role;
}

// Check if user has any of the roles
function hasAnyRole(array $roles): bool {
    if (!isLoggedIn()) {
        return false;
    }
    return in_array(getCurrentUserRole(), $roles);
}

// Redirect helper
function redirect(string $url): void {
    header("Location: " . $url);
    exit;
}

// JSON response helper
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Error handler
function handleError(int $errno, string $errstr, string $errfile, int $errline): bool {
    $logFile = PATH_LOGS . '/errors.log';
    $timestamp = date(DATETIME_FORMAT);
    $errorType = [
        E_ERROR => 'Error',
        E_WARNING => 'Warning',
        E_PARSE => 'Parse Error',
        E_NOTICE => 'Notice',
        E_CORE_ERROR => 'Core Error',
        E_CORE_WARNING => 'Core Warning',
        E_COMPILE_ERROR => 'Compile Error',
        E_COMPILE_WARNING => 'Compile Warning',
        E_USER_ERROR => 'User Error',
        E_USER_WARNING => 'User Warning',
        E_USER_NOTICE => 'User Notice',
        E_STRICT => 'Strict Notice',
        E_RECOVERABLE_ERROR => 'Recoverable Error',
        E_DEPRECATED => 'Deprecated',
        E_USER_DEPRECATED => 'User Deprecated'
    ][$errno] ?? 'Unknown Error';
    
    $logMessage = sprintf(
        "[%s] %s: %s in %s on line %d\n",
        $timestamp,
        $errorType,
        $errstr,
        $errfile,
        $errline
    );
    
    error_log($logMessage, 3, $logFile);
    
    return true;
}

// Set custom error handler
set_error_handler('handleError');

// Shutdown function for fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $logFile = PATH_LOGS . '/fatal_errors.log';
        $timestamp = date(DATETIME_FORMAT);
        $logMessage = sprintf(
            "[%s] Fatal Error: %s in %s on line %d\n",
            $timestamp,
            $error['message'],
            $error['file'],
            $error['line']
        );
        error_log($logMessage, 3, $logFile);
    }
});
