<?php
/**
 * Knowledge Hub - Helper Functions
 * Phase 1: Foundation & Database Design
 * 
 * This file contains essential helper functions used throughout the application
 * including validation, formatting, security, and utility functions.
 */

// Prevent direct access
if (!defined('KNOWLEDGE_HUB_ACCESS')) {
    define('KNOWLEDGE_HUB_ACCESS', true);
    require_once __DIR__ . '/../config.php';
}

// ================================================
// DATABASE HELPER FUNCTIONS
// ================================================

/**
 * Execute a prepared statement with parameters
 * @param string $sql SQL query with placeholders
 * @param array $params Parameters for the query
 * @return PDOStatement|false Statement object or false on failure
 */
function executeQuery($sql, $params = []) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        logMessage("Database query error: " . $e->getMessage(), 'error');
        return false;
    }
}

/**
 * Fetch a single row from database
 * @param string $sql SQL query
 * @param array $params Query parameters
 * @return array|false Row data or false on failure
 */
function fetchRow($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    return $stmt ? $stmt->fetch() : false;
}

/**
 * Fetch all rows from database
 * @param string $sql SQL query
 * @param array $params Query parameters
 * @return array|false Array of rows or false on failure
 */
function fetchAll($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    return $stmt ? $stmt->fetchAll() : false;
}

/**
 * Get last inserted ID
 * @return string|false Last insert ID or false on failure
 */
function getLastInsertId() {
    try {
        $pdo = getDBConnection();
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        logMessage("Error getting last insert ID: " . $e->getMessage(), 'error');
        return false;
    }
}

/**
 * Begin database transaction
 * @return bool True on success, false on failure
 */
function beginTransaction() {
    try {
        $pdo = getDBConnection();
        return $pdo->beginTransaction();
    } catch (PDOException $e) {
        logMessage("Error beginning transaction: " . $e->getMessage(), 'error');
        return false;
    }
}

/**
 * Commit database transaction
 * @return bool True on success, false on failure
 */
function commitTransaction() {
    try {
        $pdo = getDBConnection();
        return $pdo->commit();
    } catch (PDOException $e) {
        logMessage("Error committing transaction: " . $e->getMessage(), 'error');
        return false;
    }
}

/**
 * Rollback database transaction
 * @return bool True on success, false on failure
 */
function rollbackTransaction() {
    try {
        $pdo = getDBConnection();
        return $pdo->rollBack();
    } catch (PDOException $e) {
        logMessage("Error rolling back transaction: " . $e->getMessage(), 'error');
        return false;
    }
}

// ================================================
// INPUT VALIDATION AND SANITIZATION
// ================================================

/**
 * Sanitize input string
 * @param string $input Input string to sanitize
 * @param bool $allowHtml Whether to allow HTML tags
 * @return string Sanitized string
 */
function sanitizeInput($input, $allowHtml = false) {
    if (!is_string($input)) {
        return '';
    }
    
    // Remove null bytes
    $input = str_replace(chr(0), '', $input);
    
    // Trim whitespace
    $input = trim($input);
    
    if (!$allowHtml) {
        // Strip HTML tags
        $input = strip_tags($input);
    }
    
    return $input;
}

/**
 * Validate email address
 * @param string $email Email to validate
 * @return bool True if valid, false otherwise
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate username
 * @param string $username Username to validate
 * @return bool True if valid, false otherwise
 */
function validateUsername($username) {
    // Username should be 3-50 characters, alphanumeric and underscore only
    return preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username);
}

/**
 * Validate password strength
 * @param string $password Password to validate
 * @return array Validation result with 'valid' boolean and 'errors' array
 */
