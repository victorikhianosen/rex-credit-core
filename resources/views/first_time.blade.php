@extends("layouts.auth")

@section("auth_content")

<style>
  .login-panel {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    background-color: #f5f6fa;
    padding: 2rem;
  }
  .login-card {
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 8px 40px rgba(11, 29, 110, 0.10);
    padding: 2.5rem 2.75rem;
    width: 100%;
    max-width: 480px;
  }
  .login-card .brand-mark {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 2rem;
  }
  .login-card h2 {
    font-size: 1.5rem;
    font-weight: 700;
    color: #0B1D6E;
    margin-bottom: .25rem;
  }
  .login-card .subtitle {
    font-size: .875rem;
    color: #6b7280;
    margin-bottom: 1.75rem;
  }
  .login-card label {
    font-size: .8rem;
    font-weight: 600;
    color: #374151;
    margin-bottom: .35rem;
    display: block;
    text-transform: uppercase;
    letter-spacing: .5px;
  }
  .login-card .form-control,
  .login-card .form-select {
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    padding: .72rem 1rem;
    font-size: .95rem;
    color: #111827;
    background: #f9fafb;
    transition: border-color .2s, box-shadow .2s;
    width: 100%;
    margin-bottom: 1.1rem;
  }
  .login-card .form-control:focus,
  .login-card .form-select:focus {
    border-color: #0B1D6E;
    box-shadow: 0 0 0 3px rgba(11, 29, 110, 0.10);
    background: #fff;
    outline: none;
  }
  .login-card .seed-box {
    background: #f0f3ff;
    border: 1.5px solid #d0d8f8;
    border-radius: 10px;
    padding: .9rem 1rem;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 1.25rem;
  }
  .login-card .seed-box input[type=checkbox] {
    margin-top: 3px;
    flex-shrink: 0;
    accent-color: #0B1D6E;
    width: 16px;
    height: 16px;
  }
  .login-card .seed-box .seed-text strong {
    font-size: .875rem;
    color: #0B1D6E;
  }
  .login-card .seed-box .seed-text small {
    font-size: .8rem;
    color: #6b7280;
    display: block;
    margin-top: 2px;
  }
  .btn-signin {
    width: 100%;
    padding: .78rem;
    background-color: #0B1D6E;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color .2s, opacity .2s;
    margin-top: .5rem;
  }
  .btn-signin:hover { background-color: #0d2280; }
  .btn-signin:disabled { opacity: .65; cursor: not-allowed; }

  .setup-progress {
    display: none;
    align-items: center;
    gap: 10px;
    background: #f0f3ff;
    border-radius: 10px;
    padding: .75rem 1rem;
    margin-top: 1rem;
    font-size: .875rem;
    color: #0B1D6E;
    font-weight: 500;
  }
</style>

<div class="login-panel">
  <div class="login-card">

    <div class="brand-mark">
      <img src="{{ asset('images/logo-splash.svg') }}" alt="{{ config('app.name') }}" style="height: 28px;">
    </div>

    <h2>Company Setup</h2>
    <p class="subtitle">Configure your workspace to get started.</p>

    <form action="/first_time"
          class="disabled_form"
          method="post"
          enctype="multipart/form-data"
          id="owner_first_time_login_form">
      @csrf
      <input type="hidden" name="set_account" value="1">

      <div>
        <label for="inputCompanyName">Company Name</label>
        <input type="text" name="company_name" class="form-control"
               id="inputCompanyName" placeholder="e.g. Rex Microfinance" required>
      </div>

      <div>
        <label for="inputWebsite">Company Website</label>
        <input type="text" name="website" class="form-control"
               id="inputWebsite" placeholder="example.com (without https://)" required>
      </div>

      <div>
        <label for="inputCountry">Country</label>
        @include("partials.countries_select")
      </div>

      <div>
        <label for="inputTimezone">Timezone</label>
        @include("partials.timezone_select")
      </div>

      <div style="display:none;">
        <label for="inputCurrency">Currency</label>
        @include("partials.currency_select")
      </div>

      <div>
        <label for="inputDateformat">Date Format</label>
        <select class="form-select" name="dateformat" id="inputDateformat" required>
          <option value=""></option>
          <option value="dd/mm/yyyy" selected>dd/mm/yyyy</option>
          <option value="mm/dd/yyyy">mm/dd/yyyy</option>
          <option value="yyyy/mm/dd">yyyy/mm/dd</option>
        </select>
      </div>

      <div>
        <label for="inputDecimalSeparator">Decimal Separator</label>
        <select class="form-select" name="decimal_separator" id="inputDecimalSeparator" required>
          <option value="dot">Dot (.)</option>
          <option value="comma" selected>Comma (,)</option>
        </select>
      </div>

      <div class="seed-box">
        <input type="checkbox" name="run_setup_seeder" value="1" checked id="seedCheck">
        <div class="seed-text">
          <label for="seedCheck" style="text-transform:none; letter-spacing:0; cursor:pointer; margin-bottom:0;">
            <strong>Seed default data</strong>
          </label>
          <small>Automatically loads chart of accounts, savings products, loan products and GL mappings. Uncheck only if you plan to configure these manually.</small>
        </div>
      </div>

      <button id="submit" type="submit" class="btn-signin disabled_btn">
        Complete Setup
      </button>
    </form>

    <div class="setup-progress" id="setup-progress">
      <i class="fa fa-spinner fa-spin"></i>
      Creating your workspace — this takes about 2 minutes, please don't close this tab.
    </div>

  </div>
</div>

<script>
  $('#owner_first_time_login_form').on('submit', function () {
    $('#submit').prop('disabled', true).text('Setting up…');
    $('#setup-progress').css('display', 'flex');
    return true;
  });
</script>

@endsection
