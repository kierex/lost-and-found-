<?php
/**
 * Notification Polling Endpoint
 * Returns unread notifications as JSON since a given timestamp.
 * Called by JS every 30 seconds.
 *
 * GET params:
 *   type  = 'user' | 'admin'
 *   since = unix timestamp (last check time)
 */
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

$type  = $_GET['type']  ?? '';
$since = isset($_GET['since']) ? (int)$_GET['since'] : (time() - 35);
$sinceStr = date('Y-m-d H:i:s', $since);

$notifs = [];

if ($type === 'user' && isLoggedIn()) {
    $uid = (int)$_SESSION['user_id'];

    // Fetch new unread notifications created after the last check
    $res = $conn->query(
        "SELECT id, title, message, link_url FROM notifications
         WHERE user_id = $uid AND is_read = 0 AND created_at > '$sinceStr'
         ORDER BY created_at DESC LIMIT 5"
    );
    if ($res) {
        while ($n = $res->fetch_assoc()) {
            $notifs[] = [
                'title'   => $n['title'],
                'message' => $n['message'] ?? '',
                'link'    => $n['link_url'] ?? '',
            ];
        }
    }

    // Mark those notifications as read now that they have been delivered
    $conn->query(
        "UPDATE notifications SET is_read = 1
         WHERE user_id = $uid AND is_read = 0 AND created_at <= NOW()"
    );

} elseif ($type === 'admin' && isAdminLoggedIn()) {

    $res = $conn->query(
        "SELECT id, title, message, link_url FROM admin_notifications
         WHERE is_read = 0 AND created_at > '$sinceStr'
         ORDER BY created_at DESC LIMIT 5"
    );
    if ($res) {
        while ($n = $res->fetch_assoc()) {
            $notifs[] = [
                'title'   => $n['title'],
                'message' => $n['message'] ?? '',
                'link'    => $n['link_url'] ?? '',
            ];
        }
    }

    // Mark as read
    $conn->query(
        "UPDATE admin_notifications SET is_read = 1
         WHERE is_read = 0 AND created_at <= NOW()"
    );
}

echo json_encode([
    'notifications' => $notifs,
    'ts'            => time(),
]);
