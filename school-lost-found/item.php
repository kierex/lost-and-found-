<?php
require_once 'config.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) redirect(SITE_URL . '/');

$res = $conn->query("SELECT i.*, c.name AS cat_name, c.icon AS cat_icon, u.name AS user_name, u.email AS user_email, u.phone AS user_phone
    FROM items i
    JOIN categories c ON c.id = i.category_id
    JOIN users u ON u.id = i.user_id
    WHERE i.id = $id LIMIT 1");
if (!$res || $res->num_rows === 0) { $_SESSION['flash'] = ['type'=>'danger','msg'=>'Item not found.']; redirect(SITE_URL . '/'); }
$item = $res->fetch_assoc();

// Increment views
$conn->query("UPDATE items SET views = views + 1 WHERE id = $id");

// Handle claim submission
$claimMsg = $claimErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['claim'])) {
    if (!isLoggedIn()) { redirect(SITE_URL . '/login.php'); }
    $uid     = (int)$_SESSION['user_id'];
    $msg     = sanitize($conn, $_POST['claim_message'] ?? '');
    $already = $conn->query("SELECT id FROM claims WHERE item_id=$id AND claimant_id=$uid LIMIT 1");
    if ($already && $already->num_rows > 0) {
        $claimErr = 'You have already submitted a claim for this item.';
    } elseif ($item['user_id'] == $uid) {
        $claimErr = 'You cannot claim your own report.';
    } else {
        $conn->query("INSERT INTO claims (item_id, claimant_id, message) VALUES ($id, $uid, '$msg')");
        $conn->query("INSERT INTO notifications (user_id, title, message) VALUES ({$item['user_id']}, 'New Claim on Your Item', 'Someone claimed your item: {$item['title']}')");
        $claimMsg = 'Your claim has been submitted. The reporter will be notified.';
    }
}

