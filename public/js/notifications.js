/**
 * notifications.js
 * Polls /notifications/unread-count every 10s and manages the notification dropdown.
 * Requires: window.HR.csrf (set in layouts/app.blade.php)
 */

(function () {
    'use strict';

    // ── Badge helpers ──────────────────────────────────────────────

    /**
     * Format a count for badge display.
     * @param {number} count
     * @returns {string} '99+' if > 99, else the decimal string
     */
    function formatBadgeCount(count) {
        return count > 99 ? '99+' : String(count);
    }

    /**
     * Update a badge element: show with formatted count, or hide if 0.
     * @param {HTMLElement|null} el
     * @param {number} count
     */
    function applyBadge(el, count) {
        if (!el) return;
        if (count > 0) {
            el.textContent = formatBadgeCount(count);
            el.style.display = '';
        } else {
            el.style.display = 'none';
        }
    }

    /**
     * Update both the bell badge and the sidebar chat badge.
     * Pass null for either argument to leave that badge unchanged.
     * @param {number|null} notifCount
     * @param {number|null} chatCount
     */
    function updateBadge(notifCount, chatCount) {
        if (notifCount !== null) applyBadge(document.getElementById('notification-badge'), notifCount);
        if (chatCount  !== null) applyBadge(document.getElementById('chat-unread-badge'),  chatCount);
    }

    // ── Relative timestamp ─────────────────────────────────────────

    /**
     * Return a human-readable relative time string (e.g. "2 minutes ago").
     * @param {string} dateStr  ISO date string from the server
     * @returns {string}
     */
    function relativeTime(dateStr) {
        const diff = Math.floor((Date.now() - new Date(dateStr).getTime()) / 1000);
        if (diff < 60)  return 'just now';
        if (diff < 3600) {
            const m = Math.floor(diff / 60);
            return m + ' minute' + (m !== 1 ? 's' : '') + ' ago';
        }
        if (diff < 86400) {
            const h = Math.floor(diff / 3600);
            return h + ' hour' + (h !== 1 ? 's' : '') + ' ago';
        }
        const d = Math.floor(diff / 86400);
        return d + ' day' + (d !== 1 ? 's' : '') + ' ago';
    }

    // ── Render notifications list ──────────────────────────────────

    /**
     * Render notification items into #notifications-list.
     * @param {Array} items  Array of notification objects from GET /notifications
     */
    function renderNotifications(items) {
        const list  = document.getElementById('notifications-list');
        const empty = document.getElementById('notifications-empty');
        if (!list) return;

        if (!items || items.length === 0) {
            // Clear any previously rendered items, show empty state
            list.querySelectorAll('.notif-item').forEach(el => el.remove());
            if (empty) empty.style.display = '';
            return;
        }

        if (empty) empty.style.display = 'none';

        // Remove old rendered items before re-rendering
        list.querySelectorAll('.notif-item').forEach(el => el.remove());

        items.forEach(function (notif) {
            const msg = notif.message
                ? (notif.message.length > 80 ? notif.message.slice(0, 80) + '…' : notif.message)
                : '';

            const item = document.createElement('div');
            item.className = 'notif-item';
            item.dataset.id = notif.id;
            item.style.cssText = [
                'display:flex',
                'align-items:flex-start',
                'gap:10px',
                'padding:12px 16px',
                'cursor:pointer',
                'border-bottom:1px solid rgba(79,70,229,0.06)',
                'transition:background 0.15s',
                notif.is_read
                    ? 'background:transparent'
                    : 'background:rgba(79,70,229,0.05)',
            ].join(';');

            item.innerHTML =
                '<div style="flex:1; min-width:0;">' +
                    '<div style="font-size:13px; font-weight:' + (notif.is_read ? '500' : '700') + '; color:#1e293b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' +
                        escapeHtml(notif.title || '') +
                    '</div>' +
                    '<div style="font-size:12px; color:#64748b; margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' +
                        escapeHtml(msg) +
                    '</div>' +
                    '<div style="font-size:11px; color:#94a3b8; margin-top:3px;">' +
                        escapeHtml(relativeTime(notif.created_at)) +
                    '</div>' +
                '</div>' +
                (!notif.is_read
                    ? '<div style="width:8px; height:8px; border-radius:50%; background:#4f46e5; flex-shrink:0; margin-top:4px;"></div>'
                    : '');

            item.addEventListener('mouseenter', function () {
                item.style.background = 'rgba(79,70,229,0.08)';
            });
            item.addEventListener('mouseleave', function () {
                item.style.background = notif.is_read ? 'transparent' : 'rgba(79,70,229,0.05)';
            });

            item.addEventListener('click', function () {
                markOneRead(notif.id);
            });

            list.appendChild(item);
        });
    }

    // ── Simple HTML escaping ───────────────────────────────────────

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // ── Fetch notifications list ───────────────────────────────────

    function fetchNotifications() {
        fetch('/notifications', { credentials: 'same-origin' })
            .then(function (res) {
                if (!res.ok) return;
                return res.json();
            })
            .then(function (data) {
                if (data) renderNotifications(data);
            })
            .catch(function () { /* best-effort */ });
    }

    // ── Mark one notification as read ──────────────────────────────

    function markOneRead(id) {
        fetch('/notifications/' + id + '/read', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': (window.HR && window.HR.csrf) || '',
                'Content-Type': 'application/json',
            },
        })
            .then(function (res) {
                if (!res.ok) return;
                return res.json();
            })
            .then(function (data) {
                if (data && data.link) {
                    window.location.href = data.link;
                } else {
                    window.location.href = '/dashboard';
                }
            })
            .catch(function () { /* best-effort */ });
    }

    // ── Mark all as read ───────────────────────────────────────────

    function markAllRead() {
        fetch('/notifications/read-all', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': (window.HR && window.HR.csrf) || '',
                'Content-Type': 'application/json',
            },
        })
            .then(function (res) {
                if (!res.ok) return;
                return res.json();
            })
            .then(function (data) {
                if (data && data.success) {
                    // Zero out the bell badge
                    updateBadge(0, null);
                    // Re-render list as all read
                    fetchNotifications();
                }
            })
            .catch(function () { /* best-effort */ });
    }

    // ── Polling ────────────────────────────────────────────────────

    function startPolling() {
        var intervalId = setInterval(function () {
            fetch('/notifications/unread-count', { credentials: 'same-origin' })
                .then(function (res) {
                    if (res.status === 401) {
                        clearInterval(intervalId);
                        return null;
                    }
                    if (!res.ok) return null;
                    return res.json();
                })
                .then(function (data) {
                    if (!data) return;
                    updateBadge(
                        data.notification_count || 0,
                        data.chat_count || 0
                    );
                })
                .catch(function () { /* network error — keep polling */ });
        }, 10000);
    }

    // ── Dropdown open → fetch list ─────────────────────────────────

    function attachDropdownListener() {
        var bell = document.getElementById('notification-bell');
        if (!bell) return;

        bell.addEventListener('click', function () {
            // The layout's toggleNotificationDropdown already handles show/hide.
            // We fetch the list whenever the bell is clicked (dropdown is about to open).
            fetchNotifications();
        });
    }

    // ── Mark-all button ────────────────────────────────────────────

    function attachMarkAllListener() {
        var btn = document.getElementById('mark-all-read-btn');
        if (!btn) return;
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            markAllRead();
        });
    }

    // ── Init ───────────────────────────────────────────────────────

    document.addEventListener('DOMContentLoaded', function () {
        startPolling();
        attachDropdownListener();
        attachMarkAllListener();
    });

}());
