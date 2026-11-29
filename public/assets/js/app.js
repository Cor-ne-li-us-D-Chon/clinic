/**
 * Clinic Management System — Main JavaScript (Modernized)
 */

document.addEventListener('DOMContentLoaded', function () {

    // ─── Sidebar Toggle (mobile) ───────────────────────────────────────────

    const sidebar  = document.getElementById('sidebar');
    const openBtn  = document.getElementById('sidebar-open-btn');
    const closeBtn = document.getElementById('sidebar-toggle-btn');
    const overlay  = document.getElementById('sidebar-overlay');

    function openSidebar() {
        sidebar && sidebar.classList.add('mobile-open');
        overlay && overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        sidebar && sidebar.classList.remove('mobile-open');
        overlay && overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    openBtn  && openBtn.addEventListener('click', openSidebar);
    closeBtn && closeBtn.addEventListener('click', closeSidebar);
    overlay  && overlay.addEventListener('click', closeSidebar);

    // Close on ESC
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeSidebar();
    });

    // ─── Sidebar Collapse (desktop) ───────────────────────────────────────

    const collapseBtn = document.getElementById('sidebar-collapse-btn');
    if (collapseBtn && sidebar) {
        collapseBtn.addEventListener('click', function () {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('sidebar_collapsed',
                sidebar.classList.contains('collapsed') ? '1' : '0'
            );
        });
    }

    // Restore collapsed state
    if (sidebar && localStorage.getItem('sidebar_collapsed') === '1') {
        sidebar.classList.add('collapsed');
    }

    // ─── Animate Page Elements on Load ────────────────────────────────────

    // Stat cards
    document.querySelectorAll('.stat-card').forEach(function (card, i) {
        card.style.animationDelay = (i * 0.06) + 's';
        card.classList.add('animate-fadeInUp');
    });

    // Cards in main content (excluding stat cards)
    document.querySelectorAll('.content-area .card:not(.stat-card)').forEach(function (card, i) {
        card.style.animationDelay = (i * 0.04 + 0.1) + 's';
        card.classList.add('animate-fadeInUp');
    });

    // ─── Auto-dismiss Alerts ──────────────────────────────────────────────

    document.querySelectorAll('.alert:not(.alert-permanent)').forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert && bsAlert.close();
        }, 5000);
    });

    // ─── CSRF Token for AJAX ──────────────────────────────────────────────

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    // Attach CSRF token to all non-GET fetch requests
    const originalFetch = window.fetch;
    window.fetch = function (url, options = {}) {
        if (!options.method || options.method.toUpperCase() === 'GET') {
            return originalFetch(url, options);
        }
        options.headers = options.headers || {};
        if (!(options.headers instanceof Headers)) {
            options.headers['X-CSRF-TOKEN'] = csrfToken;
        }
        return originalFetch(url, options);
    };

    // ─── Global AJAX Helper ───────────────────────────────────────────────

    window.clinicRequest = async function (url, method = 'POST', data = {}) {
        const body    = data instanceof FormData ? data : JSON.stringify(data);
        const headers = data instanceof FormData
            ? { 'X-CSRF-TOKEN': csrfToken }
            : { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken };

        const res = await fetch(url, {
            method,
            headers,
            body: method !== 'GET' ? body : undefined,
        });

        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            throw err;
        }
        return res.json();
    };


    // ─── Confirm Delete ───────────────────────────────────────────────────

    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const msg = this.dataset.confirm || 'Are you sure you want to proceed?';
            if (!confirm(msg)) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });

    // Delete via hidden form
    document.querySelectorAll('[data-delete-form]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const msg = this.dataset.confirm || 'Are you sure you want to delete this record?';
            if (confirm(msg)) {
                const form = document.getElementById(this.dataset.deleteForm);
                if (form) form.submit();
            }
        });
    });

    // ─── Global Search ────────────────────────────────────────────────────

    const searchInput   = document.getElementById('global-search');
    const searchResults = document.getElementById('global-search-results');
    let searchTimer;

    if (searchInput && searchResults) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            const query = this.value.trim();

            if (query.length < 2) {
                searchResults.classList.add('d-none');
                return;
            }

            searchTimer = setTimeout(async function () {
                try {
                    const res = await fetch(
                        APP.baseUrl + '/patients/search?q=' + encodeURIComponent(query) + '&ajax=1',
                        { headers: { 'X-Requested-With': 'XMLHttpRequest' } }
                    );
                    const data = await res.json();

                    if (data.results && data.results.length > 0) {
                        searchResults.innerHTML = data.results.map(r => `
                            <a href="${APP.baseUrl}/patients/${r.id}"
                               class="search-item d-flex align-items-center gap-2 text-decoration-none">
                                <div style="width:28px;height:28px;border-radius:8px;background:var(--primary-light);
                                            display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    <i class="bi bi-person" style="color:var(--primary);font-size:0.8rem;"></i>
                                </div>
                                <div>
                                    <div style="font-weight:600;color:var(--text-heading);">${escapeHtml(r.name)}</div>
                                    <div style="font-size:11.5px;color:var(--text-muted);">
                                        ${escapeHtml(r.patient_id || '')}
                                        ${r.phone ? ' · ' + escapeHtml(r.phone) : ''}
                                    </div>
                                </div>
                            </a>
                        `).join('');
                    } else {
                        searchResults.innerHTML = `
                            <div class="search-item text-center py-3" style="color:var(--text-muted);">
                                <i class="bi bi-search d-block mb-1" style="font-size:1.2rem;opacity:0.4;"></i>
                                No results for "<strong>${escapeHtml(query)}</strong>"
                            </div>`;
                    }
                    searchResults.classList.remove('d-none');
                } catch (err) {
                    console.error('Search error:', err);
                }
            }, 350);
        });

        // Close on outside click
        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.classList.add('d-none');
            }
        });

        // Close on ESC
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                searchResults.classList.add('d-none');
                this.blur();
            }
        });
    }

    // ─── Bootstrap: Tooltips & Popovers ──────────────────────────────────

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el, { trigger: 'hover' });
    });

    document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function (el) {
        new bootstrap.Popover(el);
    });

    // ─── Table Row Click ──────────────────────────────────────────────────

    document.querySelectorAll('tr[data-href]').forEach(function (row) {
        row.style.cursor = 'pointer';
        row.addEventListener('click', function (e) {
            // Don't trigger if user clicked a button/link inside the row
            if (e.target.closest('a, button, [data-confirm], form')) return;
            window.location.href = this.dataset.href;
        });
    });

    // ─── Print Button ─────────────────────────────────────────────────────

    document.querySelectorAll('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () { window.print(); });
    });

    // ─── Button Loading State ─────────────────────────────────────────────

    document.querySelectorAll('form:not(#login-form)').forEach(function (form) {
        form.addEventListener('submit', function () {
            const btn = form.querySelector('[type="submit"]:not([data-no-loading])');
            if (!btn || btn.disabled) return;
            const original = btn.innerHTML;
            btn.dataset.original = original;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Processing…';
            btn.disabled = true;
            // Safety: re-enable after 10s to prevent permanent lock on error
            setTimeout(function () {
                if (btn.disabled) {
                    btn.innerHTML = btn.dataset.original || original;
                    btn.disabled = false;
                }
            }, 10000);
        });
    });

    // ─── File Input Preview ───────────────────────────────────────────────

    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            const previewEl = document.getElementById(this.dataset.preview);
            if (!previewEl || !this.files[0]) return;
            const reader = new FileReader();
            reader.onload = function (e) { previewEl.src = e.target.result; };
            reader.readAsDataURL(this.files[0]);
        });
    });

    // ─── Number / Currency Formatting ────────────────────────────────────

    window.formatNumber = function (num) {
        return new Intl.NumberFormat('en-RW').format(num);
    };

    window.formatCurrency = function (amount, currency = 'RWF') {
        return currency + ' ' + formatNumber(amount);
    };

    // ─── Utility: Escape HTML ─────────────────────────────────────────────

    window.escapeHtml = function (text) {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    };

});

