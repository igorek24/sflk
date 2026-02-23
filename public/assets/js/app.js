/**
 * URL Shortener — Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {

    // ── Toast Notifications ─────────────────────────────────
    window.showToast = function (message, type = 'info', duration = 4000) {
        const container = document.getElementById('toast-container');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        container.appendChild(toast);

        setTimeout(function () {
            toast.classList.add('toast-out');
            toast.addEventListener('animationend', function () {
                toast.remove();
            });
        }, duration);
    };

    // ── Copy to Clipboard ───────────────────────────────────
    function copyToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }
        // Fallback for HTTP / older browsers
        var textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        return Promise.resolve();
    }

    function showCopiedFeedback(btn) {
        btn.classList.add('copied');
        var original = btn.innerHTML;
        btn.innerHTML = 'Copied!';
        setTimeout(function () {
            btn.classList.remove('copied');
            btn.innerHTML = original;
        }, 2000);
    }

    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var text = this.getAttribute('data-copy');
            copyToClipboard(text).then(function () {
                showCopiedFeedback(btn);
            });
        });
    });

    // ── Mobile Sidebar Toggle ───────────────────────────────
    const menuToggle = document.querySelector('.mobile-menu-toggle');
    const sidebar = document.querySelector('.sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function (e) {
            if (sidebar.classList.contains('open') &&
                !sidebar.contains(e.target) &&
                !menuToggle.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }

    // ── Confirm Actions ─────────────────────────────────────
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const message = this.getAttribute('data-confirm') || 'Are you sure?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // ── Auto-submit forms on select change ──────────────────
    document.querySelectorAll('[data-auto-submit]').forEach(function (select) {
        select.addEventListener('change', function () {
            this.closest('form').submit();
        });
    });

    // ── Timestamps to local timezone ────────────────────────
    document.querySelectorAll('[data-utc]').forEach(function (el) {
        const utc = el.getAttribute('data-utc');
        if (utc) {
            const date = new Date(utc + 'Z');
            el.textContent = date.toLocaleString();
            el.title = date.toISOString();
        }
    });

    // ── Delete confirmation forms ───────────────────────────
    document.querySelectorAll('form[data-confirm-submit]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const message = this.getAttribute('data-confirm-submit') || 'Are you sure you want to delete this?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // ── Log Viewer Auto-refresh ─────────────────────────────
    const logViewer = document.getElementById('log-viewer');
    const autoRefreshCheckbox = document.getElementById('auto-refresh');
    let refreshInterval = null;

    if (logViewer && autoRefreshCheckbox) {
        autoRefreshCheckbox.addEventListener('change', function () {
            if (this.checked) {
                refreshInterval = setInterval(refreshLogs, 10000);
            } else {
                clearInterval(refreshInterval);
            }
        });
    }

    function refreshLogs() {
        const level = new URLSearchParams(window.location.search).get('level') || '';
        fetch('/admin/logs?level=' + encodeURIComponent(level), {
            headers: { 'Accept': 'application/json' }
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.lines && logViewer) {
                logViewer.innerHTML = data.lines.map(function (line) {
                    const levelClass = 'log-' + (line.level || 'info').toLowerCase();
                    return '<div class="log-line ' + levelClass + '">' +
                        escapeHtml(line.text) + '</div>';
                }).join('');
                logViewer.scrollTop = logViewer.scrollHeight;
            }
        })
        .catch(function () {});
    }

    // ── Chart.js Defaults ───────────────────────────────────
    if (typeof Chart !== 'undefined') {
        Chart.defaults.color = '#A0AEC0';
        Chart.defaults.borderColor = '#253E74';
        Chart.defaults.font.family = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.legend.labels.padding = 16;
    }

    // ── Utility: Escape HTML ────────────────────────────────
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(text));
        return div.innerHTML;
    }

    // ── Initialize Charts (if data present) ─────────────────
    window.initLineChart = function (canvasId, labels, data, label) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return null;
        return new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: label || 'Clicks',
                    data: data,
                    borderColor: '#01A2FD',
                    backgroundColor: 'rgba(1, 162, 253, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3,
                    pointRadius: 3,
                    pointBackgroundColor: '#01A2FD',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                },
                plugins: { legend: { display: false } }
            }
        });
    };

    window.initDoughnutChart = function (canvasId, labels, data, colors) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return null;
        colors = colors || ['#01A2FD', '#10B981', '#F59E0B', '#EF4444', '#2DE2E6'];
        return new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: colors,
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                },
                cutout: '65%',
            }
        });
    };

    window.initBarChart = function (canvasId, labels, data, label) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return null;
        return new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: label || 'Count',
                    data: data,
                    backgroundColor: 'rgba(1, 162, 253, 0.7)',
                    borderRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 } },
                    y: { grid: { display: false } }
                },
                plugins: { legend: { display: false } }
            }
        });
    };

});
