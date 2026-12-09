<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>My Logs</title>
    <style>
        * { box-sizing: border-box; }
        body { background: #0b0d12; color: #d7dae0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; margin: 0; display: flex; height: 100vh; overflow: hidden; }

        /* sidebar */
        aside { width: 280px; flex-shrink: 0; background: #0f1117; border-right: 1px solid #1f2430; overflow-y: auto; padding: 16px; }
        aside h1 { font-size: 16px; color: #fff; margin: 0 0 16px; }
        aside .label { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; margin: 18px 0 8px; }
        .file-row { display: block; padding: 8px 10px; border-radius: 6px; color: #aeb4c2; text-decoration: none; font-size: 13px; margin-bottom: 2px; display: flex; justify-content: space-between; gap: 8px; }
        .file-row:hover { background: #171a21; }
        .file-row.active { background: #1b2742; color: #8fb3ff; }
        .file-row .size { color: #5c6373; font-size: 11px; flex-shrink: 0; }

        /* main */
        main { flex: 1; display: flex; flex-direction: column; min-width: 0; height: 100vh; overflow: hidden; }
        .scroll { flex: 1; overflow-y: auto; min-height: 0; }
        header { padding: 14px 20px; border-bottom: 1px solid #1f2430; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; background: #0f1117; flex-shrink: 0; }
        header form { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; flex: 1; }
        input[type=text], input[type=number], select { background: #171a21; color: #d7dae0; border: 1px solid #262b38; border-radius: 6px; padding: 7px 10px; font-size: 13px; }
        input[type=text] { flex: 1; min-width: 200px; }
        input[type=number] { width: 80px; }
        button { background: #3056d3; color: #fff; border: none; border-radius: 6px; padding: 7px 14px; font-size: 13px; cursor: pointer; }
        .meta { padding: 10px 20px; color: #6b7280; font-size: 12px; border-bottom: 1px solid #1f2430; }

        table { width: 100%; border-collapse: collapse; }
        thead th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .03em; color: #6b7280; padding: 10px 20px; border-bottom: 1px solid #1f2430; position: sticky; top: 0; background: #0b0d12; }
        tbody tr.row { cursor: pointer; border-bottom: 1px solid #151924; }
        tbody tr.row:hover { background: #12151d; }
        tbody td { padding: 10px 20px; font-size: 13px; vertical-align: top; white-space: nowrap; }
        td.message { white-space: normal; color: #c7cbd4; font-family: ui-monospace, Menlo, Consolas, monospace; }
        td.datetime { color: #8b8fa3; font-variant-numeric: tabular-nums; }
        td.env { color: #6b7280; }

        .pill { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 600; }
        .pill.INFO { background: #15233f; color: #6fa4ff; }
        .pill.WARNING { background: #3a2c0f; color: #e8b64a; }
        .pill.ERROR, .pill.CRITICAL, .pill.EMERGENCY, .pill.ALERT { background: #3a1416; color: #f07178; }
        .pill.DEBUG { background: #1c1f26; color: #8b8fa3; }

        tr.detail { display: none; }
        tr.detail.open { display: table-row; }
        tr.detail td { background: #0e1016; padding: 16px 20px 20px; white-space: normal; }
        pre { background: #10131a; border: 1px solid #1f2430; border-radius: 8px; padding: 14px; overflow-x: auto; font-size: 12.5px; line-height: 1.6; color: #c7cbd4; margin: 10px 0 0; }
        .empty { padding: 60px; text-align: center; color: #6b7280; }

        .pager { display: flex; justify-content: center; align-items: center; gap: 16px; padding: 16px; border-top: 1px solid #1f2430; }
        .pager a, .pager span { padding: 7px 14px; border-radius: 6px; font-size: 13px; text-decoration: none; }
        .pager a { background: #171a21; color: #d7dae0; border: 1px solid #262b38; }
        .pager a:hover { background: #1f2430; }
        .pager .disabled { color: #4b5160; }
        .pager .current { color: #8b8fa3; }
    </style>
</head>
<body>
    <aside>
        <h1>My Logs</h1>
        <div class="label">Log files</div>
        @foreach ($files as $f)
            <a class="file-row {{ $f === $file ? 'active' : '' }}" href="{{ url('/my-logs') }}?file={{ urlencode($f) }}">
                <span>{{ $f }}</span>
            </a>
        @endforeach
    </aside>

    <main>
        <header>
            <form method="GET" action="{{ url('/my-logs') }}">
                <input type="hidden" name="file" value="{{ $file }}">
                <input type="text" name="q" value="{{ $query }}" placeholder="Search...">
                <select name="level" onchange="this.form.submit()">
                    <option value="">All levels</option>
                    @foreach (['INFO','WARNING','ERROR','CRITICAL','DEBUG'] as $l)
                        <option value="{{ $l }}" @selected($level === $l)>{{ $l }}</option>
                    @endforeach
                </select>
                <button type="submit">Filter</button>
            </form>
        </header>

        <div class="scroll">
        <div class="meta">Page {{ $page }} · {{ count($entries) }} of up to {{ $perPage }} entries in {{ $file ?? '—' }}, newest first.</div>

        @if (empty($entries))
            <div class="empty">No log entries match.</div>
        @else
            <table>
                <thead>
                    <tr><th style="width:110px;">Severity</th><th style="width:170px;">Datetime</th><th style="width:90px;">Env</th><th>Message</th></tr>
                </thead>
                <tbody>
                    @foreach ($entries as $i => $e)
                        <tr class="row" onclick="document.getElementById('d{{ $i }}').classList.toggle('open')">
                            <td><span class="pill {{ $e['level'] }}">{{ $e['level'] }}</span></td>
                            <td class="datetime">{{ $e['datetime'] }}</td>
                            <td class="env">{{ $e['env'] }}</td>
                            <td class="message">{{ \Illuminate\Support\Str::limit($e['message'], 140) }}</td>
                        </tr>
                        <tr class="detail" id="d{{ $i }}">
                            <td colspan="4">
                                <div><strong>Message</strong></div>
                                <pre>{{ $e['message'] }}</pre>
                                @if ($e['context'])
                                    <div style="margin-top:14px;"><strong>Context</strong></div>
                                    <pre>{{ $e['context'] }}</pre>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @php
                $pageUrl = fn ($p) => url('/my-logs') . '?' . http_build_query(['file' => $file, 'q' => $query, 'level' => $level, 'page' => $p]);
            @endphp
            <div class="pager">
                @if ($hasPrev)
                    <a href="{{ $pageUrl($page - 1) }}">&larr; Newer</a>
                @else
                    <span class="disabled">&larr; Newer</span>
                @endif
                <span class="current">Page {{ $page }}</span>
                @if ($hasNext)
                    <a href="{{ $pageUrl($page + 1) }}">Older &rarr;</a>
                @else
                    <span class="disabled">Older &rarr;</span>
                @endif
            </div>
        @endif
        </div>
    </main>
</body>
</html>
