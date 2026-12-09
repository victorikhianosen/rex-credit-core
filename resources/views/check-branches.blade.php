<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Check Branches</title>
    <style>
        body { background: #0f1117; color: #d7dae0; font-family: ui-monospace, Menlo, Consolas, monospace; margin: 0; padding: 24px; }
        .card { background: #171a21; border: 1px solid #2a2e38; border-radius: 8px; padding: 20px; max-width: 1100px; margin-bottom: 20px; }
        .muted { color: #8b8fa3; }
        form { margin-top: 16px; display: flex; gap: 8px; flex-wrap: wrap; }
        input[type=text] { background: #0f1117; border: 1px solid #2a2e38; border-radius: 6px; padding: 10px 12px; color: #d7dae0; font: inherit; width: 160px; }
        button { background: #3027b9; color: #fff; border: 0; border-radius: 6px; padding: 10px 18px; font: inherit; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13px; }
        th, td { text-align: left; padding: 6px 10px; border-bottom: 1px solid #2a2e38; }
        th { color: #8b8fa3; font-weight: 600; }
        h2 { margin-bottom: 4px; }
        h3 { margin-top: 0; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Check Branches</h2>
        <p class="muted">Every borrower, business and staff user, unscoped, with their actual company_id/branch_id — a record missing from a normal staff list is almost always sitting under a different company or branch than the one you're logged into. Shows up to {{ $limit }} of each, most recent first.</p>
        <form method="get">
            <input type="text" name="company_id" value="{{ $companyId }}" placeholder="company_id">
            <input type="text" name="branch_id" value="{{ $branchId }}" placeholder="branch_id">
            <button type="submit">Filter</button>
        </form>
    </div>

    @foreach ([['Borrowers', $borrowers], ['Businesses', $businesses], ['Staff Users', $users]] as [$title, $rows])
        <div class="card">
            <h3>{{ $title }} ({{ $rows->count() }})</h3>
            @if ($rows->isEmpty())
                <p class="muted">None{{ $companyId || $branchId ? ' match that filter.' : '.' }}</p>
            @else
                <table>
                    <tr><th>Name</th><th>ID</th><th>company_id</th><th>Company</th><th>branch_id</th><th>Branch</th></tr>
                    @foreach ($rows as $r)
                        <tr>
                            <td>{{ $r['label'] }}</td>
                            <td>#{{ $r['id'] }}</td>
                            <td>{{ $r['company_id'] ?? '—' }}</td>
                            <td>{{ $r['company_name'] ?? '—' }}</td>
                            <td>{{ $r['branch_id'] ?? '—' }}</td>
                            <td>{{ $r['branch_name'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>
    @endforeach
</body>
</html>
