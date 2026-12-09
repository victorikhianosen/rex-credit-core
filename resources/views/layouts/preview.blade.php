<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Report Preview')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- Bootstrap (optional if you already load it globally) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- FontAwesome (optional, for icons) --}}
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

    <style>
        body {
            padding: 1rem;
            background: #f9f9f9;
        }

        .table-responsive {
            max-height: 85vh;
            overflow: auto;
            background: white;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        th,
        td {
            white-space: nowrap;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: white;
            }
        }
    </style>

    @stack('head')
</head>

<body>
    <div class="no-print mb-3 d-flex justify-content-between align-items-center">
        <h3 class="m-0">@yield('title', 'Report Preview')</h3>
        <div>
            @yield('actions')
        </div>
    </div>

    <div>
        @yield('content')
    </div>

    @stack('scripts')
</body>

</html>