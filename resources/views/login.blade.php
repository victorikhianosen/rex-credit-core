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
  .forgot-row {
    text-align: right;
    margin-bottom: 1rem;
    margin-top: -.6rem;
  }
  .forgot-row a {
    font-size: .82rem;
    color: #0B1D6E;
    text-decoration: none;
    font-weight: 500;
  }
  .forgot-row a:hover { text-decoration: underline; }
</style>

<div class="login-panel">
  <div class="login-card">

    <div class="logo-top">
      <img src="{{ asset('images/rex-logo-dark.svg') }}" alt="{{ config('app.name') }}" style="height: 40px;">
    </div>

    <h2>Login as an Admin</h2>
    <p class="subtitle">Kindly enter your details below to get started</p>

    @if ($errors->any())
      <div class="alert alert-danger py-2 px-3 mb-3 w-100" style="border-radius:10px; font-size:.875rem;">
        {{ $errors->first() }}
      </div>
    @endif

    <form action="/login" method="post" class="login-form disabled_form" id="form">
      @csrf
      <input type="hidden" name="logging_in" value="1">

      <div>
        <label class="field-label" for="email">Email address</label>
        <div class="field-wrap">
          <input type="email" id="email" name="email"
                 placeholder="Enter your email address"
                 value="{{ old('email') }}" required>
        </div>
      </div>

      <div>
        <label class="field-label" for="password">Password</label>
        <div class="field-wrap">
          <input type="password" id="password" name="password"
                 placeholder="Enter your password" required>
          <button type="button" class="toggle-pw" onclick="togglePassword()">
            <i class="fa fa-eye" id="toggleIcon"></i>
          </button>
        </div>
      </div>

      <div class="forgot-row">
        <a href="/forgot_password">Forgot password?</a>
      </div>

      <button type="submit" class="btn-signin disabled_btn" id="signin-btn">
        Login
      </button>
    </form>

  </div>
</div>

<script>
  function togglePassword() {
    const pw   = document.getElementById('password');
    const icon = document.getElementById('toggleIcon');
    if (pw.type === 'password') {
      pw.type = 'text';
      icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
      pw.type = 'password';
      icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
  }

  $('#form').on('submit', function () {
    $('#signin-btn').prop('disabled', true)
                    .html("<i class='fa fa-spinner fa-spin'></i> Please wait…");
    return true;
  });
</script>

@endsection("auth_content")
