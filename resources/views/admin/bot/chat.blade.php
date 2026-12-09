@extends('layouts.admin')

@section('page-title')
Bot Chat — {{ $session?->borrower?->first_name ?? 'Borrower #'.$borrowerId }}
@endsection

@push('page-script')
<style>
    /* ── Chat window ────────────────────────────────────────────────── */
    .bc-topbar {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 0 16px;
        height: 58px;
        background: #fff;
        border-bottom: 1px solid #e0e4e9;
        border-radius: 4px 4px 0 0;
    }

    .bc-topbar .bot-av {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: linear-gradient(135deg, #367fa9, #204d74);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }

    .bc-topbar .bot-meta {
        flex: 1;
        line-height: 1.3;
    }

    .bc-topbar .bot-meta strong {
        font-size: 14px;
        color: #222;
        display: block;
    }

    .bc-topbar .bot-meta small {
        font-size: 12px;
        color: #888;
    }

    .bc-status {
        font-size: 11.5px;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 20px;
        background: #f0f0f0;
        color: #888;
        flex-shrink: 0;
        white-space: nowrap;
    }

    .bc-status.on {
        background: #dff0d8;
        color: #3c763d;
    }

    .bc-status.off {
        background: #f2dede;
        color: #a94442;
    }


    .bc-messages {
        height: 520px;
        overflow-y: auto;
        background: #f5f7fa;
        padding: 20px 16px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .bc-messages::-webkit-scrollbar {
        width: 4px;
    }

    .bc-messages::-webkit-scrollbar-thumb {
        background: #ccc;
        border-radius: 4px;
    }

    .bc-row {
        display: flex;
        align-items: flex-end;
        gap: 8px;
    }

    .bc-row.user {
        flex-direction: row-reverse;
    }

    .bc-av {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        flex-shrink: 0;
        margin-bottom: 2px;
    }

    .bc-av.bot {
        background: linear-gradient(135deg, #367fa9, #204d74);
        color: #fff;
    }

    .bc-av.user {
        background: linear-gradient(135deg, #5cb85c, #3d8b3d);
        color: #fff;
    }

    /* Consecutive same-side: hide avatar */
    .bc-row.bot+.bc-row.bot .bc-av,
    .bc-row.user+.bc-row.user .bc-av {
        visibility: hidden;
    }

    .bc-bubble {
        max-width: 70%;
        padding: 9px 13px 7px;
        border-radius: 16px;
        font-size: 13.5px;
        line-height: 1.55;
        word-break: break-word;
        white-space: pre-wrap;
    }

    .bc-bubble.bot {
        background: #fff;
        color: #222;
        border: 1px solid #e0e4e9;
        border-bottom-left-radius: 4px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .05);
    }

    .bc-bubble.user {
        background: linear-gradient(135deg, #367fa9, #204d74);
        color: #fff;
        border-bottom-right-radius: 4px;
    }

    .bc-ts {
        display: block;
        font-size: 10px;
        margin-top: 4px;
        text-align: right;
        opacity: .55;
    }

    .bc-empty {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: #aaa;
        text-align: center;
        padding: 20px;
    }

    .bc-empty i {
        font-size: 38px;
        margin-bottom: 10px;
        opacity: .35;
    }

    /* Typing */
    #bcTyping {
        display: none;
    }

    .bc-dots {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 10px 14px;
    }

    .bc-dots span {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #aaa;
        animation: bpulse 1.3s infinite ease-in-out;
    }

    .bc-dots span:nth-child(2) {
        animation-delay: .2s;
    }

    .bc-dots span:nth-child(3) {
        animation-delay: .4s;
    }

    @keyframes bpulse {

        0%,
        60%,
        100% {
            transform: translateY(0);
            opacity: .35;
        }

        30% {
            transform: translateY(-5px);
            opacity: 1;
        }
    }

    /* Input */
    .bc-input-bar {
        display: flex;
        align-items: flex-end;
        gap: 8px;
        padding: 10px 12px;
        background: #fff;
        border-top: 1px solid #e0e4e9;
        border-radius: 0 0 4px 4px;
    }

    #bcInput {
        flex: 1;
        border: 1.5px solid #dde1e7;
        border-radius: 20px;
        padding: 9px 15px;
        font-size: 13.5px;
        resize: none;
        outline: none;
        min-height: 38px;
        max-height: 100px;
        overflow-y: auto;
        line-height: 1.5;
        transition: border-color .2s;
        background: #f8f9fb;
    }

    #bcInput:focus {
        border-color: #367fa9;
        background: #fff;
    }

    #bcSend {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: none;
        background: linear-gradient(135deg, #367fa9, #204d74);
        color: #fff;
        font-size: 15px;
        cursor: pointer;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: opacity .2s;
    }

    #bcSend:hover {
        opacity: .88;
    }

    #bcSend:disabled {
        opacity: .4;
        cursor: default;
    }

    /* Sidebar info table */
    .bc-info-table td {
        padding: 6px 4px;
        font-size: 13px;
        vertical-align: middle;
    }

    .bc-info-table td:first-child {
        color: #888;
        width: 95px;
    }

    .bc-info-table td:last-child {
        font-weight: 500;
    }
