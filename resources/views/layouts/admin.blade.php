<!DOCTYPE html>
<html>

<head>


  <meta http-equiv="Content-Type" content="text/html; charset=utf-8">

  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>@yield('page-title')</title>
  <!-- Tell the browser to be responsive to screen width -->
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

  <meta name="csrf-token" content="{{ csrf_token() }}">

  <link rel="shortcut icon" href="/images/favicon.png" type="image/x-icon" />
  <!-- Bootstrap 3.3.5 -->
  <link rel="stylesheet" href="/bootstrap/css/bootstrap.min.css">

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">



  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
  <!-- Ionicons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/2.0.1/css/ionicons.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="/dist/css/skins/skin-blue.min.css">
  <link rel="stylesheet" href="/plugins/timepicker/bootstrap-timepicker.min.css">
  <link rel="stylesheet" href="/plugins/select2/select2_new.min.css">
  <link rel="stylesheet" href="/dist/css/AdminLTE.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.2/min/dropzone.min.css">


  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">


  <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
  <!--[if lt IE 9]>
            <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
            <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
        <![endif]-->
  <link rel="stylesheet" href="/css/style_new4.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js" integrity="sha512-3P8rXCuGJdNZOnUx/03c1jOTnMn3rP63nBip5gOP2qmUh5YAdVAvFZ1E+QLZZbC1rtMrQb+mah3AfYW11RUrWA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <!-- <script src="/plugins/jQuery/jQuery-2.1.4.min.js"></script> -->
  <script src="/assets/assets/lib/toastr.min.js"></script>
  <script src="/dist/js/jquery-confirm.min.js"></script>
  <link rel="stylesheet" type="text/css" href="/dist/css/jquery-confirm.min.css">
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <style>
    .select2-selection__choice {
      background-color: #3c8dbc !important;
      color: white !important;
    }
  </style>

  @stack('page-script')


  <style type="text/css">
    #progress {
      width: 500px;
      border: 1px solid #aaa;
      height: 20px;
    }

    #progress .bar {
      background-color: #ccc;
      height: 20px;
    }

    .logo-lg img {
      width: 100%;
    }
  </style>
  <link rel="stylesheet" type="text/css" href="/css/perfect-scrollbar.css">
  <link rel="stylesheet" type="text/css" href="/css/search_new.css">




</head>

