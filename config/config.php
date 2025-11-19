<?php
/**
 * Student Management System - Configuration File
 * Database and Application Settings
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'student_management_system');

// Application Settings
define('APP_NAME', 'Student Management System');
define('APP_URL', 'http://localhost/Student%20Management%20System');
define('APP_VERSION', '1.0.0');

// Security Settings
define('CSRF_TOKEN_LENGTH', 32);
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 1800); // 30 minutes
define('PASSWORD_MIN_LENGTH', 8);

// File Upload Settings
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('ALLOWED_PHOTO_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);
define('MAX_PHOTO_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_CSV_EXTENSIONS', ['csv']);
define('MAX_CSV_SIZE', 10 * 1024 * 1024); // 10MB

// Email Settings
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('SMTP_FROM_EMAIL', 'noreply@school.com');
define('SMTP_FROM_NAME', 'School Management System');

// reCAPTCHA Settings
define('RECAPTCHA_SITE_KEY', '');
define('RECAPTCHA_SECRET_KEY', '');
define('ENABLE_RECAPTCHA', false);

// Payment Gateway Settings
define('RAZORPAY_KEY_ID', '');
define('RAZORPAY_KEY_SECRET', '');
define('STRIPE_PUBLIC_KEY', '');
define('STRIPE_SECRET_KEY', '');
define('PAYPAL_CLIENT_ID', '');
define('PAYPAL_SECRET', '');

// Pagination
define('ITEMS_PER_PAGE', 10);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
ini_set('session.cookie_samesite', 'Lax');

// Start Session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection using PDO
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die('Database Connection Error: ' . $e->getMessage());
}

// Helper function to get database connection
function getDB() {
    global $pdo;
    return $pdo;
}

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Helper function to get current user
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Helper function to check user role
function hasRole($role) {
    $user = getCurrentUser();
    return $user && $user['role'] === $role;
}

// Helper function to check if user has any of the roles
function hasAnyRole($roles) {
    $user = getCurrentUser();
    return $user && in_array($user['role'], (array)$roles);
}

// Helper function to redirect
function redirect($url) {
    header('Location: ' . $url);
    exit();
}

// Helper function to sanitize input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Helper function to generate CSRF token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

// Helper function to verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Helper function to log activity
function logActivity($action, $module, $record_id = null, $old_value = null, $new_value = null) {
    if (!isLoggedIn()) {
        return;
    }
    
    $db = getDB();
    $user_id = $_SESSION['user_id'];
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $db->prepare("
        INSERT INTO activity_logs (user_id, action, module, record_id, old_value, new_value, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $user_id,
        $action,
        $module,
        $record_id,
        $old_value ? json_encode($old_value) : null,
        $new_value ? json_encode($new_value) : null,
        $ip_address,
        $user_agent
    ]);
}

// Helper function to log login
function logLogin($user_id, $status = 'Success', $failure_reason = null) {
    $db = getDB();
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $db->prepare("
        INSERT INTO login_history (user_id, login_time, ip_address, user_agent, status, failure_reason)
        VALUES (?, NOW(), ?, ?, ?, ?)
    ");
    
    $stmt->execute([$user_id, $ip_address, $user_agent, $status, $failure_reason]);
}

// Helper function to create notification
function createNotification($user_id, $title, $message, $type = 'System', $related_id = null) {
    $db = getDB();
    
    $stmt = $db->prepare("
        INSERT INTO notifications (user_id, title, message, notification_type, related_id)
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([$user_id, $title, $message, $type, $related_id]);
}

// Helper function to get setting
function getSetting($key, $default = null) {
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    return $result ? $result['setting_value'] : $default;
}

// Helper function to update setting
function updateSetting($key, $value) {
    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = ?
    ");
    return $stmt->execute([$key, $value, $value]);
}

// Helper function to format currency
function formatCurrency($amount) {
    $currency = getSetting('currency_symbol', '₹');
    return $currency . number_format($amount, 2);
}

// Helper function to format date
function formatDate($date, $format = 'Y-m-d') {
    if (empty($date)) {
        return '';
    }
    return date($format, strtotime($date));
}

// Helper function to get user IP
function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

// Helper function to check if email exists
function emailExists($email, $exclude_id = null) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $exclude_id ?? 0]);
    return $stmt->rowCount() > 0;
}

// Helper function to check if username exists
function usernameExists($username, $exclude_id = null) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmt->execute([$username, $exclude_id ?? 0]);
    return $stmt->rowCount() > 0;
}
