<?php
require_once '../config.php';
if (!isAdminLoggedIn()) redirect(SITE_URL . '/admin/login.php');

// Stats
$totalItems    = $conn->query("SELECT COUNT(*) AS c FROM items")->fetch_assoc()['c'];
$totalUsers    = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
$totalLost     = $conn->query("SELECT COUNT(*) AS c FROM items WHERE type='lost'")->fetch_assoc()['c'];
$totalFound    = $conn->query("SELECT COUNT(*) AS c FROM items WHERE type='found'")->fetch_assoc()['c'];
$totalResolved = $conn->query("SELECT COUNT(*) AS c FROM items WHERE status IN ('resolved','claimed')")->fetch_assoc()['c'];
$totalPending  = $conn->query("SELECT COUNT(*) AS c FROM items WHERE status='pending'")->fetch_assoc()['c'];
$totalClaims   = $conn->query("SELECT COUNT(*) AS c FROM claims WHERE status='pending'")->fetch_assoc()['c'];

// Recent items
$recentItems = $conn->query(
    "SELECT i.*, c.name AS cat_name, c.icon AS cat_icon, u.name AS user_name
     FROM items i JOIN categories c ON c.id=i.category_id JOIN users u ON u.id=i.user_id
     ORDER BY i.created_at DESC LIMIT 8"
);

// Recent users
$recentUsers = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");

// Monthly chart data (last 6 months)
$chartData = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $label = date('M',   strtotime("-$i months"));
    $cnt   = $conn->query("SELECT COUNT(*) AS c FROM items WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'")->fetch_assoc()['c'];
    $chartData[] = ['label' => $label, 'count' => (int)$cnt];
}
$chartMax = max(1, ...array_column($chartData, 'count'));

$adminNotifCount = getAdminNotifCount($conn);
$pageTitle       = 'Admin Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> — <?= SITE_NAME ?> Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
    <script>window.SITE_URL='<?= SITE_URL ?>';</script>
</head>
<body>

<!-- Admin Topbar -->
<div class="admin-topbar">
    <div class="brand">
        <div class="brand-icon" style="background:#1e293b;border:1px solid #334155;"><i class="fa-solid fa-shield-halved" style="color:#93c5fd;font-size:.9rem;"></i></div>
        SchoolFind <span style="color:#94a3b8;font-size:.85rem;font-weight:400;margin-left:6px;">/ Admin</span>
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
        <div style="font-size:.88rem;color:#64748b;">
            <i class="fa-solid fa-user-shield" style="margin-right:5px;color:#94a3b8;"></i>
            <?= htmlspecialchars($_SESSION['admin_name']) ?>
        </div>
        <a href="<?= SITE_URL ?>/admin/logout.php" class="btn-danger-custom" style="padding:6px 14px;font-size:.82rem;">
            <i class="fa-solid fa-right-from-bracket"></i>Sign Out
        </a>
    </div>
</div>

