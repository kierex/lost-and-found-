<?php
/**
 * Admin Settings — change name, email, and password.
 * Password is stored exclusively as a bcrypt hash; no plaintext is ever saved.
 */
require_once '../config.php';
if (!isAdminLoggedIn()) redirect(SITE_URL . '/admin/login.php');

$adminId     = (int)$_SESSION['admin_id'];
$admin       = $conn->query("SELECT * FROM admins WHERE id=$adminId LIMIT 1")->fetch_assoc();
$msg = $err  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* ── Profile update ── */
    if (isset($_POST['update_profile'])) {
        $name  = sanitize($conn, $_POST['name']  ?? '');
        $email = sanitize($conn, $_POST['email'] ?? '');

        if (!$name || !$email) {
            $err = 'Name and email are required.';
        } elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $err = 'Please enter a valid email address.';
        } else {
            // Duplicate email check (exclude self)
            $dup = $conn->query("SELECT id FROM admins WHERE email='$email' AND id != $adminId LIMIT 1");
            if ($dup && $dup->num_rows > 0) {
                $err = 'That email is already in use by another admin account.';
            } else {
                $conn->query("UPDATE admins SET name='$name', email='$email' WHERE id=$adminId");
                $_SESSION['admin_name'] = htmlspecialchars(stripslashes($_POST['name']));
                $admin['name']  = $name;
                $admin['email'] = $email;
                $msg = 'Profile updated successfully.';
            }
        }
    }

    /* ── Password change ── */
    if (isset($_POST['change_password'])) {
        $current  = $_POST['current_password']  ?? '';
        $new      = $_POST['new_password']       ?? '';
        $confirm  = $_POST['confirm_password']   ?? '';

        if (!$current || !$new || !$confirm) {
            $err = 'All password fields are required.';
        } elseif (!password_verify($current, $admin['password'])) {
            $err = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $err = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $err = 'New passwords do not match.';
        } else {
            // Hash with bcrypt (PASSWORD_DEFAULT = bcrypt, cost factor 10+)
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $hash = $conn->real_escape_string($hash);
            $conn->query("UPDATE admins SET password='$hash' WHERE id=$adminId");
            $msg = 'Password changed successfully.';
        }
    }
}

$adminNotifCount = getAdminNotifCount($conn);
$totalPending    = $conn->query("SELECT COUNT(*) AS c FROM items WHERE status='pending'")->fetch_assoc()['c'];
$pageTitle       = 'Admin Settings';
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
        SchoolFind <span style="color:#94a3b8;font-size:.85rem;font-weight:400;margin-left:6px;">/ Settings</span>
    </div>
    <div style="display:flex;align-items:center;gap:12px;">
        <!-- Admin notification bell -->
        <div style="position:relative;">
            <a href="<?= SITE_URL ?>/admin/reports.php" class="btn-sm-icon" title="Admin Notifications" style="width:36px;height:36px;">
                <i class="fa-regular fa-bell"></i>
            </a>
            <?php if ($adminNotifCount > 0): ?>
            <span id="admin-notif-badge" style="position:absolute;top:-4px;right:-4px;background:#dc2626;color:#fff;border-radius:99px;font-size:.62rem;font-weight:700;width:17px;height:17px;display:flex;align-items:center;justify-content:center;"><?= $adminNotifCount ?></span>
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