</style>
@endpush

@section('content')
<div class="content-wrapper">

    <section class="content-header">
        <h1>
            <i class="fa fa-comments"></i>
            In-App Bot Chat
            <small>Borrower #{{ $borrowerId }}{{ $session?->borrower ? ' — '.$session->borrower->first_name.' '.$session->borrower->last_name : '' }}</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ url('/admin') }}"><i class="fa fa-home"></i> Home</a></li>
            <li><a href="{{ route('admin.bot.index') }}">In-App Bot</a></li>
            <li class="active">Chat</li>
        </ol>
    </section>

    <section class="content">

        <div class="row">

            {{-- Chat column --}}
            <div class="col-md-8 col-lg-9">
                <div class="box box-primary" style="margin-bottom:0; border-radius:4px;">

                    {{-- Top bar --}}
                    <div class="bc-topbar">
                        <div class="bot-av"><i class="fa fa-robot"></i></div>
                        <div class="bot-meta">
                            <strong>Rex Bot</strong>
                            <small>Borrower #{{ $borrowerId }}{{ $session?->borrower ? ' — '.$session->borrower->first_name : '' }}</small>
                        </div>
                        <span id="bcStatus" class="bc-status">○ Connecting…</span>
                    </div>

                    {{-- Messages --}}
                    <div class="bc-messages" id="bcMessages">
                        <div class="bc-empty" id="bcEmpty">
                            <i class="fa fa-comments-o"></i>
                            <span>Connected — send a message to chat with the bot.</span>
                        </div>
                        <div class="bc-row bot" id="bcTyping">
                            <div class="bc-av bot"><i class="fa fa-robot"></i></div>
                            <div class="bc-bubble bot">
                                <div class="bc-dots"><span></span><span></span><span></span></div>
                            </div>
                        </div>
                    </div>

                    {{-- Input --}}
                    <div class="bc-input-bar">
                        <textarea id="bcInput" rows="1"
                            placeholder="Type a message… (Enter to send, Shift+Enter for new line)"
                            onkeydown="bcHandleKey(event)"
                            oninput="bcAutoResize(this)"></textarea>
                        <button id="bcSend" onclick="bcSend()" title="Send" disabled>
                            <i class="fa fa-paper-plane"></i>
                        </button>
                    </div>

                </div>
            </div>

            {{-- Sidebar --}}
            <div class="col-md-4 col-lg-3">

                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-info-circle"></i> Session Info</h3>
                    </div>
                    <div class="box-body" style="padding:12px 14px;">
                        <table class="bc-info-table" style="width:100%;">
                            <tr>
                                <td>Borrower</td>
                                <td>#{{ $borrowerId }}</td>
                            </tr>
                            <tr>
                                <td>Session&nbsp;ID</td>
                                <td><code style="font-size:11px;">{{ $sessionId }}</code></td>
                            </tr>
                            <tr>
                                <td>State</td>
                                <td>
                                    <span class="label label-info" id="bcInfoState">
                                        {{ $session?->state ?? 'idle' }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td>Channel</td>
                                <td><span class="label label-primary">In-App</span></td>
                            </tr>
                            <tr>
                                <td>Node&nbsp;URL</td>
                                <td style="font-size:11px;font-family:monospace;word-break:break-all;">{{ $nodeUrl }}</td>
                            </tr>
                        </table>
                    </div>
                    @if($session)
                    <div class="box-footer">
                        <form method="POST" action="{{ route('admin.bot.clear-session') }}"
                            onsubmit="return confirm('Reset this session?')">
                            @csrf
                            <input type="hidden" name="conversation_id" value="{{ $session->id }}">
                            <button type="submit" class="btn btn-warning btn-sm btn-block">
                                <i class="fa fa-refresh"></i> Reset Session
                            </button>
                        </form>
                    </div>
                    @endif
                </div>

                @if($session && !empty($session->pending_data))
                <div class="box box-default collapsed-box">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-database"></i> Pending Data</h3>
                        <div class="box-tools pull-right">
                            <button type="button" class="btn btn-box-tool" data-widget="collapse">
                                <i class="fa fa-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="box-body" style="display:none;">
                        <pre style="font-size:11px;background:#f9f9f9;border-radius:4px;padding:10px;max-height:200px;overflow:auto;margin:0;">{{ json_encode($session->pending_data, JSON_PRETTY_PRINT) }}</pre>
                    </div>
                </div>
                @endif

            </div>
        </div>

    </section>
</div>
@endsection

@push('script')
<script src="https://cdn.socket.io/4.7.5/socket.io.min.js"></script>
<script>
    (function() {
        var NODE_URL    = '{{ $nodeUrl }}';
        var COMPANY_ID  = '{{ auth()->user()->company_id ?? 1 }}';
        var SOCKET_TOKEN = '{{ $socketToken }}';
        console.log('Using socket token:', SOCKET_TOKEN);
        console.log('Connecting to Node URL:', NODE_URL);

        var socket   = null;
        var messages = document.getElementById('bcMessages');
        var input    = document.getElementById('bcInput');
        var sendBtn  = document.getElementById('bcSend');
        var typingRow = document.getElementById('bcTyping');
        var emptyEl  = document.getElementById('bcEmpty');
        var statusEl = document.getElementById('bcStatus');

        // ── helpers ────────────────────────────────────────────────────────────

        function scrollBottom() {
            messages.scrollTop = messages.scrollHeight;
        }

        function appendBubble(role, text) {
            if (emptyEl) {
                emptyEl.style.display = 'none';
                emptyEl = null;
            }

            var row = document.createElement('div');
            row.className = 'bc-row ' + role;

            var av = document.createElement('div');
            av.className = 'bc-av ' + role;
            av.innerHTML = role === 'bot' ? '<i class="fa fa-robot"></i>' : '<i class="fa fa-user"></i>';

            var bub = document.createElement('div');
            bub.className = 'bc-bubble ' + role;
            bub.textContent = text;

            var ts = document.createElement('span');
            ts.className = 'bc-ts';
            ts.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            bub.appendChild(ts);

            row.appendChild(av);
            row.appendChild(bub);
            messages.insertBefore(row, typingRow);
            scrollBottom();
        }

        function setTyping(on) {
            typingRow.style.display = on ? 'flex' : 'none';
            if (on) scrollBottom();
        }

        function setDisabled(on) {
            sendBtn.disabled = on;
            input.disabled = on;
        }

        function setStatus(msg, cls) {
            statusEl.textContent = msg;
            statusEl.className = 'bc-status' + (cls ? ' ' + cls : '');
        }

        // ── socket ─────────────────────────────────────────────────────────────

        function connectSocket() {
            if (typeof io === 'undefined') {
                setStatus('✕ Socket.io not loaded', 'off');
                return;
            }
            setStatus('○ Connecting…', '');
            socket = io(NODE_URL, {
                auth: { token: SOCKET_TOKEN, company_id: COMPANY_ID },
                reconnectionAttempts: 5,
                timeout: 6000,
            });
            socket.on('connect', function() {
                setStatus('● Connected', 'on');
                setDisabled(false);
            });
            socket.on('disconnect', function() {
                setStatus('○ Disconnected', 'off');
                setDisabled(true);
            });
            socket.on('connect_error', function(err) {
                setStatus('✕ ' + err.message, 'off');
                setTyping(false);
                setDisabled(true);
            });
            socket.on('reply', function(data) {
                setTyping(false);
                setDisabled(false);
                appendBubble('bot', data.message);
            });
        }

        // ── send ───────────────────────────────────────────────────────────────

        window.bcSend = function() {
            var text = input.value.trim();
            if (!text || !socket || !socket.connected) return;

            appendBubble('user', text);
            input.value = '';
            bcAutoResize(input);
            setDisabled(true);
            setTyping(true);

            socket.emit('message', { message_type: 'text', text: text, company_id: COMPANY_ID },
                function(ack) {
                    if (ack && !ack.ok) {
                        setTyping(false);
                        setDisabled(false);
                        appendBubble('bot', '⚠️ ' + (ack.error || 'Message delivery failed.'));
                    }
                }
            );
        };

        window.bcHandleKey = function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                bcSend();
            }
        };

        window.bcAutoResize = function(el) {
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, 100) + 'px';
        };

        // Auto-connect on page load
        connectSocket();
    }());
</script>
@endpush