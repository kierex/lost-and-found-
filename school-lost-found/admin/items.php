<?php
require_once '../config.php';
if (!isAdminLoggedIn()) redirect(SITE_URL . '/admin/login.php');

$msg = $err = '';
$action = $_GET['action'] ?? 'list';
$itemId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['update_status'])) {
        $id     = (int)$_POST['item_id'];
        $status = sanitize($conn, $_POST['status']);
        $note   = sanitize($conn, $_POST['admin_note'] ?? '');

        // Fetch item owner + title before update
        $itemRow = $conn->query("SELECT user_id, title FROM items WHERE id=$id LIMIT 1")->fetch_assoc();
        $conn->query("UPDATE items SET status='$status', admin_note='$note' WHERE id=$id");

        // Notify the item owner
        if ($itemRow) {
            $statusLabel = ucfirst($status);
            $noteExtra   = $note ? " Admin note: " . stripslashes($note) : '';
            notifyUser(
                $conn,
                $itemRow['user_id'],
                "Your item status was updated to {$statusLabel}",
                '"' . stripslashes($itemRow['title']) . '"' . $noteExtra,
                SITE_URL . '/item.php?id=' . $id
            );
        }

        $msg    = 'Item updated successfully.';
        $action = 'list';

    } elseif (isset($_POST['delete_item'])) {
        $id  = (int)$_POST['item_id'];
        $row = $conn->query("SELECT image FROM items WHERE id=$id")->fetch_assoc();
        if ($row && $row['image'] && file_exists(UPLOAD_DIR . $row['image'])) {
            unlink(UPLOAD_DIR . $row['image']);
        }
        $conn->query("DELETE FROM items WHERE id=$id");
        $msg    = 'Item deleted.';
        $action = 'list';
    }
}

// Edit item data
$editItem = null;
if ($action === 'edit' && $itemId) {
    $res = $conn->query("SELECT i.*, c.name AS cat_name FROM items i JOIN categories c ON c.id=i.category_id JOIN users u ON u.id=i.user_id WHERE i.id=$itemId LIMIT 1");
    if ($res && $res->num_rows === 1) $editItem = $res->fetch_assoc();
}

// Filter & list
$search     = sanitize($conn, $_GET['s']      ?? '');
$filterType = sanitize($conn, $_GET['type']   ?? '');
$filterStat = sanitize($conn, $_GET['status'] ?? '');

$where = ['1=1'];
if ($search)     $where[] = "(i.title LIKE '%$search%' OR i.location LIKE '%$search%')";
if ($filterType) $where[] = "i.type='$filterType'";
if ($filterStat) $where[] = "i.status='$filterStat'";
$whereStr = implode(' AND ', $where);

$items = $conn->query(
    "SELECT i.*, c.name AS cat_name, c.icon AS cat_icon, u.name AS user_name
     FROM items i JOIN categories c ON c.id=i.category_id JOIN users u ON u.id=i.user_id
     WHERE $whereStr ORDER BY i.created_at DESC"
);

$totalPending    = $conn->query("SELECT COUNT(*) AS c FROM items WHERE status='pending'")->fetch_assoc()['c'];
$adminNotifCount = getAdminNotifCount($conn);
$pageTitle       = 'Manage Items';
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