<body class="hold-transition sidebar-mini">
  <div class="preload"></div>
  <div class="wrapper">
    <!-- Main Header -->

    @include('partials.header')
    <!-- Left side column. contains the logo and sidebar -->
    @include('partials.aside')
    <!-- Content Wrapper. Contains page content -->
    @yield('content')

  </div><!-- ./wrapper -->
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <script>
    $('.select-2').select2({
      closeOnSelect: false
    });
  </script>
  @include('layouts.flashMessage')

  <script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.2/min/dropzone.min.js"></script>

  <script src="/bootstrap/js/bootstrap.min.js"></script>
  <!-- <script src="/dist/js/app.min.js"></script> -->

  <script>
    Dropzone.options.myDropzone = {
      url: "/upload-file",
      // acceptedFiles: "image/*,application/pdf,.psd",
      maxFilesize: 25, // MB
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
      },
      maxFiles: 10,
      init: function() {
        this.on("success", function(file, response) {
          console.log(file, response)
          file.upload.uuid = response.file;
          let uploaded = $("#uploaded_files").val();
          uploaded = uploaded == "" ? response.file : uploaded + "," + response.file;
          $("#uploaded_files").val(uploaded)
        });
        this.on('error', function(file, errorMessage, xhr) {
          let _this = this;
          toastr.error(errorMessage, "", defaultSetting)
        });
        this.on('addedfile', function(file) {
          var removeButton = Dropzone.createElement('<button class="btn btn-danger btn-sm mt-1">x</button>');

          var _this = this;

          removeButton.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $.post(`/upload-file/delete`, {
              uuid: file.upload.uuid
            })
            $("#uploaded_file").val("")
            _this.removeFile(file);
          });

          file.previewElement.appendChild(removeButton);
        });
      }
    };
    Dropzone.options.myDropzonesingle = {
      url: "/upload-file",
      // acceptedFiles: "image/*,application/pdf,.psd",
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
      },
      maxFilesize: 5, // MB
      maxFiles: 1,
      init: function() {
        this.on("success", function(file, response) {
          file.upload.uuid = response.file;
          $("#uploaded_file").val(response.file)
        });
        this.on('error', function(file, errorMessage, xhr) {
          let _this = this;
          toastr.error(errorMessage, "", defaultSetting)
        });
        this.on('addedfile', function(file) {
          var removeButton = Dropzone.createElement('<button class="btn btn-danger btn-sm mt-1">x</button>');

          var _this = this;

          removeButton.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $.post(`/upload-file/delete`, {
              uuid: file.upload.uuid
            })
            $("#uploaded_file").val("")
            _this.removeFile(file);
          });

          file.previewElement.appendChild(removeButton);
        });
      }
    };
  </script>

  @stack('script')
  <script>
    $(".dropdown-toggle").on("click", function(e) {
      let $parent = $(this).parent()
      let dropdown = $parent.children("ul")
      if (dropdown.hasClass("d-block")) {
        dropdown.removeClass("d-block")
        dropdown.css({
          display: "none"
        })
      } else {
        dropdown.addClass("d-block")
        dropdown.css({
          display: "block"
        })
      }
    })
  </script>



  <style>
      .box-body .container {
    width: 100%;
}

    #loader {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      background: rgba(0, 0, 0, 0.7);
      padding: 20px;
      border-radius: 5px;
      color: white;
      font-size: 16px;
      text-align: center;
    }

    .spinner {
      width: 40px;
      height: 40px;
      border: 5px solid rgba(255, 255, 255, 0.3);
      border-top: 5px solid #ffffff;
      border-radius: 50%;
      animation: spin 1s linear infinite;
      margin-bottom: 10px;
    }

    @keyframes spin {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }
  </style>

  <div id="loader" style="display: none;">
    <div class="spinner"></div>
    <p>Processing...</p>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", function() {
      const forms = document.querySelectorAll("form"); // Select all forms
      const loader = document.getElementById("loader");

      forms.forEach(form => {
        form.addEventListener("submit", function(event) {
          // A prior handler (e.g. onsubmit="return confirm(...)", or a
          // page-level submit handler that runs validation) may have
          // already cancelled this submission — leave it alone.
          if (event.defaultPrevented) {
            return;
          }

          // Block genuine duplicate submits. Use a flag this handler sets
          // itself — NOT clickedButton.disabled, because page-level submit
          // handlers commonly do $('.submit-button').prop('disabled', true)
          // in the same dispatch (they run first, since they're registered
          // during parsing), which would make a first click look like a
          // repeat and get preventDefault()'d here.
          if (form.dataset.submitting === "1") {
            event.preventDefault();
            return;
          }
          form.dataset.submitting = "1";

          const clickedButton = event.submitter; // Get the clicked submit button

          if (clickedButton) {
            // Store the button value in a hidden input
            let hiddenInput = document.createElement("input");
            hiddenInput.type = "hidden";
            hiddenInput.name = clickedButton.name;
            hiddenInput.value = clickedButton.value;
            form.appendChild(hiddenInput);

            clickedButton.disabled = true; // Disable only the clicked button
          }

          if (loader) {
            loader.style.display = "flex"; // Show loader
          }
        });
      });
    });
  </script>

  <script>
    // Guard against a stray modal backdrop being left on screen (with body
    // still locked from scrolling) if a modal is dismissed/cancelled and
    // Bootstrap's own cleanup doesn't run for any reason.
    $(document).on('hidden.bs.modal', '.modal', function() {
      if ($('.modal.in, .modal.show').length === 0) {
        $('body').removeClass('modal-open').css('padding-right', '');
        $('.modal-backdrop').remove();
      }
    });
  </script>

