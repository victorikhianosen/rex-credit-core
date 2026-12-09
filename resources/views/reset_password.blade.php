@extends("layouts.auth")

@section("auth_content")

<style>
  .login-panel {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    background-color: #eef0f8;
    padding: 2rem;
  }
  .login-card {
    width: 100%;
    max-width: 440px;
    display: flex;
    flex-direction: column;
    align-items: center;
  }
  .login-card .logo-top {
    margin-bottom: 1.75rem;
  }
  .login-card h2 {
    font-size: 1.6rem;
    font-weight: 800;
    color: #0B1D6E;
    margin-bottom: .35rem;
    text-align: center;
  }
  .login-card .subtitle {
    font-size: .9rem;
    color: #9ca3af;
    margin-bottom: 2rem;
    text-align: center;
  }
  .login-form {
    width: 100%;
  }
  .field-label {
    font-size: .85rem;
    font-weight: 600;
    color: #1f2937;
    margin-bottom: .4rem;
    display: block;
    text-align: center;
  }
  .field-wrap {
    position: relative;
    margin-bottom: 1.25rem;
  }
  .field-wrap input {
    width: 100%;
    border: none;
    border-radius: 12px;
    padding: .85rem 1.1rem;
    font-size: .95rem;
    color: #111827;
    background: #ffffff;
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    transition: box-shadow .2s;
    outline: none;
  }
  .field-wrap input:focus {
    box-shadow: 0 0 0 2.5px #0B1D6E, 0 2px 8px rgba(11,29,110,0.08);
  }
  .field-wrap input::placeholder { color: #c4c9d4; }
  .toggle-pw {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #9ca3af;
    font-size: .9rem;
    background: none;
    border: none;
    padding: 0;
  }

  /* OTP boxes */
  .otp-row {
    display: flex;
    gap: .6rem;
    justify-content: center;
    margin-bottom: 1.5rem;
  }
  .otp-box {
    width: 48px;
    height: 56px;
    text-align: center;
    font-size: 1.4rem;
    font-weight: 700;
    color: #0B1D6E;
    border: none;
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    outline: none;
    transition: box-shadow .2s;
  }
  .otp-box:focus {
    box-shadow: 0 0 0 2.5px #0B1D6E, 0 2px 8px rgba(11,29,110,0.08);
  }

  .btn-signin {
    width: 100%;
    padding: .9rem;
    background-color: #0B1D6E;
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: background-color .2s, opacity .2s;
    margin-top: .5rem;
    letter-spacing: .3px;
  }
  .btn-signin:hover { background-color: #0d2382; }
  .btn-signin:disabled { opacity: .6; cursor: not-allowed; }
  .back-row {
    text-align: center;
    margin-top: 1.25rem;
  }
  .back-row a {
    font-size: .85rem;
    color: #0B1D6E;
    text-decoration: none;
    font-weight: 600;
  }
  .back-row a:hover { text-decoration: underline; }
</style>

<div class="login-panel">
  <div class="login-card">

    <div class="logo-top">
      <img src="{{ asset('images/rex-logo-dark.svg') }}" alt="{{ config('app.name') }}" style="height: 40px;">
    </div>

    <h2>Reset Password</h2>
    <p class="subtitle">Enter the 6-digit code sent to your email and your new password</p>

    @if (session('success'))
      <div class="alert alert-success py-2 px-3 mb-3 w-100" style="border-radius:10px; font-size:.875rem;">
        {{ session('success') }}
      </div>
    @endif
    @if (session('error'))
      <div class="alert alert-danger py-2 px-3 mb-3 w-100" style="border-radius:10px; font-size:.875rem;">
        {{ session('error') }}
      </div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger py-2 px-3 mb-3 w-100" style="border-radius:10px; font-size:.875rem;">
        {{ $errors->first() }}
      </div>
    @endif

    <form action="/reset-password" method="post" class="login-form disabled_form" id="form">
      @csrf
      <input type="hidden" name="logging_in" value="1">
      <input type="hidden" name="code" id="code">

      <label class="field-label">Reset Code</label>
      <div class="otp-row" id="otpRow">
        @for ($i = 0; $i < 6; $i++)
          <input type="text" inputmode="numeric" maxlength="1" class="otp-box" data-otp-index="{{ $i }}" autocomplete="one-time-code">
        @endfor
      </div>

      <div>
        <label class="field-label" style="text-align:left" for="inputNewPassword">New Password</label>
        <div class="field-wrap">
          <input type="password" name="password" id="inputNewPassword"
                 placeholder="Password (min 8 characters)" minlength="8" onKeyUp="checkPasswordMatch();" required>
          <button type="button" class="toggle-pw" onclick="togglePassword()">
            <i class="fa fa-eye" id="toggle-icon-password"></i>
          </button>
        </div>
      </div>

      <div>
        <label class="field-label" style="text-align:left" for="inputRetypePassword">Confirm Password</label>
        <div class="field-wrap">
          <input type="password" name="password_confirmation" id="inputRetypePassword"
                 placeholder="Retype password" onKeyUp="checkPasswordMatch();" required>
          <button type="button" class="toggle-pw" onclick="toggleRetypePassword()">
            <i class="fa fa-eye" id="toggle-icon-password-retype"></i>
          </button>
        </div>
      </div>

      <div class="text-danger text-center" id="divCheckPasswordMatch" style="font-size:.82rem;margin-bottom:.5rem"></div>

      <button type="submit" class="btn-signin disabled_btn" id="submit-btn">
        Reset Password
      </button>
    </form>

    <div class="back-row">
      <a href="/login">← Back to login</a>
    </div>

  </div>
</div>

<script>
  // OTP boxes: digits only, auto-advance/back, paste support — joined into the
  // hidden #code field the backend actually validates against.
  (function () {
    const boxes = Array.from(document.querySelectorAll('.otp-box'));
    const hidden = document.getElementById('code');

    function sync() {
      hidden.value = boxes.map(b => b.value).join('');
    }

    boxes.forEach((box, i) => {
      box.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 1);
        sync();
        if (this.value && boxes[i + 1]) boxes[i + 1].focus();
      });
      box.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !this.value && boxes[i - 1]) {
          boxes[i - 1].focus();
        }
      });
      box.addEventListener('paste', function (e) {
        const digits = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6).split('');
        if (!digits.length) return;
        e.preventDefault();
        digits.forEach((d, idx) => { if (boxes[idx]) boxes[idx].value = d; });
        sync();
        (boxes[digits.length - 1] || boxes[boxes.length - 1]).focus();
      });
    });

    if (boxes[0]) boxes[0].focus();
  })();

  function checkPasswordMatch() {
    var password = $("#inputNewPassword").val();
    var confirmPassword = $("#inputRetypePassword").val();
    var passwordStrengthMessage = validatePasswordStrength(password);

    $("#divCheckPasswordMatch").html("");

    if (passwordStrengthMessage) {
      $("#divCheckPasswordMatch").html(passwordStrengthMessage);
      $("#submit-btn").prop("disabled", true);
    } else if (password.length < 8) {
      $("#submit-btn").prop("disabled", true);
    } else if (password != confirmPassword) {
      $("#divCheckPasswordMatch").html("Passwords do not match");
      $("#submit-btn").prop("disabled", true);
    } else {
      $("#divCheckPasswordMatch").html("");
      $("#submit-btn").prop("disabled", false);
    }
  }

  function validatePasswordStrength(password) {
    var minLength = 8;
    var strengthMessage = "";
    // Matches the backend's emoji ranges exactly (resetPasswordToken in UserController).
    var emojiPattern = /[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\u{2300}-\u{23FF}\u{2B00}-\u{2BFF}\u{FE0F}\u{200D}\u{1F1E6}-\u{1F1FF}]/u;

    if (password.length < minLength) {
      strengthMessage = "Password must be at least " + minLength + " characters long.";
    } else if (emojiPattern.test(password)) {
      strengthMessage = "Password may not contain emoji.";
    }

    return strengthMessage;
  }

  function togglePassword() {
    const passwordInput = document.getElementById('inputNewPassword');
    const toggleIcon = document.getElementById('toggle-icon-password');
    const isPasswordType = passwordInput.getAttribute('type') === 'password';
    passwordInput.setAttribute('type', isPasswordType ? 'text' : 'password');
    toggleIcon.className = isPasswordType ? 'fa fa-eye-slash' : 'fa fa-eye';
  }

  function toggleRetypePassword() {
    const passwordInput = document.getElementById('inputRetypePassword');
    const toggleIcon = document.getElementById('toggle-icon-password-retype');
    const isPasswordType = passwordInput.getAttribute('type') === 'password';
    passwordInput.setAttribute('type', isPasswordType ? 'text' : 'password');
    toggleIcon.className = isPasswordType ? 'fa fa-eye-slash' : 'fa fa-eye';
  }

  $('#form').on('submit', function () {
    $('#submit-btn').prop('disabled', true)
                    .html("<i class='fa fa-spinner fa-spin'></i> Please wait…");
    return true;
  });
</script>

@endsection("auth_content")
