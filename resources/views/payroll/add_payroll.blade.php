@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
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
    <h1>Add Payroll</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <script type="text/javascript" src="/include/js/payroll.js"></script>
    <form action="/payroll/add_payroll.php" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
      <input type="hidden" name="back_url" value="">
      <input type="hidden" name="add_payroll" value="1">
      <input type="hidden" name="staff_id" value="66320">
      <input type="hidden" name="payroll_staff_id" value="">
      <!-- Main content -->
      <div class="box">
        <div class="box-body">
          <div class="callout callout-success">
            <p>If you want to add/delete rows or change the field names, please visit <b>Admin</b>(top menu) &rarr; <b>Payroll</b> &rarr; <b>Payroll Templates</b> &rarr; <b><a href="/admin/edit_payroll_template?template_id=3" target="_blank">Edit Template</a></b></p>
          </div>
          <table width="100%">
            <tr>
              <td style="padding-bottom:10px;">
                <table width="100%" class="borderTable">
                  <tr>
                    <td style="vertical-align: top;" width="50%">

                      <table width="100%" id="payslip_employee_header">
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Employee Name</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="employee_name" class="form-control" placeholder="" value="ope emma" id="employee_name"></td>
                        </tr>
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Employee Number</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="payslip_employee_header_2542639" class="form-control" placeholder="" value=""></td>
                        </tr>
                      </table>

                    </td>

                    <td style="vertical-align: top" width="50%">

                      <table width="100%" id="pay_period_and_salary">

                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Payroll Date</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="pay_date" class="form-control" placeholder="" value="" id="pay_date"></td>
                        </tr>
                      </table> <!--Pay Period and Salary-->
                      <table width="100%" id="payslip_employer_header">
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Business Name</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="business_name" class="form-control" placeholder="" value="Bode George" id="business_name"></td>
                        </tr>
                      </table>


                    </td>
                  </tr>
                </table>
              </td>
            </tr>

            <tr>
              <td>
                <table width="100%" class="borderTable">
                  <tr>
                    <td style="vertical-align: top" width="50%" class="borderRight">

                      <table width="100%" id="hours_and_earnings">
                        <tr>
                          <td width="50%" class="bg-navy"><b>Description</b></td>
                          <td width="50%" class="bg-navy" style="text-align:right"><b>Amount</b></td>
                        </tr>
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Basic Pay</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="hours_and_earnings_2542647" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Overtime</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="hours_and_earnings_2542648" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Paid Leaves</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="hours_and_earnings_2542649" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Transport Allowance</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="hours_and_earnings_2542650" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Medical Allowance</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="hours_and_earnings_2542651" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Bonus</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="hours_and_earnings_2542659" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Other Allowance</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="hours_and_earnings_2542660" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>

                      </table> <!--Hours and Earnings-->

                    </td>

                    <td width="50%" valign="top">
                      <table width="100%" id="pre_tax_deductions">
                        <tr>
                          <td width="50%" class="bg-navy"><b>Description</b></td>
                          <td width="50%" class="bg-navy" style="text-align:right"><b>Amount</b></td>
                        </tr>
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Pension</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="pre_tax_deductions_2542652" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Health Insurance</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="pre_tax_deductions_2542662" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Unpaid Leave</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="pre_tax_deductions_2542661" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>
                      </table><!--Pre-Tax Deductions-->


                      <table width="100%" id="tax_deductions">
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Tax Deduction</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="tax_deductions_2542653" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>
                      </table><!--Tax Deductions-->


                      <table width="100%" id="after_tax_deductions">
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Salary Loan</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="after_tax_deductions_2542654" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()"></td>
                        </tr>
                      </table><!--After Tax Deductions-->

                    </td>
                  </tr>
                  <tr>
                    <td width="50%" class="bg-gray">
                      <table width="100%" id="gross_pay">
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Total Pay</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="gross_pay_amount" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()" id="gross_pay_amount" readonly></td>
                        </tr>
                      </table>

                    </td>
                    <td width="50%" class="bg-gray">

                      <table width="100%" id="gross_pay">
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Total Deductions</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="total_deductions_amount" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()" id="total_deductions_amount" readonly></td>
                        </tr>
                      </table>
                    </td>
                  </tr>
                  <tr>
                    <td width="50%">
                      <br />
                    </td>
                    <td width="50%" class="bg-gray">
                      <table width="100%" id="gross_pay">
                        <tr>
                          <td width="50%" class="cell_format">
                            <div class="margin"><b>Net Pay</b></div>
                          </td>
                          <td width="50%" class="cell_format"><input type="text" name="net_pay_amount" class="form-control decimal-2-places" placeholder="" value="" onKeyUp="update_summary()" id="net_pay_amount" readonly></td>
                        </tr>
                      </table>
                    </td>
                  </tr>
                </table>
              </td>
            </tr>
            <tr>
              <td style="padding-top:10px;">
                <table width="100%" class="borderTable" id="net_pay_distribution">
                  <tr>
                    <td colspan="5" class="bg-navy">
                      <b>Net Pay Distribution</b>
                    </td>
                  </tr>
                  <tr>
                    <td width="20%" class="cell_format">
                      <div class="margin"><b>Payment Method</b></div>
                    </td>
                    <td width="20%" class="cell_format">
                      <div class="margin"><b>Bank Name</b></div>
                    </td>
                    <td width="20%" class="cell_format">
                      <div class="margin"><b>Account Number</b></div>
                    </td>
                    <td width="20%" class="cell_format">
                      <div class="margin"><b>Description</b></div>
                    </td>
                    <td width="20%" class="cell_format" style="text-align:right">
                      <div class="margin"><b>Paid Amount</b></div>
                    </td>
                  </tr>
                  <tr>
                    <td width="20%" class="cell_format"><input type="text" name="net_pay_distribution_2542656" class="form-control" placeholder="" value=""></td>
                    <td width="20%" class="cell_format"><input type="text" name="net_pay_distribution_2542658" class="form-control" placeholder="" value=""></td>
                    <td width="20%" class="cell_format"><input type="text" name="net_pay_distribution_2542657" class="form-control" placeholder="" value=""></td>
                    <td width="20%" class="cell_format"><input type="text" name="net_pay_distribution_2542655" class="form-control" placeholder="" value=""></td>
                    <td width="20%" class="cell_format"><input type="text" name="paid_amount" class="form-control" placeholder="" value="" id="paid_amount"></td>
                  </tr>
                </table> <!--Net Pay Distribution-->
              </td>
            </tr>
            <tr>
              <td>
                <table width="100%" class="borderTable" style="margin-top:10px" id="messages">
                  <tr>
                    <td width="100%" class="cell_format">
                      <div class="margin"><b>Comments</b></div>
                    </td>
                  </tr>
                  <tr>
                    <td width="100%" class="cell_format"><input type="text" name="messages_2542646" class="form-control" placeholder="" value=""></td>
                  </tr>
                </table> <!--Messages-->
              </td>
            </tr>
          </table>


          <br>
          <div class="panel panel-info">
            <div class="panel-heading">
              <h3 class="panel-title text-bold fa  fa-refresh"> Recurring Payroll (optional)</h3>
            </div>
            <div class="panel-body">
              <div class="form-group">
                <label for="inputRecurring" class="col-sm-3 control-label">Is the Payroll Recurring?</label>
                <div class="col-sm-9">
                  <script>
                    function enableDisableRecurringPeriod() {
                      var inputRecurringPeriod = document.getElementById("inputRecurringPeriod");
                      var inputRecurringEmailPayslipNo = document.getElementById("inputRecurringEmailPayslipNo");
                      var inputRecurringEmailPayslipYes = document.getElementById("inputRecurringEmailPayslipYes");
                      if (document.getElementById("inputPayrollRecurringYes").checked) {
                        inputRecurringPeriod.disabled = false;
                        inputRecurringEmailPayslipNo.disabled = false;
                        inputRecurringEmailPayslipYes.disabled = false;
                      } else if (document.getElementById("inputPayrollRecurringNo").checked) {
                        inputRecurringPeriod.disabled = true;
                        document.getElementById("inputRecurringPeriod").selectedIndex = 0;
                        inputRecurringEmailPayslipNo.disabled = true;
                        inputRecurringEmailPayslipYes.disabled = true;
                      }
                    }
                  </script>
                  <div class="radio">
                    <label>
                      <input type="radio" name="payroll_recurring" id="inputPayrollRecurringNo" value="0" onclick="enableDisableRecurringPeriod()" checked> No

                    </label>
                    &nbsp;&nbsp;&nbsp;&nbsp;
                    <label>
                      <input type="radio" name="payroll_recurring" id="inputPayrollRecurringYes" value="1" onclick="enableDisableRecurringPeriod()"> Yes
                    </label>
                  </div>
                  If you select Yes, then the Payroll will be automatically added by system every week or month.
                </div>
              </div>
              <div class="form-group">

                <label for="inputRecurringPeriod" class="col-sm-3 control-label">Add Recurring Payroll</label>
                <div class="col-sm-5">
                  <select class="form-control" name="payroll_recurring_period" id="inputRecurringPeriod" disabled>
                    <option value=""></option>
                    <optgroup label="Weekly">
                      <option value="1-weekly">
                        Monday of every week
                      </option>
                      <option value="2-weekly">
                        Tuesday of every week
                      </option>
                      <option value="3-weekly">
                        Wednesday of every week
                      </option>
                      <option value="4-weekly">
                        Thursday of every week
                      </option>
                      <option value="5-weekly">
                        Friday of every week
                      </option>
                      <option value="6-weekly">
                        Saturday of every week
                      </option>
                      <option value="7-weekly">
                        Sunday of every week
                      </option>
                    </optgroup>
                    <optgroup label="Every First and Third Week of Month">
                      <option value="1-biweekly">
                        Monday of every first and third week in a month
                      </option>
                      <option value="2-biweekly">
                        Tuesday of every first and third week in a month
                      </option>
                      <option value="3-biweekly">
                        Wednesday of every first and third week in a month
                      </option>
                      <option value="4-biweekly">
                        Thursday of every first and third week in a month
                      </option>
                      <option value="5-biweekly">
                        Friday of every first and third week in a month
                      </option>
                      <option value="6-biweekly">
                        Saturday of every first and third week in a month
                      </option>
                      <option value="7-biweekly">
                        Sunday of every first and third week in a month
                      </option>
                    </optgroup>
                    <optgroup label="Every Second and Fourth Week of Month">
                      <option value="8-biweekly">
                        Monday of every second and fourth week in a month
                      </option>
                      <option value="9-biweekly">
                        Tuesday of every second and fourth week in a month
                      </option>
                      <option value="10-biweekly">
                        Wednesday of every second and fourth week in a month
                      </option>
                      <option value="11-biweekly">
                        Thursday of every second and fourth week in a month
                      </option>
                      <option value="12-biweekly">
                        Friday of every second and fourth week in a month
                      </option>
                      <option value="13-biweekly">
                        Saturday of every second and fourth week in a month
                      </option>
                      <option value="14-biweekly">
                        Sunday of every second and fourth week in a month
                      </option>
                    </optgroup>
                    <optgroup label="Monthly">
                      <option value="1-monthly">
                        1st of every month
                      </option>
                      <option value="2-monthly">
                        2nd of every month
                      </option>
                      <option value="3-monthly">
                        3rd of every month
                      </option>
                      <option value="4-monthly">
                        4th of every month
                      </option>
                      <option value="5-monthly">
                        5th of every month
                      </option>
                      <option value="6-monthly">
                        6th of every month
                      </option>
                      <option value="7-monthly">
                        7th of every month
                      </option>
                      <option value="8-monthly">
                        8th of every month
                      </option>
                      <option value="9-monthly">
                        9th of every month
                      </option>
                      <option value="10-monthly">
                        10th of every month
                      </option>
                      <option value="11-monthly">
                        11th of every month
                      </option>
                      <option value="12-monthly">
                        12th of every month
                      </option>
                      <option value="13-monthly">
                        13th of every month
                      </option>
                      <option value="14-monthly">
                        14th of every month
                      </option>
                      <option value="15-monthly">
                        15th of every month
                      </option>
                      <option value="16-monthly">
                        16th of every month
                      </option>
                      <option value="17-monthly">
                        17th of every month
                      </option>
                      <option value="18-monthly">
                        18th of every month
                      </option>
                      <option value="19-monthly">
                        19th of every month
                      </option>
                      <option value="20-monthly">
                        20th of every month
                      </option>
                      <option value="21-monthly">
                        21st of every month
                      </option>
                      <option value="22-monthly">
                        22nd of every month
                      </option>
                      <option value="23-monthly">
                        23rd of every month
                      </option>
                      <option value="24-monthly">
                        24th of every month
                      </option>
                      <option value="25-monthly">
                        25th of every month
                      </option>
                      <option value="26-monthly">
                        26th of every month
                      </option>
                      <option value="27-monthly">
                        27nd of every month
                      </option>
                      <option value="28-monthly">
                        28th of every month
                      </option>
                      <option value="29-monthly">
                        29th of every month
                      </option>
                      <option value="30-monthly">
                        30th of every month
                      </option>
                      <option value="31-monthly">
                        31th of every month
                      </option>
                      <option value="32-monthly">
                        End of every month
                      </option>
                    </optgroup>
                    <optgroup label="Custom">
                      <option value="1530-custom">
                        15th and 30th of every month
                      </option>
                    </optgroup>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label for="inputEmailAccount" class="col-sm-3 control-label">From:</label>
                <div class="col-sm-5">
                  <div class="alert alert-danger text-bold"><i class="icon fa fa-ban"></i>You can not send payslips to the staff's email address. There are no verified email accounts available to use. <a href="/admin/email/view_staff_email_accounts">Click here to create email accounts.</a></div>
                </div>
                <div class="col-sm-4">
                  <div class="pull-left" style="margin-top:5px">
                    <a href="/admin/email/view_staff_email_accounts" target="_blank">Add/Edit Email Accounts</a>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Accounting:</div>
          </div>
          <p class="text-blue margin text-bold">Please select the bank account from which the funds were paid. This will allow the system to make the proper journal entry.</p>
          <div class="form-group">
            <label for="inputDeaCashBankAccount" class="col-sm-3 control-label">Cash/Bank</label>
            <div class="col-sm-5">
              <select class="form-control" name="dea_cash_bank_account" id="inputDeaCashBankAccount">
                <option value="0">Cash</option>
                <option value="29566">Operating Account</option>
              </select>
              <small>To bulk reconcile past entries with bank accounts, please visit Accounting(left menu) &#8594; <a href="/accounting/dea/reconcile/reconcile_entries">Reconcile Entries</a></small>
            </div>
            <div class="col-sm-4">
              <div class="pull-left" style="margin-top:5px">
                <a href="/accounting/dea/bank_accounts/view_bank_accounts" target="_blank">Add/Edit Bank Accounts</a>
              </div>
            </div>
          </div>
          <br>
          <!-- <p style="text-align:center; font-weight:bold;"><small><a href="/admin/view_custom_fields" target="_blank">Click here to add custom fields on this page</a></small></p> -->
          <div class="box-footer">
            <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
            <button type="submit" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait">Submit</button>

            <script type="text/javascript">
              $('#form').on('submit', function(e) {

                // Deferred: layouts/admin.blade.php also listens for 'submit' on every
                // form (bound at DOMContentLoaded, so it runs *after* this handler) and
                // reads event.submitter.disabled to detect a duplicate resubmission. If we
                // disable the button synchronously here, that check sees it as already-
                // disabled and cancels the first click via preventDefault() before any
                // request is sent. Deferring lets the global handler's check run first.
                setTimeout(() => {
                    $(this).find('button[type=submit]').prop('disabled', true);
                    $('.btn').prop('disabled', true);
                    $('.btn').button('loading');
                }, 0);
                return true;
              });
            </script>
          </div><!-- /.box-footer -->

        </div>
        <!-- /.box-body -->
      </div>
      <!-- /.box -->
    </form>
    <script>
      $("#pre_loader").hide();
    </script>

  </section>
