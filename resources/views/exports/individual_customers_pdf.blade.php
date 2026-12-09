<!DOCTYPE html>
<html>

<head>
    <title>Individual Customer Report</title>
    <style>
        body {
            font-family: sans-serif;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        th,
        td {
            border: 1px solid #222;
            padding: 6px;
            text-align: left;
            font-size: 11px;
        }

        th {
            background: #f0f0f0;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <h2>Individual Customer Report</h2>
    <p>Generated on {{ now()->format('d M Y, h:i A') }}</p>

    <table>
        <thead>
            <tr>
                @foreach($columns as $col)
                <th>{{ ucwords(str_replace('_', ' ', $col)) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
            <tr>
                @foreach($columns as $col)
                <td>{{ $row[$col] ?? '' }}</td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>