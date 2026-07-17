<?php
require_once '../config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');
$uid  = (int)$_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name  = sanitize($conn, $_POST['name']       ?? '');
        $sid   = sanitize($conn, $_POST['student_id'] ?? '');
        $phone = sanitize($conn, $_POST['phone']      ?? '');
        if (!$name) { $err = 'Name cannot be empty.'; }
        else {
            $conn->query("UPDATE users SET name='$name', student_id='$sid', phone='$phone' WHERE id=$uid");
            $_SESSION['user_name'] = $name;
            $user['name'] = $name; $user['student_id'] = $sid; $user['phone'] = $phone;
            $msg = 'Profile updated successfully.';
        }
    } elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!$current || !$new || !$confirm) {
            $err = 'Please fill in all password fields.';
        } elseif (!password_verify($current, $user['password'])) {
            $err = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $err = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $err = 'New passwords do not match.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $conn->query("UPDATE users SET password='$hash' WHERE id=$uid");
            $msg = 'Password changed successfully.';
        }
    }
}

// Stats for profile
$myTotal    = $conn->query("SELECT COUNT(*) AS c FROM items WHERE user_id=$uid")->fetch_assoc()['c'];
$myResolved = $conn->query("SELECT COUNT(*) AS c FROM items WHERE user_id=$uid AND status IN ('resolved','claimed')")->fetch_assoc()['c'];
$memberSince= date('F Y', strtotime($user['created_at']));

