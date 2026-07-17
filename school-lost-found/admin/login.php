<?php
require_once '../config.php';
if (isAdminLoggedIn()) redirect(SITE_URL . '/admin/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($conn, $_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($email && $pass) {
        $res = $conn->query("SELECT * FROM admins WHERE email='$email' LIMIT 1");
        if ($res && $res->num_rows === 1) {
            $admin = $res->fetch_assoc();
            if (password_verify($pass, $admin['password'])) {
                $_SESSION['admin_id']   = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                redirect(SITE_URL . '/admin/dashboard.php');
            }
        }
        $error = 'Invalid email or password.';
    } else {
        $error = 'Please fill in all fields.';
    }
}
$pageTitle = 'Admin Login';
include '../includes/header.php';
?>
<div class="auth-page" style="background:linear-gradient(135deg,#0f172a 0%,#1e293b 50%,#0f172a 100%);">
    <div class="auth-card fade-in-up">
        <div class="auth-logo" style="margin-bottom:4px;">
            <div class="brand-icon" style="background:#1e293b;border:1px solid #334155;"><i class="fa-solid fa-shield-halved" style="color:#93c5fd;"></i></div>
            <span style="color:#0f172a;">SchoolFind</span>
        </div>
        <p style="text-align:center;color:#64748b;font-size:.88rem;margin-bottom:6px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;">Administrator Portal</p>
        <p style="text-align:center;color:#94a3b8;font-size:.82rem;margin-bottom:24px;">Restricted access — authorized personnel only</p>

        <?php if ($error): ?>
        <div class="alert-custom alert-danger" style="margin-bottom:18px;">
            <i class="fa-solid fa-circle-xmark"></i><span><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div style="margin-bottom:14px;">
                <label class="form-label-custom">Admin Email</label>
                <div style="position:relative;">
                    <i class="fa-solid fa-user-shield" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.9rem;"></i>
                    <input type="email" name="email" class="form-control-custom" style="padding-left:36px;" placeholder="admin@schoolfind.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>
            <div style="margin-bottom:22px;">
                <label class="form-label-custom">Password</label>
                <div style="position:relative;">
                    <i class="fa-solid fa-lock" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.9rem;"></i>
                    <input type="password" name="password" class="form-control-custom" style="padding-left:36px;" placeholder="••••••••" required>
                </div>
            </div>
            <button type="submit" class="btn-primary-custom" style="width:100%;justify-content:center;padding:11px;background:#1e293b;border:1px solid #334155;">
                <i class="fa-solid fa-right-to-bracket"></i>Sign In as Admin
            </button>
        </form>

        <div style="text-align:center;margin-top:16px;">
            <a href="<?= SITE_URL ?>/login.php" style="font-size:.85rem;color:#94a3b8;text-decoration:none;">
                <i class="fa-solid fa-arrow-left" style="margin-right:4px;"></i>Back to Student Login
            </a>
        </div>
    </div>
</div>
<script src="<?= SITE_URL ?>/js/script.js"></script>
</body></html>