<!-- Layout -->
<div style="display:flex;">
    <!-- Sidebar -->
    <nav class="sidebar admin-sidebar">
        <div class="sidebar-section-label">Navigation</div>
        <a href="<?= SITE_URL ?>/admin/dashboard.php" class="sidebar-link active"><i class="fa-solid fa-gauge"></i>Dashboard</a>
        <a href="<?= SITE_URL ?>/admin/items.php"     class="sidebar-link"><i class="fa-solid fa-boxes-stacked"></i>Items
            <?php if ($totalPending > 0): ?><span class="badge bg-warning text-dark"><?= $totalPending ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/users.php"    class="sidebar-link"><i class="fa-solid fa-users"></i>Users</a>
        <a href="<?= SITE_URL ?>/admin/reports.php"  class="sidebar-link"><i class="fa-solid fa-chart-bar"></i>Reports
            <?php if ($totalClaims > 0): ?><span class="badge bg-danger"><?= $totalClaims ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/settings.php" class="sidebar-link"><i class="fa-solid fa-gear"></i>Settings</a>
        <div class="sidebar-section-label" style="margin-top:16px;">Quick Links</div>
        <a href="<?= SITE_URL ?>/" class="sidebar-link" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i>View Site</a>
    </nav>

    <!-- Main -->
    <div class="page-with-sidebar">
        <div class="page-header">
            <h2>Dashboard</h2>
            <p>Overview of SchoolFind activity</p>
        </div>

        <?php if ($adminNotifCount > 0): ?>
        <div class="alert-custom alert-info" style="margin-bottom:20px;">
            <i class="fa-solid fa-bell"></i>
            <span>You have <strong><?= $adminNotifCount ?></strong> unread notification<?= $adminNotifCount > 1 ? 's' : '' ?>.
            <a href="<?= SITE_URL ?>/admin/reports.php" style="color:#1e40af;font-weight:600;margin-left:6px;">View now <i class="fa-solid fa-arrow-right" style="font-size:.75rem;"></i></a></span>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;margin-bottom:28px;">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fa-solid fa-boxes-stacked"></i></div>
                <div><div class="stat-num" data-count="<?= $totalItems ?>"><?= $totalItems ?></div><div class="stat-lbl">Total Items</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red"><i class="fa-solid fa-circle-question"></i></div>
                <div><div class="stat-num" data-count="<?= $totalLost ?>"><?= $totalLost ?></div><div class="stat-lbl">Lost Items</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
                <div><div class="stat-num" data-count="<?= $totalFound ?>"><?= $totalFound ?></div><div class="stat-lbl">Found Items</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon teal"><i class="fa-solid fa-handshake"></i></div>
                <div><div class="stat-num" data-count="<?= $totalResolved ?>"><?= $totalResolved ?></div><div class="stat-lbl">Resolved</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fa-solid fa-clock"></i></div>
                <div><div class="stat-num" data-count="<?= $totalPending ?>"><?= $totalPending ?></div><div class="stat-lbl">Pending Review</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fa-solid fa-users"></i></div>
                <div><div class="stat-num" data-count="<?= $totalUsers ?>"><?= $totalUsers ?></div><div class="stat-lbl">Registered Users</div></div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 320px;gap:20px;">
            <!-- Recent Items -->
            <div>
                <div class="section-header">
                    <h3 class="section-title">Recent Reports</h3>
                    <a href="<?= SITE_URL ?>/admin/items.php" style="font-size:.85rem;color:#2563eb;text-decoration:none;font-weight:600;">View All <i class="fa-solid fa-arrow-right" style="font-size:.75rem;"></i></a>
                </div>
                <div class="card-custom">
                    <table class="table-custom">
                        <thead><tr><th>Item</th><th>Type</th><th>Status</th><th>Reported By</th><th>Date</th><th></th></tr></thead>
                        <tbody>
                            <?php while ($it = $recentItems->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <div style="width:34px;height:34px;border-radius:8px;background:#eff6ff;display:flex;align-items:center;justify-content:center;color:#60a5fa;flex-shrink:0;">
                                            <i class="fa-solid <?= htmlspecialchars($it['cat_icon']) ?>" style="font-size:.85rem;"></i>
                                        </div>
                                        <div style="font-weight:600;color:#0f172a;font-size:.88rem;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                            <?= htmlspecialchars($it['title']) ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?= getStatusBadge($it['type']) ?></td>
                                <td><?= getStatusBadge($it['status']) ?></td>
                                <td style="font-size:.85rem;color:#64748b;"><?= htmlspecialchars($it['user_name']) ?></td>
                                <td style="font-size:.82rem;color:#94a3b8;white-space:nowrap;"><?= timeAgo($it['created_at']) ?></td>
                                <td>
                                    <a href="<?= SITE_URL ?>/admin/items.php?action=edit&id=<?= $it['id'] ?>" class="btn-sm-icon" title="Edit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right panel -->
            <div>
                <!-- Chart -->
                <div class="card-custom" style="padding:20px;margin-bottom:16px;">
                    <h6 style="font-weight:700;color:#374151;margin-bottom:16px;">Items Last 6 Months</h6>
                    <div class="chart-bar-wrap">
                        <?php foreach ($chartData as $bar): ?>
                        <div style="flex:1;display:flex;flex-direction:column;align-items:center;">
                            <div class="chart-bar" style="height:<?= round(($bar['count'] / $chartMax) * 100) ?>px;width:100%;position:relative;" title="<?= $bar['count'] ?> items">
                                <?php if ($bar['count'] > 0): ?>
                                <div style="position:absolute;top:-18px;left:50%;transform:translateX(-50%);font-size:.7rem;font-weight:700;color:#2563eb;"><?= $bar['count'] ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="chart-bar-label"><?= $bar['label'] ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Recent Users -->
                <div class="card-custom" style="padding:20px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                        <h6 style="font-weight:700;color:#374151;margin:0;">Recent Users</h6>
                        <a href="<?= SITE_URL ?>/admin/users.php" style="font-size:.82rem;color:#2563eb;text-decoration:none;">View All</a>
                    </div>
                    <?php while ($u = $recentUsers->fetch_assoc()): ?>
                    <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #f1f5f9;">
                        <div style="width:34px;height:34px;border-radius:50%;background:#eff6ff;display:flex;align-items:center;justify-content:center;font-size:.9rem;font-weight:700;color:#2563eb;flex-shrink:0;">
                            <?= strtoupper(substr($u['name'], 0, 1)) ?>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:600;font-size:.88rem;color:#0f172a;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($u['name']) ?></div>
                            <div style="font-size:.78rem;color:#94a3b8;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($u['email']) ?></div>
                        </div>
                        <div style="font-size:.75rem;color:<?= $u['status']==='active'?'#16a34a':'#dc2626' ?>;font-weight:600;"><?= ucfirst($u['status']) ?></div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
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
