@extends("layouts.auth")

@section("auth_content")  
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

<style>
    .register-box-body .form-group.has-feedback {
      position: relative;
    }

    .register-box-body .has-feedback .form-control {
      padding-left: 48px;
      padding-right: 48px;
    }

    .register-box-body .has-feedback .form-control-feedback {
      position: absolute;
      left: 18px;
      top: 50%;
      transform: translateY(-50%);
      z-index: 2;
      width: 18px;
      line-height: 1;
      color: #111827;
      pointer-events: none;
      text-align: center;
    }

    .password-container {
      display: flex;
      align-items: center;
      gap: 5px;
      position: relative;
    }

    .toggle-btn {
      cursor: pointer;
      background-color: transparent;
      border: none;
      font-size: 16px;
      right: 5px;
      position: absolute;
      opacity: 0.5;
    }
  </style>
<div class="flex-1 signup_auth">
  <div class="_login signup_">

    <div class="login-logo d-flex justify-content-center align-items-center">
    </div><!-- /.login-logo -->
    <div class="login-box-body">
      <br>
      <h3 class="m-0">Welcome to {{ucwords(env('APP_NAME'))}}</h3>
      <div class="row">
        <div class="col-sm-12" id="divCheckError"></div>
      </div>
      <div class="register-box-body">
        <p class="m-0">Create an account.</p>


        <form action="/register" method="post" class="disabled_form">
          @csrf
          <div class="my-5"></div>
          <input type="hidden" name="register" value="1">
          <div class="form-group has-feedback">
            <input type="password" name="register_passcode" class="form-control" placeholder="Registration Passcode" required autocomplete="off">
            <span class="fa fa-key form-control-feedback"></span>
          </div>
          <div class="form-group has-feedback">
            <input type="text" name="first_name" value="" id="inputFirstName" class="form-control" placeholder="First Name" required>
            <span class="fa fa-user  form-control-feedback"></span>
          </div>
          <div class="form-group has-feedback">
            <input type="text" name="last_name" value="" id="inputLastName" class="form-control" placeholder="Last Name" required>
            <span class="fa fa-user  form-control-feedback"></span>
          </div>
          <div class="form-group has-feedback">
            <input type="email" id="register_email" name="register_email" value="" class="form-control" placeholder="Email" required>
            <span class="fa fa-envelope form-control-feedback"></span>
            <div id="hint"></div>
          </div>

          <div class="form-group has-feedback" style="position: relative;">
            <input type="password" name="new_password" onKeyUp="checkPasswordMatch();" id="inputNewPassword" class="form-control" placeholder="Password (min 8 characters)" required>
            <span class="fa fa-lock form-control-feedback"></span>
            <!-- Icon button for toggle -->
            <span type="" onclick="togglePassword()" class="" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border: none;">
              <i class="fa fa-eye-slash" id="toggleIcon"></i>
            </span>
          </div>

          <div class="form-group has-feedback">
            <input type="password" name="retype_password" class="form-control" id="inputRetypePassword" value="" onKeyUp="checkPasswordMatch();" placeholder="Re-type  Password" required>
            <span class="fa fa-lock form-control-feedback"></span>
          </div>
          <div class="row">
            <div class="col-sm-12 text-danger text-center text-bold registrationFormAlert" id="divCheckPasswordMatch"></div>
          </div>

          <div class="row d-flex">
            <div class="checkbox d-flex col-xs-12">
              <label class="d-flex" style="align-items: center ;">
                <input type="checkbox" name="agree_terms_privacy" id="inputAgreeTermsPrivacy" value="1" required> <small> &nbsp; I agree with the <a href="/read/privacy" target="_blank">Privacy Policy</a> and <a href="/read/terms" target="_blank">Terms of Services</a></small>
              </label>
            </div>
          </div>
          <div class="row">
            <!-- /.col -->
            <div class="col-xs-12">
              <button id="submit" type="submit" class="btn disabled_btn btn-primary btn-block btn-flat submit-button">Register</button>
            </div>
            <div class="form-group d-flex justify-content-center">
              <p class="m-0">Already have an account? &nbsp;<a href="/login"
                  class="fw-bold _text-secondary-2">Login</a></p>
            </div>
            <div class="my-5"></div>

            <!-- /.col -->
          </div>
        </form>

        <script>
          function checkPasswordMatch() {
            var password = $("#inputNewPassword").val();
            var confirmPassword = $("#inputRetypePassword").val();
            var passwordStrengthMessage = validatePasswordStrength(password);
            $("#divCheckPasswordMatch").html("");

            // Check if passwords match
            if (password != confirmPassword) {
              $("#divCheckPasswordMatch").html("Passwords do not match<br><br>");
              $("#submit").prop("disabled", true);
            }
            // Check if password meets strength requirements
            else if (passwordStrengthMessage) {
              $("#divCheckPasswordMatch").html(passwordStrengthMessage + "<br><br>");
              $("#submit").prop("disabled", true);
            }
            // Check if password is less than 8 characters
            else if (password.length < 8) {
              $("#divCheckPasswordMatch").html("Password must be 8 characters or more<br><br>");
              $("#submit").prop("disabled", true);
            }
            // If everything is fine, enable the submit button
            else {
              $("#divCheckPasswordMatch").html("");
              $("#submit").prop("disabled", false);
            }
          }

          // Function to validate password strength
          function validatePasswordStrength(password) {
            var minLength = 8;
            var strengthMessage = "";

            // Check minimum length
            if (password.length < minLength) {
              strengthMessage = "Password must be at least " + minLength + " characters long.";
            }
            // Check for at least one lowercase letter
            else if (!/[a-z]/.test(password)) {
              strengthMessage = "Password must contain at least one lowercase letter.";
            }
            // Check for at least one uppercase letter
            else if (!/[A-Z]/.test(password)) {
              strengthMessage = "Password must contain at least one uppercase letter.";
            }
            // Check for at least one number
            else if (!/[0-9]/.test(password)) {
              strengthMessage = "Password must contain at least one digit.";
            }
            // Check for at least one special character
            else if (!/[!@#\$%\^\&*\)\(+=._-]/.test(password)) {
              strengthMessage = "Password must contain at least one special character.";
            }

            return strengthMessage;
          }

          $(document).ready(function() {
            $("#inputNewPassword, #inputRetypePassword").keyup(checkPasswordMatch);
            $("#inputNewPassword, #inputRetypePassword").blur(checkPasswordMatch);
          });
        </script>

        <script src="/include/js/mailcheck.min.js"></script>
        <script type="text/javascript">
          var $email = $('#register_email');
          var $hint = $("#hint");

          $email.on('blur', function() {
            $hint.css('display', 'none').empty();
            $(this).mailcheck({
              suggested: function(element, suggestion) {
                if (!$hint.html()) {
                  // First error - fill in/show entire hint element
                  var suggestion = "Did you mean <span class='suggestion'>" +
                    "<span class='address'>" + suggestion.address + "</span>" +
                    "@<a href='#' class='domain'>" + suggestion.domain +
                    "</a></span>?";

                  $hint.html(suggestion).fadeIn(150);
                } else {
                  // Subsequent errors
                  $(".address").html(suggestion.address);
                  $(".domain").html(suggestion.domain);
                }
              }
            });
          });

          $hint.on('click', '.domain', function() {
            // On click, fill in the field with the suggestion and remove the hint
            $email.val($(".suggestion").text());
            $hint.fadeOut(200, function() {
              $(this).empty();
            });
            return false;
          });
          function togglePassword() {
            const passwordInput = document.getElementById('inputNewPassword');
            const toggleIcon = document.getElementById('toggle-icon-password');
            const isPasswordType = passwordInput.getAttribute('type') === 'password';

            passwordInput.setAttribute('type', isPasswordType ? 'text' : 'password');
            toggleIcon.className = isPasswordType ? 'fas fa-eye-slash' : 'fas fa-eye';
          }
          function toggleRetypePassword() {
            const passwordInput = document.getElementById('inputRetypePassword');
            const toggleIcon = document.getElementById('toggle-icon-password-retype');
            const isPasswordType = passwordInput.getAttribute('type') === 'password';

            passwordInput.setAttribute('type', isPasswordType ? 'text' : 'password');
            toggleIcon.className = isPasswordType ? 'fas fa-eye-slash' : 'fas fa-eye';
          }
        </script>

        <script>
          function togglePassword() {
            const passwordField = document.getElementById("inputNewPassword");
            const passwordField1 = document.getElementById("inputRetypePassword");
            const toggleIcon = document.getElementById("toggleIcon");

            if (passwordField.type === "password") {
              passwordField.type = "text";
              passwordField1.type = "text";
              toggleIcon.classList.remove("fa-eye");
              toggleIcon.classList.add("fa-eye-slash");
            } else {
              passwordField.type = "password";
              passwordField1.type = "password";
              toggleIcon.classList.remove("fa-eye-slash");
              toggleIcon.classList.add("fa-eye");
            }
          }
        </script>
      </div>
    </div>
  </div>
</div>
@endsection
