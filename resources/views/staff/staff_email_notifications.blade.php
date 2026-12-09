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
   @include('partials.search_bar')
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Staff Email Notifications</h1>
  </section>

  <!-- Main content -->
  <section class="content"><small><a href=" /admin/index">Back to Admin</a></small>
    <div class="box box-info">
      <script type="text/javascript">
        $(document).ready(function() {
          if (window.FormData) {
            $('#data_files').bind({
              change: function() {
                var input = document.getElementById('data_files');
                files = input.files;

                if (files.length > 40) {
                  alert('You can only upload max of 40 files');
                  $('#data_files').val("");
                  return false;
                } else {
                  var regExp = new RegExp('(application/pdf|application/acrobat|applications/vnd.pdf|text/pdf|text/x-pdf|application/msword|application/x-msword|application/vnd.openxmlformats-officedocument.wordprocessingml.document|application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|text/csv|text/plain|application/csv|application/x-csv|text/comma-separated-values|application/zip|application/excel|application/ms-excel|application/vnd.ms-excel|application/vnd.msexcel|text/anytext|application/octet-stream|application/txt|image/png|image/jpeg|image/gif|application/zip|application/x-zip|application/octet-stream|application/x-zip-compressed|text/x-fortran)', 'i');
                  for (var i = 0; i < files.length; i++) {
                    var file = files[i];
                    var filesize = file.size;
                    if (file.type != '') {
                      var matcher = regExp.test(file.type);
                      if (!matcher) {
                        $.alert({
                          title: "Error",
                          content: "You can only upload text, word, pdf, image, zip, csv, or excel files.",
                          type: "red"
                        });
                        $('#data_files').val("");
                        return false;
                      }
                    }
                    if (filesize > 30000000) {
                      $.alert({
                        title: "Error",
                        content: "File must not be more than 30mb.",
                        type: "red"
                      });

                      $('#data_files').val("");
                      return false;
                    }
                  }
                }
              }
            });
            $('#photo_file').bind({
              change: function() {
                var input = document.getElementById('photo_file');
                files = input.files;

                if (files.length > 1) {
                  $.alert({
                    title: "Error",
                    content: "You can only upload max of 1 file.",
                    type: "red"
                  });
                  $('#photo_file').val("");
                  return false;
                } else {
                  var regExp = new RegExp('(image/png|image/jpeg|image/gif)', 'i');
                  for (var i = 0; i < files.length; i++) {
                    var file = files[i];
                    var filesize = file.size;
                    if (file.type != '') {
                      var matcher = regExp.test(file.type);
                      if (!matcher) {
                        $.alert({
                          title: "Error",
                          content: "You can only upload png, jpeg, or gif files.",
                          type: "red"
                        });
                        $('#photo_file').val("");
                        return false;
                      }
                    }
                    if (filesize > 30000000) {
                      $.alert({
                        title: "Error",
                        content: "File must not be more than 30mb.",
                        type: "red"
                      });
                      $('#photo_file').val("");
                      return false;
                    }
                  }
                }
              }
            });
            $('#csv_file').bind({
              change: function() {
                var input = document.getElementById('csv_file');
                files = input.files;

                if (files.length > 1) {
                  $.alert({
                    title: "Error",
                    content: "You can only upload max of 1 file.",
                    type: "red"
                  });
                  $('#csv_file').val("");
                  return false;
                } else {
                  var regExp = new RegExp('(text/csv|text/plain|application/csv|application/x-csv|text/comma-separated-values|application/excel|application/ms-excel|application/vnd.ms-excel|application/vnd.msexcel|text/anytext|application/octet-stream|application/txt|text/x-fortran|text/x-c|text/x-Algol68)', 'i');
                  for (var i = 0; i < files.length; i++) {
                    var file = files[i];
                    var matcher = regExp.test(file.type);
                    if (file.type != '') {
                      var filesize = file.size;
                      if (!matcher) {
                        $.alert({
                          title: "Error",
                          content: "You can only upload csv file.",
                          type: "red"
                        });
                        $('#csv_file').val("");
                        return false;
                      }
                    }
                    if (filesize > 30000000) {
                      $.alert({
                        title: "Error",
                        content: "File must not be more than 30mb.",
                        type: "red"
                      });
                      $('#csv_file').val("");
                      return false;
                    }
                  }
                }
              }
            });
          }
        });
      </script>

      <form action="/staff/staff_email_notifications.php" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
        <input type="hidden" name="edit_notifications" value="1">
        <div class="box-body">

          <p>Here you can set email notifications for staff members.</p>
          <p class="text-blue"><b>Daily Reports:</b></p>

          <div class="well well-sm">The owner of the account will receive reports for all branches. Other staff will only receive reports for the branches that have been assigned to them.</div>

          <div class="form-group">

            <label for="inputDailyReportsEmail" class="col-sm-4 control-label">Receive Daily Reports on</label>
            <div class="col-sm-8">
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="daily_reports_categories[]" value="loans_due_today" checked> Loans Due Today
                </label>
              </div>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="daily_reports_categories[]" value="loans_expiring_today" checked> Loans Expiring Today
                </label>
              </div>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="daily_reports_categories[]" value="loans_past_maturity_date"> Loans Past Maturity Date
                </label>
              </div>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="daily_reports_categories[]" value="new_loans_added"> New Loans Added
                </label>
              </div>
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="daily_reports_categories[]" value="new_repayments_added"> New Repayments Added
                </label>
              </div>
            </div>
          </div>
          <div class="form-group">
            <label for="inputStaff" class="col-sm-4 control-label">Select Staff who will receive Daily Reports</label>
            <div class="col-sm-8">
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="daily_reports_staff_access[]" value="66320" checked> ope emma
                </label>
              </div>
            </div>
          </div>
          <hr>
          <p class="text-blue"><b>Weekly Reports:</b></p>
          <div class="form-group">
            <label for="inputStaff" class="col-sm-4 control-label">Select Staff who will receive Weekly Reports</label>
            <div class="col-sm-8">
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="weekly_reports_staff_access[]" value="66320" checked> ope emma
                </label>
              </div>
            </div>
          </div>
          <hr>
          <p class="text-blue"><b>Approve Repayments:</b></p>
          <div class="well well-sm">If you have restricted staff so they can only add payments for approval, you can check the staff below who should receive a notification when a repayment is added for approval. The email will be sent once per hour with all the new repayments pending for approval. The email will only be sent for the branches that have been assigned to the staff member. <br><br>To restrict staff, you can visit <a href="/admin/index"><b>Admin</b></a>(top menu) &#8594; <b>Manage Staff</b> &#8594; <b><a href="/staff/view_staff_account">Staff</a></b> &#8594; <b>Edit</b>. There, check <b>Restrict Add/Edit Repayments for Approval</b>.</div>
          <div class="form-group">
            <label for="inputStaff" class="col-sm-4 control-label">Select Staff who will notifications for pending repayments</label>
            <div class="col-sm-8">
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="approve_repayments_staff_access[]" value="66320"> ope emma
                </label>
              </div>
            </div>
          </div>
          <hr>
          <p class="text-blue"><b>Approve Savings Transactions:</b></p>
          <div class="well well-sm">If you have restricted staff so they can only add savings transactions for approval, you can check the staff below who should receive a notification when a savings transaction is added for approval. The email will be sent once per hour with all the new savings transactions pending for approval. The email will only be sent for the branches that have been assigned to the staff member. <br><br>To restrict staff, you can visit <a href="/admin/index"><b>Admin</b></a>(top menu) &#8594; <b>Manage Staff</b> &#8594; <b><a href="/staff/view_staff_account">Staff</a></b> &#8594; <b>Edit</b>. There, check <b>Restrict Add/Edit Savings Transactions for Approval</b>.</div>
          <div class="form-group">
            <label for="inputStaff" class="col-sm-4 control-label">Select Staff who will notifications for pending savings transactions</label>
            <div class="col-sm-8">
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="approve_transactions_staff_access[]" value="66320"> ope emma
                </label>
              </div>
            </div>
          </div>
          <hr>
          <p class="text-blue"><b>Loan Reminder Notifications:</b></p>
          <div class="well well-sm">To setup staff email reminders for your loans, please visit <a href="/admin/index"><b>Admin</b></a>(top menu) &#8594; <b>Loans</b> &#8594; <b><a href="/admin/view_loan_reminders">Loan Reminder Settings</a></b>.</div>
          <hr>
          <p class="text-blue"><b>Loan Approvals:</b></p>
          <div class="well well-sm">To setup staff email reminders when your loan moves from one status to another, please visit <a href="/admin/index"><b>Admin</b></a>(top menu) &#8594; <b>Loans</b> &#8594; <b><a href="/admin/loan_status/manage_loan_status"> Manage Loan Status and Approvals</a></b>.</div>
        </div>
        <div class="box-footer">
          <button type="button" class="btn btn-default" onClick="parent.location='/staff/staff_email_notifications.php'">Reset</button>
          <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
        </div><!-- /.box-footer -->
      </form>
    </div>
    <script>
      $("#pre_loader").hide();
    </script>

  </section>
</div><!-- /.content-wrapper -->
@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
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