/**
 * chat.js — AJAX chat system (polling-based)
 * Exposes: window.chatSelectConversation, window.chatSendMessage, window.chatNotifyTyping
 */

let currentConversationId = null;
let lastMessageId = 0;
let pollingInterval = null;
let typingTimeout = null;
const POLL_INTERVAL = 3000; // 3 seconds

// ── CSRF helper ────────────────────────────────────────────────────────────────
function getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

// ── Shared fetch headers ───────────────────────────────────────────────────────
function jsonHeaders() {
    return {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': getCsrf(),
    };
}

// ── XSS protection ─────────────────────────────────────────────────────────────
function escapeHtml(text) {
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// ── Scroll to bottom of messages container ─────────────────────────────────────
function scrollToBottom() {
    const c = document.getElementById('messages-container');
    if (c) c.scrollTop = c.scrollHeight;
}

// ── Append a single message to the DOM ────────────────────────────────────────
function appendMessage(msg, isOptimistic = false) {
    const container = document.getElementById('messages-container');
    if (!container) return;

    const authId = container.dataset.authId;
    const isSent = String(msg.sender_id) === String(authId);

    const row = document.createElement('div');
    row.className = 'msg-row ' + (isSent ? 'sent' : 'received') + ' message-bubble';
    row.dataset.id = msg.id || 'optimistic';

    row.innerHTML =
        '<div class="chat-bubble-' + (isSent ? 'sent' : 'received') + '">' +
            escapeHtml(msg.message) +
        '</div>' +
        '<div class="msg-meta">' +
            escapeHtml(msg.sender_name || '') + ' · ' + escapeHtml(msg.created_at || '') +
        '</div>';

    container.appendChild(row);
}

// ── Fetch new messages (polling tick) ─────────────────────────────────────────
function fetchNewMessages() {
    if (!currentConversationId) return;

    fetch('/messages/' + currentConversationId + '?last_id=' + lastMessageId, {
        headers: jsonHeaders(),
    })
    .then(function (res) { return res.json(); })
    .then(function (data) {
        if (data.messages && data.messages.length > 0) {
            data.messages.forEach(function (msg) {
                appendMessage(msg);
            });
            lastMessageId = data.messages[data.messages.length - 1].id;
            scrollToBottom();
        }

        const typingEl = document.getElementById('typing-indicator');
        if (!typingEl) return;

        if (data.typing_users && data.typing_users.length > 0) {
            const names = data.typing_users.join(', ');
            typingEl.textContent = names + (data.typing_users.length === 1 ? ' is typing…' : ' are typing…');
            typingEl.style.display = 'block';
        } else {
            typingEl.textContent = '';
            typingEl.style.display = 'none';
        }
    })
    .catch(function () {
        // Silently ignore polling errors to avoid console noise
    });
}

// ── Select a conversation ──────────────────────────────────────────────────────
window.chatSelectConversation = function (id) {
    currentConversationId = id;
    lastMessageId = 0;

    // Stop any existing poll
    if (pollingInterval) {
        clearInterval(pollingInterval);
        pollingInterval = null;
    }

    // Load initial messages
    fetch('/messages/' + id + '?last_id=0', {
        headers: jsonHeaders(),
    })
    .then(function (res) { return res.json(); })
    .then(function (data) {
        if (data.messages && data.messages.length > 0) {
            data.messages.forEach(function (msg) {
                appendMessage(msg);
            });
            lastMessageId = data.messages[data.messages.length - 1].id;
            scrollToBottom();
        }
    })
    .catch(function () {
        // Silently ignore load errors
    });

    // Start polling
    pollingInterval = setInterval(fetchNewMessages, POLL_INTERVAL);
};

// ── Send a message ─────────────────────────────────────────────────────────────
window.chatSendMessage = function (event) {
    event.preventDefault();

    const input = document.getElementById('message-input');
    if (!input) return;

    const text = input.value.trim();
    if (!text) return;

    // Optimistic UI: append immediately
    const authId = (document.getElementById('messages-container') || {}).dataset?.authId;
    const optimisticMsg = {
        id: null,
        sender_id: authId,
        sender_name: 'You',
        message: text,
        created_at: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    };
    appendMessage(optimisticMsg, true);
    input.value = '';
    scrollToBottom();

    // Find the optimistic bubble (last appended row)
    const container = document.getElementById('messages-container');
    const optimisticRow = container ? container.lastElementChild : null;

    fetch('/messages', {
        method: 'POST',
        headers: jsonHeaders(),
        body: JSON.stringify({
            conversation_id: currentConversationId,
            message: text,
        }),
    })
    .then(function (res) {
        if (!res.ok) throw new Error('send_failed');
        return res.json();
    })
    .then(function (data) {
        // Update optimistic bubble with real id
        if (optimisticRow && data.id) {
            optimisticRow.dataset.id = data.id;
            lastMessageId = data.id;
        }
    })
    .catch(function () {
        // Remove or mark optimistic message as failed
        if (optimisticRow) {
            optimisticRow.style.opacity = '0.5';
            const meta = optimisticRow.querySelector('.msg-meta');
            if (meta) meta.textContent = 'Failed to send';
        }
    });
};

// ── Notify typing ──────────────────────────────────────────────────────────────
window.chatNotifyTyping = function () {
    if (!currentConversationId) return;

    // Debounce: clear previous timeout
    if (typingTimeout) {
        clearTimeout(typingTimeout);
    }

    typingTimeout = setTimeout(function () {
        fetch('/conversations/' + currentConversationId + '/typing', {
            method: 'POST',
            headers: jsonHeaders(),
        }).catch(function () {
            // Silently ignore typing errors
        });
    }, 1500);
};

// ── Page Visibility API: pause/resume polling ──────────────────────────────────
document.addEventListener('visibilitychange', function () {
    if (document.hidden) {
        clearInterval(pollingInterval);
        pollingInterval = null;
    } else if (currentConversationId) {
        pollingInterval = setInterval(fetchNewMessages, POLL_INTERVAL);
    }
});
