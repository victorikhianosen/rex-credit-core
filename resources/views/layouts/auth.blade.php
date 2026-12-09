<!doctype html>
<html lang="en">

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

    <link rel="Shortcut Icon" type="image/ico" href="https://newsletter.tribearc.com/images/favicon.png">
    <!-- Link Swiper's CSS -->
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css" />
    <title>{{env('APP_NAME')}} - @yield('title')</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.1.1/css/all.min.css"
        integrity="sha512-ioRJH7yXnyX+7fXTQEKPULWkMn3CqMcapK0NNtCN8q//sW7ZeVFcbMJ9RvX99TwDg6P8rAH2IqUSt2TLab4Xmw=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="/assets/assets/lib/toastr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css"
        integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
    <link rel="stylesheet" href="/css/theme.bundle.css" />
    <link rel="stylesheet" href="/css/app.css" />
    <script src="/assets/assets/lib/jquery.min.js"></script>


</head>

<body style="overflow-x: hidden;">
    <section class="auth-cover" style="overflow-x: hidden; min-height: 100vh;">
        <div class="d-flex" style="min-height: 100vh;">
            <div class="w-50 d-lg-flex d-none d-sm-none d-md-none flex-column justify-content-center align-items-center"
                 style="min-height: 100vh; background-color: #0B1D6E; position: relative; overflow: hidden;">

                <!-- subtle radial glow behind the logo, matches splash feel -->
                <div style="
                    position: absolute;
                    width: 480px; height: 480px;
                    background: radial-gradient(circle, rgba(100,130,255,0.18) 0%, transparent 70%);
                    top: 50%; left: 50%;
                    transform: translate(-50%, -50%);
                    pointer-events: none;">
                </div>

                <img src="{{ asset('images/rex-logo-light.svg') }}"
                     alt="{{ config('app.name') }}"
                     style="width: 200px; position: relative; z-index: 1;">
            </div>
            @yield('auth_content')
    </section>

    <script src="https://cdn.bootcss.com/jquery/2.2.4/jquery.min.js"></script>
    <script src="/bootstrap5/bootstrap.min.js" crossorigin="anonymous"></script>

    <script src="/assets/assets/lib/toastr.min.js"></script>

    @yield('js_after')
    @include('layouts.flashMessage')
    <script>
        $(".disabled_form").on('submit', function(e) {
            $(".disabled_btn").prop('disabled', true);
        })
    </script>

    <script>
        function basicFormCheck() {
            return true;
            var first_name = $('#first_name').val();
            var last_name = $('#last_name').val();


            var allFilled = first_name !== "" && last_name !== "" && last_name.toLowerCase() != first_name.toLowerCase()

        }

        $('#first_name, #last_name').on('keyup', function() {
            basicFormCheck();
        });
    </script>
</body>

</html>