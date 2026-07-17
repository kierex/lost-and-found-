<?php
require_once '../config.php';
if (!isAdminLoggedIn()) redirect(SITE_URL . '/admin/login.php');

// Stats
$totalItems    = $conn->query("SELECT COUNT(*) AS c FROM items")->fetch_assoc()['c'];
$totalLost     = $conn->query("SELECT COUNT(*) AS c FROM items WHERE type='lost'")->fetch_assoc()['c'];
$totalFound    = $conn->query("SELECT COUNT(*) AS c FROM items WHERE type='found'")->fetch_assoc()['c'];
$totalResolved = $conn->query("SELECT COUNT(*) AS c FROM items WHERE status IN ('resolved','claimed')")->fetch_assoc()['c'];
$totalPending  = $conn->query("SELECT COUNT(*) AS c FROM items WHERE status='pending'")->fetch_assoc()['c'];
$totalClaims   = $conn->query("SELECT COUNT(*) AS c FROM claims")->fetch_assoc()['c'];
$pendingClaims = $conn->query("SELECT COUNT(*) AS c FROM claims WHERE status='pending'")->fetch_assoc()['c'];

// Categories
$catStats = $conn->query("SELECT c.name, c.icon, COUNT(i.id) AS total FROM categories c LEFT JOIN items i ON i.category_id=c.id GROUP BY c.id ORDER BY total DESC");

// Claims list
$claims = $conn->query(
    "SELECT cl.*, i.title AS item_title, i.type AS item_type, i.id AS item_id,
            u.name AS claimant_name, u.email AS claimant_email
     FROM claims cl
     JOIN items i ON i.id = cl.item_id
     JOIN users u ON u.id = cl.claimant_id
     ORDER BY cl.created_at DESC LIMIT 20"
);

$msg = '';

// Handle claim status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['claim_action'])) {
    $cid    = (int)$_POST['claim_id'];
    $status = sanitize($conn, $_POST['claim_status']);

    // Fetch claim details before update (for notification)
    $claimRow = $conn->query(
        "SELECT cl.claimant_id, i.title AS item_title, i.id AS item_id
         FROM claims cl JOIN items i ON i.id = cl.item_id WHERE cl.id = $cid LIMIT 1"
    )->fetch_assoc();

    $conn->query("UPDATE claims SET status='$status' WHERE id=$cid");

    if ($status === 'approved' && $claimRow) {
        // Mark item as claimed
        $conn->query("UPDATE items SET status='claimed' WHERE id={$claimRow['item_id']}");

        // Notify the claimant
        notifyUser(
            $conn,
            $claimRow['claimant_id'],
            'Your claim request was approved!',
            'Your claim for "' . $claimRow['item_title'] . '" has been approved. Please contact Student Services to arrange pickup.',
            SITE_URL . '/item.php?id=' . $claimRow['item_id']
        );

        // Notify the item owner that their item was claimed
        $ownerRow = $conn->query("SELECT user_id FROM items WHERE id={$claimRow['item_id']} LIMIT 1")->fetch_assoc();
        if ($ownerRow && $ownerRow['user_id'] !== $claimRow['claimant_id']) {
            notifyUser(
                $conn,
                $ownerRow['user_id'],
                'A claim on your item was approved',
                'A claim for "' . $claimRow['item_title'] . '" has been approved.',
                SITE_URL . '/item.php?id=' . $claimRow['item_id']
            );
        }
    } elseif ($status === 'rejected' && $claimRow) {
        // Notify the claimant of rejection
        notifyUser(
            $conn,
            $claimRow['claimant_id'],
            'Your claim request was not approved',
            'Your claim for "' . $claimRow['item_title'] . '" was declined. You may submit another claim or contact Student Services.',
            SITE_URL . '/item.php?id=' . $claimRow['item_id']
        );
    }

    header('Location: ' . SITE_URL . '/admin/reports.php?msg=1');
    exit();
}

