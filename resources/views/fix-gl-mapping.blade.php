<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Fix GL Mapping</title>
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
        <h2>Fix GL Mapping</h2>

        @if ($results->isEmpty())
            <p class="muted">Every company already has a complete savings GL mapping. Nothing to do.</p>
        @else
            <table>
                <tr><th>Company</th><th>Product</th><th>Action</th><th>GL</th></tr>
                @foreach ($results as $r)
                    <tr>
                        <td>#{{ $r['company_id'] }}</td>
                        <td>#{{ $r['product_id'] }}</td>
                        <td class="{{ $r['action'] === 'fixed' ? 'ok' : 'fail' }}">{{ $r['action'] }}</td>
                        <td>{{ $r['coa_id'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </table>
            <p class="muted" style="margin-top:16px;">Safe to run again — a product already fixed is left alone.</p>
        @endif
    </div>
</body>
</html>
