<?php
/**
 * ============================================================
 * db.php — Database Connection File
 * Smart Attendance System
 * ============================================================
 */

error_reporting(0);
ini_set('display_errors', '0');

// ══════════════════════════════════════════════════════════════
//  ENVIRONMENT DETECTION — switch between LOCAL and LIVE
// ══════════════════════════════════════════════════════════════
$isLocalhost = in_array($_SERVER['SERVER_NAME'] ?? '', [
    'localhost',
    '127.0.0.1',
    '::1'
], true);

if ($isLocalhost) {
    // ── LOCAL (XAMPP) settings ────────────────────────────────
    // Matches your phpMyAdmin screenshot exactly
    define('DB_HOST', '127.0.0.1');       // Server: 127.0.0.1 via TCP/IP
    define('DB_USER', 'root');             // User: root@localhost
    define('DB_PASS', '');                 // Default XAMPP = blank password
    define('DB_NAME', 'smart_attendance'); // Your database name
    define('DB_PORT', 3306);              // Default MySQL/MariaDB port
    define('DB_CHARSET', 'utf8mb4');      // Server charset: UTF-8 Unicode
} else {
    // ── LIVE HOSTING settings ─────────────────────────────────
    // Replace these values with details from your hosting cPanel
    define('DB_HOST', '127.0.0.1');      // e.g. sql200.epizy.com
    define('DB_USER', 'root');   // e.g. epiz_12345678
    define('DB_PASS', '');   // Your DB password
    define('DB_NAME', 'smart_attendance');   // e.g. epiz_12345678_attendance
    define('DB_PORT', 3306);
    define('DB_CHARSET', 'utf8mb4');
}

// ══════════════════════════════════════════════════════════════
//  CREATE DATABASE CONNECTION
//  Using MySQLi (confirmed available: PHP extension: mysqli ✅)
// ══════════════════════════════════════════════════════════════
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

// ── Check connection error ────────────────────────────────────
if ($conn->connect_error) {
    http_response_code(500);
    // Show a clean error — do NOT expose raw error on live hosting
    $debugMode = $isLocalhost; // Show full error only on localhost
    $errMsg = $debugMode
        ? 'DB Connection failed: ' . $conn->connect_error
        : 'Database connection error. Please contact the administrator.';
    die(json_encode(['success' => false, 'message' => $errMsg]));
}

// ── Set charset to utf8mb4 (matches Server charset in phpMyAdmin) ─
$conn->set_charset(DB_CHARSET);

// ── Set timezone for consistent date handling ─────────────────
$conn->query("SET time_zone = '+05:30'"); // IST (+5:30) — change if different

// ══════════════════════════════════════════════════════════════
//  HELPER: Send JSON Response
// ══════════════════════════════════════════════════════════════
function sendJSON($data, $code = 200)
{
    // Clear any previous output (prevents "headers already sent" errors)
    if (ob_get_length())
        ob_clean();

    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    header('X-Content-Type-Options: nosniff');

    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ══════════════════════════════════════════════════════════════
//  HELPER: Sanitize Input (for use ONLY with non-prepared queries)
//  NOTE: Always prefer prepared statements over this function
// ══════════════════════════════════════════════════════════════
function sanitize($conn, $input)
{
    // strip_tags removes HTML, trim removes whitespace
    // real_escape_string escapes special DB characters
    return $conn->real_escape_string(trim(strip_tags((string) $input)));
}
?>