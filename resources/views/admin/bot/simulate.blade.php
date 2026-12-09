@extends('layouts.admin')

@section('page-title')
Bot Simulator
@endsection

@push('page-script')
<style>
    .sim-wrap { display: flex; gap: 16px; align-items: flex-start; }
    .sim-chat  { flex: 1; min-width: 0; }
    .sim-debug { width: 340px; flex-shrink: 0; }

    .bc-messages {
        height: 520px;
        overflow-y: auto;
        background: #ece5dd;
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 6px;
        border: 1px solid #e0e4e9;
        border-bottom: none;
        border-radius: 4px 4px 0 0;
    }
    .bc-messages::-webkit-scrollbar { width: 4px; }
    .bc-messages::-webkit-scrollbar-thumb { background: #ccc; border-radius: 4px; }

    .bc-row { display: flex; align-items: flex-end; gap: 8px; }
    .bc-row.user { flex-direction: row-reverse; }

    .bc-av {
        width: 26px; height: 26px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 11px; flex-shrink: 0; margin-bottom: 2px;
    }
    .bc-av.bot  { background: linear-gradient(135deg, #128c7e, #075e54); color: #fff; }
    .bc-av.user { background: linear-gradient(135deg, #25d366, #128c7e); color: #fff; }
    .bc-row.bot + .bc-row.bot .bc-av,
    .bc-row.user + .bc-row.user .bc-av { visibility: hidden; }

    .bc-bubble {
        max-width: 78%; padding: 8px 12px 6px;
        border-radius: 10px; font-size: 13px;
        line-height: 1.55; word-break: break-word; white-space: pre-wrap;
    }
    .bc-bubble.bot  { background: #fff; color: #111; border-bottom-left-radius: 2px; box-shadow: 0 1px 2px rgba(0,0,0,.1); }
    .bc-bubble.user { background: #dcf8c6; color: #111; border-bottom-right-radius: 2px; box-shadow: 0 1px 2px rgba(0,0,0,.1); }
    .bc-ts { display: block; font-size: 10px; margin-top: 3px; text-align: right; opacity: .5; }

    /* ── List card ─────────────────────────────────────────────────────── */
    .bc-list-card {
        max-width: 82%;
        background: #fff;
        border-radius: 10px 10px 10px 2px;
        box-shadow: 0 1px 2px rgba(0,0,0,.1);
        overflow: hidden;
        font-size: 13px;
        color: #111;
    }
    .bc-list-body {
        padding: 10px 12px 8px;
        white-space: pre-wrap;
        line-height: 1.5;
        border-bottom: 1px solid #f0f0f0;
    }
    .bc-list-open-btn {
        display: flex; align-items: center; justify-content: center; gap: 6px;
        padding: 10px 12px;
        color: #128c7e; font-weight: 600; font-size: 13px;
        cursor: pointer; border-bottom: 1px solid #f0f0f0;
        user-select: none;
    }
    .bc-list-open-btn:hover { background: #f7fffe; }
    .bc-list-open-btn .bc-list-chevron { font-size: 10px; transition: transform .2s; }
    .bc-list-open-btn.open .bc-list-chevron { transform: rotate(180deg); }

    .bc-list-sections { display: none; }
    .bc-list-sections.visible { display: block; }

    .bc-list-section-title {
        padding: 8px 12px 4px;
        font-size: 11px; font-weight: 700;
        text-transform: uppercase; letter-spacing: .4px;
        color: #888;
    }
    .bc-list-row {
        display: flex; align-items: center; justify-content: space-between;
        padding: 10px 12px;
        border-bottom: 1px solid #f5f5f5;
        cursor: pointer; transition: background .12s;
    }
    .bc-list-row:last-child { border-bottom: none; }
    .bc-list-row:hover { background: #f0faf8; }
    .bc-list-row-left { flex: 1; }
    .bc-list-row-title { display: block; font-size: 13px; font-weight: 500; color: #111; }
    .bc-list-row-desc  { display: block; font-size: 11px; color: #888; margin-top: 1px; }
    .bc-list-row-arrow { color: #128c7e; font-size: 11px; margin-left: 8px; }

    .bc-list-ts { padding: 4px 12px 8px; font-size: 10px; text-align: right; color: #aaa; }

    /* ── Buttons card ──────────────────────────────────────────────────── */
    .bc-btns-card {
        max-width: 82%;
        background: #fff;
        border-radius: 10px 10px 10px 2px;
        box-shadow: 0 1px 2px rgba(0,0,0,.1);
        overflow: hidden;
        font-size: 13px;
        color: #111;
    }
    .bc-btns-body {
        padding: 10px 12px 8px;
        white-space: pre-wrap;
        line-height: 1.55;
    }
    .bc-btns-strip {
        display: flex;
        border-top: 1px solid #f0f0f0;
    }
    .bc-reply-btn {
        flex: 1; padding: 10px 8px;
        border: none; background: #fff;
        color: #128c7e; font-size: 13px; font-weight: 600;
        cursor: pointer; transition: background .12s;
        border-right: 1px solid #f0f0f0;
    }
    .bc-reply-btn:last-child { border-right: none; }
    .bc-reply-btn:hover { background: #f0faf8; }
    .bc-reply-btn.cancel-btn { color: #e74c3c; }
    .bc-btns-ts { padding: 4px 12px 8px; font-size: 10px; text-align: right; color: #aaa; }

    /* ── Input bar ─────────────────────────────────────────────────────── */
    .bc-input-bar {
        display: flex; align-items: flex-end; gap: 8px;
        padding: 10px 12px;
        background: #f0f0f0; border: 1px solid #e0e4e9;
        border-radius: 0 0 4px 4px;
    }
    #simInput {
        flex: 1; border: none; border-radius: 20px;
        padding: 8px 14px; font-size: 13px; resize: none; outline: none;
        min-height: 36px; max-height: 90px; overflow-y: auto;
        line-height: 1.5; background: #fff;
    }
    #simSend {
        width: 38px; height: 38px; border-radius: 50%; border: none;
        background: linear-gradient(135deg, #128c7e, #075e54);
        color: #fff; font-size: 14px; cursor: pointer; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center;
        transition: opacity .2s;
    }
    #simSend:hover { opacity: .85; }
    #simSend:disabled { opacity: .4; cursor: default; }

    .bc-dots { display: inline-flex; align-items: center; gap: 4px; padding: 8px 12px; }
    .bc-dots span { width: 6px; height: 6px; border-radius: 50%; background: #aaa; animation: bpulse 1.3s infinite ease-in-out; }
    .bc-dots span:nth-child(2) { animation-delay: .2s; }
    .bc-dots span:nth-child(3) { animation-delay: .4s; }
    @keyframes bpulse {
        0%,60%,100% { transform: translateY(0); opacity: .35; }
        30%          { transform: translateY(-4px); opacity: 1; }
    }

    .debug-json {
        font-size: 11px; font-family: monospace;
        background: #1e1e2e; color: #cdd6f4;
        border-radius: 4px; padding: 10px;
        max-height: 220px; overflow: auto; margin: 0;
        white-space: pre;
    }

    .otp-badge {
        display: inline-block; background: #fcf8e3; color: #8a6d3b;
        border: 1px solid #faebcc; border-radius: 4px;
        padding: 3px 10px; font-size: 12px; font-weight: 600;
        margin-left: 6px; cursor: pointer;
    }
    .otp-badge:hover { background: #faf2cc; }

    .id-bar {
        display: flex; align-items: center; gap: 8px;
        padding: 6px 12px 6px;
        background: #fff; border: 1px solid #e0e4e9;
        border-bottom: none;
        font-size: 12px; color: #555;
    }
    .id-bar input {
        border: 1px solid #dde1e7; border-radius: 4px;
        padding: 3px 8px; font-size: 12px; outline: none; width: 180px;
    }
    .id-bar label { margin: 0; font-weight: normal; }

    #traceList {
        background: #1a1a2e; color: #cdd6f4;
        border-radius: 4px; padding: 8px;
    }
    #traceList::-webkit-scrollbar { width: 4px; }
    #traceList::-webkit-scrollbar-thumb { background: #444; border-radius: 4px; }
</style>
@endpush

@section('content')
<div class="content-wrapper">

    <section class="content-header">
        <h1>
            <i class="fa fa-bug"></i> Bot Simulator
            <small>Debug bot responses without sending real WhatsApp messages</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ url('/admin') }}"><i class="fa fa-home"></i> Home</a></li>
            <li><a href="{{ route('admin.bot.index') }}">Bot</a></li>
            <li class="active">Simulator</li>
        </ol>
    </section>

    <section class="content">
        <div class="sim-wrap">

            {{-- Chat panel --}}
            <div class="sim-chat">
                <div class="box box-primary" style="margin-bottom:0;">
                    <div class="box-header with-border" style="display:flex;align-items:center;justify-content:space-between;">
                        <h3 class="box-title"><i class="fa fa-comments"></i> Conversation</h3>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <span id="otpHint" style="display:none;"></span>
                            <button class="btn btn-xs btn-warning" onclick="resetSession()">
                                <i class="fa fa-refresh"></i> Reset Session
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Identifier bar --}}
                <div class="id-bar">
                    <label>Identifier:</label>
                    <input type="text" id="simIdentifier" value="debug_test" placeholder="debug_test / app:123 / phone">
                    <span style="color:#aaa;font-size:11px;">Use <code>app:{borrower_id}</code> for InApp, phone number for WhatsApp, or any custom string.</span>
                </div>

                {{-- Messages --}}
                <div class="bc-messages" id="simMessages">
                    <div id="simEmpty" style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#888;text-align:center;padding:20px;">
                        <i class="fa fa-comments-o" style="font-size:34px;margin-bottom:8px;opacity:.35;"></i>
                        <span>Send a message to start the conversation.</span>
                    </div>
                    <div class="bc-row bot" id="simTyping" style="display:none;">
                        <div class="bc-av bot"><i class="fa fa-robot"></i></div>
                        <div class="bc-bubble bot"><div class="bc-dots"><span></span><span></span><span></span></div></div>
                    </div>
                </div>

                {{-- Input --}}
                <div class="bc-input-bar">
                    <textarea id="simInput" rows="1"
                        placeholder="Type a message… (Enter to send, Shift+Enter for newline)"
                        onkeydown="simHandleKey(event)"
                        oninput="simAutoResize(this)"></textarea>
                    <button id="simSend" onclick="doSend()" title="Send">
                        <i class="fa fa-paper-plane"></i>
                    </button>
                </div>
            </div>

            {{-- Debug sidebar --}}
            <div class="sim-debug">

                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-info-circle"></i> Session — After</h3>
                    </div>
                    <div class="box-body" style="padding:10px;">
                        <pre class="debug-json" id="dbgAfter">—</pre>
                    </div>
                </div>

                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-history"></i> Session — Before</h3>
                    </div>
                    <div class="box-body" style="padding:10px;">
                        <pre class="debug-json" id="dbgBefore">—</pre>
                    </div>
                </div>

                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-send"></i> All Sends</h3>
                    </div>
                    <div class="box-body" style="padding:10px;">
                        <pre class="debug-json" id="dbgSends">—</pre>
                    </div>
                </div>

                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-list-ul"></i> Trace Log
                            <span id="traceDisabledBadge" style="margin-left:6px;font-size:11px;font-weight:400;color:#aaa;">(BOT_DEBUG_TRACER=false)</span>
                        </h3>
                    </div>
                    <div class="box-body" style="padding:10px;">
                        <div id="traceList" style="font-size:11px;font-family:monospace;max-height:340px;overflow-y:auto;">
                            <span style="color:#aaa;">No trace data yet.</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
</div>
@endsection

@push('script')
<script>
(function () {
    var CSRF = '{{ csrf_token() }}';
    var URL  = '{{ route('admin.bot.simulate') }}';

    var msgBox   = document.getElementById('simMessages');
    var input    = document.getElementById('simInput');
    var sendBtn  = document.getElementById('simSend');
    var typing   = document.getElementById('simTyping');
    var emptyEl  = document.getElementById('simEmpty');
    var otpHint  = document.getElementById('otpHint');

    function scrollBottom() { msgBox.scrollTop = msgBox.scrollHeight; }

    function hideEmpty() {
        if (emptyEl) { emptyEl.style.display = 'none'; emptyEl = null; }
    }

    function ts() {
        return new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
    }

    // ── Plain text bubble ─────────────────────────────────────────────────
    function appendBubble(role, text) {
        hideEmpty();
        var row = document.createElement('div');
        row.className = 'bc-row ' + role;

        var av = document.createElement('div');
        av.className = 'bc-av ' + role;
        av.innerHTML = role === 'bot' ? '<i class="fa fa-robot"></i>' : '<i class="fa fa-user"></i>';

        var bub = document.createElement('div');
        bub.className = 'bc-bubble ' + role;
        bub.textContent = text;

        var t = document.createElement('span');
        t.className = 'bc-ts';
        t.textContent = ts();
        bub.appendChild(t);

        row.appendChild(av);
        row.appendChild(bub);
        msgBox.insertBefore(row, typing);
        scrollBottom();
    }

    // ── Interactive list card ─────────────────────────────────────────────
    function appendListCard(item) {
        hideEmpty();
        var row = document.createElement('div');
        row.className = 'bc-row bot';

        var av = document.createElement('div');
        av.className = 'bc-av bot';
        av.innerHTML = '<i class="fa fa-robot"></i>';

        var card = document.createElement('div');
        card.className = 'bc-list-card';

        // Body text
        var body = document.createElement('div');
        body.className = 'bc-list-body';
        body.textContent = item.body;
        card.appendChild(body);

        // "See Options" toggle button
        var openBtn = document.createElement('div');
        openBtn.className = 'bc-list-open-btn';
        openBtn.innerHTML = '<i class="fa fa-list-ul"></i> ' + escHtml(item.button_text || 'See Options') + ' <span class="bc-list-chevron">▼</span>';
        card.appendChild(openBtn);

        // Sections container (hidden by default, toggle on click)
        var sectionsEl = document.createElement('div');
        sectionsEl.className = 'bc-list-sections';

        (item.sections || []).forEach(function(section) {
            if (section.title) {
                var title = document.createElement('div');
                title.className = 'bc-list-section-title';
                title.textContent = section.title;
                sectionsEl.appendChild(title);
            }
            (section.rows || []).forEach(function(r) {
                var rowEl = document.createElement('div');
                rowEl.className = 'bc-list-row';
                rowEl.setAttribute('data-id', r.id);

                var left = document.createElement('div');
                left.className = 'bc-list-row-left';

                var titleSpan = document.createElement('span');
                titleSpan.className = 'bc-list-row-title';
                titleSpan.textContent = r.title;
                left.appendChild(titleSpan);

                if (r.description) {
                    var descSpan = document.createElement('span');
                    descSpan.className = 'bc-list-row-desc';
                    descSpan.textContent = r.description;
                    left.appendChild(descSpan);
                }

                var arrow = document.createElement('span');
                arrow.className = 'bc-list-row-arrow';
                arrow.textContent = '›';

                rowEl.appendChild(left);
                rowEl.appendChild(arrow);
                rowEl.addEventListener('click', function() {
                    sendMessage(r.id, false);
                });
                sectionsEl.appendChild(rowEl);
            });
        });

        card.appendChild(sectionsEl);

        // Timestamp
        var timeEl = document.createElement('div');
        timeEl.className = 'bc-list-ts';
        timeEl.textContent = ts();
        card.appendChild(timeEl);

        // Toggle expand/collapse
        openBtn.addEventListener('click', function() {
            var open = sectionsEl.classList.toggle('visible');
            openBtn.classList.toggle('open', open);
        });

        // Auto-expand the list so user can pick immediately
        sectionsEl.classList.add('visible');
        openBtn.classList.add('open');

        row.appendChild(av);
        row.appendChild(card);
        msgBox.insertBefore(row, typing);
        scrollBottom();
    }

    // ── Interactive buttons card ──────────────────────────────────────────
    function appendButtonsCard(item) {
        hideEmpty();
        var row = document.createElement('div');
        row.className = 'bc-row bot';

        var av = document.createElement('div');
        av.className = 'bc-av bot';
        av.innerHTML = '<i class="fa fa-robot"></i>';

        var card = document.createElement('div');
        card.className = 'bc-btns-card';

        var body = document.createElement('div');
        body.className = 'bc-btns-body';
        body.textContent = item.body;
        card.appendChild(body);

        var strip = document.createElement('div');
        strip.className = 'bc-btns-strip';

        (item.buttons || []).forEach(function(btn) {
            var b = document.createElement('button');
            b.className = 'bc-reply-btn' + (btn.id === 'cancel' ? ' cancel-btn' : '');
            b.textContent = btn.title;
            b.addEventListener('click', function() {
                sendMessage(btn.id, false);
            });
            strip.appendChild(b);
        });

        card.appendChild(strip);

        var timeEl = document.createElement('div');
        timeEl.className = 'bc-btns-ts';
        timeEl.textContent = ts();
        card.appendChild(timeEl);

        row.appendChild(av);
        row.appendChild(card);
        msgBox.insertBefore(row, typing);
        scrollBottom();
    }

    // ── Route a captured send item to the right renderer ─────────────────
    function appendBotSend(item) {
        if (!item) return;
        if (item.type === 'list')    return appendListCard(item);
        if (item.type === 'buttons') return appendButtonsCard(item);
        if (item.type === 'text')    return appendBubble('bot', item.message);
        // fallback for other types
        appendBubble('bot', '[' + item.type + ']');
    }

    function escHtml(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    function setTyping(on) {
        typing.style.display = on ? 'flex' : 'none';
        if (on) scrollBottom();
    }

    function setDisabled(on) {
        sendBtn.disabled = on;
        input.disabled   = on;
    }

    function showOtp(otp) {
        if (!otp) { otpHint.style.display = 'none'; return; }
        otpHint.innerHTML = 'OTP: <span class="otp-badge" onclick="useOtp(' + otp + ')" title="Click to paste into input">' + otp + '</span>';
        otpHint.style.display = 'inline-flex';
        otpHint.style.alignItems = 'center';
    }

    window.useOtp = function (otp) {
        input.value = String(otp);
        simAutoResize(input);
        input.focus();
    };

    var PHASE_COLORS = {
        session:   '#74c7ec',
        fast_path: '#cba6f7',
        guards:    '#fab387',
        intent:    '#a6e3a1',
        dispatch:  '#f9e2af',
        workflow:  '#89dceb',
        result:    '#f38ba8',
    };

    function renderTrace(events) {
        var list = document.getElementById('traceList');
        var badge = document.getElementById('traceDisabledBadge');

        if (!events || !events.length) {
            if (events && events.length === 0) {
                list.innerHTML = '<span style="color:#aaa;">Tracer enabled — no events recorded.</span>';
                badge.style.display = 'none';
            } else {
                list.innerHTML = '<span style="color:#aaa;">Enable BOT_DEBUG_TRACER=true in .env to see trace.</span>';
                badge.style.display = 'inline';
            }
            return;
        }

        badge.style.display = 'none';
        var html = '';
        events.forEach(function (ev) {
            var color = PHASE_COLORS[ev.phase] || '#cdd6f4';
            var hasData = ev.data && Object.keys(ev.data).length > 0;
            var id = 'tr' + Math.random().toString(36).slice(2);
            html += '<div style="display:flex;align-items:flex-start;gap:6px;padding:3px 0;border-bottom:1px solid #2a2a3e;">';
            html += '<span style="color:#888;min-width:36px;text-align:right;flex-shrink:0;">+' + ev.ms + 'ms</span>';
            html += '<span style="background:' + color + '33;color:' + color + ';border:1px solid ' + color + '55;border-radius:3px;padding:1px 5px;font-size:10px;flex-shrink:0;min-width:62px;text-align:center;">' + ev.phase + '</span>';
            if (hasData) {
                html += '<span style="color:#cdd6f4;flex:1;cursor:pointer;" onclick="document.getElementById(\'' + id + '\').style.display=document.getElementById(\'' + id + '\').style.display===\'none\'?\'block\':\'none\'">';
                html += ev.label + ' <span style="color:#555;font-size:10px;">[+]</span></span>';
                html += '</div>';
                html += '<pre id="' + id + '" style="display:none;margin:0 0 4px 108px;background:#12121f;color:#cdd6f4;padding:6px 8px;border-radius:3px;font-size:10px;overflow-x:auto;">' + JSON.stringify(ev.data, null, 2) + '</pre>';
            } else {
                html += '<span style="color:#cdd6f4;flex:1;">' + ev.label + '</span>';
                html += '</div>';
            }
        });
        list.innerHTML = html;
        list.scrollTop = list.scrollHeight;
    }

    function updateDebug(data) {
        document.getElementById('dbgAfter').textContent  = JSON.stringify(data.session_after,  null, 2);
        document.getElementById('dbgBefore').textContent = JSON.stringify(data.session_before, null, 2);
        document.getElementById('dbgSends').textContent  = JSON.stringify(data.all_sends,      null, 2);
        showOtp(data.otp_generated || null);
        renderTrace(data.trace !== undefined ? data.trace : null);
    }

    function sendMessage(text, resetSession) {
        var identifier = document.getElementById('simIdentifier').value.trim() || 'debug_test';

        appendBubble('user', text);
        input.value = '';
        simAutoResize(input);
        setDisabled(true);
        setTyping(true);

        fetch(URL, {
            method:  'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'Accept':       'application/json',
            },
            body: JSON.stringify({
                identifier:    identifier,
                message:       text,
                type:          'text',
                reset_session: resetSession || false,
            }),
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            setTyping(false);
            setDisabled(false);

            var sends = data.all_sends || [];
            if (data.error) {
                appendBubble('bot', '⚠ Error: ' + data.error);
            } else if (sends.length > 0) {
                sends.forEach(function(item) { appendBotSend(item); });
            } else {
                appendBubble('bot', '(no reply captured)');
            }

            updateDebug(data);
        })
        .catch(function (err) {
            setTyping(false);
            setDisabled(false);
            appendBubble('bot', '⚠ Request failed: ' + err.message);
        });
    }

    window.doSend = function () {
        var text = input.value.trim();
        if (!text) return;
        sendMessage(text, false);
    };

    window.resetSession = function () {
        var identifier = document.getElementById('simIdentifier').value.trim() || 'debug_test';
        fetch(URL, {
            method:  'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'Accept':       'application/json',
            },
            body: JSON.stringify({ identifier: identifier, message: 'hi', type: 'text', reset_session: true }),
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            var sends = data.all_sends || [];
            if (sends.length > 0) {
                sends.forEach(function(item) { appendBotSend(item); });
            } else {
                appendBubble('bot', '🔄 Session reset.');
            }
            updateDebug(data);
        });
    };

    window.simHandleKey = function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            doSend();
        }
    };

    window.simAutoResize = function (el) {
        el.style.height = 'auto';
        el.style.height = Math.min(el.scrollHeight, 90) + 'px';
    };
}());
</script>
@endpush
