<?php
/**
 * Knowledge Hub - Configuration File
 * Phase 1: Foundation & Database Design
 * 
 * This file contains all configuration settings for the Knowledge Hub platform
 * including database connection, security settings, and application constants.
 * 
 * SECURITY NOTE: This file should never be accessible via web browser.
 * Make sure .htaccess is properly configured to deny access.
 */

// Prevent direct access
if (!defined('KNOWLEDGE_HUB_ACCESS')) {
    define('KNOWLEDGE_HUB_ACCESS', true);
}

// ================================================
// DATABASE CONFIGURATION
// ================================================

// Database connection settings
define('DB_HOST', 'localhost');
define('DB_NAME', 'knowledge_hub');
define('DB_USER', 'root');
define('DB_PASS', ''); // Change this for production
define('DB_CHARSET', 'utf8mb4');

// Database connection options
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET . " COLLATE " . DB_CHARSET . "_unicode_ci"
]);

// ================================================
// APPLICATION CONFIGURATION
// ================================================

// Application settings
define('APP_NAME', 'Knowledge Hub');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/project1');
define('APP_ENV', 'development'); // development, testing, production

// Timezone settings
define('APP_TIMEZONE', 'America/New_York');
date_default_timezone_set(APP_TIMEZONE);

// ================================================
// SECURITY CONFIGURATION
// ================================================

// Security keys and salts (Change these for production!)
define('SECRET_KEY', 'your-secret-key-here-change-in-production-very-long-and-random');
define('AUTH_SALT', 'your-auth-salt-here-change-in-production-also-very-long-and-random');

// Password security settings
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_REQUIRE_UPPERCASE', true);
define('PASSWORD_REQUIRE_LOWERCASE', true);
define('PASSWORD_REQUIRE_NUMBERS', true);
define('PASSWORD_REQUIRE_SPECIAL', false);

// Session security settings
define('SESSION_NAME', 'KNOWLEDGE_HUB_SESSION');
define('SESSION_LIFETIME', 7200); // 2 hours in seconds
define('SESSION_REGENERATE_ID', true);

// ================================================
// FILE UPLOAD CONFIGURATION
// ================================================

// File upload settings
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('UPLOAD_URL', APP_URL . '/uploads/');
define('MAX_FILE_SIZE', 52428800); // 50MB in bytes
define('ALLOWED_FILE_EXTENSIONS', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'gif', 'zip']);
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'text/plain',
    'image/jpeg',
    'image/png',
    'image/gif',
    'application/zip'
]);

// ================================================
// EMAIL CONFIGURATION
// ================================================

// Email settings (for future use)
define('SMTP_HOST', 'localhost');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('SMTP_ENCRYPTION', 'tls');
define('FROM_EMAIL', 'noreply@knowledgehub.com');
define('FROM_NAME', 'Knowledge Hub');

// ================================================
// PAGINATION AND DISPLAY SETTINGS
// ================================================

// Pagination settings
define('ITEMS_PER_PAGE', 20);
define('MAX_PAGINATION_LINKS', 10);

// Search settings
define('SEARCH_MIN_LENGTH', 3);
define('SEARCH_MAX_RESULTS', 100);

// ================================================
// ERROR HANDLING AND LOGGING
// ================================================

// Error reporting settings
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    define('DEBUG_MODE', true);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    define('DEBUG_MODE', false);
}

// Logging settings
define('LOG_PATH', __DIR__ . '/logs/');
define('LOG_FILE', LOG_PATH . 'app.log');
define('ERROR_LOG_FILE', LOG_PATH . 'errors.log');

// ================================================
// CACHE CONFIGURATION
// ================================================

// Cache settings (for future optimization)
define('CACHE_ENABLED', false);
define('CACHE_PATH', __DIR__ . '/cache/');
define('CACHE_LIFETIME', 3600); // 1 hour

// ================================================
// API CONFIGURATION
// ================================================

// API settings (for future extensions)
define('API_ENABLED', false);
define('API_VERSION', 'v1');
define('API_RATE_LIMIT', 100); // requests per hour

// ================================================
// SOCIAL FEATURES CONFIGURATION
// ================================================

// Social features settings
define('ENABLE_COMMENTS', true);
define('ENABLE_RATINGS', true);
define('ENABLE_FORUM', true);
define('ENABLE_USER_PROFILES', true);

// Comment moderation
define('REQUIRE_COMMENT_APPROVAL', false);
define('MAX_COMMENT_LENGTH', 1000);

// ================================================
// SYSTEM MAINTENANCE
// ================================================

// Maintenance mode
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'The system is currently under maintenance. Please try again later.');

// ================================================
// HELPER FUNCTIONS
// ================================================