<!-- Topbar -->
<div class="admin-topbar">
    <div class="brand">
        <div class="brand-icon" style="background:#1e293b;border:1px solid #334155;"><i class="fa-solid fa-shield-halved" style="color:#93c5fd;font-size:.9rem;"></i></div>
        SchoolFind <span style="color:#94a3b8;font-size:.85rem;font-weight:400;margin-left:6px;">/ Items</span>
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
        <a href="<?= SITE_URL ?>/admin/items.php"     class="sidebar-link active"><i class="fa-solid fa-boxes-stacked"></i>Items
            <?php if ($totalPending > 0): ?><span class="badge bg-warning text-dark"><?= $totalPending ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/users.php"    class="sidebar-link"><i class="fa-solid fa-users"></i>Users</a>
        <a href="<?= SITE_URL ?>/admin/reports.php"  class="sidebar-link"><i class="fa-solid fa-chart-bar"></i>Reports
            <?php if ($adminNotifCount > 0): ?><span class="badge bg-danger"><?= $adminNotifCount ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/settings.php" class="sidebar-link"><i class="fa-solid fa-gear"></i>Settings</a>
        <div class="sidebar-section-label" style="margin-top:16px;">Quick Links</div>
        <a href="<?= SITE_URL ?>/" class="sidebar-link" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i>View Site</a>
    </nav>

    <div class="page-with-sidebar">
        <?php if ($msg): ?>
        <div class="alert-custom alert-success alert-auto-dismiss" style="margin-bottom:20px;"><i class="fa-solid fa-circle-check"></i><span><?= htmlspecialchars($msg) ?></span></div>
        <?php endif; ?>

        <?php if ($editItem): ?>
        <!-- Edit form -->
        <div class="page-header">
            <h2>Edit Item</h2>
            <p>Update status or add admin notes for: <strong><?= htmlspecialchars($editItem['title']) ?></strong></p>
        </div>
        <div style="display:grid;grid-template-columns:1fr 360px;gap:20px;">
            <div class="form-card">
                <form method="POST">
                    <input type="hidden" name="item_id" value="<?= $editItem['id'] ?>">
                    <div style="margin-bottom:18px;">
                        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                            <?= getStatusBadge($editItem['type']) ?> <?= getStatusBadge($editItem['status']) ?>
                        </div>
                        <h4 style="font-weight:700;color:#0f172a;margin-bottom:4px;"><?= htmlspecialchars($editItem['title']) ?></h4>
                        <p style="color:#64748b;font-size:.9rem;"><?= htmlspecialchars($editItem['description'] ?? '') ?></p>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
                        <div>
                            <label class="form-label-custom">Status</label>
                            <select name="status" class="form-select-custom">
                                <?php foreach (['pending','active','claimed','resolved'] as $s): ?>
                                <option value="<?= $s ?>" <?= $editItem['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label-custom">Category</label>
                            <input type="text" value="<?= htmlspecialchars($editItem['cat_name']) ?>" class="form-control-custom" disabled>
                        </div>
                    </div>
                    <div style="margin-bottom:18px;">
                        <label class="form-label-custom">Admin Note (shown on item page &amp; sent to student)</label>
                        <textarea name="admin_note" class="form-control-custom" rows="3" placeholder="Optional note visible to all users…"><?= htmlspecialchars($editItem['admin_note'] ?? '') ?></textarea>
                    </div>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <button type="submit" name="update_status" class="btn-primary-custom"><i class="fa-solid fa-floppy-disk"></i>Save &amp; Notify Student</button>
                        <a href="<?= SITE_URL ?>/admin/items.php" class="btn-outline-custom"><i class="fa-solid fa-xmark"></i>Cancel</a>
                        <button type="submit" name="delete_item" class="btn-danger-custom" style="margin-left:auto;" data-confirm="Delete this item permanently?"><i class="fa-solid fa-trash"></i>Delete Item</button>
                    </div>
                </form>
            </div>
            <div>
                <?php if ($editItem['image'] && file_exists(UPLOAD_DIR . $editItem['image'])): ?>
                    <img src="<?= UPLOAD_URL . htmlspecialchars($editItem['image']) ?>" style="width:100%;border-radius:12px;object-fit:cover;height:220px;">
                <?php else: ?>
                    <div style="width:100%;height:220px;background:#eff6ff;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:4rem;color:#93c5fd;">
                        <i class="fa-solid fa-image"></i>
                    </div>
                <?php endif; ?>
                <div class="card-custom" style="padding:16px;margin-top:12px;">
                    <div class="detail-meta-row"><span class="detail-meta-label">Location</span><span><?= htmlspecialchars($editItem['location'] ?? '—') ?></span></div>
                    <div class="detail-meta-row"><span class="detail-meta-label">Date</span><span><?= $editItem['date_occurred'] ? date('M j, Y', strtotime($editItem['date_occurred'])) : '—' ?></span></div>
                    <div class="detail-meta-row"><span class="detail-meta-label">Views</span><span><?= $editItem['views'] ?></span></div>
                    <div class="detail-meta-row"><span class="detail-meta-label">Posted</span><span><?= timeAgo($editItem['created_at']) ?></span></div>
                </div>
            </div>
        </div>

        <?php else: ?>
        <!-- Items list -->
        <div class="section-header">
            <div class="page-header" style="margin-bottom:0;"><h2>All Items</h2><p>Manage lost and found reports</p></div>
        </div>

        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:18px;">
            <div style="position:relative;flex:1;min-width:200px;">
                <i class="fa-solid fa-magnifying-glass" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.85rem;"></i>
                <input type="text" name="s" id="table_search" placeholder="Search items…" value="<?= htmlspecialchars($search) ?>" class="form-control-custom" style="padding-left:34px;">
            </div>
            <select name="type" class="form-select-custom" style="width:auto;min-width:120px;">
                <option value="">All Types</option>
                <option value="lost"  <?= $filterType==='lost' ?'selected':'' ?>>Lost</option>
                <option value="found" <?= $filterType==='found'?'selected':'' ?>>Found</option>
            </select>
            <select name="status" class="form-select-custom" style="width:auto;min-width:140px;">
                <option value="">All Statuses</option>
                <?php foreach (['pending','active','claimed','resolved'] as $s): ?>
                <option value="<?= $s ?>" <?= $filterStat===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-primary-custom"><i class="fa-solid fa-filter"></i>Filter</button>
            <?php if ($search || $filterType || $filterStat): ?>
            <a href="<?= SITE_URL ?>/admin/items.php" class="btn-outline-custom"><i class="fa-solid fa-xmark"></i>Clear</a>
            <?php endif; ?>
        </form>

        <div class="card-custom">
            <table class="table-custom">
                <thead><tr><th>ID</th><th>Item</th><th>Type</th><th>Status</th><th>Location</th><th>Reporter</th><th>Date</th><th>Actions</th></tr></thead>
                <tbody id="table_body">
                <?php if ($items && $items->num_rows > 0):
                    while ($it = $items->fetch_assoc()): ?>
                <tr>
                    <td style="color:#94a3b8;font-size:.82rem;">#<?= $it['id'] ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:36px;height:36px;border-radius:8px;background:#eff6ff;display:flex;align-items:center;justify-content:center;color:#60a5fa;flex-shrink:0;">
                                <i class="fa-solid <?= htmlspecialchars($it['cat_icon']) ?>" style="font-size:.85rem;"></i>
                            </div>
                            <div>
                                <div style="font-weight:600;font-size:.88rem;color:#0f172a;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($it['title']) ?></div>
                                <div style="font-size:.75rem;color:#94a3b8;"><?= htmlspecialchars($it['cat_name']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= getStatusBadge($it['type']) ?></td>
                    <td><?= getStatusBadge($it['status']) ?></td>
                    <td style="font-size:.85rem;color:#64748b;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($it['location'] ?? '—') ?></td>
                    <td style="font-size:.85rem;color:#64748b;"><?= htmlspecialchars($it['user_name']) ?></td>
                    <td style="font-size:.82rem;color:#94a3b8;white-space:nowrap;"><?= timeAgo($it['created_at']) ?></td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="<?= SITE_URL ?>/admin/items.php?action=edit&id=<?= $it['id'] ?>" class="btn-sm-icon" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                            <a href="<?= SITE_URL ?>/item.php?id=<?= $it['id'] ?>" class="btn-sm-icon" title="View" target="_blank"><i class="fa-solid fa-eye"></i></a>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="item_id" value="<?= $it['id'] ?>">
                                <button type="submit" name="delete_item" class="btn-sm-icon red" title="Delete" data-confirm="Delete this item?"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                    <?php endwhile;
                else: ?>
                <tr><td colspan="8"><div class="empty-state" style="padding:40px 20px;"><i class="fa-solid fa-box-open"></i><h5>No Items Found</h5><p>No items match your criteria.</p></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="<?= SITE_URL ?>/js/script.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof startNotifPolling === 'function') startNotifPolling('admin');
});
</script>
</body></html>
