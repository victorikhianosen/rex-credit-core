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
    <h1>Upload Repayments from CSV file</h1>
  </section>

  <!-- Main content -->
  <section class="content">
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

    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title"><b>Step 1: Upload File</b></h3>
      </div>
      <div class="box-body">
        <p>If you have repayments data in an Excel or CSV file, you can import the data using this page.</p>

        <h3>How to convert Excel file to CSV</h3>

        <ul>
          <li>Open your excel file.</li>
          <li>Click on <b>File</b> and <b>Save as</b>.</li>
          <li>Select where you would like to save the file (like your desktop or a drive).<br>
            <img src="/images/save_as_csv.jpg">
          </li>
          <li>In the <b>File Name</b> area, name your document.</li>
          <li>In the <b>Save as Type</b> area, select <b>CSV(Comma Delimited)</b> from the pull down menu.<br>
            Besides CSV (comma delimited), there is CSV (Macintosh) and CSV (MS-DOS) formats available. Do not save the file as these formats.<br>
            <img src="/images/save_as_csv2.jpg">
          </li>
          <li>Click <b>Save</b>.</li>
          <li>You may receive one or two warning about the formatting of .csv, click <b>yes</b>.</li>
        </ul>

        <hr>
        <div class="well">
          <h4 class="text-bold">Prepare your repayments file:</h4>
          <div class="box-body">
            <div class="row">
              <div class="col-sm-3 text-right text-bold text-red"><u>Required Columns</u></div>
              <div class="col-sm-7 text-bold"><u>Allowed Values</u></div>
              <div class="col-sm-3 text-right text-bold">Amount</div>
              <div class="col-sm-7">Numbers or Decimals only <br>
              </div>
              <div class="col-sm-3 text-right text-bold">Collection Method</div>
              <div class="col-sm-7">Cash<br>ATM<br>Cheque<br>Paypal<br>Online Transfer<br><small><a href="/admin/view_loan_repayment_methods" target="_blank">Add/Edit Repayment Methods</a></small><br> <br>
              </div>
              <div class="col-sm-3 text-right text-bold">Collection Date</div>
              <div class="col-sm-7">dd/mm/yyyy<br> <br>
              </div>
              <div class="col-sm-3 text-right text-bold">Loan Unique Number</div>
              <div class="col-sm-7">Unique Loan Number. If you don't enter a loan unique number, a Loan column will be added in Step 2 so you can select the corresponding loan for each repayment. <Br> <br>
              </div>
              <div class="col-sm-3 text-right text-bold">Collected By</div>
              <div class="col-sm-7">ope emma<br><small><a href="/admin/view_collectors" target="_blank">Add/Edit Collectors</a></small><br> <br>
              </div>
              <div class="col-sm-3 text-right text-bold text-yellow"><u>Optional Columns</u></div>
              <div class="col-sm-7 text-bold"><u>Allowed Values</u></div>
              <div class="col-sm-3 text-right text-bold">Description</div>
              <div class="col-sm-7">Any<Br> <br>
              </div>
              <script>
                $(document).ready(function() {
                  $('.show_hide_advance_settings').click(function(e) {
                    $(".slidingDivAdvanceSettings").slideToggle("fast");
                    var val = $(this).text() == "Hide" ? "Show" : "Hide";
                    $(this).hide().text(val).fadeIn("fast");
                    e.preventDefault();
                  });
                });
              </script>
              <div class="row">
                <div class="col-sm-3 text-right text-bold text-yellow"><u>Advance Settings</u></div>
                <div class="col-sm-7"><a href="#" class="show_hide_advance_settings">Show</a></div>
              </div>
              <div class="row">
                <div class="col-sm-12">
                  <div class="slidingDivAdvanceSettings" style="display: none;">
                    <div class="row">
                      <div class="col-xs-offset-3 col-sm-9">
                        <u><b>Please be careful with the below settings. Most likely you will not need to use the below fields.</b></u><br>
                        <i>You can either select <b>Option 1</b> or <b>Option 2</b>. Both can not be selected at same time.</i>

                        <h5 class="text-red text-bold"><u>Option 1:</u> Recalculate Schedule:</h5>

                        <div class="well">
                          If you check the below box, the system will <u>recalculate</u> the interest <u>from the above selected Collection Date</u>. For example, if you enter a payment of $100 on 10th March but the due amount is $90, the system will deduct the extra payment($10) from the balance principal amount and then recalculate the schedule and interest from 10th March. If the principal balance is 0, the loan will be set to fully paid.
                        </div>
                      </div>
                    </div>
                    <div class="col-xs-offset-3 col-sm-4 text-right text-bold">Recalculate remaining schedule with balance principal amount</div>
                    <div class="col-sm-5">Yes<br>No<br> <br>
                    </div>
                    <div class="col-xs-offset-4 col-sm-4 text-right text-bold">Adjust interest on a pro-rata basis until the Collection Date selected above</div>
                    <div class="col-sm-4">Yes<br>No<br><i>(If you select <b>Yes</b>, then <b>Recalculate remaining schedule with balance principal amount</b> must be selected as <b>Yes</b> also.)</i><br> <br>
                    </div>
                    <div class="col-xs-offset-3 col-sm-9">
                      <h5><b>OR</b></h5>
                      <h5 class="text-red text-bold"><u>Option 2:</u> Manual Composition:</h5>
                      <div class="well">
                        When you add a repayment, the system automatically calculates the principal, interest, fees and penalty amount of the total repayment amount based on your repayment order settings. These settings can be changed by visiting <b><a href="/admin/index" target="_blank">Admin</a></b>(top menu) &gt;&gt; <b>Loans</b> &gt;&gt; <b><a href="/admin/view_loan_products" target="_blank">Loan Products</a></b> &gt;&gt; <b>Edit</b>. There you need to check <b>Show and Enable Parameters</b>. In <b>Repayment Order</b> section, you can specify how the repayment should be allocated.
                        <br><br>
                        However, you may want to manually change the repayment order. For example, the borrower might want to pay you the pending principal due only. You can do this below. Please note that the <b>Total Amount</b> below must equal <b>Repayment Amount</b> above.
                      </div>
                    </div>
                    <div class="col-xs-offset-3 col-sm-4 text-right text-bold">Allocate repayment amount manually based on the below value</div>
                    <div class="col-sm-5">
                      Yes<br>No<br><br> <br>
                    </div>
                    <div class="col-xs-offset-4 col-sm-4 text-right text-bold">Principal Amount</div>
                    <div class="col-sm-4">Numbers or Decimals only <br>
                    </div>
                    <div class="col-xs-offset-4 col-sm-4 text-right text-bold">Interest Amount</div>
                    <div class="col-sm-4">Numbers or Decimals only <br>
                    </div>
                    <div class="col-xs-offset-4 col-sm-4 text-right text-bold">Fees Amount</div>
                    <div class="col-sm-4">Numbers or Decimals only <br>
                    </div>
                    <div class="col-xs-offset-4 col-sm-4 text-right text-bold">Penalty Amount</div>
                    <div class="col-sm-4">Numbers or Decimals only<br><i>(If you specify an amount for Principal, Interest, Fees, or Penalty Amount fields, then <b>Allocate repayment amount manually based on the below value</b> must be selected as <b>Yes</b> also.)</i><br></div>
                  </div>
                </div> <br>
              </div>
              <div class="col-sm-3 text-right text-bold text-yellow"><u>Accounting</u></div>
              <div class="col-sm-7 text-bold"><u>Allowed Values</u></div>
              <div class="col-sm-3 text-right text-bold">Destination of Funds for Repayment Amount</div>
              <div class="col-sm-7">Cash<br>Operating Account<br><small>
              </div>
            </div>
          </div>
          <h4 class="text-bold">Tips:</h4>
          <ul>
            <li><a class="btn btn-primary btn-sm" href="/sample_file_bulk_repayments.csv" target="_blank">Download sample file</a></li>
            <li>Repayments will be uploaded in <b>Branch #1</b> since you are currently logged into this branch.</li>
            <li>It is <b>advisable that you have a Loan Unique Number column</b> in the repayments file otherwise you will have to manually select the loan number for each repayment.</li>
            <li>Please delete commas and currency symbols in the Amount column. <b>Only have numbers or decimals in the Amount column.</b></li>
            <li>The Collection Date column must have dates in the <b>dd/mm/yyyy</b> format.</li>
          </ul>
        </div>
        <div class="panel panel-default">
          <div class="panel-body bg-gray text-bold">Select the options that apply to all repayments in the file:</div>
        </div>
        <form class="form-horizontal" method="post" enctype="multipart/form-data" id="bulk_upload_form">
          <input type="hidden" name="bulk_upload_step" value="2">
                @csrf
          <!-- <div class="form-group">
            <label for="inputRecurring" class="col-sm-5 control-label">Do you have Loan # column in the repayments file?</label>
            <div class="col-sm-7">
              <div class="radio">
                <label>
                  <input type="radio" name="show_loan_number_column" id="inputLoanNo" value="1" checked> No

                </label>
                &nbsp;&nbsp;&nbsp;&nbsp;
                <label>
                  <input type="radio" name="show_loan_number_column" id="inputLoanYes" value="0"> Yes
                </label>
              </div>
              If you select <b>No</b> above, a <b>Loan #</b> column will be added in Step 2 so you can select the corresponding loan # for each repayment.
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-5 control-label">Do you have a Collection Method column in the repayments file?</label>
            <div class="col-sm-7">
              <div class="radio">
                <label>
                  <input type="radio" name="show_method_column" id="inputMethodNo" value="1" checked> No

                </label>
                &nbsp;&nbsp;&nbsp;&nbsp;
                <label>
                  <input type="radio" name="show_method_column" id="inputMethodYes" value="0"> Yes
                </label>
              </div>
              If you select <b>No</b> above, a <b>Collection Method</b> column will be added in Step 2 so you can select the collection method for each repayment.
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-5 control-label">Do you have a Collection By column in the repayments file?</label>
            <div class="col-sm-7">
              <div class="radio">
                <label>
                  <input type="radio" name="show_collection_by_column" id="inputCollectionByNo" value="1" checked> No

                </label>
                &nbsp;&nbsp;&nbsp;&nbsp;
                <label>
                  <input type="radio" name="show_collection_by_column" id="inputCollectionByYes" value="0"> Yes
                </label>
              </div>
              If you select <b>No</b> above, a <b>Collection By</b> column will be added in Step 2 so you can select the collector for each repayment.
            </div>
          </div> -->
