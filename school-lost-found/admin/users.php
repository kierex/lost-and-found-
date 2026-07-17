<?php
require_once '../config.php';
if (!isAdminLoggedIn()) redirect(SITE_URL . '/admin/login.php');

$msg = '';

// Toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $uid    = (int)$_POST['user_id'];
    $status = sanitize($conn, $_POST['current_status']) === 'active' ? 'suspended' : 'active';
    $conn->query("UPDATE users SET status='$status' WHERE id=$uid");

    // Notify the user about their account status change
    $label = $status === 'active' ? 'reactivated' : 'suspended';
    notifyUser(
        $conn,
        $uid,
        "Your account has been {$label}",
        $status === 'active'
            ? 'Your SchoolFind account is now active. You can log in and use the platform normally.'
            : 'Your account has been suspended. Please contact Student Services for assistance.',
        SITE_URL . '/login.php'
    );

    $msg = "User status updated to $status.";
}

$search = sanitize($conn, $_GET['s'] ?? '');
$where  = $search ? "WHERE name LIKE '%$search%' OR email LIKE '%$search%' OR student_id LIKE '%$search%'" : '';
$users  = $conn->query("SELECT u.*, (SELECT COUNT(*) FROM items WHERE user_id=u.id) AS item_count FROM users u $where ORDER BY u.created_at DESC");

$totalPending    = $conn->query("SELECT COUNT(*) AS c FROM items WHERE status='pending'")->fetch_assoc()['c'];
$adminNotifCount = getAdminNotifCount($conn);
$pageTitle       = 'Manage Users';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?> — Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
<script>window.SITE_URL='<?= SITE_URL ?>';</script>
</head><body>

<div class="admin-topbar">
    <div class="brand">
        <div class="brand-icon" style="background:#1e293b;border:1px solid #334155;"><i class="fa-solid fa-shield-halved" style="color:#93c5fd;font-size:.9rem;"></i></div>
        SchoolFind <span style="color:#94a3b8;font-size:.85rem;font-weight:400;margin-left:6px;">/ Users</span>
    </div>
    <div style="display:flex;align-items:center;gap:12px;">
        <!-- Admin notification bell -->
        <div style="position:relative;">
            <a href="<?= SITE_URL ?>/admin/reports.php" class="btn-sm-icon" title="Admin Notifications" style="width:36px;height:36px;">
                <i class="fa-regular fa-bell"></i>
            </a>
            <?php if ($adminNotifCount > 0): ?>
            <span style="position:absolute;top:-4px;right:-4px;background:#dc2626;color:#fff;border-radius:99px;font-size:.62rem;font-weight:700;width:17px;height:17px;display:flex;align-items:center;justify-content:center;"><?= $adminNotifCount ?></span>
            <?php endif; ?>
        </div>
        <span style="font-size:.88rem;color:#64748b;"><i class="fa-solid fa-user-shield" style="margin-right:5px;color:#94a3b8;"></i><?= htmlspecialchars($_SESSION['admin_name']) ?></span>
        <a href="<?= SITE_URL ?>/admin/logout.php" class="btn-danger-custom" style="padding:6px 14px;font-size:.82rem;"><i class="fa-solid fa-right-from-bracket"></i>Sign Out</a>
    </div>
</div>