// ─── Toast Notification ────────────────────────────────────────────────────

window.showToast = function (message, type = 'success') {
    const container = document.getElementById('toast-container') || createToastContainer();

    const icons = {
        success: 'check-circle-fill',
        error:   'x-circle-fill',
        warning: 'exclamation-triangle-fill',
        info:    'info-circle-fill',
    };
    const colors = {
        success: '#10b981',
        error:   '#ef4444',
        warning: '#f59e0b',
        info:    '#06b6d4',
    };

    const toastEl = document.createElement('div');
    toastEl.className = 'toast align-items-center border-0 shadow-lg show';
    toastEl.setAttribute('role', 'alert');
    toastEl.style.cssText = `
        border-left: 3px solid ${colors[type] || colors.info} !important;
        border-radius: 10px;
        min-width: 300px;
    `;
    toastEl.innerHTML = `
        <div class="d-flex">
            <div class="toast-body d-flex align-items-center gap-2">
                <i class="bi bi-${icons[type] || icons.info}"
                   style="color:${colors[type] || colors.info};font-size:1rem;flex-shrink:0;"></i>
                <span style="font-size:13.5px;font-weight:500;">${escapeHtml(message)}</span>
            </div>
            <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;

    container.appendChild(toastEl);
    const toast = new bootstrap.Toast(toastEl, { delay: 4500 });
    toast.show();
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
};

function createToastContainer() {
    const el = document.createElement('div');
    el.id = 'toast-container';
    el.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    el.style.zIndex = '9999';
    document.body.appendChild(el);
    return el;
}

// ─── Live Clock ────────────────────────────────────────────────────────────

(function () {
    const clockEl = document.getElementById('live-clock');
    if (!clockEl) return;

    const days   = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
                    'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    function tick() {
        const now  = new Date();
        const d    = days[now.getDay()];
        const m    = months[now.getMonth()];
        const date = now.getDate();
        const y    = now.getFullYear();
        let   h    = now.getHours();
        const mi   = String(now.getMinutes()).padStart(2, '0');
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        clockEl.textContent = `${d}, ${date} ${m} ${y} · ${h}:${mi} ${ampm}`;
    }

    tick();
    setInterval(tick, 1000);
})();

// ─── Smooth scroll for anchor links ───────────────────────────────────────

document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
    anchor.addEventListener('click', function (e) {
        const target = document.querySelector(this.getAttribute('href'));
        if (!target) return;
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
});