function validatePassword($password) {
    $errors = [];
    
    // Check minimum length
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long';
    }
    
    // Check for uppercase letter
    if (PASSWORD_REQUIRE_UPPERCASE && !preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter';
    }
    
    // Check for lowercase letter
    if (PASSWORD_REQUIRE_LOWERCASE && !preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter';
    }
    
    // Check for numbers
    if (PASSWORD_REQUIRE_NUMBERS && !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number';
    }
    
    // Check for special characters
    if (PASSWORD_REQUIRE_SPECIAL && !preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $errors[] = 'Password must contain at least one special character';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Validate file upload
 * @param array $file File array from $_FILES
 * @return array Validation result with 'valid' boolean and 'errors' array
 */
function validateFileUpload($file) {
    $errors = [];
    
    // Check if file was uploaded
    if ($file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errors[] = 'File is too large';
                break;
            case UPLOAD_ERR_PARTIAL:
                $errors[] = 'File upload was incomplete';
                break;
            case UPLOAD_ERR_NO_FILE:
                $errors[] = 'No file was uploaded';
                break;
            default:
                $errors[] = 'File upload failed';
        }
        return ['valid' => false, 'errors' => $errors];
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = 'File size exceeds maximum allowed size of ' . formatFileSize(MAX_FILE_SIZE);
    }
    
    // Check file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_FILE_EXTENSIONS)) {
        $errors[] = 'File type not allowed. Allowed types: ' . implode(', ', ALLOWED_FILE_EXTENSIONS);
    }
    
    // Check MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, ALLOWED_MIME_TYPES)) {
        $errors[] = 'Invalid file type detected';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

// ================================================
// SECURITY FUNCTIONS
// ================================================

/**
 * Hash password
 * @param string $password Plain text password
 * @return string Hashed password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password
 * @param string $password Plain text password
 * @param string $hash Hashed password
 * @return bool True if password matches, false otherwise
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate secure random token
 * @param int $length Token length
 * @return string Random token
 */
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Generate CSRF token
 * @return string CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generateSecureToken();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token Token to verify
 * @return bool True if valid, false otherwise
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Escape HTML output
 * @param string $string String to escape
 * @param string $encoding Character encoding
 * @return string Escaped string
 */
function escapeHtml($string, $encoding = 'UTF-8') {
    return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, $encoding);
}

/**
 * Clean filename for safe storage
 * @param string $filename Original filename
 * @return string Clean filename
 */
function cleanFilename($filename) {
    // Remove any path info
    $filename = basename($filename);
    
    // Replace spaces and special characters
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    
    // Remove multiple underscores
    $filename = preg_replace('/_+/', '_', $filename);
    
    // Trim underscores from ends
    $filename = trim($filename, '_');
    
    return $filename;
}

// ================================================
// USER SESSION FUNCTIONS
// ================================================

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Check if user is admin
 * @return bool True if admin, false otherwise
 */
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

/**
 * Require user to be logged in
 * @param string $redirectUrl URL to redirect to if not logged in
 */
function requireLogin($redirectUrl = 'login.php') {
    if (!isLoggedIn()) {
        header('Location: ' . $redirectUrl);
        exit;
    }
}

/**
 * Require user to be admin
 * @param string $redirectUrl URL to redirect to if not admin
 */
function requireAdmin($redirectUrl = 'index.php') {
    if (!isAdmin()) {
        header('Location: ' . $redirectUrl);
        exit;
    }
}

/**
 * Get current user ID
 * @return int|null User ID or null if not logged in
 */
function getCurrentUserId() {
    return isLoggedIn() ? $_SESSION['user_id'] : null;
}

/**
 * Get current username
 * @return string|null Username or null if not logged in
 */
function getCurrentUsername() {
    return isLoggedIn() ? $_SESSION['username'] : null;
}

/**
 * Login user
 * @param array $user User data array
 */
function loginUser($user) {
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    
    // Update last login time
    $sql = "UPDATE users SET last_login = NOW() WHERE user_id = ?";
    executeQuery($sql, [$user['user_id']]);
    
    // Regenerate session ID for security
    session_regenerate_id(true);
}

/**
 * Logout user
 */
function logoutUser() {
    // Clear all session data
    $_SESSION = [];
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
}

// ================================================
// FORMATTING AND UTILITY FUNCTIONS
// ================================================

