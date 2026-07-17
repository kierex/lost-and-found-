<?php
require_once 'config.php';
if (isLoggedIn()) redirect(SITE_URL . '/user/dashboard.php');

$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = sanitize($conn, $_POST['name']       ?? '');
    $email   = sanitize($conn, $_POST['email']      ?? '');
    $sid     = sanitize($conn, $_POST['student_id'] ?? '');
    $phone   = sanitize($conn, $_POST['phone']      ?? '');
    $pass    = $_POST['password']  ?? '';
    $pass2   = $_POST['password2'] ?? '';

    if (!$name || !$email || !$pass || !$pass2) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($pass !== $pass2) {
        $error = 'Passwords do not match.';
    } else {
        $check = $conn->query("SELECT id FROM users WHERE email='$email' LIMIT 1");
        if ($check && $check->num_rows > 0) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $conn->query("INSERT INTO users (name, email, password, student_id, phone) VALUES ('$name','$email','$hash','$sid','$phone')");
            $_SESSION['flash'] = ['type'=>'success','msg'=>'Account created! Please sign in.'];
            redirect(SITE_URL . '/login.php');
        }
    }
}
$pageTitle = 'Create Account';
include 'includes/header.php';
?>
<div class="auth-page">
    <div class="auth-card fade-in-up" style="max-width:500px;">
        <div class="auth-logo">
            <div class="brand-icon"><i class="fa-solid fa-magnifying-glass"></i></div>
            SchoolFind
        </div>
        <p style="text-align:center;color:#64748b;font-size:.9rem;margin-bottom:24px;">Create your student account</p>

        <?php if ($error): ?>
        <div class="alert-custom alert-danger" style="margin-bottom:18px;">
            <i class="fa-solid fa-circle-xmark"></i><span><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="on">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                <div>
                    <label class="form-label-custom">Full Name <span style="color:#dc2626;">*</span></label>
                    <input type="text" name="name" class="form-control-custom" placeholder="Jane Doe" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label-custom">Student ID</label>
                    <input type="text" name="student_id" class="form-control-custom" placeholder="STU-001" value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>">
                </div>
            </div>
            <div style="margin-bottom:14px;">
                <label class="form-label-custom">Email Address <span style="color:#dc2626;">*</span></label>
                <div style="position:relative;">
                    <i class="fa-solid fa-envelope" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.9rem;"></i>
                    <input type="email" name="email" class="form-control-custom" style="padding-left:36px;" placeholder="you@student.edu" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>
            <div style="margin-bottom:14px;">
                <label class="form-label-custom">Phone Number</label>
                <div style="position:relative;">
                    <i class="fa-solid fa-phone" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.9rem;"></i>
                    <input type="tel" name="phone" class="form-control-custom" style="padding-left:36px;" placeholder="555-0100" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px;">
                <div>
                    <label class="form-label-custom">Password <span style="color:#dc2626;">*</span></label>
                    <input type="password" name="password" class="form-control-custom" placeholder="Min. 6 characters" required>
                </div>
                <div>
                    <label class="form-label-custom">Confirm Password <span style="color:#dc2626;">*</span></label>
                    <input type="password" name="password2" class="form-control-custom" placeholder="Repeat password" required>
                </div>
            </div>
            <button type="submit" class="btn-primary-custom" style="width:100%;justify-content:center;padding:11px;">
                <i class="fa-solid fa-user-plus"></i>Create Account
            </button>
        </form>

        <div style="text-align:center;margin-top:18px;">
            <span style="font-size:.88rem;color:#64748b;">Already have an account? </span>
            <a href="<?= SITE_URL ?>/login.php" style="font-size:.88rem;color:#2563eb;font-weight:600;text-decoration:none;">Sign In</a>
        </div>
    </div>
</div>
<script src="<?= SITE_URL ?>/js/script.js"></script>
</body></html>
