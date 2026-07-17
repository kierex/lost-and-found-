<?php
require_once '../config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');
$uid  = (int)$_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();

// Mark notifications read
$conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid AND is_read=0");

// Stats
$myTotal    = $conn->query("SELECT COUNT(*) AS c FROM items WHERE user_id=$uid")->fetch_assoc()['c'];
$myLost     = $conn->query("SELECT COUNT(*) AS c FROM items WHERE user_id=$uid AND type='lost'")->fetch_assoc()['c'];
$myFound    = $conn->query("SELECT COUNT(*) AS c FROM items WHERE user_id=$uid AND type='found'")->fetch_assoc()['c'];
$myResolved = $conn->query("SELECT COUNT(*) AS c FROM items WHERE user_id=$uid AND status IN ('resolved','claimed')")->fetch_assoc()['c'];
$myClaims   = $conn->query("SELECT COUNT(*) AS c FROM claims WHERE claimant_id=$uid")->fetch_assoc()['c'];

// Recent items
$myItems = $conn->query("SELECT i.*, c.name AS cat_name, c.icon AS cat_icon FROM items i JOIN categories c ON c.id=i.category_id WHERE i.user_id=$uid ORDER BY i.created_at DESC LIMIT 5");

// Notifications (last 5)
$notifs = $conn->query("SELECT * FROM notifications WHERE user_id=$uid ORDER BY created_at DESC LIMIT 5");

// Recent site activity (last 8 found items)
$recent = $conn->query("SELECT i.*, c.name AS cat_name, c.icon AS cat_icon FROM items i JOIN categories c ON c.id=i.category_id WHERE i.status='active' AND i.user_id != $uid ORDER BY i.created_at DESC LIMIT 6");

