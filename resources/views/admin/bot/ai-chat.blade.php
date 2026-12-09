@extends('layouts.admin')

@section('page-title')
Rex AI Chat — {{ $borrower->first_name }} {{ $borrower->last_name }}
@endsection

@push('page-script')
<style>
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
        background: linear-gradient(135deg, #1a52c4, #0a1628);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .bc-topbar .bot-meta { flex: 1; line-height: 1.3; }
    .bc-topbar .bot-meta strong { font-size: 14px; color: #222; display: block; }
    .bc-topbar .bot-meta small  { font-size: 12px; color: #888; }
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
    .bc-status.on  { background: #dff0d8; color: #3c763d; }
    .bc-status.off { background: #f2dede; color: #a94442; }
    .bc-messages {
        height: 520px;
        overflow-y: auto;
        background: #f5f7fa;
        padding: 20px 16px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .bc-messages::-webkit-scrollbar { width: 4px; }
    .bc-messages::-webkit-scrollbar-thumb { background: #ccc; border-radius: 4px; }
    .bc-row { display: flex; align-items: flex-end; gap: 8px; }
    .bc-row.user { flex-direction: row-reverse; }
    .bc-av {
        width: 28px; height: 28px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 11px; flex-shrink: 0; margin-bottom: 2px;
    }
    .bc-av.bot  { background: linear-gradient(135deg, #1a52c4, #0a1628); color: #fff; }
    .bc-av.user { background: linear-gradient(135deg, #5cb85c, #3d8b3d); color: #fff; }
    .bc-row.bot + .bc-row.bot .bc-av,
    .bc-row.user + .bc-row.user .bc-av { visibility: hidden; }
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
        background: #fff; color: #222;
        border: 1px solid #e0e4e9;
        border-bottom-left-radius: 4px;
        box-shadow: 0 1px 3px rgba(0,0,0,.05);
    }
    .bc-bubble.user {
        background: linear-gradient(135deg, #1a52c4, #0a1628);
        color: #fff; border-bottom-right-radius: 4px;
    }
    .bc-ts { display: block; font-size: 10px; margin-top: 4px; text-align: right; opacity: .55; }
    .bc-empty {
        flex: 1; display: flex; flex-direction: column;
        align-items: center; justify-content: center;
        color: #aaa; text-align: center; padding: 20px;
    }
    .bc-empty i { font-size: 38px; margin-bottom: 10px; opacity: .35; }

    /* Typing / tool indicator */
    #bcTyping { display: none; }
    .bc-indicator {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 9px 14px;
        font-size: 12.5px; color: #666; font-style: italic;
    }
    .bc-dots {
        display: inline-flex; align-items: center; gap: 4px;
    }
    .bc-dots span {
        width: 6px; height: 6px; border-radius: 50%;
        background: #aaa; animation: bpulse 1.3s infinite ease-in-out;
    }
    .bc-dots span:nth-child(2) { animation-delay: .2s; }
    .bc-dots span:nth-child(3) { animation-delay: .4s; }
    @keyframes bpulse {
        0%,60%,100% { transform: translateY(0); opacity: .35; }
        30%          { transform: translateY(-4px); opacity: 1; }
    }

    /* Input bar */
    .bc-input-bar {
        display: flex; align-items: flex-end; gap: 8px;
        padding: 10px 12px; background: #fff;
        border-top: 1px solid #e0e4e9; border-radius: 0 0 4px 4px;
    }
    #bcInput {
        flex: 1; border: 1.5px solid #dde1e7; border-radius: 20px;
        padding: 9px 15px; font-size: 13.5px; resize: none; outline: none;
        min-height: 38px; max-height: 100px; overflow-y: auto; line-height: 1.5;
        transition: border-color .2s; background: #f8f9fb;
    }
    #bcInput:focus { border-color: #2d6be4; background: #fff; }
    #bcSend {
        width: 40px; height: 40px; border-radius: 50%; border: none;
        background: linear-gradient(135deg, #2d6be4, #1a52c4);
        color: #fff; font-size: 15px; cursor: pointer; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center;
        transition: opacity .2s;
    }
    #bcSend:hover { opacity: .88; }
    #bcSend:disabled { opacity: .4; cursor: default; }

    /* Sidebar */
    .bc-info-table td { padding: 6px 4px; font-size: 13px; vertical-align: middle; }
    .bc-info-table td:first-child { color: #888; width: 95px; }
    .bc-info-table td:last-child { font-weight: 500; }

    /* AI badge */
    .ai-badge {
        display: inline-flex; align-items: center; gap: 5px;
        background: linear-gradient(135deg, #2d6be4, #1a52c4);
        color: #fff; font-size: 11px; font-weight: 700;
        padding: 2px 9px; border-radius: 12px; letter-spacing: .03em;
    }
</style>
@endpush

@section('content')
<div class="content-wrapper">

    <section class="content-header">
        <h1>
            <i class="fa fa-comments"></i>
            Rex AI Chat
            <small>{{ $borrower->first_name }} {{ $borrower->last_name }} &mdash; Borrower #{{ $borrowerId }}</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ url('/admin') }}"><i class="fa fa-home"></i> Home</a></li>
            <li><a href="{{ route('admin.bot.index') }}">In-App Bot</a></li>
            <li class="active">Rex AI</li>
        </ol>
    </section>

    <section class="content">
        <div class="row">

            {{-- Chat column --}}
            <div class="col-md-8 col-lg-9">
                <div class="box" style="margin-bottom:0; border-radius:4px; border-color:#2d6be4;">

                    {{-- Top bar --}}
                    <div class="bc-topbar">
                        <div class="bot-av"><i class="fa fa-robot"></i></div>
                        <div class="bot-meta">
                            <strong>Rex AI <span class="ai-badge"><i class="fa fa-bolt"></i> MCP Server</span></strong>
                            <small>{{ $borrower->first_name }} {{ $borrower->last_name }} &bull; session: {{ $sessionId }}</small>
                        </div>
                        <span id="bcStatus" class="bc-status on">● Ready</span>
                    </div>

                    {{-- Messages --}}
                    <div class="bc-messages" id="bcMessages">
                        <div class="bc-empty" id="bcEmpty">
                            <i class="fa fa-comments-o"></i>
                            <span>Rex AI is ready.<br>Send a message to start testing.</span>
                        </div>

                        {{-- Typing / tool indicator row --}}
                        <div class="bc-row bot" id="bcTyping">
                            <div class="bc-av bot"><i class="fa fa-robot"></i></div>
                            <div class="bc-bubble bot">
                                <div class="bc-indicator">
                                    <div class="bc-dots"><span></span><span></span><span></span></div>
                                    <span id="bcToolLabel"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Input --}}
                    <div class="bc-input-bar">
                        <textarea id="bcInput" rows="1"
                            placeholder="Type a message… (Enter to send, Shift+Enter for new line)"
                            onkeydown="bcHandleKey(event)"
                            oninput="bcAutoResize(this)"></textarea>
                        <button id="bcSend" onclick="bcSend()" title="Send">
                            <i class="fa fa-paper-plane"></i>
                        </button>
                    </div>

                </div>
            </div>

            {{-- Sidebar --}}
            <div class="col-md-4 col-lg-3">

                <div class="box box-primary">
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
                                <td>Engine</td>
                                <td><span class="label label-primary">Rex AI (MCP)</span></td>
                            </tr>
                            <tr>
                                <td>MCP&nbsp;URL</td>
                                <td style="font-size:11px;font-family:monospace;word-break:break-all;">{{ $mcpUrl }}</td>
                            </tr>
                            <tr>
                                <td>Mode</td>
                                <td><span class="label label-success">HTTP</span></td>
                            </tr>
                        </table>
                    </div>
                    <div class="box-footer">
                        <form method="POST" action="{{ route('admin.bot.ai-clear') }}"
                              onsubmit="return confirm('Clear this AI session? All conversation history will be deleted.')">
                            @csrf
                            <input type="hidden" name="borrower_id" value="{{ $borrowerId }}">
                            <button type="submit" class="btn btn-warning btn-sm btn-block">
                                <i class="fa fa-trash"></i> Clear AI Session
                            </button>
                        </form>
                    </div>
                </div>

                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-flask"></i> Quick Tests</h3>
                    </div>
                    <div class="box-body" style="padding:10px;">
                        @foreach([
                            'What is my balance?',
                            'Show my transaction history',
                            'What can you do?',
                            'What is Rex?',
                            'What is the savings interest rate?',
                            'Show my loans',
                            'How do I contact Rex?',
                        ] as $q)
                        <button class="btn btn-default btn-xs btn-block"
                                style="margin-bottom:5px; text-align:left;"
                                onclick="bcFill({{ json_encode($q) }})">
                            {{ $q }}
                        </button>
                        @endforeach
                    </div>
                </div>

                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-link"></i> Switch Bot</h3>
                    </div>
                    <div class="box-body" style="padding:10px;">
                        <a href="{{ route('admin.bot.chat', $borrowerId) }}"
                           class="btn btn-default btn-sm btn-block">
                            <i class="fa fa-plug"></i> Legacy BotEngine (Socket)
                        </a>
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
    var BORROWER_ID  = {{ $borrowerId }};
    var CSRF_TOKEN   = '{{ csrf_token() }}';
    var STREAM_URL   = '{{ route('admin.bot.ai-stream') }}';

    var messages   = document.getElementById('bcMessages');
    var input      = document.getElementById('bcInput');
    var sendBtn    = document.getElementById('bcSend');
    var typingRow  = document.getElementById('bcTyping');
    var toolLabel  = document.getElementById('bcToolLabel');
    var emptyEl    = document.getElementById('bcEmpty');
    var statusEl   = document.getElementById('bcStatus');

    var currentBubble = null;   // the bot bubble being streamed into
    var streaming     = false;

    // ── helpers ──────────────────────────────────────────────────────────────

    function scrollBottom() {
        messages.scrollTop = messages.scrollHeight;
    }

    function hideEmpty() {
        if (emptyEl) { emptyEl.style.display = 'none'; emptyEl = null; }
    }

    function ts() {
        return new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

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

        var span = document.createElement('span');
        span.className = 'bc-ts';
        span.textContent = ts();
        bub.appendChild(span);

        row.appendChild(av);
        row.appendChild(bub);
        messages.insertBefore(row, typingRow);
        scrollBottom();
        return bub;   // return bubble so caller can append tokens
    }

    function setTyping(on, label) {
        typingRow.style.display = on ? 'flex' : 'none';
        toolLabel.textContent   = label || '';
        if (on) scrollBottom();
    }

    function setDisabled(on) {
        sendBtn.disabled = on;
        input.disabled   = on;
        streaming        = on;
    }

    function setStatus(msg, cls) {
        statusEl.textContent = msg;
        statusEl.className   = 'bc-status' + (cls ? ' ' + cls : '');
    }

    var TOOL_LABELS = {
        check_balance:        'Checking your balance…',
        transaction_history:  'Loading transactions…',
        lookup_recipient:     'Verifying recipient…',
        execute_transfer:     'Processing transfer…',
        pay_airtime:          'Buying airtime…',
        pay_data:             'Buying data…',
        lookup_bill_account:  'Looking up account…',
        pay_electricity:      'Paying electricity…',
        pay_cable_tv:         'Paying cable TV…',
        get_bill_providers:   'Fetching providers…',
        get_data_plans:       'Loading data plans…',
        get_tv_bouquets:      'Loading packages…',
        list_savings_plans:   'Loading savings plans…',
        create_savings_plan:  'Creating savings plan…',
        calculate_savings_plan:'Calculating plan…',
        topup_savings_plan:   'Topping up plan…',
        list_investments:     'Loading investments…',
        create_investment:    'Booking deposit…',
        calculate_investment: 'Calculating returns…',
        check_savings_penalty:'Checking penalty…',
        terminate_savings_plan:'Terminating plan…',
        withdraw_savings_plan: 'Processing withdrawal…',
        get_loan_types:       'Loading loan types…',
        list_loans:           'Loading loans…',
        apply_for_loan:       'Submitting application…',
        get_loan_details:     'Loading loan details…',
        make_loan_repayment:  'Processing repayment…',
        get_rex_info:         'Looking up info…',
    };

    // ── HTTP send ────────────────────────────────────────────────────────────

    function bcSend() {
        var text = input.value.trim();
        if (!text || streaming) return;

        appendBubble('user', text);
        input.value = '';
        bcAutoResize(input);
        setDisabled(true);
        setTyping(true, 'Thinking…');
        setStatus('● Waiting…', 'on');

        fetch(STREAM_URL, {
            method:  'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'Accept':       'application/json',
            },
            body: JSON.stringify({
                message:     text,
                borrower_id: BORROWER_ID,
            }),
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            setTyping(false);
            var reply = data.error ? ('⚠️ ' + data.error) : (data.reply || '(no response)');
            appendBubble('bot', reply);
            finish();
        })
        .catch(function () {
            setTyping(false);
            appendBubble('bot', '⚠️ Could not reach MCP server. Is it running?');
            setStatus('✕ Error', 'off');
            finish();
        });
    }

    function finish() {
        setDisabled(false);
        setStatus('● Ready', 'on');
        scrollBottom();
    }

    // ── input helpers ────────────────────────────────────────────────────────

    window.bcFill = function (text) {
        input.value = text;
        bcAutoResize(input);
        input.focus();
    };

    window.bcSend = bcSend;

    window.bcHandleKey = function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); bcSend(); }
    };

    window.bcAutoResize = function (el) {
        el.style.height = 'auto';
        el.style.height = Math.min(el.scrollHeight, 100) + 'px';
    };

    // Focus input on load
    input.focus();
}());
</script>
@endpush
