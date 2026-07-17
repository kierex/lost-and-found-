<footer>
    <div style="max-width:1200px;margin:0 auto;padding:0 24px;">
        <div style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:32px;">
            <div>
                <div class="footer-brand" style="display:flex;align-items:center;gap:.5rem;margin-bottom:12px;">
                    <div class="brand-icon" style="background:#2563eb;"><i class="fa-solid fa-magnifying-glass"></i></div>
                    SchoolFind
                </div>
                <p style="font-size:.9rem;line-height:1.7;color:#64748b;">
                    A centralized portal to help students and staff report, search, and reclaim lost items across campus.
                </p>
                <div style="display:flex;gap:10px;margin-top:16px;">
                    <a href="#" style="width:34px;height:34px;border-radius:8px;background:#1e293b;display:flex;align-items:center;justify-content:center;color:#94a3b8;" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#" style="width:34px;height:34px;border-radius:8px;background:#1e293b;display:flex;align-items:center;justify-content:center;color:#94a3b8;" aria-label="Twitter"><i class="fa-brands fa-x-twitter"></i></a>
                    <a href="#" style="width:34px;height:34px;border-radius:8px;background:#1e293b;display:flex;align-items:center;justify-content:center;color:#94a3b8;" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                </div>
            </div>
            <div>
                <h6 style="color:#e2e8f0;font-weight:700;margin-bottom:14px;font-size:.9rem;">Quick Links</h6>
                <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:8px;">
                    <li><a href="<?= SITE_URL ?>/">Home</a></li>
                    <li><a href="<?= SITE_URL ?>/index.php?type=lost">Lost Items</a></li>
                    <li><a href="<?= SITE_URL ?>/index.php?type=found">Found Items</a></li>
                    <li><a href="<?= SITE_URL ?>/register.php">Register</a></li>
                </ul>
            </div>
            <div>
                <h6 style="color:#e2e8f0;font-weight:700;margin-bottom:14px;font-size:.9rem;">Student</h6>
                <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:8px;">
                    <li><a href="<?= SITE_URL ?>/user/dashboard.php">Dashboard</a></li>
                    <li><a href="<?= SITE_URL ?>/user/report.php">Report Item</a></li>
                    <li><a href="<?= SITE_URL ?>/user/my_reports.php">My Reports</a></li>
                    <li><a href="<?= SITE_URL ?>/user/profile.php">Profile</a></li>
                </ul>
            </div>
            <div>
                <h6 style="color:#e2e8f0;font-weight:700;margin-bottom:14px;font-size:.9rem;">Contact</h6>
                <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:10px;font-size:.9rem;">
                    <li style="display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-location-dot" style="color:#475569;width:14px;"></i> Student Services, Main Building</li>
                    <li style="display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-phone" style="color:#475569;width:14px;"></i> (555) 000-1234</li>
                    <li style="display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-envelope" style="color:#475569;width:14px;"></i> lostandfound@school.edu</li>
                    <li style="display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-clock" style="color:#475569;width:14px;"></i> Mon&ndash;Fri, 8am&ndash;5pm</li>
                </ul>
            </div>
        </div>

        <hr class="footer-divider">

        <!-- Bottom row -->
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;font-size:.82rem;">
            <span>&copy; <?= date('Y') ?> SchoolFind. All rights reserved.</span>

            <!-- Developer credit -->
            <div style="display:flex;align-items:center;gap:8px;background:rgba(255,255,255,.05);border:1px solid #1e293b;border-radius:99px;padding:5px 14px;">
                <i class="fa-solid fa-code" style="color:#60a5fa;font-size:.8rem;"></i>
                <span style="color:#94a3b8;">Developed by</span>
                <strong style="color:#e2e8f0;font-weight:700;letter-spacing:.01em;">Vernie Esgana</strong>
                <span style="color:#475569;">|</span>
                <span style="color:#60a5fa;font-weight:600;">BSIT 3 NORTH</span>
            </div>

            <div style="display:flex;gap:16px;">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Use</a>
                <a href="<?= SITE_URL ?>/admin/login.php" style="color:#475569;">Admin</a>
            </div>
        </div>
    </div>
</footer>

<!-- JS -->
<script src="<?= SITE_URL ?>/js/script.js"></script>
<?= isset($extraScripts) ? $extraScripts : '' ?>

<!-- Notification polling: start for logged-in students -->
<?php if (isLoggedIn()): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof startNotifPolling === 'function') startNotifPolling('user');
});
</script>
<?php endif; ?>

</body>
</html>
