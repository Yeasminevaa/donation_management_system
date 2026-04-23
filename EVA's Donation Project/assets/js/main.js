/**
 * HopeRelief – Main JavaScript
 * Handles: Donation AJAX, Report AJAX, Toast Notifications,
 *          Real-time campaign updates, Nav scroll, Mobile menu,
 *          Quick amount buttons, Animated counters.
 */
'use strict';

/* ============================================================
   TOAST NOTIFICATION SYSTEM
   ============================================================ */
function showToast(message, type = 'info', duration = 4500) {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }

    const icons = {
        success: 'fa-circle-check',
        error:   'fa-circle-xmark',
        warning: 'fa-triangle-exclamation',
        info:    'fa-circle-info'
    };

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i><span>${message}</span>`;
    container.appendChild(toast);

    const timer = setTimeout(() => removeToast(toast), duration);
    toast.addEventListener('click', () => { clearTimeout(timer); removeToast(toast); });
}

function removeToast(toast) {
    toast.classList.add('toast-hide');
    toast.addEventListener('animationend', () => toast.remove(), { once: true });
    setTimeout(() => toast.remove(), 400);
}

/* ============================================================
   ANIMATED NUMBER COUNTER
   ============================================================ */
function animateCounter(el, target, prefix = '', suffix = '', duration = 1500) {
    const start  = 0;
    const range  = target - start;
    const startTime = performance.now();

    function step(now) {
        const elapsed  = now - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const ease     = 1 - Math.pow(1 - progress, 4); // ease-out-quart
        const current  = Math.round(start + range * ease);
        el.textContent = prefix + current.toLocaleString() + suffix;
        if (progress < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
}

function initCounters() {
    const counters = document.querySelectorAll('[data-counter]');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.dataset.done) {
                entry.target.dataset.done = '1';
                const target = parseFloat(entry.target.dataset.counter);
                const prefix = entry.target.dataset.prefix || '';
                const suffix = entry.target.dataset.suffix || '';
                animateCounter(entry.target, target, prefix, suffix);
            }
        });
    }, { threshold: 0.4 });
    counters.forEach(el => observer.observe(el));
}

/* ============================================================
   NAVBAR: scroll effect + mobile toggle
   ============================================================ */
function initNavbar() {
    const navbar = document.querySelector('.navbar');
    if (navbar) {
        window.addEventListener('scroll', () => {
            navbar.classList.toggle('scrolled', window.scrollY > 40);
        }, { passive: true });
    }

    // Mobile hamburger
    const toggle = document.querySelector('.nav-toggle');
    const navLinks = document.querySelector('.nav-links');
    if (toggle && navLinks) {
        toggle.addEventListener('click', () => {
            toggle.classList.toggle('open');
            navLinks.classList.toggle('open');
        });
        // Close on link click
        navLinks.querySelectorAll('a').forEach(a => {
            a.addEventListener('click', () => {
                toggle.classList.remove('open');
                navLinks.classList.remove('open');
            });
        });
    }

    // Active link highlight
    const current = window.location.pathname.split('/').pop() || 'index.php';
    document.querySelectorAll('.nav-links a').forEach(a => {
        const href = a.getAttribute('href') || '';
        if (href === current || (current === '' && href === 'index.php')) {
            a.classList.add('active');
        }
    });
}

/* ============================================================
   QUICK AMOUNT BUTTONS (campaign.php)
   ============================================================ */
function initQuickAmounts() {
    const btns  = document.querySelectorAll('.quick-amt-btn');
    const input = document.getElementById('donation_amount');
    if (!btns.length || !input) return;

    btns.forEach(btn => {
        btn.addEventListener('click', () => {
            btns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            input.value = btn.dataset.amount;
            // Pulse the input
            input.style.transform = 'scale(1.02)';
            setTimeout(() => { input.style.transform = ''; }, 200);
        });
    });

    // Remove active if user types custom
    input.addEventListener('input', () => {
        btns.forEach(b => b.classList.remove('active'));
    });
}

/* ============================================================
   DONATION FORM — AJAX SUBMIT (campaign.php)
   ============================================================ */
function initDonationForm() {
    const form = document.getElementById('donationForm');
    if (!form) return;

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const btn      = form.querySelector('button[type="submit"]');
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing…';

        const campaign_id    = document.getElementById('campaign_id').value;
        const donor_name     = document.getElementById('donor_name').value.trim();
        const amount         = document.getElementById('donation_amount').value;
        const message        = document.getElementById('donation_message').value.trim();
        const statusDiv      = document.getElementById('donationStatus');

        if (!donor_name || !amount || parseFloat(amount) <= 0) {
            showToast('Please fill all required fields with valid values.', 'warning');
            btn.disabled = false;
            btn.innerHTML = original;
            return;
        }

        const fd = new FormData();
        fd.append('campaign_id', campaign_id);
        fd.append('donor_name',  donor_name);
        fd.append('amount',      amount);
        fd.append('message',     message);

        try {
            const res  = await fetch('api.php?action=donate', { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                showToast('🙏 ' + (data.message || 'Thank you for your generous donation!'), 'success', 5000);
                form.reset();
                document.querySelectorAll('.quick-amt-btn').forEach(b => b.classList.remove('active'));
                if (statusDiv) {
                    statusDiv.innerHTML = `<div class="alert alert-success mt-2"><i class="fas fa-heart"></i> ${data.message}</div>`;
                    setTimeout(() => { statusDiv.innerHTML = ''; }, 5000);
                }
                // Immediately refresh campaign data
                updateCampaignData();
            } else {
                const msg = data.message || 'Something went wrong. Please try again.';
                showToast(msg, 'error');
                if (statusDiv) statusDiv.innerHTML = `<div class="alert alert-danger mt-2"><i class="fas fa-exclamation-circle"></i> ${msg}</div>`;
            }
        } catch (err) {
            showToast('Network error. Please check your connection.', 'error');
            console.error(err);
        }

        btn.disabled = false;
        btn.innerHTML = original;
    });

    // Start periodic auto-refresh (every 7 seconds)
    updateCampaignData();
    window._campaignInterval = setInterval(updateCampaignData, 7000);
}

/* ============================================================
   LIVE CAMPAIGN DATA UPDATE (AJAX)
   ============================================================ */
async function updateCampaignData() {
    const idEl = document.getElementById('campaign_id');
    if (!idEl) return;

    try {
        const res  = await fetch(`api.php?action=get_campaign_data&id=${idEl.value}`);
        const data = await res.json();

        // Progress bar
        const fill = document.getElementById('progressFill');
        if (fill) fill.style.width = Math.min(data.progress, 100) + '%';

        // Percentage badge
        const pctEl = document.getElementById('progressPct');
        if (pctEl) pctEl.textContent = Math.min(data.progress, 100).toFixed(1) + '%';

        // Collected amount
        const amt = document.getElementById('collectedAmount');
        if (amt) amt.innerHTML = data.collected_formatted;

        // Donations list
        const list = document.getElementById('donationsList');
        if (list) list.innerHTML = data.donations_html;

        // Show completion banner if newly complete
        if (data.progress >= 100) {
            const banner = document.getElementById('completionBanner');
            if (banner) banner.style.display = 'flex';
        }
    } catch (err) {
        console.warn('Campaign data fetch failed:', err);
    }
}

/* ============================================================
   FRAUD REPORT FORM
   ============================================================ */
function initReportForm() {
    const reportBtn   = document.getElementById('reportBtn');
    const reportBox   = document.getElementById('reportBox');
    const submitReport = document.getElementById('submitReport');

    if (!reportBtn) return;

    reportBtn.addEventListener('click', () => {
        if (!reportBox) return;
        const isOpen = reportBox.style.display !== 'none';
        reportBox.style.display = isOpen ? 'none' : 'block';
    });

    if (!submitReport) return;
    submitReport.addEventListener('click', async () => {
        const reason      = document.getElementById('reportReason').value.trim();
        const campaign_id = document.getElementById('campaign_id').value;
        const statusEl    = document.getElementById('reportStatus');

        if (!reason) {
            showToast('Please describe the reason for your report.', 'warning');
            return;
        }

        const fd = new FormData();
        fd.append('campaign_id', campaign_id);
        fd.append('reason',      reason);

        try {
            const res  = await fetch('api.php?action=report', { method: 'POST', body: fd });
            const data = await res.json();

            if (data.success) {
                showToast('Report submitted. Our team will review it.', 'success');
                document.getElementById('reportReason').value = '';
                setTimeout(() => {
                    if (reportBox) reportBox.style.display = 'none';
                    if (statusEl) statusEl.innerHTML = '';
                }, 2000);
            } else {
                showToast('Failed to submit report. Please try again.', 'error');
            }
        } catch (err) {
            showToast('Network error.', 'error');
        }
    });
}

/* ============================================================
   PROGRESS BAR ENTRANCE ANIMATION (homepage cards)
   ============================================================ */
function initProgressBars() {
    const fills = document.querySelectorAll('.progress-fill[data-pct]');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && !entry.target.dataset.animated) {
                entry.target.dataset.animated = '1';
                const target = parseFloat(entry.target.dataset.pct);
                entry.target.style.width = '0%';
                requestAnimationFrame(() => {
                    setTimeout(() => {
                        entry.target.style.width = Math.min(target, 100) + '%';
                    }, 100);
                });
            }
        });
    }, { threshold: 0.3 });

    fills.forEach(f => {
        const pct = parseFloat(f.style.width) || 0;
        f.dataset.pct = pct;
        f.style.width = '0%';
        observer.observe(f);
    });
}

/* ============================================================
   ADMIN: Mobile Sidebar Toggle
   ============================================================ */
function initAdminSidebar() {
    const toggle  = document.querySelector('.admin-mobile-toggle');
    const sidebar = document.querySelector('.admin-sidebar');
    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', () => {
        sidebar.classList.toggle('open');
    });
}

/* ============================================================
   ADMIN: Image URL Preview
   ============================================================ */
function initImagePreview() {
    const input   = document.getElementById('imageUrlInput');
    const preview = document.getElementById('imagePreview');
    if (!input || !preview) return;

    function updatePreview() {
        const val = input.value.trim();
        if (val) {
            preview.src = val;
            preview.style.display = 'block';
            preview.onerror = () => { preview.style.display = 'none'; };
        } else {
            preview.style.display = 'none';
        }
    }
    input.addEventListener('input', updatePreview);
    updatePreview();
}

/* ============================================================
   ADMIN: Confirm Delete
   ============================================================ */
function confirmDelete(msg) {
    return window.confirm(msg || 'Are you sure you want to delete this item? This action cannot be undone.');
}

/* ============================================================
   INIT ON DOM READY
   ============================================================ */
document.addEventListener('DOMContentLoaded', function () {
    initNavbar();
    initCounters();
    initProgressBars();
    initQuickAmounts();
    initDonationForm();
    initReportForm();
    initAdminSidebar();
    initImagePreview();
});
