<?php
// Get unread notification count if logged in
$notifCount = 0;
if (isLoggedIn()) {
    $uid = (int)$_SESSION['user_id'];
    $nRes = $conn->query("SELECT COUNT(*) AS c FROM notifications WHERE user_id=$uid AND is_read=0");
    if ($nRes) $notifCount = $nRes->fetch_assoc()['c'];
}
?>
<nav class="navbar-main">
    <div style="max-width:1200px;margin:0 auto;padding:0 24px;height:100%;display:flex;align-items:center;justify-content:space-between;gap:16px;">
        <!-- Brand -->
        <a href="<?= SITE_URL ?>/" class="navbar-brand-custom">
            <div class="brand-icon"><i class="fa-solid fa-magnifying-glass"></i></div>
            SchoolFind
        </a>

        <!-- Nav links -->
        <div style="display:flex;align-items:center;gap:4px;">
            <a href="<?= SITE_URL ?>/" class="nav-link-custom <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
                <i class="fa-solid fa-house" style="margin-right:5px;"></i>Home
            </a>
            <a href="<?= SITE_URL ?>/index.php?type=lost" class="nav-link-custom">
                <i class="fa-solid fa-circle-question" style="margin-right:5px;"></i>Lost Items
            </a>
            <a href="<?= SITE_URL ?>/index.php?type=found" class="nav-link-custom">
                <i class="fa-solid fa-circle-check" style="margin-right:5px;"></i>Found Items
            </a>
        </div>

        <!-- Right side -->
        <div style="display:flex;align-items:center;gap:10px;">
            <?php if (isLoggedIn()): ?>
                <!-- Notifications -->
                <div style="position:relative;">
                    <a href="<?= SITE_URL ?>/user/dashboard.php" class="btn-sm-icon" title="Notifications">
                        <i class="fa-regular fa-bell"></i>
                    </a>
                    <?php if ($notifCount > 0): ?>
                        <span style="position:absolute;top:-4px;right:-4px;background:#dc2626;color:#fff;border-radius:99px;font-size:.65rem;font-weight:700;width:17px;height:17px;display:flex;align-items:center;justify-content:center;"><?= $notifCount ?></span>
                    <?php endif; ?>
                </div>

                <!-- User menu -->
                <div style="position:relative;" id="user_menu_wrap">
                    <button onclick="document.getElementById('user_dropdown').classList.toggle('open')"
                        style="display:flex;align-items:center;gap:8px;background:#fff;border:1.5px solid #e2e8f0;border-radius:99px;padding:5px 14px 5px 5px;cursor:pointer;">
                        <div style="width:30px;height:30px;border-radius:50%;background:#2563eb;display:flex;align-items:center;justify-content:center;color:#fff;font-size:.85rem;font-weight:700;">
                            <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                        </div>
                        <span style="font-size:.88rem;font-weight:600;color:#374151;max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                        <i class="fa-solid fa-chevron-down" style="font-size:.7rem;color:#94a3b8;"></i>
                    </button>
                    <div id="user_dropdown" style="position:absolute;right:0;top:calc(100% + 8px);background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:8px;min-width:190px;box-shadow:0 8px 32px rgba(0,0,0,.12);z-index:999;display:none;">
                        <a href="<?= SITE_URL ?>/user/dashboard.php" style="display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;color:#374151;font-size:.88rem;text-decoration:none;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background=''">
                            <i class="fa-solid fa-gauge" style="color:#64748b;width:16px;"></i>Dashboard
                        </a>
                        <a href="<?= SITE_URL ?>/user/report.php" style="display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;color:#374151;font-size:.88rem;text-decoration:none;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background=''">
                            <i class="fa-solid fa-plus" style="color:#64748b;width:16px;"></i>Report Item
                        </a>
                        <a href="<?= SITE_URL ?>/user/my_reports.php" style="display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;color:#374151;font-size:.88rem;text-decoration:none;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background=''">
                            <i class="fa-solid fa-list" style="color:#64748b;width:16px;"></i>My Reports
                        </a>
                        <a href="<?= SITE_URL ?>/user/profile.php" style="display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;color:#374151;font-size:.88rem;text-decoration:none;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background=''">
                            <i class="fa-solid fa-user" style="color:#64748b;width:16px;"></i>Profile
                        </a>
                        <hr style="border:none;border-top:1px solid #f1f5f9;margin:6px 0;">
                        <a href="<?= SITE_URL ?>/logout.php" style="display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;color:#dc2626;font-size:.88rem;text-decoration:none;" onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background=''">
                            <i class="fa-solid fa-right-from-bracket" style="width:16px;"></i>Sign Out
                        </a>
                    </div>
                </div>
                <script>
                document.addEventListener('click', function(e){
                    var w = document.getElementById('user_menu_wrap');
                    var d = document.getElementById('user_dropdown');
                    if (w && !w.contains(e.target)) { d.style.display = 'none'; }
                });
                document.getElementById('user_dropdown').addEventListener('click', function(){
                    this.style.display = 'none';
                });
                var dd = document.getElementById('user_dropdown');
                new MutationObserver(function(){
                    dd.style.display = dd.classList.contains('open') ? 'block' : 'none';
                }).observe(dd, {attributes:true});
                </script>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/login.php" class="btn-outline-custom" style="padding:7px 16px;font-size:.9rem;">
                    <i class="fa-solid fa-right-to-bracket"></i>Sign In
                </a>
                <a href="<?= SITE_URL ?>/register.php" class="btn-primary-custom" style="padding:7px 16px;font-size:.9rem;">
                    <i class="fa-solid fa-user-plus"></i>Register
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>
