<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Fix Company ID</title>
    <style>
        body { background: #0f1117; color: #d7dae0; font-family: ui-monospace, Menlo, Consolas, monospace; margin: 0; padding: 24px; }
        .card { background: #171a21; border: 1px solid #2a2e38; border-radius: 8px; padding: 20px; max-width: 800px; }
        .ok { color: #3ddc84; }
        .warn { color: #e5c23d; }
        .muted { color: #8b8fa3; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13px; }
        th, td { text-align: left; padding: 6px 10px; border-bottom: 1px solid #2a2e38; }
        th { color: #8b8fa3; font-weight: 600; }
        a.apply { display: inline-block; margin-top: 16px; background: #c0392b; color: #fff; text-decoration: none; padding: 10px 18px; border-radius: 6px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Fix Company ID — {{ $from }} → {{ $to }}{{ $branchTo !== null ? ' (and branch_id → '.$branchTo.')' : '' }}</h2>

        @if ($apply)
            <p class="ok">Applied. Rows below were moved from company_id {{ $from }} to {{ $to }}.</p>
        @else
            <p class="warn">Preview only — nothing has been changed yet.</p>
        @endif

        <table>
            <tr><th>Table</th><th>Rows at company_id {{ $from }}</th><th>Status</th></tr>
            @foreach ($results as $r)
                <tr>
                    <td>{{ $r['label'] }}</td>
                    <td>{{ $r['count'] }}</td>
                    <td class="{{ $r['moved'] ? 'ok' : 'muted' }}">{{ $r['moved'] ? 'moved' : ($r['count'] > 0 ? 'pending' : 'none') }}</td>
                </tr>
            @endforeach
        </table>

        @if (! $apply)
            <a class="apply" href="?from={{ $from }}&to={{ $to }}{{ $branchTo !== null ? '&branch_to='.$branchTo : '' }}&apply=1">Apply — move these rows to company_id {{ $to }}{{ $branchTo !== null ? ' / branch_id '.$branchTo : '' }}</a>
        @else
            <p class="muted" style="margin-top:16px">Safe to re-run the preview — it will now show 0 rows remaining at company_id {{ $from }}.</p>
        @endif
    </div>
</body>
</html>
