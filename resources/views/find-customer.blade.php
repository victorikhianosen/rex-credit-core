<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Find Customer</title>
    <style>
        body { background: #0f1117; color: #d7dae0; font-family: ui-monospace, Menlo, Consolas, monospace; margin: 0; padding: 24px; }
        .card { background: #171a21; border: 1px solid #2a2e38; border-radius: 8px; padding: 20px; max-width: 900px; }
        .muted { color: #8b8fa3; }
        form { margin-top: 16px; display: flex; gap: 8px; }
        input[type=text] { flex: 1; background: #0f1117; border: 1px solid #2a2e38; border-radius: 6px; padding: 10px 12px; color: #d7dae0; font: inherit; }
        button { background: #3027b9; color: #fff; border: 0; border-radius: 6px; padding: 10px 18px; font: inherit; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 13px; }
        th, td { text-align: left; padding: 6px 10px; border-bottom: 1px solid #2a2e38; }
        th { color: #8b8fa3; font-weight: 600; }
        .type-borrower { color: #3ddc84; }
        .type-savings { color: #5b9bff; }
        .type-business { color: #e5a84d; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Find Customer / Business</h2>
        <p class="muted">Search by account number, phone, email, or name. Shows which company_id/branch_id a record actually belongs to — staff lists are scoped to your own company, so a record in another company never shows up there even though it exists.</p>

        <form method="get">
            <input type="text" name="q" value="{{ $q }}" placeholder="e.g. 9610000045, +234..., jane@email.com, Jomata">
            <button type="submit">Search</button>
        </form>

        @if ($q !== '')
            @if (empty($results))
                <p class="muted" style="margin-top:20px">No borrower, savings account, or business matched "{{ $q }}".</p>
            @else
                <table>
                    <tr><th>Type</th><th>Name</th><th>ID</th><th>company_id</th><th>Company</th><th>branch_id</th></tr>
                    @foreach ($results as $r)
                        <tr>
                            <td class="type-{{ $r['type'] }}">{{ $r['type'] }}</td>
                            <td>{{ $r['label'] }}</td>
                            <td>#{{ $r['id'] }}</td>
                            <td>{{ $r['company_id'] ?? '—' }}</td>
                            <td>{{ $r['company_name'] ?? '—' }}</td>
                            <td>{{ $r['branch_id'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </table>
                <p class="muted" style="margin-top:16px">If this company_id isn't the one you're logged into on the admin dashboard, that's why the customer/business is invisible there — switch to (or log in under) that company to see it.</p>
            @endif
        @endif
    </div>
</body>
</html>
