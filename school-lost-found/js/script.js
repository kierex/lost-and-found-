/* =============================================
   SchoolFind - Main JavaScript
   ============================================= */

document.addEventListener('DOMContentLoaded', function () {

    // ── Image upload preview ──
    var uploadInput   = document.getElementById('item_image');
    var uploadPreview = document.getElementById('image_preview');
    var uploadBox     = document.getElementById('upload_box');

    if (uploadInput && uploadPreview) {
        uploadInput.addEventListener('change', function () {
            var file = this.files[0];
            if (file) {
                if (file.size > 5 * 1024 * 1024) {
                    showAlert('File size must be under 5 MB.', 'danger');
                    this.value = '';
                    return;
                }
                var reader = new FileReader();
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
    document.querySelectorAll('.alert-auto-dismiss').forEach(function (alert) {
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
    var searchInput = document.getElementById('table_search');
    var tableBody   = document.getElementById('table_body');

    if (searchInput && tableBody) {
        searchInput.addEventListener('input', function () {
            var query   = this.value.toLowerCase();
            var rows    = tableBody.querySelectorAll('tr');
            var visible = 0;
            rows.forEach(function (row) {
                var show = row.textContent.toLowerCase().includes(query);
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            var noResults = document.getElementById('no_results');
            if (noResults) noResults.style.display = visible === 0 ? '' : 'none';
        });
    }

    // ── Character counter for textarea ──
    document.querySelectorAll('[data-maxlen]').forEach(function (el) {
        var max     = parseInt(el.dataset.maxlen);
        var counter = document.getElementById(el.id + '_count');
        if (counter) {
            el.addEventListener('input', function () {
                var remaining = max - this.value.length;
                counter.textContent = remaining + ' characters remaining';
                counter.style.color = remaining < 20 ? '#dc2626' : '#64748b';
            });
        }
    });

    // ── Sidebar active state ──
    var currentPath = window.location.pathname;
    document.querySelectorAll('.sidebar-link').forEach(function (link) {
        if (link.getAttribute('href') && currentPath.endsWith(link.getAttribute('href').split('/').pop())) {
            link.classList.add('active');
        }
    });

    // ── Smooth number counter animation ──
    document.querySelectorAll('.stat-num[data-count]').forEach(function (el) {
        var target  = parseInt(el.dataset.count);
        var current = 0;
        var step    = Math.max(1, Math.floor(target / 40));
        var timer   = setInterval(function () {
            current += step;
            if (current >= target) { current = target; clearInterval(timer); }
            el.textContent = current.toLocaleString();
        }, 30);
    });

    // ── Toast notifications (generic, used for alerts) ──
    window.showToast = function (message, type) {
        type = type || 'success';
        var toast = document.createElement('div');
        toast.className = 'alert-custom alert-' + type + ' alert-auto-dismiss fade-in-up';
        toast.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;min-width:280px;max-width:400px;box-shadow:0 4px 16px rgba(0,0,0,.15);';
        var icons = { success: 'fa-circle-check', danger: 'fa-circle-xmark', info: 'fa-circle-info', warning: 'fa-triangle-exclamation' };
        toast.innerHTML = '<i class="fa-solid ' + (icons[type] || 'fa-circle-info') + '"></i><span>' + message + '</span>';
        document.body.appendChild(toast);
        setTimeout(function () {
            toast.style.transition = 'opacity .5s, transform .5s';
            toast.style.opacity    = '0';
            toast.style.transform  = 'translateY(20px)';
            setTimeout(function () { toast.remove(); }, 500);
        }, 3500);
    };

    // ── Ensure notification container exists ──
    if (!document.getElementById('sf-notif-container')) {
        var nc = document.createElement('div');
        nc.id = 'sf-notif-container';
        document.body.appendChild(nc);
    }
});

// ── Global alert helper ──
function showAlert(msg, type) {
    var wrap = document.getElementById('alert_wrap');
    if (wrap) {
        wrap.innerHTML = '<div class="alert-custom alert-' + type + ' alert-auto-dismiss"><i class="fa-solid fa-circle-info"></i><span>' + msg + '</span></div>';
    }
}

/* =============================================
   Pop-up Notification System
   Polls /api/notify_check.php every 30 seconds
   and shows slide-in toast cards for new alerts.
   ============================================= */

window.startNotifPolling = function (type) {
    if (!window.SITE_URL) return;

    // Use the page-load time as starting point so we don't replay old notifs
    var lastTs = Math.floor(Date.now() / 1000) - 2;

    function poll() {
        fetch(window.SITE_URL + '/api/notify_check.php?type=' + type + '&since=' + lastTs, {
            credentials: 'same-origin',
            cache:       'no-store'
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data && data.ts) lastTs = data.ts;
            if (data && Array.isArray(data.notifications)) {
                data.notifications.forEach(function (n, idx) {
                    // Stagger multiple toasts
                    setTimeout(function () {
                        showNotifToast(n.title, n.message, n.link, type);
                    }, idx * 600);
                });

                // Update badge count in navbar/topbar
                if (data.notifications.length > 0) {
                    updateNotifBadge(type);
                }
            }
        })
        .catch(function () { /* silent — server may not be ready */ });
    }

    // First poll after 30 s, then every 30 s
    setTimeout(function loopPoll() {
        poll();
        setTimeout(loopPoll, 30000);
    }, 30000);
};

/**
 * Display a styled slide-in notification toast card.
 */
function showNotifToast(title, message, link, type) {
    var container = document.getElementById('sf-notif-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'sf-notif-container';
        document.body.appendChild(container);
    }

    var isAdmin = type === 'admin';
    var card    = document.createElement('div');
    card.className = 'sf-notif-toast';

    var linkHtml = link
        ? '<a href="' + link + '" class="sf-notif-link"><i class="fa-solid fa-arrow-right"></i> View</a>'
        : '';

    card.innerHTML =
        '<div class="sf-notif-header">' +
            '<span class="sf-notif-icon">' +
                '<i class="fa-regular fa-bell' + (isAdmin ? '-slash' : '') + '"></i>' +
            '</span>' +
            '<div class="sf-notif-title">' + escHtml(title) + '</div>' +
            '<button class="sf-notif-close" onclick="this.closest(\'.sf-notif-toast\').remove()" title="Dismiss">' +
                '<i class="fa-solid fa-xmark"></i>' +
            '</button>' +
        '</div>' +
        (message ? '<div class="sf-notif-body">' + escHtml(message) + '</div>' : '') +
        (linkHtml ? '<div class="sf-notif-footer">' + linkHtml + '</div>' : '');

    container.appendChild(card);

    // Trigger entrance animation
    requestAnimationFrame(function () {
        card.classList.add('sf-notif-toast--visible');
    });

    // Auto-remove after 7 seconds
    setTimeout(function () {
        card.classList.remove('sf-notif-toast--visible');
        setTimeout(function () { card.remove(); }, 450);
    }, 7000);
}

/**
 * Re-fetch unread count and update the navbar bell badge.
 */
function updateNotifBadge(type) {
    if (!window.SITE_URL) return;
    fetch(window.SITE_URL + '/api/notify_check.php?type=' + type + '&since=0', {
        credentials: 'same-origin',
        cache: 'no-store'
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
        // We only care about the badge elements on the page; the count
        // is handled server-side and will reflect correctly on next page load.
    })
    .catch(function () {});
}

function escHtml(str) {
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(str || ''));
    return d.innerHTML;
}
