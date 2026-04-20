<?php
// File: config/db.php

// =====================================================
// DATABASE CONFIGURATION
// =====================================================

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================================
// DATABASE CONNECTION SETTINGS
// =====================================================

// Database credentials - UPDATE THESE VALUES
define('DB_HOST', 'localhost');      // Database host (usually localhost)
define('DB_NAME', 'ecowaste_db');    // Database name
define('DB_USER', 'root');           // Database username
define('DB_PASS', '');               // Database password (empty for XAMPP)

// =====================================================
// DATABASE CONNECTION FUNCTION
// =====================================================

function getConnection() {
    try {
        $conn = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS
        );
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $conn;
    } catch(PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}

// =====================================================
// AUTHENTICATION FUNCTIONS
// =====================================================

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Check if user is regular user
function isUser() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'user';
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Get current user name
function getCurrentUserName() {
    return $_SESSION['user_name'] ?? 'Guest';
}

// Get current user role
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

// Get current user points
function getCurrentUserPoints() {
    return $_SESSION['user_points'] ?? 0;
}

// =====================================================
// SECURITY FUNCTIONS
// =====================================================

// Sanitize input data
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Generate CSRF token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// =====================================================
// HELPER FUNCTIONS
// =====================================================

// Redirect to a page
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Show alert message
function showAlert($message, $type = 'success') {
    $_SESSION['alert'] = [
        'message' => $message,
        'type' => $type
    ];
}

// Get alert message
function getAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        return $alert;
    }
    return null;
}

// Format date
function formatDate($date, $format = 'M j, Y') {
    if (!$date) return 'N/A';
    return date($format, strtotime($date));
}

// Get waste type display name
function getWasteType($type) {
    $types = [
        'wet' => 'Wet Waste',
        'dry' => 'Dry Waste',
        'ewaste' => 'E-Waste',
        'hazardous' => 'Hazardous Waste',
        'mixed' => 'Mixed Waste'
    ];
    return $types[$type] ?? ucfirst($type);
}

// Get waste type icon class
function getWasteTypeIcon($type) {
    $icons = [
        'wet' => 'fa-apple-alt',
        'dry' => 'fa-recycle',
        'ewaste' => 'fa-laptop',
        'hazardous' => 'fa-exclamation-triangle',
        'mixed' => 'fa-trash-alt'
    ];
    return $icons[$type] ?? 'fa-trash';
}

// Get time slot display
function getTimeSlot($slot) {
    $slots = [
        'morning' => 'Morning (9AM - 12PM)',
        'afternoon' => 'Afternoon (12PM - 3PM)',
        'evening' => 'Evening (3PM - 6PM)'
    ];
    return $slots[$slot] ?? $slot;
}

// Get status badge class
function getStatusBadge($status) {
    $classes = [
        'pending' => 'status-pending',
        'assigned' => 'status-assigned',
        'completed' => 'status-completed',
        'cancelled' => 'status-cancelled',
        'open' => 'status-open',
        'in_progress' => 'status-in-progress',
        'resolved' => 'status-resolved',
        'active' => 'status-active',
        'blocked' => 'status-blocked'
    ];
    return $classes[$status] ?? 'status-pending';
}

// Get issue type display name
function getIssueType($type) {
    $types = [
        'missed' => 'Missed Pickup',
        'wrong' => 'Wrong Collection',
        'damage' => 'Damaged Bin',
        'staff' => 'Staff Behavior',
        'other' => 'Other Issue'
    ];
    return $types[$type] ?? ucfirst($type);
}

// Calculate points based on waste type and quantity
function calculatePoints($wasteType, $quantity) {
    $pointsPerKg = 10;
    switch($wasteType) {
        case 'ewaste':
            $pointsPerKg = 15;
            break;
        case 'hazardous':
            $pointsPerKg = 20;
            break;
        case 'mixed':
            $pointsPerKg = 8;
            break;
    }
    return floor($quantity * $pointsPerKg);
}

// Generate unique ticket number
function generateTicketNumber() {
    $prefix = 'TKT';
    $timestamp = date('YmdHis');
    $random = rand(100, 999);
    return $prefix . '-' . $timestamp . '-' . $random;
}

// Get user by ID
function getUserById($userId) {
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}

// Update user points
function updateUserPoints($userId, $points) {
    try {
        $conn = getConnection();
        $stmt = $conn->prepare("UPDATE users SET points = points + ? WHERE id = ?");
        $stmt->execute([$points, $userId]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// =====================================================
// SITE CONFIGURATION
// =====================================================

// Site settings
define('SITE_NAME', 'EcoWaste');
define('SITE_URL', 'http://localhost/waste_segregation_and_recycling/');
define('ADMIN_EMAIL', 'admin@ecowaste.com');
define('CONTACT_EMAIL', 'support@ecowaste.com');
define('CONTACT_PHONE', '+1 234 567 8900');
define('CONTACT_ADDRESS', '123 Green Street, Eco City, 12345');

// Points settings
define('POINTS_PER_KG_WET', 10);
define('POINTS_PER_KG_DRY', 10);
define('POINTS_PER_KG_EWASTE', 15);
define('POINTS_PER_KG_HAZARDOUS', 20);
define('POINTS_PER_KG_MIXED', 8);

// Pagination settings
define('ITEMS_PER_PAGE', 10);

// Upload settings
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting (turn off in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>