$adminNotifCount = getAdminNotifCount($conn);
$pageTitle = 'Reports & Claims';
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
        SchoolFind <span style="color:#94a3b8;font-size:.85rem;font-weight:400;margin-left:6px;">/ Reports</span>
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
        <a href="<?= SITE_URL ?>/admin/items.php"    class="sidebar-link"><i class="fa-solid fa-boxes-stacked"></i>Items</a>
        <a href="<?= SITE_URL ?>/admin/users.php"    class="sidebar-link"><i class="fa-solid fa-users"></i>Users</a>
        <a href="<?= SITE_URL ?>/admin/reports.php"  class="sidebar-link active"><i class="fa-solid fa-chart-bar"></i>Reports
            <?php if ($pendingClaims > 0): ?><span class="badge bg-danger"><?= $pendingClaims ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/settings.php" class="sidebar-link"><i class="fa-solid fa-gear"></i>Settings</a>
        <div class="sidebar-section-label" style="margin-top:16px;">Quick Links</div>
        <a href="<?= SITE_URL ?>/" class="sidebar-link" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i>View Site</a>
    </nav>

    <div class="page-with-sidebar">
        <div class="page-header">
            <h2>Reports &amp; Analytics</h2>
            <p>Overview of all activity and pending claims</p>
        </div>

        <?php if (isset($_GET['msg'])): ?>
        <div class="alert-custom alert-success alert-auto-dismiss" style="margin-bottom:18px;"><i class="fa-solid fa-circle-check"></i><span>Claim updated. The student has been notified.</span></div>
        <?php endif; ?>

        <!-- Summary Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;margin-bottom:28px;">
            <div class="stat-card"><div class="stat-icon blue"><i class="fa-solid fa-boxes-stacked"></i></div><div><div class="stat-num"><?= $totalItems ?></div><div class="stat-lbl">Total Items</div></div></div>
            <div class="stat-card"><div class="stat-icon red"><i class="fa-solid fa-circle-question"></i></div><div><div class="stat-num"><?= $totalLost ?></div><div class="stat-lbl">Lost</div></div></div>
            <div class="stat-card"><div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div><div><div class="stat-num"><?= $totalFound ?></div><div class="stat-lbl">Found</div></div></div>
            <div class="stat-card"><div class="stat-icon teal"><i class="fa-solid fa-handshake"></i></div><div><div class="stat-num"><?= $totalResolved ?></div><div class="stat-lbl">Resolved</div></div></div>
            <div class="stat-card"><div class="stat-icon orange"><i class="fa-solid fa-clock"></i></div><div><div class="stat-num"><?= $totalPending ?></div><div class="stat-lbl">Pending</div></div></div>
            <div class="stat-card"><div class="stat-icon blue"><i class="fa-solid fa-hand"></i></div><div><div class="stat-num"><?= $pendingClaims ?></div><div class="stat-lbl">Open Claims</div></div></div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 300px;gap:20px;">
            <!-- Claims table -->
            <div>
                <div class="section-header"><h3 class="section-title">Claim Requests</h3></div>
                <div class="card-custom">
                    <table class="table-custom">
                        <thead><tr><th>Item</th><th>Claimant</th><th>Message</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php while ($cl = $claims->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;font-size:.88rem;color:#0f172a;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($cl['item_title']) ?></div>
                                <div><?= getStatusBadge($cl['item_type']) ?></div>
                            </td>
                            <td>
                                <div style="font-weight:600;font-size:.88rem;"><?= htmlspecialchars($cl['claimant_name']) ?></div>
                                <div style="font-size:.78rem;color:#94a3b8;"><?= htmlspecialchars($cl['claimant_email']) ?></div>
                            </td>
                            <td style="font-size:.82rem;color:#64748b;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= $cl['message'] ? htmlspecialchars($cl['message']) : '<em style="color:#cbd5e1;">No message</em>' ?></td>
                            <td>
                                <?php
                                $cBadges = [
                                    'pending'  => '<span class="badge bg-warning text-dark">Pending</span>',
                                    'approved' => '<span class="badge bg-success">Approved</span>',
                                    'rejected' => '<span class="badge bg-danger">Rejected</span>',
                                ];
                                echo $cBadges[$cl['status']] ?? '';
                                ?>
                            </td>
                            <td style="font-size:.82rem;color:#94a3b8;white-space:nowrap;"><?= timeAgo($cl['created_at']) ?></td>
                            <td>
                                <?php if ($cl['status'] === 'pending'): ?>
                                <div style="display:flex;gap:5px;">
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="claim_id"     value="<?= $cl['id'] ?>">
                                        <input type="hidden" name="claim_status" value="approved">
                                        <button type="submit" name="claim_action" class="btn-sm-icon" title="Approve" style="color:#16a34a;border-color:#bbf7d0;">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="claim_id"     value="<?= $cl['id'] ?>">
                                        <input type="hidden" name="claim_status" value="rejected">
                                        <button type="submit" name="claim_action" class="btn-sm-icon red" title="Reject">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </form>
                                </div>
                                <?php else: echo '—'; endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Categories breakdown -->
            <div>
                <div class="section-header"><h3 class="section-title">By Category</h3></div>
                <div class="card-custom" style="padding:16px;">
                    <?php while ($cs = $catStats->fetch_assoc()): ?>
                    <div style="display:flex;align-items:center;gap:12px;padding:8px 0;border-bottom:1px solid #f1f5f9;">
                        <div style="width:34px;height:34px;border-radius:8px;background:#eff6ff;display:flex;align-items:center;justify-content:center;color:#60a5fa;flex-shrink:0;">
                            <i class="fa-solid <?= htmlspecialchars($cs['icon']) ?>" style="font-size:.85rem;"></i>
                        </div>
                        <div style="flex:1;">
                            <div style="font-size:.88rem;font-weight:600;color:#374151;"><?= htmlspecialchars($cs['name']) ?></div>
                            <div style="height:4px;background:#f1f5f9;border-radius:99px;margin-top:5px;overflow:hidden;">
                                <div style="height:100%;width:<?= $totalItems > 0 ? round(($cs['total'] / $totalItems) * 100) : 0 ?>%;background:#2563eb;border-radius:99px;"></div>
                            </div>
                        </div>
                        <span style="font-size:.88rem;font-weight:700;color:#0f172a;"><?= $cs['total'] ?></span>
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