/**
 * Format file size in human readable format
 * @param int $bytes File size in bytes
 * @param int $precision Number of decimal places
 * @return string Formatted file size
 */
function formatFileSize($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

/**
 * Format time ago (e.g., "2 hours ago")
 * @param string|int $datetime Datetime string or timestamp
 * @return string Formatted time ago string
 */
function timeAgo($datetime) {
    if (is_string($datetime)) {
        $datetime = strtotime($datetime);
    }
    
    $difference = time() - $datetime;
    
    if ($difference < 60) {
        return 'just now';
    } elseif ($difference < 3600) {
        $minutes = floor($difference / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 86400) {
        $hours = floor($difference / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 2592000) {
        $days = floor($difference / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 31536000) {
        $months = floor($difference / 2592000);
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    } else {
        $years = floor($difference / 31536000);
        return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
    }
}

/**
 * Format date in user-friendly format
 * @param string|int $datetime Datetime string or timestamp
 * @param string $format Date format
 * @return string Formatted date
 */
function formatDate($datetime, $format = 'M j, Y') {
    if (is_string($datetime)) {
        $datetime = strtotime($datetime);
    }
    return date($format, $datetime);
}

/**
 * Truncate text to specified length
 * @param string $text Text to truncate
 * @param int $length Maximum length
 * @param string $suffix Suffix to append if truncated
 * @return string Truncated text
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    return substr($text, 0, $length - strlen($suffix)) . $suffix;
}

/**
 * Generate slug from text
 * @param string $text Text to convert to slug
 * @return string URL-friendly slug
 */
function generateSlug($text) {
    // Convert to lowercase
    $text = strtolower($text);
    
    // Replace non-alphanumeric characters with hyphens
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    
    // Remove leading/trailing hyphens
    $text = trim($text, '-');
    
    return $text;
}

/**
 * Get file extension from filename
 * @param string $filename Filename
 * @return string File extension
 */
function getFileExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Get MIME type icon class
 * @param string $mimeType MIME type
 * @return string CSS class for file type icon
 */
function getFileTypeIcon($mimeType) {
    $iconMap = [
        'application/pdf' => 'fas fa-file-pdf',
        'application/msword' => 'fas fa-file-word',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'fas fa-file-word',
        'application/vnd.ms-powerpoint' => 'fas fa-file-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'fas fa-file-powerpoint',
        'text/plain' => 'fas fa-file-alt',
        'image/jpeg' => 'fas fa-file-image',
        'image/png' => 'fas fa-file-image',
        'image/gif' => 'fas fa-file-image',
        'application/zip' => 'fas fa-file-archive'
    ];
    
    return $iconMap[$mimeType] ?? 'fas fa-file';
}

// ================================================
// PAGINATION FUNCTIONS
// ================================================

/**
 * Generate pagination links
 * @param int $currentPage Current page number
 * @param int $totalPages Total number of pages
 * @param string $baseUrl Base URL for pagination links
 * @param array $params Additional URL parameters
 * @return array Pagination data
 */
function generatePagination($currentPage, $totalPages, $baseUrl, $params = []) {
    $pagination = [
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'has_previous' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
        'previous_page' => max(1, $currentPage - 1),
        'next_page' => min($totalPages, $currentPage + 1),
        'pages' => []
    ];
    
    // Calculate page range
    $startPage = max(1, $currentPage - floor(MAX_PAGINATION_LINKS / 2));
    $endPage = min($totalPages, $startPage + MAX_PAGINATION_LINKS - 1);
    
    // Adjust start page if we're near the end
    if ($endPage - $startPage < MAX_PAGINATION_LINKS - 1) {
        $startPage = max(1, $endPage - MAX_PAGINATION_LINKS + 1);
    }
    
    // Build page URLs
    for ($i = $startPage; $i <= $endPage; $i++) {
        $pageParams = array_merge($params, ['page' => $i]);
        $pagination['pages'][] = [
            'number' => $i,
            'url' => $baseUrl . '?' . http_build_query($pageParams),
            'is_current' => $i === $currentPage
        ];
    }
    
    // Previous and next URLs
    if ($pagination['has_previous']) {
        $prevParams = array_merge($params, ['page' => $pagination['previous_page']]);
        $pagination['previous_url'] = $baseUrl . '?' . http_build_query($prevParams);
    }
    
    if ($pagination['has_next']) {
        $nextParams = array_merge($params, ['page' => $pagination['next_page']]);
        $pagination['next_url'] = $baseUrl . '?' . http_build_query($nextParams);
    }
    
    return $pagination;
}

// ================================================
// MESSAGE/ALERT FUNCTIONS
// ================================================

/**
 * Set flash message
 * @param string $message Message text
 * @param string $type Message type (success, error, warning, info)
 */
function setFlashMessage($message, $type = 'info') {
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    
    $_SESSION['flash_messages'][] = [
        'message' => $message,
        'type' => $type
    ];
}

/**
 * Get and clear flash messages
 * @return array Flash messages
 */
function getFlashMessages() {
    if (!isset($_SESSION['flash_messages'])) {
        return [];
    }
    
    $messages = $_SESSION['flash_messages'];
    unset($_SESSION['flash_messages']);
    
    return $messages;
}

/**
 * Check if there are flash messages
 * @return bool True if there are messages, false otherwise
 */
function hasFlashMessages() {
    return isset($_SESSION['flash_messages']) && !empty($_SESSION['flash_messages']);
}

// ================================================
// URL AND ROUTING FUNCTIONS
// ================================================

/**
 * Redirect to URL
 * @param string $url URL to redirect to
 * @param int $statusCode HTTP status code
 */
function redirect($url, $statusCode = 302) {
    header("Location: $url", true, $statusCode);
    exit;
}

/**
 * Get current URL
 * @return string Current URL
 */
function getCurrentUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    return $protocol . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

/**
 * Build URL with parameters
 * @param string $baseUrl Base URL
 * @param array $params URL parameters
 * @return string Complete URL
 */
function buildUrl($baseUrl, $params = []) {
    if (empty($params)) {
        return $baseUrl;
    }
    
    $separator = strpos($baseUrl, '?') !== false ? '&' : '?';
    return $baseUrl . $separator . http_build_query($params);
}

// ================================================
// SYSTEM FUNCTIONS
// ================================================

/**
 * Get system setting
 * @param string $name Setting name
 * @param mixed $default Default value
 * @return mixed Setting value
 */
function getSystemSetting($name, $default = null) {
    static $settings = null;
    
    if ($settings === null) {
        $sql = "SELECT setting_name, setting_value, setting_type FROM system_settings";
        $result = fetchAll($sql);
        
        $settings = [];
        if ($result) {
            foreach ($result as $row) {
                $value = $row['setting_value'];
                
                // Convert value based on type
                switch ($row['setting_type']) {
                    case 'integer':
                        $value = (int) $value;
                        break;
                    case 'boolean':
                        $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                        break;
                    case 'json':
                        $value = json_decode($value, true);
                        break;
                }
                
                $settings[$row['setting_name']] = $value;
            }
        }
    }
    
    return isset($settings[$name]) ? $settings[$name] : $default;
}

/**
 * Update system setting
 * @param string $name Setting name
 * @param mixed $value Setting value
 * @param string $type Setting type
 * @return bool True on success, false on failure
 */
function updateSystemSetting($name, $value, $type = 'string') {
    // Convert value to string for storage
    switch ($type) {
        case 'boolean':
            $value = $value ? 'true' : 'false';
            break;
        case 'json':
            $value = json_encode($value);
            break;
        default:
            $value = (string) $value;
    }
    
    $sql = "UPDATE system_settings SET setting_value = ?, setting_type = ?, updated_at = NOW() WHERE setting_name = ?";
    $result = executeQuery($sql, [$value, $type, $name]);
    
    return $result !== false;
}

?>