/**
 * Get database connection
 * @return PDO Database connection instance
 * @throws PDOException If connection fails
 */
function getDBConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            // First try to connect without database to check if MySQL is running
            $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
            $testPdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            
            // Check if database exists
            $stmt = $testPdo->query("SHOW DATABASES LIKE '" . DB_NAME . "'");
            if ($stmt->rowCount() === 0) {
                throw new PDOException("Database '" . DB_NAME . "' does not exist. Please create it first.");
            }
            
            // Now connect to the specific database
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, DB_OPTIONS);
            
        } catch (PDOException $e) {
            if (DEBUG_MODE) {
                $errorMsg = "Database connection failed: " . $e->getMessage();
                if (strpos($e->getMessage(), 'database') !== false) {
                    $errorMsg .= "\n\nTo fix this:\n1. Make sure MySQL is running in XAMPP\n2. Create database: CREATE DATABASE knowledge_hub;\n3. Import schema: mysql -u root -p knowledge_hub < database/schema.sql";
                }
                throw new Exception($errorMsg);
            } else {
                throw new Exception("Database connection failed. Please check your configuration.");
            }
        }
    }
    
    return $pdo;
}

/**
 * Log message to file
 * @param string $message The message to log
 * @param string $level Log level (info, warning, error)
 * @param string $file Optional file to log to
 */
function logMessage($message, $level = 'info', $file = null) {
    if (!$file) {
        $file = LOG_FILE;
    }
    
    // Create logs directory if it doesn't exist
    if (!is_dir(LOG_PATH)) {
        mkdir(LOG_PATH, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
    
    file_put_contents($file, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Get configuration value
 * @param string $key Configuration key
 * @param mixed $default Default value if key not found
 * @return mixed Configuration value
 */
function getConfig($key, $default = null) {
    return defined($key) ? constant($key) : $default;
}

/**
 * Check if application is in maintenance mode
 * @return bool True if in maintenance mode
 */
function isMaintenanceMode() {
    return MAINTENANCE_MODE;
}

/**
 * Get application environment
 * @return string Current environment (development, testing, production)
 */
function getEnvironment() {
    return APP_ENV;
}

/**
 * Check if debug mode is enabled
 * @return bool True if debug mode is enabled
 */
function isDebugMode() {
    return DEBUG_MODE;
}

// ================================================
// SESSION CONFIGURATION
// ================================================

// Configure session settings BEFORE starting session
if (session_status() === PHP_SESSION_NONE) {
    // Configure session settings before starting
    ini_set('session.name', SESSION_NAME);
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
    ini_set('session.cookie_samesite', 'Strict');
    
    // Start session
    session_start();
    
    // Regenerate session ID periodically for security
    if (SESSION_REGENERATE_ID && (!isset($_SESSION['last_regeneration']) || 
        (time() - $_SESSION['last_regeneration']) > 300)) { // 5 minutes
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
}

// ================================================
// AUTO-CREATE REQUIRED DIRECTORIES
// ================================================

// Create required directories if they don't exist
$requiredDirs = [
    UPLOAD_PATH,
    LOG_PATH,
    CACHE_PATH
];

foreach ($requiredDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// ================================================
// MAINTENANCE MODE CHECK
// ================================================

// Check maintenance mode (skip for admin users)
if (MAINTENANCE_MODE && (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin')) {
    // Allow access to specific files during maintenance
    $allowedFiles = ['index.php', 'login.php', 'maintenance.php'];
    $currentFile = basename($_SERVER['PHP_SELF']);
    
    if (!in_array($currentFile, $allowedFiles)) {
        header('HTTP/1.1 503 Service Temporarily Unavailable');
        header('Status: 503 Service Temporarily Unavailable');
        header('Retry-After: 3600'); // 1 hour
        
        if (file_exists(__DIR__ . '/maintenance.php')) {
            include __DIR__ . '/maintenance.php';
        } else {
            echo MAINTENANCE_MESSAGE;
        }
        exit;
    }
}

// ================================================
// SECURITY HEADERS
// ================================================

// Set security headers
if (!headers_sent()) {
    // Prevent clickjacking
    header('X-Frame-Options: SAMEORIGIN');
    
    // XSS Protection
    header('X-XSS-Protection: 1; mode=block');
    
    // Content Type Options
    header('X-Content-Type-Options: nosniff');
    
    // Referrer Policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Content Security Policy (basic)
    if (APP_ENV === 'production') {
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self';");
    }
}

// ================================================
// CONFIGURATION LOADED SUCCESSFULLY
// ================================================

// Log successful configuration load
if (DEBUG_MODE) {
    logMessage("Configuration loaded successfully for " . APP_NAME . " v" . APP_VERSION);
}

?>