</div><!-- /.content-wrapper -->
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
<script>
  function enableDisableRecurringPeriod() {

    if ($("#inputPayrollRecurringYes").is(":checked")) {
      $("input[type=radio][name=payroll_recurring_email_payslip]").prop("disabled", false);
      $("#inputEmailAccount").prop("disabled", false);
      $("#inputRecurringPeriod").prop("disabled", false);
    } else if ($("#inputPayrollRecurringNo").is(":checked")) {
      $("input[type=radio][name=payroll_recurring_email_payslip]").prop("disabled", true);
      $("#inputEmailAccount").prop("disabled", true);
      $("#inputRecurringPeriod").prop("disabled", true);
      $("#inputRecurringPeriod")[0].selectedIndex = 0;
    }
  }
  $("input[type=radio][name=payroll_recurring]").on("change", function() {
    enableDisableRecurringPeriod();
  })
  enableDisableRecurringPeriod();

  function enableDisableEmailTemplate() {

    if ($("#inputRecurringEmailPayslipYes").is(":checked")) {
      $("#inputEmailAccount").prop("disabled", false);
    } else if ($("#inputRecurringEmailPayslipNo").is(":checked")) {
      $("#inputEmailAccount").prop("disabled", true);
    }
  }
  $("input[type=radio][name=payroll_recurring_email_payslip]").on("change", function() {
    enableDisableEmailTemplate();
  })
  enableDisableEmailTemplate();
</script>

<script>
  $(function() {
    $('#payroll_from_date').datepick({

      defaultDate: '29/04/2024',
      showTrigger: '#calImg',
      yearRange: 'c-20:c+20',
      showTrigger: '#calImg',

      dateFormat: 'dd/mm/yyyy',
      minDate: '01/01/1980'
    });
  });
</script>
<script>
  $(function() {
    $('#payroll_to_date').datepick({

      defaultDate: '29/04/2024',
      showTrigger: '#calImg',
      yearRange: 'c-20:c+20',
      showTrigger: '#calImg',

      dateFormat: 'dd/mm/yyyy',
      minDate: '01/01/1980'
    });
  });
</script>
<script>
  $(function() {
    $('#pay_date').datepick({

      defaultDate: '29/04/2024',
      showTrigger: '#calImg',
      yearRange: 'c-20:c+20',
      showTrigger: '#calImg',

      dateFormat: 'dd/mm/yyyy',
      minDate: '01/01/1980'
    });
  });
</script>
@endpush