<?php
require_once '../config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');
$uid = (int)$_SESSION['user_id'];

$msg = $err = '';
$defaultType = isset($_GET['type']) && $_GET['type'] === 'found' ? 'found' : 'lost';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type  = sanitize($conn, $_POST['type']          ?? 'lost');
    $cat   = (int)($_POST['category_id']             ?? 0);
    $title = sanitize($conn, $_POST['title']         ?? '');
    $desc  = sanitize($conn, $_POST['description']   ?? '');
    $loc   = sanitize($conn, $_POST['location']      ?? '');
    $date  = sanitize($conn, $_POST['date_occurred'] ?? '');

    if (!$title || !$cat) {
        $err = 'Please fill in all required fields.';
    } else {
        $image = '';
        if (!empty($_FILES['item_image']['name'])) {
            $file    = $_FILES['item_image'];
            $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp','gif'];
            if (!in_array($ext, $allowed)) {
                $err = 'Only JPG, PNG, WebP, and GIF images are allowed.';
            } elseif ($file['size'] > MAX_FILE_SIZE) {
                $err = 'Image must be under 5 MB.';
            } else {
                if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
                $image = uniqid('item_') . '.' . $ext;
                move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $image);
            }
        }
        if (!$err) {
            $conn->query(
                "INSERT INTO items (user_id, category_id, type, title, description, location, date_occurred, image, status)
                 VALUES ($uid, $cat, '$type', '$title', '$desc', '$loc', " . ($date ? "'$date'" : 'NULL') . ", '$image', 'pending')"
            );
            $newId = $conn->insert_id;

            // Notify all admins about the new submission
            $reporter = htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8');
            $typeLabel = ucfirst($type);
            notifyAdmin(
                $conn,
                "New {$typeLabel} Item Submitted",
                "{$reporter} reported: " . stripslashes($_POST['title']),
                SITE_URL . '/admin/items.php?action=edit&id=' . $newId
            );

            $_SESSION['flash'] = ['type'=>'success','msg'=>'Your report has been submitted and is pending admin review.'];
            redirect(SITE_URL . '/item.php?id=' . $newId);
        }
    }
}

