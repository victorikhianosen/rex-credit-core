@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection

@push('page-script')

<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>

@endpush


@section('content')

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  @include("partials.admin_search")
  <script type="text/template" data-template="searchResultLineHeaderTemplate">
    <a href="#" class="list-group-item">Found ${count} results</a>
                    </script>

  <script type="text/template" data-template="searchResultLineTemplate">
    <a href="${url}" class="list-group-item searchBarElement" onClick="searchOpenURL(event, '${url}'); return false;">
                            <i class="searchBarNewWindow fa fa-external-link" aria-hidden="true"></i>
                            <h4 class="list-group-item-heading">${title}</h4>
                            <p class="list-group-item-text">${description}</p>
                        </a>
                    </script>
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Change Password</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="card p-3 my-3">
      <div class="row margin">
        <div class="col-md-6">
          <form method="POST" action="/home/change_password">
            @csrf

            <div class="mb-4">
              <label class="form-label text-muted" for="form3Example4">Current Password</label>
              <input type="password" name="current_password" id="form3Example41" class="form-control" placeholder="Enter Current pasword" />
              @if ($errors->has('current_password'))
              <span class="text-danger">{{ $errors->first('current_password') }}</span>
              @endif
            </div>
            <br>

            <div class="mb-4">
              <label class="form-label text-muted" for="inputNewPassword">New Password</label>
              <div class="mb-4" style="position: relative;">
                <input type="password" name="password" id="inputNewPassword" class="form-control" placeholder="Enter Password" oninput="validatePassword()" />
                <span onclick="togglePassword()" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border: none;">
                  <i class="fa fa-eye-slash" id="toggleIcon"></i>
                </span>
              </div>
              <ul id="passwordCriteria" class="text-muted">
                <li id="lengthCriteria">At least 8 characters</li>
                <li id="uppercaseCriteria">At least one uppercase letter</li>
                <li id="lowercaseCriteria">At least one lowercase letter</li>
                <li id="numberCriteria">At least one digit</li>
                <li id="specialCharCriteria">At least one special character (@, $, !, %, *, ?, &)</li>
              </ul>
            </div>
            <br>

            <div class="mb-4">
              <label class="form-label text-muted" for="inputRetypePassword">Confirm Password</label>
              <input type="password" name="password_confirmation" id="inputRetypePassword" class="form-control" placeholder="Confirm Password" />
            </div>


            <br>

            <div class="mb-4">
              <button type="submit" class="btn bg-olive btn-flat">Save</button>
            </div>

          </form>

        </div>
      </div>
    </div>

  </section>
</div>
<script type="text/javascript">
  $('#form').on('submit', function(e) {

    $('.submit-button').prop('disabled', true);
    $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
    return true;
  });
</script>

<script>
  function validatePassword() {
    const password = document.getElementById('inputNewPassword').value;

    // Criteria
    const minLength = password.length >= 8;
    const hasUpperCase = /[A-Z]/.test(password);
    const hasLowerCase = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const hasSpecialChar = /[@$!%*?&]/.test(password);

    // Update criteria display
    document.getElementById('lengthCriteria').style.color = minLength ? 'green' : 'red';
    document.getElementById('uppercaseCriteria').style.color = hasUpperCase ? 'green' : 'red';
    document.getElementById('lowercaseCriteria').style.color = hasLowerCase ? 'green' : 'red';
    document.getElementById('numberCriteria').style.color = hasNumber ? 'green' : 'red';
    document.getElementById('specialCharCriteria').style.color = hasSpecialChar ? 'green' : 'red';
  }

  function togglePassword() {
    const passwordInput = document.getElementById('inputNewPassword');
    const toggleIcon = document.getElementById('toggleIcon');
    const isPasswordHidden = passwordInput.type === 'password';

    passwordInput.type = isPasswordHidden ? 'text' : 'password';
    toggleIcon.classList.toggle('fa-eye-slash');
    toggleIcon.classList.toggle('fa-eye');
  }
  
</script>



@endSection