@extends('layouts.admin')

@section('page-title')
{{__('View Guarantors')}}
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

  @include('partials.search_bar')


  <section class="content-header">
    <h1>Add Email Account</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="callout callout-warning">
      Please note that you can send a <b>maximum of 3000 emails per month</b>. To increase your limit, contact us at support@loandisk.com
    </div>

    <div class="box box-info">
      <p class="margin">Enter your email address below. Verification code will be sent to your email address. You will need to enter the verification code on TribeArc to verify that you own the email account.</p>
      <form action="/admin/email/add_email_account" class="form-horizontal" method="post" enctype="multipart/form-data" id="add_email_account_form">
        @csrf
        <input type="hidden" name="back_url" value="">
        <input type="hidden" name="add_email_account" value="1">
        <div class="box-body">
          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Required Fields:</div>
          </div>
          <div class="form-group">

            <label for="inputFromName" class="col-sm-3 control-label">From Name</label>
            <div class="col-sm-9">
              <input type="text" name="from_name" class="form-control" id="inputFromName" placeholder="FirstName LastName or Company Name" value="" required>
            </div>

          </div>
          <div class="form-group">

            <label for="inputEmailAddress" class="col-sm-3 control-label">Email Address</label>
            <div class="col-sm-9">
              <input type="text" name="email_address" class="form-control" id="inputEmailAddress" placeholder="email@yourcompanydomain.com" value="" required>
            </div>

          </div>
          <hr>
          <hr>
          <p class="text-red"><b>Add Email Signature with Company contact details:</b></p>
          <div class="form-group">
            <label for="inputSignature" class="col-sm-3 control-label">Email Signature</label>
            <div class="col-sm-9">
              <p> You must have an email signature showing your <b>company name</b> and <b>contact details such as address, and phone number</b>.</p>
              <div class="box-body pad">
                <textarea class="ckeditor_l form-control" name="email_signature" placeholder="Put the signature here. This will show in all emails sent from the above email address" style="width: 100%; height: 200px; font-size: 14px; line-height: 18px; border: 1px solid #dddddd; padding: 10px;"></textarea>
                <p><i>Tip:</i> To enter text on next line without line gap, hold <b>shift</b> button and then press <b>enter</b></p>
              </div>

            </div>
          </div>

          <hr>
          <p class="text-red"><b>Staff Access to this email address:</b></p>
          <div class="form-group">
            <label for="inputStaff" class="col-sm-3 control-label">Staff Access</label>
            <div class="col-sm-9">
              <p>Select the staff members who will be allowed to send emails from this email address on TribeArc. <b>If you add new staff in the future, you will need to visit this page again to select the new staff member.</b></p>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="email_account_access_ids[]" value="65347"> Adaji Benjamin Omale
                </label>
              </div>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="email_account_access_ids[]" value="65345"> Christian Nonso Odina
                </label>
              </div>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="email_account_access_ids[]" value="67499"> Kingsley Uchenna Egbo
                </label>
              </div>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="email_account_access_ids[]" value="65346"> Martin Nwaso
                </label>
              </div>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="email_account_access_ids[]" value="67320"> Olajide Omotayo
                </label>
              </div>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="email_account_access_ids[]" value="64801"> REXCREDIT LIMITED
                </label>
              </div>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="email_account_access_ids[]" value="67970"> Sales Team
                </label>
              </div>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="email_account_access_ids[]" value="67226"> Tommy Henry
                </label>
              </div>
              <p><small>Select the staff that can send email on TribeArc using this email address.</small></p>
            </div>
          </div>
          <hr>
          <div class="callout callout-danger">
            <h4><i class="icon fa fa-warning"></i> It is important that you follow the above instructions or we may suspend your ability to send emails. For help, please contact us at support@loandisk.com</h4>

          </div>
        </div>
        <div class="box-footer">
          <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
          <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
        </div><!-- /.box-footer -->
      </form>
    </div>
    <script>
      $("#pre_loader").hide();
    </script>

  </section>
</div><!-- /.content-wrapper -->
</div><!-- ./wrapper -->

@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<script>
  $('.delete_file').unbind().click(function(e) {
    e.preventDefault();
    var id_val = $(this).attr('id');
    $.confirm({
      title: 'Please Confirm',
      content: 'Do you want to delete?',
      type: 'green',
      buttons: {
        confirm: function() {
          var split_id = id_val.split("_");
          var file_id = split_id[1];
          $('#list_' + file_id).html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
          var delete_file = 1;
          $.ajax({
            url: '/uploads/index.php',
            type: 'POST',
            data: {
              'file_id': file_id,
              'delete_file': delete_file
            },
            success: function(response) {
              if (response == 1) {
                $('#list_' + file_id).css('font-weight', 'bold');
                $('#list_' + file_id).text('File Deleted');
                return true;
              }
            }
          });
        },
        cancel: function() {
          return true;
        }
      }
    });
  });
  $('.delete_file_form_error').unbind().click(function(e) {
    e.preventDefault();
    var id_val = $(this).attr('id');
    $.confirm({
      title: 'Please Confirm',
      content: 'Do you want to delete?',
      type: 'green',
      buttons: {
        confirm: function() {
          $('#divdeletefileerror_' + id_val).html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
          $.ajax({
            url: '/s3_uploader/delete_file_form_error.php',
            type: 'POST',
            data: {
              'file_id': id_val
            },
            success: function(response) {
              if (response == 1) {
                $('#divdeletefileerror_' + id_val).css('font-weight', 'bold');
                $('#divdeletefileerror_' + id_val).text('File Deleted!');
                return true;
              }
            }
          });
        },
        cancel: function() {
          return true;
        }
      }
    });
  });

  function makeid(filename) {
    var unique_id_str = '';
    jQuery.ajax({
      url: '/s3_uploader/generate_unique_id.php',
      type: 'post',
      data: {
        filename: filename
      },
      success: function(data) {
        data = JSON.parse(data);
        if (data !== null) {
          unique_id_str = data.unique_filename;
        }
      },
      async: false
    });
    return unique_id_str;
  }

  function storetemp(filename) {
    $.post('/s3_uploader/save_temp_files.php', {
        filename: filename
      })
      .done(function(data) {});
  }
</script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
<script src="/include/js/ckeditor/ckeditor.js"></script>
<script>
  $(document).ready(function() {
    CKEDITOR.replaceClass = 'ckeditor_l';
  });
</script>
<!-- REQUIRED JS SCRIPTS -->
<script type="text/javascript">
  $(".numeric").numeric();
  $(".positive").numeric({
    negative: false
  });
  $(".positive-integer").numeric({
    decimal: false,
    negative: false
  });
  $(".negative-integer").numeric({
    decimal: false,
    negative: true
  });
  $(".decimal-2-places").numeric({
    decimalPlaces: 2
  });
  $(".decimal-4-places").numeric({
    decimalPlaces: 4
  });
  $("#remove").click(
    function(e) {
      e.preventDefault();
      $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").removeNumeric();
    }
  );
</script>
<script type="text/javascript">
  $('#form').on('submit', function(e) {

    $('.submit-button').prop('disabled', true);
    $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
    return true;
  });
</script>

@endpush