$cats      = $conn->query("SELECT * FROM categories ORDER BY name");
$pageTitle = 'Report an Item';
include '../includes/header.php';
include '../includes/navbar.php';
?>
<main style="max-width:800px;margin:0 auto;padding:36px 24px;">
    <div class="page-header">
        <h2>Report an Item</h2>
        <p>Fill in the details below to submit your lost or found item report.</p>
    </div>

    <?php if ($err): ?>
    <div class="alert-custom alert-danger" style="margin-bottom:20px;"><i class="fa-solid fa-circle-xmark"></i><span><?= htmlspecialchars($err) ?></span></div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST" enctype="multipart/form-data">

            <!-- Type selector -->
            <div style="margin-bottom:24px;">
                <label class="form-label-custom">Report Type <span style="color:#dc2626;">*</span></label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <label style="cursor:pointer;">
                        <input type="radio" name="type" value="lost" <?= ($defaultType==='lost'?'checked':'') ?> style="display:none;" class="type-radio">
                        <div class="type-card" style="border:2px solid <?= $defaultType==='lost'?'#2563eb':'#e2e8f0' ?>;border-radius:10px;padding:16px;text-align:center;transition:all .15s;background:<?= $defaultType==='lost'?'#eff6ff':'#fff' ?>;">
                            <i class="fa-solid fa-circle-question" style="font-size:1.5rem;color:<?= $defaultType==='lost'?'#2563eb':'#94a3b8' ?>;margin-bottom:8px;display:block;"></i>
                            <div style="font-weight:700;color:#0f172a;">Lost Item</div>
                            <div style="font-size:.78rem;color:#94a3b8;margin-top:3px;">I lost something</div>
                        </div>
                    </label>
                    <label style="cursor:pointer;">
                        <input type="radio" name="type" value="found" <?= ($defaultType==='found'?'checked':'') ?> style="display:none;" class="type-radio">
                        <div class="type-card" style="border:2px solid <?= $defaultType==='found'?'#16a34a':'#e2e8f0' ?>;border-radius:10px;padding:16px;text-align:center;transition:all .15s;background:<?= $defaultType==='found'?'#f0fdf4':'#fff' ?>;">
                            <i class="fa-solid fa-circle-check" style="font-size:1.5rem;color:<?= $defaultType==='found'?'#16a34a':'#94a3b8' ?>;margin-bottom:8px;display:block;"></i>
                            <div style="font-weight:700;color:#0f172a;">Found Item</div>
                            <div style="font-size:.78rem;color:#94a3b8;margin-top:3px;">I found something</div>
                        </div>
                    </label>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
                <div>
                    <label class="form-label-custom">Item Title <span style="color:#dc2626;">*</span></label>
                    <input type="text" name="title" class="form-control-custom" placeholder="e.g. Black MacBook Pro" maxlength="200" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label-custom">Category <span style="color:#dc2626;">*</span></label>
                    <select name="category_id" class="form-select-custom" required>
                        <option value="">-- Select category --</option>
                        <?php while ($c = $cats->fetch_assoc()): ?>
                        <option value="<?= $c['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['name']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:16px;">
                <label class="form-label-custom">Description</label>
                <textarea name="description" class="form-control-custom" rows="4"
                    placeholder="Describe the item — color, brand, size, distinguishing features…"
                    data-maxlen="1000" id="desc_field"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                <div style="text-align:right;font-size:.78rem;color:#94a3b8;margin-top:4px;" id="desc_field_count"></div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
                <div>
                    <label class="form-label-custom">Last Known Location</label>
                    <div style="position:relative;">
                        <i class="fa-solid fa-location-dot" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.9rem;"></i>
                        <input type="text" name="location" class="form-control-custom" style="padding-left:34px;" placeholder="e.g. Library 2nd Floor" value="<?= htmlspecialchars($_POST['location'] ?? '') ?>">
                    </div>
                </div>
                <div>
                    <label class="form-label-custom">Date <?= $defaultType==='lost'?'Lost':'Found' ?></label>
                    <div style="position:relative;">
                        <i class="fa-regular fa-calendar" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.9rem;"></i>
                        <input type="date" name="date_occurred" class="form-control-custom" style="padding-left:34px;" value="<?= htmlspecialchars($_POST['date_occurred'] ?? '') ?>" max="<?= date('Y-m-d') ?>">
                    </div>
                </div>
            </div>

            <!-- Image upload -->
            <div style="margin-bottom:24px;">
                <label class="form-label-custom">Item Photo <span style="color:#94a3b8;font-weight:400;">(optional, max 5 MB)</span></label>
                <div class="upload-box" id="upload_box">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <div style="font-weight:600;color:#374151;margin-bottom:4px;">Drag &amp; drop or click to upload</div>
                    <div style="font-size:.82rem;color:#94a3b8;">JPG, PNG, WebP up to 5 MB</div>
                    <img id="image_preview" src="" alt="" style="display:none;margin-top:12px;max-height:160px;border-radius:8px;object-fit:cover;">
                </div>
                <input type="file" name="item_image" id="item_image" accept="image/*" style="display:none;">
            </div>

            <div style="display:flex;gap:10px;align-items:center;">
                <button type="submit" class="btn-primary-custom">
                    <i class="fa-solid fa-paper-plane"></i>Submit Report
                </button>
                <a href="<?= SITE_URL ?>/user/dashboard.php" class="btn-outline-custom">
                    <i class="fa-solid fa-xmark"></i>Cancel
                </a>
                <span style="font-size:.82rem;color:#94a3b8;margin-left:auto;">
                    <i class="fa-solid fa-clock" style="margin-right:4px;"></i>Reports are reviewed before going live
                </span>
            </div>
        </form>
    </div>
</main>

<script>
// Type card interactive selection
document.querySelectorAll('.type-radio').forEach(function(radio) {
    radio.addEventListener('change', function() {
        document.querySelectorAll('.type-card').forEach(function(card) {
            card.style.borderColor = '#e2e8f0';
            card.style.background  = '#fff';
            card.querySelector('i').style.color = '#94a3b8';
        });
        var card   = this.nextElementSibling;
        var isLost = this.value === 'lost';
        card.style.borderColor = isLost ? '#2563eb' : '#16a34a';
        card.style.background  = isLost ? '#eff6ff' : '#f0fdf4';
        card.querySelector('i').style.color = isLost ? '#2563eb' : '#16a34a';
    });
});
</script>
<?php include '../includes/footer.php'; ?>