$pageTitle = 'My Profile';
include '../includes/header.php';
include '../includes/navbar.php';
?>
<main style="max-width:800px;margin:0 auto;padding:36px 24px;">
    <div class="page-header">
        <h2>My Profile</h2>
        <p>Update your personal information and account settings</p>
    </div>

    <?php if ($msg): ?>
    <div class="alert-custom alert-success alert-auto-dismiss" style="margin-bottom:20px;"><i class="fa-solid fa-circle-check"></i><span><?= htmlspecialchars($msg) ?></span></div>
    <?php endif; ?>
    <?php if ($err): ?>
    <div class="alert-custom alert-danger" style="margin-bottom:20px;"><i class="fa-solid fa-circle-xmark"></i><span><?= htmlspecialchars($err) ?></span></div>
    <?php endif; ?>

    <!-- Profile card -->
    <div class="card-custom" style="padding:24px;margin-bottom:20px;display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
        <div style="width:80px;height:80px;border-radius:50%;background:#eff6ff;display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:800;color:#2563eb;border:4px solid #bfdbfe;flex-shrink:0;">
            <?= strtoupper(substr($user['name'], 0, 1)) ?>
        </div>
        <div style="flex:1;">
            <h3 style="font-weight:800;color:#0f172a;margin-bottom:4px;"><?= htmlspecialchars($user['name']) ?></h3>
            <div style="color:#64748b;font-size:.9rem;margin-bottom:8px;"><?= htmlspecialchars($user['email']) ?></div>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                <span style="display:inline-flex;align-items:center;gap:5px;background:#f0fdf4;color:#166534;border-radius:99px;padding:4px 12px;font-size:.8rem;font-weight:600;">
                    <i class="fa-solid fa-circle-check"></i>Active Account
                </span>
                <span style="display:inline-flex;align-items:center;gap:5px;background:#f8fafc;color:#475569;border-radius:99px;padding:4px 12px;font-size:.8rem;font-weight:600;">
                    <i class="fa-regular fa-calendar"></i>Member since <?= $memberSince ?>
                </span>
            </div>
        </div>
        <div style="display:flex;gap:16px;text-align:center;">
            <div><div style="font-size:1.5rem;font-weight:800;color:#2563eb;"><?= $myTotal ?></div><div style="font-size:.78rem;color:#94a3b8;">Reports</div></div>
            <div><div style="font-size:1.5rem;font-weight:800;color:#16a34a;"><?= $myResolved ?></div><div style="font-size:.78rem;color:#94a3b8;">Resolved</div></div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <!-- Profile info form -->
        <div class="form-card">
            <h5 style="font-weight:700;color:#0f172a;margin-bottom:20px;display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-user-pen" style="color:#2563eb;"></i>Personal Information</h5>
            <form method="POST">
                <div style="margin-bottom:14px;">
                    <label class="form-label-custom">Full Name <span style="color:#dc2626;">*</span></label>
                    <input type="text" name="name" class="form-control-custom" value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>
                <div style="margin-bottom:14px;">
                    <label class="form-label-custom">Email Address</label>
                    <input type="email" class="form-control-custom" value="<?= htmlspecialchars($user['email']) ?>" disabled style="background:#f8fafc;color:#94a3b8;cursor:not-allowed;">
                    <div style="font-size:.78rem;color:#94a3b8;margin-top:4px;"><i class="fa-solid fa-lock" style="margin-right:3px;"></i>Email cannot be changed</div>
                </div>
                <div style="margin-bottom:14px;">
                    <label class="form-label-custom">Student ID</label>
                    <div style="position:relative;">
                        <i class="fa-solid fa-id-card" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.9rem;"></i>
                        <input type="text" name="student_id" class="form-control-custom" style="padding-left:34px;" placeholder="e.g. STU-001" value="<?= htmlspecialchars($user['student_id'] ?? '') ?>">
                    </div>
                </div>
                <div style="margin-bottom:20px;">
                    <label class="form-label-custom">Phone Number</label>
                    <div style="position:relative;">
                        <i class="fa-solid fa-phone" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.9rem;"></i>
                        <input type="tel" name="phone" class="form-control-custom" style="padding-left:34px;" placeholder="555-0100" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>
                </div>
                <button type="submit" name="update_profile" class="btn-primary-custom">
                    <i class="fa-solid fa-floppy-disk"></i>Save Changes
                </button>
            </form>
        </div>

        <!-- Password form -->
        <div class="form-card">
            <h5 style="font-weight:700;color:#0f172a;margin-bottom:20px;display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-lock" style="color:#2563eb;"></i>Change Password</h5>
            <form method="POST">
                <div style="margin-bottom:14px;">
                    <label class="form-label-custom">Current Password <span style="color:#dc2626;">*</span></label>
                    <input type="password" name="current_password" class="form-control-custom" placeholder="••••••••" required>
                </div>
                <div style="margin-bottom:14px;">
                    <label class="form-label-custom">New Password <span style="color:#dc2626;">*</span></label>
                    <input type="password" name="new_password" class="form-control-custom" placeholder="Min. 6 characters" required>
                </div>
                <div style="margin-bottom:20px;">
                    <label class="form-label-custom">Confirm New Password <span style="color:#dc2626;">*</span></label>
                    <input type="password" name="confirm_password" class="form-control-custom" placeholder="Repeat new password" required>
                </div>
                <div class="alert-custom alert-info" style="margin-bottom:16px;font-size:.82rem;">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Choose a strong password of at least 6 characters.</span>
                </div>
                <button type="submit" name="change_password" class="btn-primary-custom" style="background:#1e293b;">
                    <i class="fa-solid fa-key"></i>Change Password
                </button>
            </form>
        </div>
    </div>

    <!-- Danger zone -->
    <div class="card-custom" style="padding:20px;margin-top:20px;border-color:#fecaca;">
        <h5 style="font-weight:700;color:#dc2626;margin-bottom:8px;display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-triangle-exclamation"></i>Account Actions</h5>
        <p style="color:#64748b;font-size:.88rem;margin-bottom:14px;">These actions affect your account and its data.</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="<?= SITE_URL ?>/user/my_reports.php" class="btn-outline-custom" style="border-color:#e2e8f0;color:#475569;font-size:.88rem;padding:7px 16px;">
                <i class="fa-solid fa-list"></i>View All My Reports
            </a>
            <a href="<?= SITE_URL ?>/logout.php" class="btn-danger-custom" style="padding:8px 16px;">
                <i class="fa-solid fa-right-from-bracket"></i>Sign Out
            </a>
        </div>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
