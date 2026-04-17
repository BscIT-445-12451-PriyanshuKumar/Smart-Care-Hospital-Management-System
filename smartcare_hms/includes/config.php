<?php
// ============================================
// MediCare HMS - Database Configuration
// ============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // XAMPP default
define('DB_PASS', '');           // XAMPP default (blank)
define('DB_NAME', 'global');
define('SITE_NAME', 'SmartCare Hospital HMS');

// ── Auto-detect BASE_URL (works on any port: 80, 88, 8080, etc.) ──
if (!defined('BASE_URL')) {
    $scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost'; // includes port if non-standard
    // Find project root relative to document root
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME']));
    $docRoot   = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    $fullPath  = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $relative  = str_replace($docRoot, '', $fullPath);
    $relative  = trim($relative, '/');
    define('BASE_URL', $scheme . '://' . $host . '/' . $relative . '/');
}

// Database Connection
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]));
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

// Session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auth check
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        if (isAjax()) {
            echo json_encode(['success' => false, 'message' => 'Not authenticated', 'redirect' => 'index.php']);
            exit;
        }
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

function requireRole($roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], (array)$roles)) {
        if (isAjax()) {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

function isAjax() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';
}

function sanitize($data) {
    $db = getDB();
    return $conn = $db->real_escape_string(htmlspecialchars(strip_tags(trim($data))));
}

function generateID($prefix, $table, $column) {
    $db = getDB();
    $result = $db->query("SELECT COUNT(*) as cnt FROM $table");
    $row = $result->fetch_assoc();
    $num = str_pad($row['cnt'] + 1, 3, '0', STR_PAD_LEFT);
    return $prefix . $num;
}
?>