$pageTitle = 'My Dashboard';
include '../includes/header.php';
include '../includes/navbar.php';
?>
<div style="max-width:1200px;margin:0 auto;padding:32px 24px;">

    <?php if (isset($_SESSION['flash'])): ?>
    <div class="alert-custom alert-<?= $_SESSION['flash']['type'] ?> alert-auto-dismiss fade-in-up" style="margin-bottom:20px;">
        <i class="fa-solid fa-circle-info"></i><span><?= htmlspecialchars($_SESSION['flash']['msg']) ?></span>
    </div>
    <?php unset($_SESSION['flash']); endif; ?>

    <!-- Welcome header -->
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
        <div style="display:flex;align-items:center;gap:14px;">
            <div style="width:52px;height:52px;border-radius:50%;background:#eff6ff;display:flex;align-items:center;justify-content:center;font-size:1.3rem;font-weight:800;color:#2563eb;border:3px solid #bfdbfe;">
                <?= strtoupper(substr($user['name'], 0, 1)) ?>
            </div>
            <div>
                <h2 style="font-size:1.4rem;font-weight:800;color:#0f172a;margin:0;">Welcome back, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?></h2>
                <p style="color:#64748b;margin:0;font-size:.88rem;"><?= htmlspecialchars($user['email']) ?> <?= $user['student_id'] ? '&bull; ' . htmlspecialchars($user['student_id']) : '' ?></p>
            </div>
        </div>
        <a href="<?= SITE_URL ?>/user/report.php" class="btn-primary-custom">
            <i class="fa-solid fa-plus"></i>Report New Item
        </a>
    </div>

    <!-- Stats -->
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px;margin-bottom:28px;">
        <div class="stat-card"><div class="stat-icon blue"><i class="fa-solid fa-layer-group"></i></div><div><div class="stat-num"><?= $myTotal ?></div><div class="stat-lbl">My Reports</div></div></div>
        <div class="stat-card"><div class="stat-icon red"><i class="fa-solid fa-circle-question"></i></div><div><div class="stat-num"><?= $myLost ?></div><div class="stat-lbl">Lost Reports</div></div></div>
        <div class="stat-card"><div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div><div><div class="stat-num"><?= $myFound ?></div><div class="stat-lbl">Found Reports</div></div></div>
        <div class="stat-card"><div class="stat-icon teal"><i class="fa-solid fa-handshake"></i></div><div><div class="stat-num"><?= $myResolved ?></div><div class="stat-lbl">Resolved</div></div></div>
        <div class="stat-card"><div class="stat-icon orange"><i class="fa-solid fa-hand"></i></div><div><div class="stat-num"><?= $myClaims ?></div><div class="stat-lbl">Claims Made</div></div></div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;">
        <!-- My recent reports -->
        <div>
            <div class="section-header">
                <h3 class="section-title">My Recent Reports</h3>
                <a href="<?= SITE_URL ?>/user/my_reports.php" style="font-size:.85rem;color:#2563eb;text-decoration:none;font-weight:600;">View All <i class="fa-solid fa-arrow-right" style="font-size:.75rem;"></i></a>
            </div>
            <?php if ($myItems && $myItems->num_rows > 0): ?>
            <div class="card-custom">
                <table class="table-custom">
                    <thead><tr><th>Item</th><th>Type</th><th>Status</th><th>Date</th><th></th></tr></thead>
                    <tbody>
                    <?php while ($it = $myItems->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div style="width:34px;height:34px;border-radius:8px;background:#eff6ff;display:flex;align-items:center;justify-content:center;color:#60a5fa;flex-shrink:0;">
                                    <i class="fa-solid <?= htmlspecialchars($it['cat_icon']) ?>" style="font-size:.85rem;"></i>
                                </div>
                                <div>
                                    <div style="font-weight:600;font-size:.88rem;color:#0f172a;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($it['title']) ?></div>
                                    <div style="font-size:.75rem;color:#94a3b8;"><?= htmlspecialchars($it['cat_name']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= getStatusBadge($it['type']) ?></td>
                        <td><?= getStatusBadge($it['status']) ?></td>
                        <td style="font-size:.82rem;color:#94a3b8;white-space:nowrap;"><?= timeAgo($it['created_at']) ?></td>
                        <td>
                            <a href="<?= SITE_URL ?>/item.php?id=<?= $it['id'] ?>" class="btn-sm-icon" title="View"><i class="fa-solid fa-eye"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="card-custom" style="padding:0;">
                <div class="empty-state" style="padding:48px 20px;">
                    <i class="fa-solid fa-clipboard-list"></i>
                    <h5>No Reports Yet</h5>
                    <p>You haven't submitted any lost or found item reports.</p>
                    <a href="<?= SITE_URL ?>/user/report.php" class="btn-primary-custom" style="margin-top:12px;">
                        <i class="fa-solid fa-plus"></i>Report an Item
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent site activity -->
            <div style="margin-top:24px;">
                <div class="section-header">
                    <h3 class="section-title">Recent Campus Activity</h3>
                    <a href="<?= SITE_URL ?>/" style="font-size:.85rem;color:#2563eb;text-decoration:none;font-weight:600;">Browse All</a>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;">
                    <?php while ($ri = $recent->fetch_assoc()): ?>
                    <a href="<?= SITE_URL ?>/item.php?id=<?= $ri['id'] ?>" class="card-custom" style="text-decoration:none;color:inherit;">
                        <div class="item-card-img-placeholder" style="height:120px;font-size:2rem;">
                            <i class="fa-solid <?= htmlspecialchars($ri['cat_icon']) ?>"></i>
                        </div>
                        <div class="item-card-body" style="padding:12px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                                <?= getStatusBadge($ri['type']) ?>
                                <span style="font-size:.72rem;color:#94a3b8;"><?= timeAgo($ri['created_at']) ?></span>
                            </div>
                            <div class="item-card-title" style="font-size:.88rem;margin-bottom:4px;"><?= htmlspecialchars($ri['title']) ?></div>
                            <div class="item-card-meta" style="font-size:.75rem;"><i class="fa-solid fa-tag" style="color:#94a3b8;font-size:.7rem;"></i><?= htmlspecialchars($ri['cat_name']) ?></div>
                        </div>
                    </a>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

        <!-- Right panel -->
        <div>
            <!-- Quick actions -->
            <div class="card-custom" style="padding:16px;margin-bottom:16px;">
                <h6 style="font-weight:700;color:#374151;margin-bottom:12px;display:flex;align-items:center;gap:7px;"><i class="fa-solid fa-bolt" style="color:#2563eb;"></i>Quick Actions</h6>
                <a href="<?= SITE_URL ?>/user/report.php?type=lost" style="display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:8px;text-decoration:none;color:#374151;border:1px solid #e2e8f0;margin-bottom:8px;" onmouseover="this.style.background='#fef2f2';this.style.borderColor='#fecaca';" onmouseout="this.style.background='';this.style.borderColor='#e2e8f0';">
                    <div style="width:36px;height:36px;border-radius:8px;background:#fef2f2;display:flex;align-items:center;justify-content:center;color:#dc2626;flex-shrink:0;"><i class="fa-solid fa-circle-question"></i></div>
                    <div><div style="font-weight:600;font-size:.9rem;">Report Lost Item</div><div style="font-size:.78rem;color:#94a3b8;">Something is missing?</div></div>
                </a>
                <a href="<?= SITE_URL ?>/user/report.php?type=found" style="display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:8px;text-decoration:none;color:#374151;border:1px solid #e2e8f0;margin-bottom:8px;" onmouseover="this.style.background='#f0fdf4';this.style.borderColor='#bbf7d0';" onmouseout="this.style.background='';this.style.borderColor='#e2e8f0';">
                    <div style="width:36px;height:36px;border-radius:8px;background:#f0fdf4;display:flex;align-items:center;justify-content:center;color:#16a34a;flex-shrink:0;"><i class="fa-solid fa-circle-check"></i></div>
                    <div><div style="font-weight:600;font-size:.9rem;">Report Found Item</div><div style="font-size:.78rem;color:#94a3b8;">Found something?</div></div>
                </a>
                <a href="<?= SITE_URL ?>/user/my_reports.php" style="display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:8px;text-decoration:none;color:#374151;border:1px solid #e2e8f0;margin-bottom:8px;" onmouseover="this.style.background='#f8fafc';" onmouseout="this.style.background='';">
                    <div style="width:36px;height:36px;border-radius:8px;background:#eff6ff;display:flex;align-items:center;justify-content:center;color:#2563eb;flex-shrink:0;"><i class="fa-solid fa-list"></i></div>
                    <div><div style="font-weight:600;font-size:.9rem;">My Reports</div><div style="font-size:.78rem;color:#94a3b8;">View &amp; manage</div></div>
                </a>
                <a href="<?= SITE_URL ?>/user/profile.php" style="display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:8px;text-decoration:none;color:#374151;border:1px solid #e2e8f0;" onmouseover="this.style.background='#f8fafc';" onmouseout="this.style.background='';">
                    <div style="width:36px;height:36px;border-radius:8px;background:#f5f3ff;display:flex;align-items:center;justify-content:center;color:#7c3aed;flex-shrink:0;"><i class="fa-solid fa-user-pen"></i></div>
                    <div><div style="font-weight:600;font-size:.9rem;">Edit Profile</div><div style="font-size:.78rem;color:#94a3b8;">Update your info</div></div>
                </a>
            </div>

            <!-- Notifications -->
            <div class="card-custom" style="padding:16px;">
                <h6 style="font-weight:700;color:#374151;margin-bottom:12px;display:flex;align-items:center;gap:7px;"><i class="fa-regular fa-bell" style="color:#2563eb;"></i>Notifications</h6>
                <?php if ($notifs && $notifs->num_rows > 0): ?>
                    <?php while ($n = $notifs->fetch_assoc()): ?>
                    <div style="padding:10px;border-radius:8px;background:#f8fafc;margin-bottom:8px;border-left:3px solid #bfdbfe;">
                        <div style="font-weight:600;font-size:.85rem;color:#0f172a;"><?= htmlspecialchars($n['title']) ?></div>
                        <?php if ($n['message']): ?>
                        <div style="font-size:.8rem;color:#64748b;margin-top:2px;"><?= htmlspecialchars($n['message']) ?></div>
                        <?php endif; ?>
                        <div style="font-size:.75rem;color:#94a3b8;margin-top:4px;"><?= timeAgo($n['created_at']) ?></div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align:center;padding:24px 0;color:#94a3b8;font-size:.88rem;">
                        <i class="fa-regular fa-bell-slash" style="font-size:1.5rem;display:block;margin-bottom:8px;"></i>
                        No new notifications
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
