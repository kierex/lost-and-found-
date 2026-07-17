<?php
require_once 'config.php';
if (isLoggedIn()) redirect(SITE_URL . '/user/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($conn, $_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($email && $pass) {
        $res = $conn->query("SELECT * FROM users WHERE email='$email' AND status='active' LIMIT 1");
        if ($res && $res->num_rows === 1) {
            $user = $res->fetch_assoc();
            if (password_verify($pass, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email']= $user['email'];
                $_SESSION['flash']     = ['type'=>'success','msg'=>'Welcome back, ' . $user['name'] . '!'];
                redirect(SITE_URL . '/user/dashboard.php');
            }
        }
        $error = 'Invalid email or password. Please try again.';
    } else {
        $error = 'Please fill in all fields.';
    }
}
$pageTitle = 'Sign In';
include 'includes/header.php';
?>
<div class="auth-page">
    <div class="auth-card fade-in-up">
        <!-- Logo -->
        <div class="auth-logo">
            <div class="brand-icon"><i class="fa-solid fa-magnifying-glass"></i></div>
            SchoolFind
        </div>
        <p style="text-align:center;color:#64748b;font-size:.9rem;margin-bottom:28px;">Sign in to your account</p>

        <?php if ($error): ?>
        <div class="alert-custom alert-danger" style="margin-bottom:20px;">
            <i class="fa-solid fa-circle-xmark"></i>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="on">
            <div style="margin-bottom:16px;">
                <label class="form-label-custom">Email Address</label>
                <div style="position:relative;">
                    <i class="fa-solid fa-envelope" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.9rem;"></i>
                    <input type="email" name="email" class="form-control-custom" style="padding-left:36px;" placeholder="you@student.edu" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>
            <div style="margin-bottom:8px;">
                <label class="form-label-custom">Password</label>
                <div style="position:relative;">
                    <i class="fa-solid fa-lock" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.9rem;"></i>
                    <input type="password" name="password" id="pwd" class="form-control-custom" style="padding-left:36px;padding-right:40px;" placeholder="••••••••" required>
                    <button type="button" onclick="var i=document.getElementById('pwd');i.type=i.type==='password'?'text':'password';" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#94a3b8;padding:0;">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>
            <div style="text-align:right;margin-bottom:20px;">
                <a href="#" style="font-size:.85rem;color:#2563eb;text-decoration:none;">Forgot password?</a>
            </div>
            <button type="submit" class="btn-primary-custom" style="width:100%;justify-content:center;padding:11px;">
                <i class="fa-solid fa-right-to-bracket"></i>Sign In
            </button>
        </form>

        <div style="text-align:center;margin-top:20px;">
            <span style="font-size:.88rem;color:#64748b;">Don't have an account? </span>
            <a href="<?= SITE_URL ?>/register.php" style="font-size:.88rem;color:#2563eb;font-weight:600;text-decoration:none;">Create Account</a>
        </div>

        <!-- Demo credentials -->
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;margin-top:20px;font-size:.82rem;color:#64748b;">
            <strong style="color:#374151;"><i class="fa-solid fa-circle-info" style="color:#2563eb;margin-right:5px;"></i>Demo Credentials</strong><br>
            Student: <code>alice@student.edu</code> / <code>password</code><br>
            Admin: <a href="<?= SITE_URL ?>/admin/login.php" style="color:#2563eb;">Admin Login</a> &bull; <code>admin@schoolfind.com</code> / <code>password</code>
        </div>
    </div>
</div>
<script src="<?= SITE_URL ?>/js/script.js"></script>
</body></html>
