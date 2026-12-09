@extends('layouts.app')

@section('title', 'Chat')
@section('page-title', 'Internal Chat')

@section('styles')
<style>
    @keyframes fadeInMsg {
        from { opacity: 0; transform: translateY(8px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .message-bubble { animation: fadeInMsg 0.25s ease both; }

    .conv-item {
        cursor: pointer;
        padding: 12px 16px;
        border-radius: 12px;
        transition: background 0.2s;
        border: 1px solid transparent;
    }
    .conv-item:hover { background: rgba(79,70,229,0.06); }
    .conv-item.active {
        background: linear-gradient(135deg, rgba(79,70,229,0.12), rgba(249,115,22,0.08));
        border-color: rgba(79,70,229,0.15);
    }
    .unread-badge {
        background: var(--orange);
        color: #fff;
        border-radius: 99px;
        font-size: 11px;
        font-weight: 700;
        padding: 2px 7px;
        flex-shrink: 0;
    }
    .chat-bubble-sent {
        background: linear-gradient(135deg, var(--blue), var(--blue-light));
        color: #fff;
        border-radius: 18px 18px 4px 18px;
        padding: 10px 14px;
        max-width: 70%;
        display: inline-block;
        word-break: break-word;
    }
    .chat-bubble-received {
        background: rgba(255,255,255,0.85);
        border: 1px solid rgba(79,70,229,0.12);
        color: #1e293b;
        border-radius: 18px 18px 18px 4px;
        padding: 10px 14px;
        max-width: 70%;
        display: inline-block;
        word-break: break-word;
    }

    /* ── Layout ── */
    .chat-layout {
        display: flex;
        height: calc(100vh - 160px);
        min-height: 480px;
        border-radius: var(--radius-card);
        overflow: hidden;
        box-shadow: var(--glass-shadow);
        border: 1px solid var(--glass-border);
    }

    /* ── Left panel ── */
    .chat-left-panel {
        width: 300px;
        min-width: 260px;
        background: rgba(255,255,255,0.75);
        backdrop-filter: blur(14px);
        border-right: 1px solid rgba(79,70,229,0.08);
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
    }
    .chat-left-header {
        padding: 16px 18px;
        border-bottom: 1px solid rgba(79,70,229,0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: rgba(255,255,255,0.5);
        flex-shrink: 0;
    }
    .chat-left-header h6 { margin: 0; font-size: 15px; font-weight: 700; color: #1e293b; }
    .conv-list { flex: 1; overflow-y: auto; padding: 8px; }
    .conv-list::-webkit-scrollbar { width: 4px; }
    .conv-list::-webkit-scrollbar-thumb { background: rgba(79,70,229,0.15); border-radius: 4px; }

    /* ── Right panel ── */
    .chat-right-panel {
        flex: 1;
        background: rgba(255,255,255,0.6);
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    /* Placeholder */
    #chat-placeholder {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
        gap: 12px;
    }
    #chat-placeholder i { font-size: 48px; }
    #chat-placeholder p { font-size: 15px; font-weight: 500; margin: 0; }

    /* Chat window — hidden until conversation selected */
    #chat-window {
        display: none;
        flex-direction: column;
        height: 100%;
        min-height: 0;
    }
    #chat-window.active { display: flex; }

    .chat-window-header {
        padding: 14px 20px;
        border-bottom: 1px solid rgba(79,70,229,0.08);
        background: rgba(255,255,255,0.5);
        flex-shrink: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .chat-window-header h6 { margin: 0; font-size: 15px; font-weight: 700; color: #1e293b; flex: 1; }

    #messages-container {
        flex: 1;
        overflow-y: auto;
        padding: 16px 20px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-height: 0;
    }
    #messages-container::-webkit-scrollbar { width: 4px; }
    #messages-container::-webkit-scrollbar-thumb { background: rgba(79,70,229,0.15); border-radius: 4px; }

    .msg-row { display: flex; flex-direction: column; }
    .msg-row.sent { align-items: flex-end; }
    .msg-row.received { align-items: flex-start; }
    .msg-meta { font-size: 11px; color: #94a3b8; margin-top: 4px; padding: 0 4px; }

    #typing-indicator {
        padding: 4px 20px;
        font-size: 12px;
        color: #64748b;
        font-style: italic;
        flex-shrink: 0;
        min-height: 24px;
    }

    .chat-input-area {
        padding: 12px 16px;
        border-top: 1px solid rgba(79,70,229,0.08);
        background: rgba(255,255,255,0.5);
        flex-shrink: 0;
    }
    .chat-input-row { display: flex; gap: 10px; align-items: flex-end; }
    #message-input { flex: 1; resize: none; border-radius: 14px; min-height: 44px; }
    #send-btn { flex-shrink: 0; height: 44px; padding: 0 18px; }

    /* Empty messages state */
    .messages-empty {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
        font-size: 14px;
        font-style: italic;
    }

    /* Back button (mobile) */
    .back-btn {
        display: none;
        align-items: center;
        gap: 6px;
        background: none;
        border: none;
        color: #4f46e5;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        padding: 0;
        flex-shrink: 0;
    }

    /* ── Responsive ── */
    @media (max-width: 767.98px) {
        .chat-layout { height: calc(100vh - 130px); position: relative; }
        .chat-left-panel {
            width: 100%;
            position: absolute;
            inset: 0;
            z-index: 5;
            border-right: none;
        }
        .chat-left-panel.hidden-mobile { display: none; }
        .chat-right-panel { width: 100%; }
        .chat-right-panel.hidden-mobile { display: none; }
        .back-btn { display: inline-flex !important; }
    }
</style>
@endsection

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Internal Chat</h1>
        <p class="page-subtitle">Private and group conversations with your team.</p>
    </div>
</div>

<div class="chat-layout">

    {{-- ── LEFT PANEL ── --}}
    <div class="chat-left-panel" id="left-panel">
        <div class="chat-left-header">
            <h6><i class="bi bi-chat-dots-fill me-2" style="color:var(--blue);"></i>Conversations</h6>
            <button class="btn-primary-custom" style="padding:6px 12px; font-size:13px;"
                    data-bs-toggle="modal" data-bs-target="#newChatModal">
                <i class="bi bi-plus-lg"></i> New Chat
            </button>
        </div>

        <div class="conv-list" id="conv-list">
            @forelse($conversations as $conv)
                <div class="conv-item"
                     data-conversation-id="{{ $conv->id }}"
                     data-conv-name="{{ e($conv->display_name) }}"
                     onclick="selectConversation({{ $conv->id }}, this.dataset.convName)">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                        <span style="font-size:14px; font-weight:600; color:#1e293b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; flex:1;">
                            {{ $conv->display_name }}
                        </span>
                        @if($conv->unread_count > 0)
                            <span class="unread-badge">{{ $conv->unread_count }}</span>
                        @endif
                    </div>
                    @php
                        $preview = $conv->messages->first()?->message ?? '';
                        $preview = mb_strlen($preview) > 45 ? mb_substr($preview, 0, 45) . '…' : $preview;
                    @endphp
                    @if($preview)
                        <div style="font-size:12px; color:#94a3b8; margin-top:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            {{ $preview }}
                        </div>
                    @endif
                </div>
            @empty
                <div style="text-align:center; padding:40px 16px; color:#94a3b8;">
                    <i class="bi bi-chat-square-dots" style="font-size:32px; display:block; margin-bottom:8px;"></i>
                    No conversations yet.<br>
                    <small>Click <strong>+ New Chat</strong> to start one.</small>
                </div>
            @endforelse
        </div>
    </div>

    {{-- ── RIGHT PANEL ── --}}
    <div class="chat-right-panel" id="right-panel">

        {{-- Placeholder (shown when no conversation selected) --}}
        <div id="chat-placeholder">
            <i class="bi bi-chat-text"></i>
            <p>Select a conversation to start chatting</p>
        </div>

        {{-- Chat window (hidden until conversation selected) --}}
        <div id="chat-window">

            <div class="chat-window-header">
                <button class="back-btn" onclick="goBackToList()">
                    <i class="bi bi-arrow-left"></i>
                </button>
                <h6 id="chat-window-title">Conversation</h6>
            </div>

            <div id="messages-container"
                 data-auth-id="{{ (int) session('auth_user.id') }}">
                {{-- Populated by JS --}}
            </div>

            <div id="typing-indicator"></div>

            <div class="chat-input-area">
                <form id="message-form">
                    @csrf
                    <input type="hidden" id="conversation-id-input" value="">
                    <div class="chat-input-row">
                        <textarea id="message-input"
                                  class="form-control"
                                  rows="2"
                                  placeholder="Type a message… (Enter to send, Shift+Enter for new line)"></textarea>
                        <button type="submit" id="send-btn" class="btn-primary-custom">
                            <i class="bi bi-send-fill"></i>
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>

</div>

@endsection

@push('modals')
<div class="modal fade" id="newChatModal" tabindex="-1" aria-labelledby="newChatModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="border-bottom:1px solid rgba(79,70,229,0.08);">
                <h5 class="modal-title" id="newChatModalLabel" style="font-weight:700; color:#1e293b;">
                    <i class="bi bi-chat-plus-fill me-2" style="color:var(--blue);"></i>New Chat
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs mb-3" id="chatTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#private-tab-pane"
                                type="button" role="tab" style="font-size:14px; font-weight:600;">
                            <i class="bi bi-person-fill me-1"></i> Private Chat
                        </button>
                    </li>
                    @if(session('auth_user.role') === 'admin')
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#group-tab-pane"
                                type="button" role="tab" style="font-size:14px; font-weight:600;">
                            <i class="bi bi-people-fill me-1"></i> Group Chat
                        </button>
                    </li>
                    @endif
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="private-tab-pane" role="tabpanel">
                        <form method="POST" action="{{ route('conversations.store') }}">
                            @csrf
                            <input type="hidden" name="type" value="private">
                            <div class="mb-3">
                                <label class="form-label">Select User</label>
                                <select name="other_id" class="form-control form-select" required>
                                    <option value="" disabled selected>— Choose a user —</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn-edit" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn-primary-custom">
                                    <i class="bi bi-chat-fill"></i> Start Chat
                                </button>
                            </div>
                        </form>
                    </div>
                    @if(session('auth_user.role') === 'admin')
                    <div class="tab-pane fade" id="group-tab-pane" role="tabpanel">
                        <form method="POST" action="{{ route('conversations.store') }}">
                            @csrf
                            <input type="hidden" name="type" value="group">
                            <div class="mb-3">
                                <label class="form-label">Group Name</label>
                                <input type="text" name="name" class="form-control"
                                       placeholder="e.g. Project Alpha Team" maxlength="100" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Participants</label>
                                <select name="participant_ids[]" class="form-control form-select"
                                        multiple required style="height:140px;">
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                                <small style="color:#94a3b8; font-size:12px;">Hold Ctrl / Cmd to select multiple.</small>
                            </div>
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn-edit" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn-primary-custom">
                                    <i class="bi bi-people-fill"></i> Create Group
                                </button>
                            </div>
                        </form>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
(function () {
    'use strict';

    // ── State ──────────────────────────────────────────────────────
    var currentConvId   = null;
    var lastMsgId       = 0;
    var pollTimer       = null;
    var typingTimer     = null;
    var POLL_MS         = 3000;
    var AUTH_ID         = String(document.getElementById('messages-container')?.dataset?.authId ?? '');
    var CSRF            = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    // ── Helpers ────────────────────────────────────────────────────
    function esc(str) {
        return String(str ?? '')
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }

    function scrollBottom() {
        var c = document.getElementById('messages-container');
        if (c) c.scrollTop = c.scrollHeight;
    }

    function jsonHeaders() {
        return {
            'Content-Type': 'application/json',
            'Accept':       'application/json',
            'X-CSRF-TOKEN': CSRF,
        };
    }

    // ── Render a message bubble ────────────────────────────────────
    function renderMsg(msg) {
        var isSent = String(msg.sender_id) === AUTH_ID;
        var row    = document.createElement('div');
        row.className = 'msg-row ' + (isSent ? 'sent' : 'received') + ' message-bubble';
        if (msg.id) row.dataset.id = msg.id;
        row.innerHTML =
            '<div class="chat-bubble-' + (isSent ? 'sent' : 'received') + '">' + esc(msg.message) + '</div>' +
            '<div class="msg-meta">' + esc(msg.sender_name || '') + ' · ' + esc(msg.created_at || '') + '</div>';
        return row;
    }

    // ── Load initial messages for a conversation ───────────────────
    function loadMessages(convId) {
        var container = document.getElementById('messages-container');
        container.innerHTML = '<div class="messages-empty">Loading…</div>';

        fetch('/messages/' + convId + '?last_id=0', { headers: jsonHeaders() })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                container.innerHTML = '';
                var msgs = data.messages || [];
                if (msgs.length === 0) {
                    container.innerHTML = '<div class="messages-empty">No messages yet. Say hello! 👋</div>';
                } else {
                    msgs.forEach(function (m) { container.appendChild(renderMsg(m)); });
                    lastMsgId = msgs[msgs.length - 1].id;
                }
                scrollBottom();
            })
            .catch(function (err) {
                container.innerHTML = '<div class="messages-empty" style="color:#ef4444;">Could not load messages. Please try again.</div>';
                console.error('Chat load error:', err);
            });
    }

    // ── Poll for new messages ──────────────────────────────────────
    function poll() {
        if (!currentConvId) return;

        fetch('/messages/' + currentConvId + '?last_id=' + lastMsgId, { headers: jsonHeaders() })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (data) {
                if (!data) return;
                var msgs = data.messages || [];
                if (msgs.length > 0) {
                    var container = document.getElementById('messages-container');
                    // Remove "no messages" placeholder if present
                    var empty = container.querySelector('.messages-empty');
                    if (empty) empty.remove();

                    msgs.forEach(function (m) { container.appendChild(renderMsg(m)); });
                    lastMsgId = msgs[msgs.length - 1].id;
                    scrollBottom();
                }
                // Typing indicator
                var typingEl = document.getElementById('typing-indicator');
                if (typingEl) {
                    var users = data.typing_users || [];
                    typingEl.textContent = users.length
                        ? users.join(', ') + (users.length === 1 ? ' is typing…' : ' are typing…')
                        : '';
                }
            })
            .catch(function () { /* silent */ });
    }

    function startPolling() {
        stopPolling();
        pollTimer = setInterval(poll, POLL_MS);
    }

    function stopPolling() {
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
    }

    // ── Select a conversation ──────────────────────────────────────
    window.selectConversation = function (id, name) {
        currentConvId = id;
        lastMsgId     = 0;

        // Highlight active item
        document.querySelectorAll('.conv-item').forEach(function (el) {
            el.classList.toggle('active', el.dataset.conversationId == id);
        });

        // Update header
        document.getElementById('chat-window-title').textContent = name || 'Conversation';
        document.getElementById('conversation-id-input').value = id;

        // Show chat window, hide placeholder
        document.getElementById('chat-placeholder').style.display = 'none';
        document.getElementById('chat-window').style.display = 'flex';

        // Clear typing indicator
        var typingEl = document.getElementById('typing-indicator');
        if (typingEl) typingEl.textContent = '';

        // Mobile: show right panel
        if (window.innerWidth < 768) {
            document.getElementById('left-panel').classList.add('hidden-mobile');
            document.getElementById('right-panel').classList.remove('hidden-mobile');
        }

        // Load messages and start polling
        loadMessages(id);
        startPolling();
    };

    // ── Go back to conversation list (mobile) ──────────────────────
    window.goBackToList = function () {
        stopPolling();
        currentConvId = null;
        document.getElementById('left-panel').classList.remove('hidden-mobile');
        document.getElementById('right-panel').classList.add('hidden-mobile');
    };

    // ── Send a message ─────────────────────────────────────────────
    document.getElementById('message-form').addEventListener('submit', function (e) {
        e.preventDefault();

        var input = document.getElementById('message-input');
        var text  = input.value.trim();
        if (!text || !currentConvId) return;

        // Optimistic render
        var container = document.getElementById('messages-container');
        var empty = container.querySelector('.messages-empty');
        if (empty) empty.remove();

        var optimistic = renderMsg({
            id:          null,
            sender_id:   AUTH_ID,
            sender_name: 'You',
            message:     text,
            created_at:  new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        });
        container.appendChild(optimistic);
        input.value = '';
        scrollBottom();

        fetch('/messages', {
            method:  'POST',
            headers: jsonHeaders(),
            body:    JSON.stringify({ conversation_id: currentConvId, message: text }),
        })
        .then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(function (data) {
            if (data.id) {
                optimistic.dataset.id = data.id;
                lastMsgId = data.id;
            }
        })
        .catch(function (err) {
            optimistic.style.opacity = '0.5';
            var meta = optimistic.querySelector('.msg-meta');
            if (meta) meta.textContent = 'Failed to send';
            console.error('Send error:', err);
        });
    });

    // ── Enter to send ──────────────────────────────────────────────
    document.getElementById('message-input').addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            document.getElementById('message-form').dispatchEvent(new Event('submit', { cancelable: true }));
        }
    });

    // ── Typing indicator ───────────────────────────────────────────
    document.getElementById('message-input').addEventListener('input', function () {
        if (!currentConvId) return;
        clearTimeout(typingTimer);
        typingTimer = setTimeout(function () {
            fetch('/conversations/' + currentConvId + '/typing', {
                method: 'POST', headers: jsonHeaders(),
            }).catch(function () {});
        }, 1000);
    });

    // ── Page Visibility API ────────────────────────────────────────
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            stopPolling();
        } else if (currentConvId) {
            startPolling();
        }
    });

    // ── Responsive resize ──────────────────────────────────────────
    window.addEventListener('resize', function () {
        if (window.innerWidth >= 768) {
            document.getElementById('left-panel').classList.remove('hidden-mobile');
            document.getElementById('right-panel').classList.remove('hidden-mobile');
        }
    });

    // ── Auto-open conversation after redirect ──────────────────────
    @if(session('active_conversation'))
    (function () {
        var autoId = {{ (int) session('active_conversation') }};
        var autoItem = document.querySelector('.conv-item[data-conversation-id="' + autoId + '"]');
        if (autoItem) {
            window.selectConversation(autoId, autoItem.dataset.convName || 'Conversation');
        }
    })();
    @endif

})();
</script>
@endpush
