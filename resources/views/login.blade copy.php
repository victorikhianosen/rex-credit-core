<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Login - TribeArc</title>
  <!-- Tell the browser to be responsive to screen width -->
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="shortcut icon" href="https://www./favicon.ico" type="image/x-icon" />
  <!-- Bootstrap 3.3.5 -->
  <link rel="stylesheet" href="/bootstrap/css/bootstrap.min.css">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.4.0/css/font-awesome.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="/dist/css/AdminLTE.min.css">
  <script type="text/javascript" src="/include/js/jstz.min.js"></script>
  <script src="/plugins/jQuery/jQuery-2.1.4.min.js"></script>
  <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
  <!--[if lt IE 9]>
        <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
        <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
  <style type="text/css">
    .prompt {
      text-align: center;
      font-size: 0.9em;
    }

    #hint {
      color: #B94A48;
      display: none;
      font-size: 0.9em;
    }

    .domain {
      color: #08c;
      font-weight: bold;
      text-decoration: underline;
    }

    .loader,
    .loader:before,
    .loader:after {
      border-radius: 50%;
    }

    .loader {
      color: #ffffff;
      font-size: 11px;
      text-indent: -99999em;
      margin: 5px auto;
      position: relative;
      width: 5em;
      height: 5em;
      box-shadow: inset 0 0 0 1em;
      -webkit-transform: translateZ(0);
      -ms-transform: translateZ(0);
      transform: translateZ(0);
    }

    .loader:before,
    .loader:after {
      position: absolute;
      content: '';
    }

    .loader:before {
      width: 2.6em;
      height: 5.1em;
      background: #0dc5c1;
      border-radius: 5.1em 0 0 5.1em;
      top: -0.1em;
      left: -0.1em;
      -webkit-transform-origin: 2.6em 2.55em;
      transform-origin: 2.6em 2.55em;
      -webkit-animation: load2 2s infinite ease 1.5s;
      animation: load2 2s infinite ease 1.5s;
    }

    .loader:after {
      width: 2.6em;
      height: 5.1em;
      background: #0dc5c1;
      border-radius: 0 5.1em 5.1em 0;
      top: -0.1em;
      left: 2.55em;
      -webkit-transform-origin: 0px 2.55em;
      transform-origin: 0px 2.55em;
      -webkit-animation: load2 2s infinite ease;
      animation: load2 2s infinite ease;
    }

    @-webkit-keyframes load2 {
      0% {
        -webkit-transform: rotate(0deg);
        transform: rotate(0deg);
      }

      100% {
        -webkit-transform: rotate(360deg);
        transform: rotate(360deg);
      }
    }

    @keyframes load2 {
      0% {
        -webkit-transform: rotate(0deg);
        transform: rotate(0deg);
      }

      100% {
        -webkit-transform: rotate(360deg);
        transform: rotate(360deg);
      }
    }
  </style>
</head>

<body class="hold-transition login-page">
  <div class="login-box">
    <div class="login-logo">
      <b>Login</b>
    </div><!-- /.login-logo -->
    <div class="login-box-body">

      <p class="login-box-msg">Sign in to start your session</p>
      <form action="/login" method="post" id="form">
        @csrf
        <input type="hidden" name="logging_in" value="1">
        <div class="form-group has-feedback">
          <input type="email" name="email" class="form-control" placeholder="Email" value="" required>
          <span class="fa fa-envelope form-control-feedback"></span>
        </div>
        <div class="form-group has-feedback">
          <input type="password" name="password" id="password" class="form-control" placeholder="Password" required>
          <span class="fa fa-lock form-control-feedback"></span>
          <button type="button" onclick="togglePassword()" class="btn btn-sm btn-secondary" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%);">
            Show
          </button>
        </div>
        <div class="row">
          <div class="col-xs-6">
            <a href="/forgot_password">I forgot my password</a>
          </div>
          <div class="col-xs-6 text-center">
            <button type="submit" class="btn btn-primary btn-block btn-flat" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait">Sign In</button>

            <script type="text/javascript">
              $('#form').on('submit', function(e) {

                $(this).find('button[type=submit]').prop('disabled', true);
                $('.btn').prop('disabled', true);
                $('.btn').button('loading');
                return true;
              });
            </script>
          </div><!-- /.col -->
        </div>
        <hr>
        <p class="text-bold"><u>Optional:</u> Two-Factor Authentication if enabled</p>
        <div class="form-group has-feedback">
          <input type="text" name="two_factor_code" class="form-control" placeholder="Security Code from Google Authenticator" value="">
          <span class="fa fa-phone form-control-feedback"></span>
        </div>
      </form>
    </div><!-- /.login-box-body -->
  </div>
  <!-- Bootstrap 3.3.5 -->
  <script src="/bootstrap/js/bootstrap.min.js"></script>
  <script>
    function togglePassword() {
      const passwordField = document.getElementById("password");
      const toggleButton = passwordField.nextElementSibling.nextElementSibling;

      if (passwordField.type === "password") {
        passwordField.type = "text";
        toggleButton.textContent = "Hide";
      } else {
        passwordField.type = "password";
        toggleButton.textContent = "Show";
      }
    }
  </script>
</body>

</html>