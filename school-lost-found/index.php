<?php
require_once 'config.php';
$pageTitle = 'Browse Items';

// Filters
$type     = isset($_GET['type'])     ? sanitize($conn, $_GET['type'])     : '';
$cat      = isset($_GET['cat'])      ? (int)$_GET['cat']                  : 0;
$search   = isset($_GET['search'])   ? sanitize($conn, $_GET['search'])   : '';
$sort     = isset($_GET['sort'])     ? sanitize($conn, $_GET['sort'])      : 'newest';

// Build WHERE
$where = ["i.status IN ('active','claimed','resolved')"];
if ($type === 'lost')  $where[] = "i.type='lost'";
if ($type === 'found') $where[] = "i.type='found'";
if ($cat > 0)          $where[] = "i.category_id=$cat";
if ($search !== '')    $where[] = "(i.title LIKE '%$search%' OR i.description LIKE '%$search%' OR i.location LIKE '%$search%')";

$orderMap = [
    'newest' => 'i.created_at DESC',
    'oldest' => 'i.created_at ASC',
    'az'     => 'i.title ASC',
    'za'     => 'i.title DESC',
];
$order = $orderMap[$sort] ?? 'i.created_at DESC';

$whereStr = implode(' AND ', $where);
$sql   = "SELECT i.*, c.name AS cat_name, c.icon AS cat_icon, u.name AS user_name
          FROM items i
          JOIN categories c ON c.id = i.category_id
          JOIN users u ON u.id = i.user_id
          WHERE $whereStr
          ORDER BY $order";
$items = $conn->query($sql);

// Categories for chips
$cats = $conn->query("SELECT * FROM categories ORDER BY name");

// Stats
$statLost    = $conn->query("SELECT COUNT(*) AS c FROM items WHERE status='active' AND type='lost'")->fetch_assoc()['c'];
$statFound   = $conn->query("SELECT COUNT(*) AS c FROM items WHERE status='active' AND type='found'")->fetch_assoc()['c'];
$statResolved= $conn->query("SELECT COUNT(*) AS c FROM items WHERE status='resolved' OR status='claimed'")->fetch_assoc()['c'];

include 'includes/header.php';
include 'includes/navbar.php';
?>

<!-- Hero -->
<section class="hero text-white">
    <div style="max-width:1200px;margin:0 auto;padding:0 24px;position:relative;z-index:1;">
        <div style="max-width:640px;">
            <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.12);border-radius:99px;padding:6px 14px;font-size:.82rem;font-weight:600;margin-bottom:16px;border:1px solid rgba(255,255,255,.2);">
                <i class="fa-solid fa-school"></i> Campus Lost &amp; Found Portal
            </div>
            <h1>Find What You've Lost,<br>Return What You've Found</h1>
            <p>Browse all reported items, claim your belongings, or submit a new report instantly.</p>

            <!-- Search bar -->
            <form method="GET" action="">
                <div class="hero-search">
                    <i class="fa-solid fa-magnifying-glass" style="color:#94a3b8;font-size:1rem;"></i>
                    <input type="text" name="search" placeholder="Search by item name, location, description…" value="<?= htmlspecialchars($search) ?>" autocomplete="off">
                    <button type="submit" class="btn-primary-custom" style="padding:9px 20px;border-radius:8px;white-space:nowrap;">
                        Search
                    </button>
                </div>
            </form>

            <!-- Stats -->
            <div class="hero-stats">
                <div class="hero-stat">
                    <div class="hero-stat-num"><?= $statLost ?></div>
                    <div class="hero-stat-lbl">Lost Items</div>
                </div>
                <div class="hero-stat">
                    <div class="hero-stat-num"><?= $statFound ?></div>
                    <div class="hero-stat-lbl">Found Items</div>
                </div>
                <div class="hero-stat">
                    <div class="hero-stat-num"><?= $statResolved ?></div>
                    <div class="hero-stat-lbl">Items Resolved</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Main content -->
