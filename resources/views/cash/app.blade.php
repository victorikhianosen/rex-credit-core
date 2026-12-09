<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Wallet App')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
</head>
<body class="bg-dark text-white">
    <div class="container text-center mt-4">
        @yield('content')
    </div>

    <!-- Bottom Navigation -->
    <footer class="fixed-bottom bg-dark py-2">
        <div class="d-flex justify-content-around text-white">
            <a href="#" class="text-white text-decoration-none"><i class="bi bi-house-door"></i> Home</a>
            <a href="#" class="text-white text-decoration-none"><i class="bi bi-plus-circle"></i> Add</a>
            <a href="#" class="text-white text-decoration-none"><i class="bi bi-person"></i> Profile</a>
        </div>
    </footer>
</body>
</html>