$pageTitle = htmlspecialchars($item['title']);
include 'includes/header.php';
include 'includes/navbar.php';
?>
<main style="max-width:1100px;margin:0 auto;padding:36px 24px;">
    <!-- Breadcrumb -->
    <nav style="margin-bottom:20px;font-size:.85rem;color:#94a3b8;">
        <a href="<?= SITE_URL ?>/" style="color:#64748b;text-decoration:none;">Home</a>
        <i class="fa-solid fa-chevron-right" style="margin:0 6px;font-size:.7rem;"></i>
        <a href="<?= SITE_URL ?>/?type=<?= $item['type'] ?>" style="color:#64748b;text-decoration:none;"><?= ucfirst($item['type']) ?> Items</a>
        <i class="fa-solid fa-chevron-right" style="margin:0 6px;font-size:.7rem;"></i>
        <span style="color:#374151;"><?= htmlspecialchars($item['title']) ?></span>
    </nav>

    <div style="display:grid;grid-template-columns:1fr 360px;gap:28px;">
        <!-- Left -->
        <div>
            <!-- Image -->
            <?php if ($item['image'] && file_exists(UPLOAD_DIR . $item['image'])): ?>
                <img src="<?= UPLOAD_URL . htmlspecialchars($item['image']) ?>" alt="" class="item-detail-img" style="margin-bottom:24px;">
            <?php else: ?>
                <div class="item-detail-img-placeholder" style="margin-bottom:24px;">
                    <i class="fa-solid <?= htmlspecialchars($item['cat_icon']) ?>"></i>
                </div>
            <?php endif; ?>

            <!-- Title & badges -->
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                <?= getStatusBadge($item['type']) ?>
                <?= getStatusBadge($item['status']) ?>
                <span style="font-size:.82rem;color:#94a3b8;margin-left:auto;">
                    <i class="fa-regular fa-eye" style="margin-right:4px;"></i><?= $item['views'] ?> views
                </span>
            </div>
            <h1 style="font-size:1.7rem;font-weight:800;color:#0f172a;margin-bottom:16px;"><?= htmlspecialchars($item['title']) ?></h1>

            <!-- Description -->
            <div class="card-custom" style="padding:20px;margin-bottom:20px;">
                <h6 style="font-weight:700;color:#374151;margin-bottom:10px;display:flex;align-items:center;gap:7px;"><i class="fa-solid fa-align-left" style="color:#2563eb;"></i>Description</h6>
                <p style="color:#475569;line-height:1.7;white-space:pre-wrap;margin:0;"><?= $item['description'] ? htmlspecialchars($item['description']) : '<em style="color:#94a3b8;">No description provided.</em>' ?></p>
            </div>

            <!-- Details -->
            <div class="card-custom" style="padding:20px;margin-bottom:20px;">
                <h6 style="font-weight:700;color:#374151;margin-bottom:12px;display:flex;align-items:center;gap:7px;"><i class="fa-solid fa-circle-info" style="color:#2563eb;"></i>Item Details</h6>
                <div class="detail-meta-row">
                    <span class="detail-meta-label"><i class="fa-solid fa-tag" style="margin-right:6px;color:#94a3b8;"></i>Category</span>
                    <span><?= htmlspecialchars($item['cat_name']) ?></span>
                </div>
                <?php if ($item['location']): ?>
                <div class="detail-meta-row">
                    <span class="detail-meta-label"><i class="fa-solid fa-location-dot" style="margin-right:6px;color:#94a3b8;"></i>Location</span>
                    <span><?= htmlspecialchars($item['location']) ?></span>
                </div>
                <?php endif; ?>
                <?php if ($item['date_occurred']): ?>
                <div class="detail-meta-row">
                    <span class="detail-meta-label"><i class="fa-regular fa-calendar" style="margin-right:6px;color:#94a3b8;"></i>Date</span>
                    <span><?= date('F j, Y', strtotime($item['date_occurred'])) ?></span>
                </div>
                <?php endif; ?>
                <div class="detail-meta-row">
                    <span class="detail-meta-label"><i class="fa-regular fa-clock" style="margin-right:6px;color:#94a3b8;"></i>Posted</span>
                    <span><?= timeAgo($item['created_at']) ?> &mdash; <?= date('M j, Y', strtotime($item['created_at'])) ?></span>
                </div>
            </div>

            <?php if ($item['admin_note']): ?>
            <div class="alert-custom alert-info">
                <i class="fa-solid fa-shield-halved"></i>
                <div><strong>Admin Note:</strong> <?= htmlspecialchars($item['admin_note']) ?></div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Right sidebar -->
        <div>
            <!-- Reporter info -->
            <div class="card-custom" style="padding:20px;margin-bottom:16px;">
                <h6 style="font-weight:700;color:#374151;margin-bottom:14px;display:flex;align-items:center;gap:7px;"><i class="fa-solid fa-user" style="color:#2563eb;"></i>Reported By</h6>
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                    <div style="width:44px;height:44px;border-radius:50%;background:#eff6ff;display:flex;align-items:center;justify-content:center;font-size:1.1rem;font-weight:700;color:#2563eb;flex-shrink:0;">
                        <?= strtoupper(substr($item['user_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <div style="font-weight:600;color:#0f172a;"><?= htmlspecialchars($item['user_name']) ?></div>
                        <div style="font-size:.82rem;color:#94a3b8;">Campus Student</div>
                    </div>
                </div>
                <?php if (isLoggedIn() && $_SESSION['user_id'] != $item['user_id']): ?>
                    <div style="font-size:.82rem;color:#64748b;padding:10px;background:#f8fafc;border-radius:8px;">
                        <i class="fa-solid fa-envelope" style="margin-right:5px;"></i><?= htmlspecialchars($item['user_email']) ?>
                        <?php if ($item['user_phone']): ?>
                        <br><i class="fa-solid fa-phone" style="margin-right:5px;margin-top:4px;"></i><?= htmlspecialchars($item['user_phone']) ?>
                        <?php endif; ?>
                    </div>
                <?php elseif (!isLoggedIn()): ?>
                    <div style="font-size:.82rem;color:#64748b;background:#f8fafc;padding:10px;border-radius:8px;">
                        <i class="fa-solid fa-lock" style="margin-right:5px;"></i>
                        <a href="<?= SITE_URL ?>/login.php" style="color:#2563eb;">Sign in</a> to see contact info.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Claim box -->
            <?php if ($item['status'] === 'active' && isLoggedIn() && $_SESSION['user_id'] != $item['user_id']): ?>
            <div class="card-custom" style="padding:20px;margin-bottom:16px;">
                <h6 style="font-weight:700;color:#374151;margin-bottom:12px;display:flex;align-items:center;gap:7px;"><i class="fa-solid fa-hand" style="color:#16a34a;"></i>
                    <?= $item['type'] === 'lost' ? 'I Found This Item' : 'This Is Mine' ?>
                </h6>
                <?php if ($claimMsg): ?>
                    <div class="alert-custom alert-success"><i class="fa-solid fa-circle-check"></i><span><?= htmlspecialchars($claimMsg) ?></span></div>
                <?php elseif ($claimErr): ?>
                    <div class="alert-custom alert-danger"><i class="fa-solid fa-circle-xmark"></i><span><?= htmlspecialchars($claimErr) ?></span></div>
                <?php else: ?>
                    <form method="POST">
                        <textarea name="claim_message" class="form-control-custom" rows="3" placeholder="Add a message to help verify your identity or describe the item…" style="margin-bottom:10px;resize:vertical;"></textarea>
                        <button type="submit" name="claim" class="btn-primary-custom" style="width:100%;justify-content:center;">
                            <i class="fa-solid fa-paper-plane"></i>Submit Claim
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            <?php elseif (!isLoggedIn()): ?>
            <div class="card-custom" style="padding:20px;margin-bottom:16px;text-align:center;">
                <i class="fa-solid fa-right-to-bracket" style="font-size:1.8rem;color:#2563eb;margin-bottom:10px;display:block;"></i>
                <p style="color:#64748b;font-size:.9rem;margin-bottom:12px;">Sign in to claim this item or contact the reporter.</p>
                <a href="<?= SITE_URL ?>/login.php" class="btn-primary-custom" style="width:100%;justify-content:center;"><i class="fa-solid fa-right-to-bracket"></i>Sign In</a>
            </div>
            <?php endif; ?>

            <!-- Quick actions -->
            <div class="card-custom" style="padding:16px;">
                <h6 style="font-weight:700;color:#374151;margin-bottom:12px;font-size:.88rem;display:flex;align-items:center;gap:7px;"><i class="fa-solid fa-bolt" style="color:#2563eb;"></i>Quick Actions</h6>
                <a href="<?= SITE_URL ?>/" style="display:flex;align-items:center;gap:10px;padding:9px;border-radius:8px;color:#475569;font-size:.88rem;text-decoration:none;margin-bottom:4px;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background=''">
                    <i class="fa-solid fa-arrow-left" style="color:#94a3b8;width:16px;"></i>Back to Listings
                </a>
                <a href="<?= SITE_URL ?>/?type=<?= $item['type'] ?>" style="display:flex;align-items:center;gap:10px;padding:9px;border-radius:8px;color:#475569;font-size:.88rem;text-decoration:none;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background=''">
                    <i class="fa-solid <?= $item['type']==='lost'?'fa-circle-question':'fa-circle-check' ?>" style="color:#94a3b8;width:16px;"></i>More <?= ucfirst($item['type']) ?> Items
                </a>
            </div>
        </div>
    </div>
</main>
<?php include 'includes/footer.php'; ?>