<div style="display:flex;">
    <!-- Sidebar -->
    <nav class="sidebar admin-sidebar">
        <div class="sidebar-section-label">Navigation</div>
        <a href="<?= SITE_URL ?>/admin/dashboard.php" class="sidebar-link"><i class="fa-solid fa-gauge"></i>Dashboard</a>
        <a href="<?= SITE_URL ?>/admin/items.php" class="sidebar-link"><i class="fa-solid fa-boxes-stacked"></i>Items
            <?php if ($totalPending > 0): ?><span class="badge bg-warning text-dark"><?= $totalPending ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/users.php"   class="sidebar-link"><i class="fa-solid fa-users"></i>Users</a>
        <a href="<?= SITE_URL ?>/admin/reports.php" class="sidebar-link"><i class="fa-solid fa-chart-bar"></i>Reports
            <?php if ($adminNotifCount > 0): ?><span class="badge bg-danger"><?= $adminNotifCount ?></span><?php endif; ?>
        </a>
        <a href="<?= SITE_URL ?>/admin/settings.php" class="sidebar-link active"><i class="fa-solid fa-gear"></i>Settings</a>
        <div class="sidebar-section-label" style="margin-top:16px;">Quick Links</div>
        <a href="<?= SITE_URL ?>/" class="sidebar-link" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i>View Site</a>
    </nav>

    <!-- Main content -->
    <div class="page-with-sidebar">
        <div class="page-header">
            <h2>Admin Settings</h2>
            <p>Manage your account credentials — all passwords are stored as secure hashes</p>
        </div>

        <?php if ($msg): ?>
        <div class="alert-custom alert-success alert-auto-dismiss" style="margin-bottom:20px;">
            <i class="fa-solid fa-circle-check"></i><span><?= htmlspecialchars($msg) ?></span>
        </div>
        <?php endif; ?>
        <?php if ($err): ?>
        <div class="alert-custom alert-danger" style="margin-bottom:20px;">
            <i class="fa-solid fa-circle-xmark"></i><span><?= htmlspecialchars($err) ?></span>
        </div>
        <?php endif; ?>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">

            <!-- Profile card -->
            <div class="form-card">
                <h5 style="font-weight:700;color:#0f172a;margin-bottom:4px;display:flex;align-items:center;gap:8px;">
                    <i class="fa-solid fa-user-shield" style="color:#2563eb;"></i>Profile Information
                </h5>
                <p style="color:#64748b;font-size:.85rem;margin-bottom:20px;">Update your admin name and email address.</p>

                <form method="POST">
                    <div style="margin-bottom:14px;">
                        <label class="form-label-custom">Full Name</label>
                        <div style="position:relative;">
                            <i class="fa-solid fa-user" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;"></i>
                            <input type="text" name="name" class="form-control-custom" style="padding-left:36px;"
                                   value="<?= htmlspecialchars($admin['name']) ?>" required>
                        </div>
                    </div>
                    <div style="margin-bottom:20px;">
                        <label class="form-label-custom">Email Address</label>
                        <div style="position:relative;">
                            <i class="fa-solid fa-envelope" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;"></i>
                            <input type="email" name="email" class="form-control-custom" style="padding-left:36px;"
                                   value="<?= htmlspecialchars($admin['email']) ?>" required>
                        </div>
                        <p style="font-size:.78rem;color:#94a3b8;margin-top:5px;">
                            <i class="fa-solid fa-circle-info" style="margin-right:3px;"></i>
                            Duplicate emails are not allowed. Each admin must have a unique address.
                        </p>
                    </div>
                    <button type="submit" name="update_profile" class="btn-primary-custom">
                        <i class="fa-solid fa-floppy-disk"></i>Save Profile
                    </button>
                </form>
            </div>

            <!-- Password card -->
            <div class="form-card">
                <h5 style="font-weight:700;color:#0f172a;margin-bottom:4px;display:flex;align-items:center;gap:8px;">
                    <i class="fa-solid fa-lock" style="color:#2563eb;"></i>Change Password
                </h5>
                <p style="color:#64748b;font-size:.85rem;margin-bottom:20px;">
                    Your password is stored as a one-way bcrypt hash — it is never saved in plaintext anywhere in the system.
                </p>

                <form method="POST" autocomplete="off">
                    <div style="margin-bottom:14px;">
                        <label class="form-label-custom">Current Password</label>
                        <div style="position:relative;">
                            <i class="fa-solid fa-lock" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;"></i>
                            <input type="password" name="current_password" class="form-control-custom" style="padding-left:36px;" placeholder="••••••••" autocomplete="current-password" required>
                        </div>
                    </div>
                    <div style="margin-bottom:14px;">
                        <label class="form-label-custom">New Password <span style="color:#94a3b8;font-weight:400;">(min. 8 characters)</span></label>
                        <div style="position:relative;">
                            <i class="fa-solid fa-key" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;"></i>
                            <input type="password" name="new_password" id="new_password" class="form-control-custom" style="padding-left:36px;" placeholder="••••••••" autocomplete="new-password" minlength="8" required>
                        </div>
                        <!-- Strength meter -->
                        <div id="strength_bar_wrap" style="height:4px;background:#f1f5f9;border-radius:99px;margin-top:8px;overflow:hidden;">
                            <div id="strength_bar" style="height:100%;width:0;border-radius:99px;transition:width .3s,background .3s;"></div>
                        </div>
                        <div id="strength_label" style="font-size:.75rem;color:#94a3b8;margin-top:3px;"></div>
                    </div>
                    <div style="margin-bottom:20px;">
                        <label class="form-label-custom">Confirm New Password</label>
                        <div style="position:relative;">
                            <i class="fa-solid fa-key" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;"></i>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control-custom" style="padding-left:36px;" placeholder="••••••••" autocomplete="new-password" required>
                        </div>
                        <div id="match_label" style="font-size:.75rem;margin-top:3px;"></div>
                    </div>

                    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 14px;margin-bottom:18px;font-size:.83rem;color:#92400e;display:flex;gap:10px;align-items:flex-start;">
                        <i class="fa-solid fa-triangle-exclamation" style="margin-top:2px;flex-shrink:0;"></i>
                        <span>After changing your password you will remain logged in. Use a strong, unique password — at least 8 characters with a mix of letters, numbers, and symbols.</span>
                    </div>

                    <button type="submit" name="change_password" class="btn-primary-custom" style="background:#1e293b;border:1px solid #334155;">
                        <i class="fa-solid fa-lock"></i>Update Password
                    </button>
                </form>
            </div>
        </div>

        <!-- Security info panel -->
        <div style="margin-top:24px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:20px 24px;display:flex;gap:16px;align-items:flex-start;">
            <i class="fa-solid fa-shield-halved" style="font-size:1.6rem;color:#16a34a;flex-shrink:0;margin-top:2px;"></i>
            <div>
                <div style="font-weight:700;color:#166534;margin-bottom:4px;">Password Security</div>
                <div style="font-size:.88rem;color:#166534;line-height:1.7;">
                    All passwords in SchoolFind are hashed using PHP <strong>password_hash()</strong> with the <strong>bcrypt</strong> algorithm (PASSWORD_DEFAULT).
                    The plaintext password is never stored in the database, any file, or any log. Only the one-way hash is saved.
                    Admin credentials are completely separate from student accounts and share no session data.
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= SITE_URL ?>/js/script.js"></script>
<script>
// Password strength meter
var newPwd = document.getElementById('new_password');
var confirmPwd = document.getElementById('confirm_password');
var bar = document.getElementById('strength_bar');
var lbl = document.getElementById('strength_label');
var matchLbl = document.getElementById('match_label');

