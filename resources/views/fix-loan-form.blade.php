<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Fix Loan Form Schemas</title>
    <style>
        body { background: #0f1117; color: #d7dae0; font-family: ui-monospace, Menlo, Consolas, monospace; margin: 0; padding: 24px; }
        .card { background: #171a21; border: 1px solid #2a2e38; border-radius: 8px; padding: 20px; max-width: 700px; }
        .ok { color: #3ddc84; }
        .fail { color: #e5484d; }
        .muted { color: #8b8fa3; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13px; }
        th, td { text-align: left; padding: 6px 10px; border-bottom: 1px solid #2a2e38; }
        th { color: #8b8fa3; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Fix Loan Form Schemas</h2>

        <table>
            <tr><th>Loan Type</th><th>Before</th><th>After</th><th>Action</th></tr>
            @foreach ($results as $r)
                <tr>
                    <td>{{ $r['loan_type'] }}</td>
                    <td class="{{ $r['before'] === 'active' ? 'ok' : 'fail' }}">{{ $r['before'] }}</td>
                    <td class="{{ $r['after'] === 'active' ? 'ok' : 'fail' }}">{{ $r['after'] }}</td>
                    <td class="{{ $r['action'] === 'seeded' ? 'ok' : 'muted' }}">{{ $r['action'] }}</td>
                </tr>
            @endforeach
        </table>
        <p class="muted" style="margin-top:16px;">Safe to run again — a type already active is left alone.</p>
    </div>
</body>
</html>