<!-- 
          <div class="well">
            <h4 class="text-bold">Maximum Fields Allowed in File:</h4>
            If you select <b>No</b> in <i>any</i> of the above options, you can upload a <u>maximum of 10,000 fields in 1 file</u>.<br><br>

            If you select <b>Yes</b> in <i>all</i> of the above options, you can upload <u>approximately 200,000 fields (maximum of 10,000 rows) in 1 file</u>.
          </div> -->
          <!-- <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Save options:</div>
          </div>
          <div class="form-group">
            <label class="col-sm-5 control-label">Save options on this page</label>
            <div class="col-sm-7">
              <div class="radio">
                <label>
                  <input type="radio" name="save_options" id="inputSaveOptionsNo" value="0" checked required> No

                </label>
                &nbsp;&nbsp;&nbsp;&nbsp;
                <label>
                  <input type="radio" name="save_options" id="inputSaveOptionsYes" value="1" required> Yes
                </label>
              </div><br>
              If you select <b>Yes</b> above, the options you have selected on this page will be saved so when you load this page again for this branch, the options will be preselected. This will save you time from entering them again.<br><br>
            </div>
          </div> -->
          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Upload your file:</div>
          </div>

          <div class="form-group">
            <label for="csv_file" class="col-sm-5 control-label">Upload CSV File(.csv)</label>
            <div class="col-sm-7">
              <input accept=".csv" type="file" id="csv_file" name="upload_csv_file" required>
            </div>
          </div>
      </div>
      <div class="box-footer">
        <button type="button" class="btn btn-default" onClick="parent.location='/repayments/add_bulk_repayments_csv'">Reset</button>
        <button type="submit" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait.">Go to Step 2</button>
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
@endpush