if (newPwd) {
    newPwd.addEventListener('input', function () {
        var v = this.value;
        var score = 0;
        if (v.length >= 8)  score++;
        if (/[A-Z]/.test(v)) score++;
        if (/[0-9]/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v)) score++;
        var levels = [
            { pct:'20%', bg:'#dc2626', txt:'Very weak' },
            { pct:'40%', bg:'#f97316', txt:'Weak' },
            { pct:'65%', bg:'#d97706', txt:'Fair' },
            { pct:'85%', bg:'#2563eb', txt:'Good' },
            { pct:'100%',bg:'#16a34a', txt:'Strong' },
        ];
        var l = levels[score] || levels[0];
        bar.style.width = l.pct;
        bar.style.background = l.bg;
        lbl.textContent = l.txt;
        lbl.style.color = l.bg;
    });
}

if (confirmPwd && newPwd) {
    confirmPwd.addEventListener('input', function () {
        if (this.value === '') { matchLbl.textContent = ''; return; }
        if (this.value === newPwd.value) {
            matchLbl.textContent = 'Passwords match';
            matchLbl.style.color = '#16a34a';
        } else {
            matchLbl.textContent = 'Passwords do not match';
            matchLbl.style.color = '#dc2626';
        }
    });
}

// Admin notification polling
if (typeof startNotifPolling === 'function') startNotifPolling('admin');
</script>
</body>
</html>
