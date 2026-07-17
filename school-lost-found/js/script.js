/* =============================================
   SchoolFind - Main JavaScript
   ============================================= */

document.addEventListener('DOMContentLoaded', function () {

    // ── Image upload preview ──
    const uploadInput = document.getElementById('item_image');
    const uploadPreview = document.getElementById('image_preview');
    const uploadBox = document.getElementById('upload_box');

    if (uploadInput && uploadPreview) {
        uploadInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                if (file.size > 5 * 1024 * 1024) {
                    showAlert('File size must be under 5 MB.', 'danger');
                    this.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function (e) {
                    uploadPreview.src = e.target.result;
                    uploadPreview.style.display = 'block';
                    if (uploadBox) uploadBox.style.borderColor = '#2563eb';
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // ── Click upload box to trigger file input ──
    if (uploadBox && uploadInput) {
        uploadBox.addEventListener('click', function () { uploadInput.click(); });
        uploadBox.addEventListener('dragover', function (e) {
            e.preventDefault();
            this.style.borderColor = '#2563eb';
            this.style.background  = '#eff6ff';
        });
        uploadBox.addEventListener('dragleave', function () {
            this.style.borderColor = '#cbd5e1';
            this.style.background  = '';
        });
        uploadBox.addEventListener('drop', function (e) {
            e.preventDefault();
            this.style.borderColor = '#cbd5e1';
            this.style.background  = '';
            if (e.dataTransfer.files.length) {
                uploadInput.files = e.dataTransfer.files;
                uploadInput.dispatchEvent(new Event('change'));
            }
        });
    }

    // ── Auto-dismiss alerts ──
    const alerts = document.querySelectorAll('.alert-auto-dismiss');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity .5s';
            alert.style.opacity    = '0';
            setTimeout(function () { alert.remove(); }, 500);
        }, 4000);
    });

    // ── Confirm delete dialogs ──
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(this.dataset.confirm || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    // ── Search filter (client-side table filter) ──
    const searchInput = document.getElementById('table_search');
    const tableBody   = document.getElementById('table_body');

    if (searchInput && tableBody) {
        searchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase();
            const rows  = tableBody.querySelectorAll('tr');
            let visible = 0;
            rows.forEach(function (row) {
                const text = row.textContent.toLowerCase();
                const show = text.includes(query);
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            const noResults = document.getElementById('no_results');
            if (noResults) noResults.style.display = visible === 0 ? '' : 'none';
        });
    }

    // ── Character counter for textarea ──
    document.querySelectorAll('[data-maxlen]').forEach(function (el) {
        const max     = parseInt(el.dataset.maxlen);
        const counter = document.getElementById(el.id + '_count');
        if (counter) {
            el.addEventListener('input', function () {
                const remaining = max - this.value.length;
                counter.textContent = remaining + ' characters remaining';
                counter.style.color = remaining < 20 ? '#dc2626' : '#64748b';
            });
        }
    });

    // ── Sidebar active state ──
    const currentPath = window.location.pathname;
    document.querySelectorAll('.sidebar-link').forEach(function (link) {
        if (link.getAttribute('href') && currentPath.endsWith(link.getAttribute('href').split('/').pop())) {
            link.classList.add('active');
        }
    });

    // ── Smooth number counter animation ──
    document.querySelectorAll('.stat-num[data-count]').forEach(function (el) {
        const target = parseInt(el.dataset.count);
        let current  = 0;
        const step   = Math.max(1, Math.floor(target / 40));
        const timer  = setInterval(function () {
            current += step;
            if (current >= target) { current = target; clearInterval(timer); }
            el.textContent = current.toLocaleString();
        }, 30);
    });

    // ── Toast notifications ──
    window.showToast = function (message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = 'alert-custom alert-' + type + ' alert-auto-dismiss fade-in-up';
        toast.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;min-width:280px;max-width:400px;box-shadow:0 4px 16px rgba(0,0,0,.15);';
        const icons = { success: 'fa-circle-check', danger: 'fa-circle-xmark', info: 'fa-circle-info', warning: 'fa-triangle-exclamation' };
        toast.innerHTML = '<i class="fa-solid ' + (icons[type] || 'fa-circle-info') + '"></i><span>' + message + '</span>';
        document.body.appendChild(toast);
        setTimeout(function () {
            toast.style.transition = 'opacity .5s, transform .5s';
            toast.style.opacity    = '0';
            toast.style.transform  = 'translateY(20px)';
            setTimeout(function () { toast.remove(); }, 500);
        }, 3500);
    };
});

// ── Global helper ──
function showAlert(msg, type) {
    const wrap = document.getElementById('alert_wrap');
    if (wrap) {
        wrap.innerHTML = '<div class="alert-custom alert-' + type + ' alert-auto-dismiss"><i class="fa-solid fa-circle-info"></i><span>' + msg + '</span></div>';
    }
}