<div style="display:flex;">
    <nav class="sidebar admin-sidebar">
        <div class="sidebar-section-label">Navigation</div>
        <a href="<?= SITE_URL ?>/admin/dashboard.php" class="sidebar-link"><i class="fa-solid fa-gauge"></i>Dashboard</a>
        <a href="<?= SITE_URL ?>/admin/items.php"     class="sidebar-link"><i class="fa-solid fa-boxes-stacked"></i>Items
            <?php if ($totalPending > 0): ?><span class="badge bg-warning text-dark"><?= $totalPending ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/users.php"    class="sidebar-link active"><i class="fa-solid fa-users"></i>Users</a>
        <a href="<?= SITE_URL ?>/admin/reports.php"  class="sidebar-link"><i class="fa-solid fa-chart-bar"></i>Reports
            <?php if ($adminNotifCount > 0): ?><span class="badge bg-danger"><?= $adminNotifCount ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/settings.php" class="sidebar-link"><i class="fa-solid fa-gear"></i>Settings</a>
        <div class="sidebar-section-label" style="margin-top:16px;">Quick Links</div>
        <a href="<?= SITE_URL ?>/" class="sidebar-link" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i>View Site</a>
    </nav>

    <div class="page-with-sidebar">
        <div class="page-header">
            <h2>Manage Users</h2>
            <p>View and manage registered student accounts</p>
        </div>

        <?php if ($msg): ?>
        <div class="alert-custom alert-success alert-auto-dismiss" style="margin-bottom:18px;"><i class="fa-solid fa-circle-check"></i><span><?= htmlspecialchars($msg) ?></span></div>
        <?php endif; ?>

        <!-- Search -->
        <form method="GET" style="display:flex;gap:10px;margin-bottom:18px;">
            <div style="position:relative;flex:1;max-width:360px;">
                <i class="fa-solid fa-magnifying-glass" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.85rem;"></i>
                <input type="text" name="s" id="table_search" placeholder="Search name, email, student ID…" value="<?= htmlspecialchars($search) ?>" class="form-control-custom" style="padding-left:34px;">
            </div>
            <button type="submit" class="btn-primary-custom"><i class="fa-solid fa-magnifying-glass"></i>Search</button>
            <?php if ($search): ?><a href="<?= SITE_URL ?>/admin/users.php" class="btn-outline-custom"><i class="fa-solid fa-xmark"></i>Clear</a><?php endif; ?>
        </form>

        <div class="card-custom">
            <table class="table-custom">
                <thead><tr>
                    <th>User</th><th>Student ID</th><th>Email</th><th>Phone</th><th>Items</th><th>Status</th><th>Joined</th><th>Actions</th>
                </tr></thead>
                <tbody id="table_body">
                <?php if ($users && $users->num_rows > 0):
                    while ($u = $users->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:38px;height:38px;border-radius:50%;background:#eff6ff;display:flex;align-items:center;justify-content:center;font-size:1rem;font-weight:700;color:#2563eb;flex-shrink:0;">
                                <?= strtoupper(substr($u['name'], 0, 1)) ?>
                            </div>
                            <div style="font-weight:600;color:#0f172a;font-size:.9rem;"><?= htmlspecialchars($u['name']) ?></div>
                        </div>
                    </td>
                    <td style="font-size:.85rem;color:#64748b;"><?= htmlspecialchars($u['student_id'] ?? '—') ?></td>
                    <td style="font-size:.85rem;color:#64748b;"><?= htmlspecialchars($u['email']) ?></td>
                    <td style="font-size:.85rem;color:#64748b;"><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
                    <td><span style="font-weight:700;color:#2563eb;"><?= $u['item_count'] ?></span></td>
                    <td>
                        <span style="font-size:.82rem;font-weight:700;color:<?= $u['status']==='active'?'#16a34a':'#dc2626' ?>;">
                            <i class="fa-solid <?= $u['status']==='active'?'fa-circle-check':'fa-circle-xmark' ?>" style="margin-right:4px;"></i>
                            <?= ucfirst($u['status']) ?>
                        </span>
                    </td>
                    <td style="font-size:.82rem;color:#94a3b8;white-space:nowrap;"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id"        value="<?= $u['id'] ?>">
                            <input type="hidden" name="current_status" value="<?= $u['status'] ?>">
                            <button type="submit" name="toggle_status"
                                class="btn-sm-icon <?= $u['status']==='active'?'red':'' ?>"
                                title="<?= $u['status']==='active'?'Suspend':'Activate' ?> User"
                                data-confirm="<?= $u['status']==='active'?'Suspend':'Activate' ?> this user? They will be notified.">
                                <i class="fa-solid <?= $u['status']==='active'?'fa-ban':'fa-circle-check' ?>"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                    <?php endwhile;
                else: ?>
                <tr><td colspan="8"><div class="empty-state" style="padding:40px 20px;"><i class="fa-solid fa-users"></i><h5>No Users Found</h5></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="<?= SITE_URL ?>/js/script.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof startNotifPolling === 'function') startNotifPolling('admin');
});
</script>
</body></html>
