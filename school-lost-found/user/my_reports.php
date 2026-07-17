<?php
require_once '../config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');
$uid = (int)$_SESSION['user_id'];

$msg = '';
// Delete own item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_item'])) {
    $id  = (int)$_POST['item_id'];
    $row = $conn->query("SELECT image FROM items WHERE id=$id AND user_id=$uid LIMIT 1")->fetch_assoc();
    if ($row) {
        if ($row['image'] && file_exists(UPLOAD_DIR . $row['image'])) unlink(UPLOAD_DIR . $row['image']);
        $conn->query("DELETE FROM items WHERE id=$id AND user_id=$uid");
        $msg = 'Report deleted successfully.';
    }
}

$filter = sanitize($conn, $_GET['filter'] ?? '');
$where  = ["i.user_id=$uid"];
if ($filter === 'lost')     $where[] = "i.type='lost'";
if ($filter === 'found')    $where[] = "i.type='found'";
if ($filter === 'pending')  $where[] = "i.status='pending'";
if ($filter === 'active')   $where[] = "i.status='active'";
if ($filter === 'resolved') $where[] = "i.status IN ('resolved','claimed')";
$whereStr = implode(' AND ', $where);

$items = $conn->query("SELECT i.*, c.name AS cat_name, c.icon AS cat_icon,
    (SELECT COUNT(*) FROM claims WHERE item_id=i.id) AS claim_count
    FROM items i JOIN categories c ON c.id=i.category_id
    WHERE $whereStr ORDER BY i.created_at DESC");

$total     = $conn->query("SELECT COUNT(*) AS c FROM items WHERE user_id=$uid")->fetch_assoc()['c'];
$totalLost = $conn->query("SELECT COUNT(*) AS c FROM items WHERE user_id=$uid AND type='lost'")->fetch_assoc()['c'];
$totalFnd  = $conn->query("SELECT COUNT(*) AS c FROM items WHERE user_id=$uid AND type='found'")->fetch_assoc()['c'];

$pageTitle = 'My Reports';
include '../includes/header.php';
include '../includes/navbar.php';
?>
<main style="max-width:1100px;margin:0 auto;padding:32px 24px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <div class="page-header" style="margin-bottom:0;">
            <h2>My Reports</h2>
            <p>Manage your submitted lost and found reports</p>
        </div>
        <a href="<?= SITE_URL ?>/user/report.php" class="btn-primary-custom">
            <i class="fa-solid fa-plus"></i>New Report
        </a>
    </div>

    <?php if ($msg): ?>
    <div class="alert-custom alert-success alert-auto-dismiss" style="margin-bottom:18px;"><i class="fa-solid fa-circle-check"></i><span><?= htmlspecialchars($msg) ?></span></div>
    <?php endif; ?>

    <!-- Filter tabs -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;">
        <?php
        $filters = [''=> "All ($total)", 'lost'=>"Lost ($totalLost)", 'found'=>"Found ($totalFnd)", 'pending'=>'Pending Review', 'active'=>'Active', 'resolved'=>'Resolved'];
        foreach ($filters as $f => $lbl):
        ?>
        <a href="?filter=<?= $f ?>" class="cat-chip <?= $filter===$f?'active':'' ?>" style="font-size:.85rem;">
            <?= htmlspecialchars($lbl) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if ($items && $items->num_rows > 0): ?>
    <div style="display:flex;flex-direction:column;gap:12px;">
        <?php while ($it = $items->fetch_assoc()): ?>
        <div class="card-custom" style="padding:0;overflow:hidden;">
            <div style="display:flex;align-items:stretch;">
                <!-- Color stripe -->
                <div style="width:4px;background:<?= $it['type']==='lost'?'#dc2626':'#16a34a' ?>;flex-shrink:0;border-radius:4px 0 0 4px;"></div>

                <!-- Image -->
                <?php if ($it['image'] && file_exists(UPLOAD_DIR . $it['image'])): ?>
                <img src="<?= UPLOAD_URL . htmlspecialchars($it['image']) ?>" style="width:100px;height:100px;object-fit:cover;flex-shrink:0;">
                <?php else: ?>
                <div style="width:100px;height:100px;background:#eff6ff;display:flex;align-items:center;justify-content:center;font-size:2rem;color:#93c5fd;flex-shrink:0;">
                    <i class="fa-solid <?= htmlspecialchars($it['cat_icon']) ?>"></i>
                </div>
                <?php endif; ?>

                <!-- Info -->
                <div style="flex:1;padding:14px 16px;min-width:0;">
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                        <div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:5px;">
                                <?= getStatusBadge($it['type']) ?>
                                <?= getStatusBadge($it['status']) ?>
                                <?php if ($it['claim_count'] > 0): ?>
                                <span class="badge" style="background:#fef3c7;color:#92400e;"><i class="fa-solid fa-hand" style="margin-right:3px;"></i><?= $it['claim_count'] ?> claim<?= $it['claim_count'] > 1 ? 's':'' ?></span>
                                <?php endif; ?>
                            </div>
                            <h5 style="font-weight:700;color:#0f172a;font-size:1rem;margin-bottom:5px;"><?= htmlspecialchars($it['title']) ?></h5>
                            <div style="display:flex;gap:14px;flex-wrap:wrap;font-size:.8rem;color:#94a3b8;">
                                <span><i class="fa-solid fa-tag" style="margin-right:3px;"></i><?= htmlspecialchars($it['cat_name']) ?></span>
                                <?php if ($it['location']): ?><span><i class="fa-solid fa-location-dot" style="margin-right:3px;"></i><?= htmlspecialchars($it['location']) ?></span><?php endif; ?>
                                <span><i class="fa-regular fa-clock" style="margin-right:3px;"></i><?= timeAgo($it['created_at']) ?></span>
                                <span><i class="fa-regular fa-eye" style="margin-right:3px;"></i><?= $it['views'] ?> views</span>
                            </div>
                        </div>
                        <div style="display:flex;gap:8px;flex-shrink:0;align-items:center;">
                            <a href="<?= SITE_URL ?>/item.php?id=<?= $it['id'] ?>" class="btn-sm-icon" title="View Public Page"><i class="fa-solid fa-eye"></i></a>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="item_id" value="<?= $it['id'] ?>">
                                <button type="submit" name="delete_item" class="btn-sm-icon red" title="Delete" data-confirm="Delete this report permanently?"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                    </div>
                    <?php if ($it['admin_note']): ?>
                    <div style="margin-top:8px;padding:8px 12px;background:#eff6ff;border-radius:6px;font-size:.82rem;color:#1e40af;">
                        <i class="fa-solid fa-shield-halved" style="margin-right:5px;"></i><strong>Admin:</strong> <?= htmlspecialchars($it['admin_note']) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="card-custom">
        <div class="empty-state">
            <i class="fa-solid fa-clipboard-list"></i>
            <h5>No Reports Found</h5>
            <p>You haven't submitted any reports<?= $filter ? ' matching this filter' : '' ?>.</p>
            <a href="<?= SITE_URL ?>/user/report.php" class="btn-primary-custom" style="margin-top:12px;">
                <i class="fa-solid fa-plus"></i>Submit a Report
            </a>
        </div>
    </div>
    <?php endif; ?>
</main>
<?php include '../includes/footer.php'; ?>