<main style="max-width:1200px;margin:0 auto;padding:36px 24px;">

    <?php if (isset($_SESSION['flash'])): ?>
        <div class="alert-custom alert-<?= $_SESSION['flash']['type'] ?> alert-auto-dismiss fade-in-up" style="margin-bottom:20px;">
            <i class="fa-solid fa-circle-info"></i>
            <span><?= htmlspecialchars($_SESSION['flash']['msg']) ?></span>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <!-- Filter bar -->
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:20px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <a href="<?= SITE_URL ?>/" class="cat-chip <?= $type==='' && $cat===0 ? 'active' : '' ?>">
                <i class="fa-solid fa-border-all"></i>All Items
            </a>
            <a href="?type=lost<?= $cat ? "&cat=$cat" : '' ?>" class="cat-chip <?= $type==='lost' ? 'active' : '' ?>">
                <i class="fa-solid fa-circle-question"></i>Lost
            </a>
            <a href="?type=found<?= $cat ? "&cat=$cat" : '' ?>" class="cat-chip <?= $type==='found' ? 'active' : '' ?>">
                <i class="fa-solid fa-circle-check"></i>Found
            </a>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:.85rem;color:#64748b;white-space:nowrap;">Sort by:</span>
            <form method="GET" style="display:flex;gap:8px;align-items:center;">
                <?php if ($type)   echo "<input type='hidden' name='type' value='$type'>"; ?>
                <?php if ($cat)    echo "<input type='hidden' name='cat' value='$cat'>"; ?>
                <?php if ($search) echo "<input type='hidden' name='search' value='" . htmlspecialchars($search) . "'>"; ?>
                <select name="sort" class="form-select-custom" style="width:auto;padding:7px 12px;font-size:.88rem;" onchange="this.form.submit()">
                    <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest First</option>
                    <option value="oldest" <?= $sort==='oldest'?'selected':'' ?>>Oldest First</option>
                    <option value="az"     <?= $sort==='az'    ?'selected':'' ?>>A – Z</option>
                    <option value="za"     <?= $sort==='za'    ?'selected':'' ?>>Z – A</option>
                </select>
            </form>
            <?php if (isLoggedIn()): ?>
            <a href="<?= SITE_URL ?>/user/report.php" class="btn-primary-custom" style="padding:7px 16px;font-size:.88rem;">
                <i class="fa-solid fa-plus"></i>Report Item
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Category chips -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px;">
        <?php $cats->data_seek(0); while ($c = $cats->fetch_assoc()): ?>
        <a href="?<?= $type?"type=$type&":'' ?>cat=<?= $c['id'] ?><?= $search?"&search=".urlencode($search):'' ?>" class="cat-chip <?= $cat === (int)$c['id'] ? 'active' : '' ?>" style="font-size:.82rem;padding:5px 12px;">
            <i class="fa-solid <?= htmlspecialchars($c['icon']) ?>"></i><?= htmlspecialchars($c['name']) ?>
        </a>
        <?php endwhile; ?>
        <?php if ($cat > 0): ?>
            <a href="?<?= $type?"type=$type":'' ?><?= $search?"&search=".urlencode($search):'' ?>" class="cat-chip" style="font-size:.82rem;padding:5px 12px;color:#dc2626;border-color:#fecaca;">
                <i class="fa-solid fa-xmark"></i>Clear Filter
            </a>
        <?php endif; ?>
    </div>

    <!-- Items grid -->
    <?php if ($items && $items->num_rows > 0): ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px;">
            <?php while ($item = $items->fetch_assoc()): ?>
            <a href="<?= SITE_URL ?>/item.php?id=<?= $item['id'] ?>" class="card-custom" style="text-decoration:none;display:block;color:inherit;">
                <!-- Image -->
                <?php if ($item['image'] && file_exists(UPLOAD_DIR . $item['image'])): ?>
                    <img src="<?= UPLOAD_URL . htmlspecialchars($item['image']) ?>" alt="" class="item-card-img">
                <?php else: ?>
                    <div class="item-card-img-placeholder">
                        <i class="fa-solid <?= htmlspecialchars($item['cat_icon']) ?>"></i>
                    </div>
                <?php endif; ?>

                <div class="item-card-body">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                        <?= getStatusBadge($item['type']) ?>
                        <span style="font-size:.75rem;color:#94a3b8;"><?= timeAgo($item['created_at']) ?></span>
                    </div>
                    <div class="item-card-title"><?= htmlspecialchars($item['title']) ?></div>
                    <div class="item-card-meta" style="margin-bottom:6px;">
                        <i class="fa-solid fa-tag" style="font-size:.75rem;color:#94a3b8;"></i>
                        <span><?= htmlspecialchars($item['cat_name']) ?></span>
                    </div>
                    <?php if ($item['location']): ?>
                    <div class="item-card-meta">
                        <i class="fa-solid fa-location-dot" style="font-size:.75rem;color:#94a3b8;"></i>
                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($item['location']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($item['status'] === 'claimed' || $item['status'] === 'resolved'): ?>
                        <div style="margin-top:8px;"><?= getStatusBadge($item['status']) ?></div>
                    <?php endif; ?>
                </div>
            </a>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fa-solid fa-box-open"></i>
            <h5>No Items Found</h5>
            <p>No items match your current search or filter.</p>
            <?php if (isLoggedIn()): ?>
                <a href="<?= SITE_URL ?>/user/report.php" class="btn-primary-custom" style="margin-top:12px;">
                    <i class="fa-solid fa-plus"></i>Report an Item
                </a>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/login.php" class="btn-primary-custom" style="margin-top:12px;">
                    <i class="fa-solid fa-right-to-bracket"></i>Sign In to Report
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</main>

<?php include 'includes/footer.php'; ?>
