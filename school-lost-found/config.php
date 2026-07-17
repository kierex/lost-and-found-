<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'school_lost_found');

// Site Configuration
define('SITE_NAME', 'SchoolFind');
define('SITE_URL', 'http://localhost/school-lost-found');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<div style="font-family:Arial;padding:40px;text-align:center;color:#dc3545;">
        <h3>Database Connection Failed</h3>
        <p>Please ensure XAMPP is running and the database <strong>' . DB_NAME . '</strong> exists.</p>
        <p>Error: ' . $conn->connect_error . '</p>
        <a href="' . SITE_URL . '/database.sql" style="color:#0d6efd;">Download database.sql</a> and import it in phpMyAdmin.
    </div>');
}

$conn->set_charset('utf8mb4');

// -----------------------------------------------
// Helper Functions
// -----------------------------------------------

function sanitize($conn, $data) {
    return $conn->real_escape_string(htmlspecialchars(strip_tags(trim($data))));
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function timeAgo($datetime) {
    $now  = new DateTime();
    $ago  = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->d == 0 && $diff->h == 0 && $diff->i < 60) {
        return $diff->i == 0 ? 'Just now' : $diff->i . 'm ago';
    } elseif ($diff->d == 0 && $diff->h < 24) {
        return $diff->h . 'h ago';
    } elseif ($diff->d < 7) {
        return $diff->d . 'd ago';
    } else {
        return $ago->format('M j, Y');
    }
}

function getStatusBadge($status) {
    $badges = [
        'lost'     => '<span class="badge bg-danger">Lost</span>',
        'found'    => '<span class="badge bg-success">Found</span>',
        'claimed'  => '<span class="badge bg-secondary">Claimed</span>',
        'pending'  => '<span class="badge bg-warning text-dark">Pending</span>',
        'resolved' => '<span class="badge bg-info">Resolved</span>',
    ];
    return $badges[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
}

/**
 * Count unread notifications for a student user.
 */
function getUserNotifCount($conn, $uid) {
    $uid = (int)$uid;
    $res = $conn->query("SELECT COUNT(*) AS c FROM notifications WHERE user_id=$uid AND is_read=0");
    return $res ? (int)$res->fetch_assoc()['c'] : 0;
}

/**
 * Count unread admin_notifications (broadcast to all admins).
 */
function getAdminNotifCount($conn) {
    $res = $conn->query("SELECT COUNT(*) AS c FROM admin_notifications WHERE is_read=0");
    return $res ? (int)$res->fetch_assoc()['c'] : 0;
}

/**
 * Insert a notification for a student user.
 */
function notifyUser($conn, $userId, $title, $message = '', $linkUrl = '') {
    $userId  = (int)$userId;
    $title   = $conn->real_escape_string($title);
    $message = $conn->real_escape_string($message);
    $linkUrl = $conn->real_escape_string($linkUrl);
    $conn->query("INSERT INTO notifications (user_id, title, message, link_url) VALUES ($userId, '$title', '$message', '$linkUrl')");
}

/**
 * Insert a broadcast notification for all admins.
 */
function notifyAdmin($conn, $title, $message = '', $linkUrl = '') {
    $title   = $conn->real_escape_string($title);
    $message = $conn->real_escape_string($message);
    $linkUrl = $conn->real_escape_string($linkUrl);
    $conn->query("INSERT INTO admin_notifications (title, message, link_url) VALUES ('$title', '$message', '$linkUrl')");
}