@auth
@php $adminSocketUrl = rtrim(config('socket.node_url', ''), '/'); @endphp
<script src="https://cdn.socket.io/4.7.5/socket.io.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script>
(function () {
    var NODE_URL = '{{ $adminSocketUrl }}';
    var USER_ID  = '{{ auth()->id() }}';
    var CHANNEL  = 'admin-user-' + USER_ID;

    if (!NODE_URL || typeof io === 'undefined') return;

    var notificationAudio = new Audio('/audio/soundsgoodmusic-alarm-2-375697.mp3');
    var audioUnlocked = false;

    function unlockAudio() {
        if (audioUnlocked) return;
        notificationAudio.play().then(function () {
            notificationAudio.pause();
            notificationAudio.currentTime = 0;
            audioUnlocked = true;
        }).catch(function () {});
    }

    document.addEventListener('click', unlockAudio, { once: false });
    document.addEventListener('keydown', unlockAudio, { once: false });

    function playNotificationSound() {
        notificationAudio.currentTime = 0;
        notificationAudio.play().catch(function () {});
    }

    var socket = io(NODE_URL, {
        reconnectionAttempts: 5,
        timeout: 8000,
    });

    socket.on('connect', function () {
        socket.emit('subscribe', { channel: CHANNEL });
    });

    var _uploadAlertQueue = [];
    var _uploadAlertRunning = false;

    function _showNextUploadAlert() {
        if (_uploadAlertRunning || _uploadAlertQueue.length === 0) return;
        _uploadAlertRunning = true;
        var opts = _uploadAlertQueue.shift();
        Swal.fire(opts).then(function () {
            _uploadAlertRunning = false;
            _showNextUploadAlert();
        });
    }

    socket.on('bulk-upload-completed', function (data) {
        playNotificationSound();
        var uploaded = data.uploaded || 0;
        var skipped  = data.skipped  || 0;
        var msg      = data.message  || 'Bulk upload finished.';
        _uploadAlertQueue.push({
            title: 'Bulk Upload Complete',
            html:
                '<p style="margin-bottom:8px;">' + msg + '</p>' +
                '<div style="display:flex;justify-content:center;gap:24px;margin-top:8px;">' +
                    '<span><strong>' + uploaded + '</strong><br><small>Inserted</small></span>' +
                    '<span><strong>' + skipped  + '</strong><br><small>Skipped</small></span>' +
                '</div>',
            icon: uploaded > 0 ? 'success' : 'warning',
            confirmButtonText: 'OK',
            confirmButtonColor: '#3085d6',
        });
        _showNextUploadAlert();
    });

    socket.on('eod-started', function (data) {
        playNotificationSound();
        _uploadAlertQueue.push({
            title: 'End of Day Started',
            html:
                '<p style="margin-bottom:6px;">EOD is now running in the background.</p>' +
                '<p style="margin-bottom:6px;"><small>Started at: <strong>' + (data.started_at || '') + '</strong></small></p>' +
                '<p style="color:#888;font-size:13px;">You will receive another notification when it completes.</p>',
            icon: 'info',
            confirmButtonText: 'Got it',
            confirmButtonColor: '#3085d6',
        });
        _showNextUploadAlert();
    });

    socket.on('eod-completed', function (data) {
        playNotificationSound();
        var success = data.success !== false;
        _uploadAlertQueue.push({
            title: success ? 'End of Day Complete' : 'End of Day Failed',
            html:
                '<p style="margin-bottom:6px;">' + (data.message || '') + '</p>' +
                '<div style="display:flex;justify-content:center;gap:32px;margin-top:10px;">' +
                    '<span><strong>' + (data.new_business_date || '') + '</strong><br><small>New Business Date</small></span>' +
                    '<span><strong>' + (data.duration || '') + '</strong><br><small>Duration</small></span>' +
                '</div>',
            icon: success ? 'success' : 'error',
            confirmButtonText: 'OK',
            confirmButtonColor: success ? '#28a745' : '#d33',
            didClose: success ? function () { window.location.reload(); } : undefined,
        });
        _showNextUploadAlert();
    });
})();
</script>
@endauth

</body>

</html>
