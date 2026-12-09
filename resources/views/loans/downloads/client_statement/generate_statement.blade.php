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
<script src="/include/js/cleave.min.js"></script>
@endpush


<style type="text/css">
  #progress {
    width: 500px;
    border: 1px solid #aaa;
    height: 20px;
  }

  #progress .bar {
    background-color: #ccc;
    height: 20px;
  }
</style>
<link rel="stylesheet" type="text/css" href="/css/perfect-scrollbar.css">
<link rel="stylesheet" type="text/css" href="/css/search_new.css">


@section('content')

<div class="content-wrapper">
   @include('partials.search_bar')
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>View Borrowers Loans Statement</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="box box-success">

      <form action="/loans/downloads/client_statement/download_statement" target="_blank" class="form-horizontal" method="post" enctype="multipart/form-data">
        <input type="hidden" name="search_borrower_statement" value="1">
        <input type="hidden" name="borrower_id" value="5704614">
        <div class="box-body">
          <p class="text-center text-bold">All fields are optional. </p>
          <div class="form-group">
            <label for="inputStatusId" class="col-sm-3 control-label">Loan Status: </label>
            <div class="col-xs-9">
              <select class="form-control loan_status_id_select" name="loan_status_id[]" id="inputStatusId" multiple="multiple" style="width: 100%;">
                <option value="8">Processing</option>
                <option value="1">Open</option>
                <option value="18">----Current</option>
                <option value="10">----Due Today</option>
                <option value="5">----Missed Repayment</option>
                <option value="16">----Arrears</option>
                <option value="6">----Past Maturity</option>
                <option value="4">Restructured</option>
                <option value="2">Fully Paid</option>
                <option value="3">Defaulted</option>
                <option value="366968">----Credit Counseling</option>
                <option value="366969">----Collection Agency</option>
                <option value="366970">----Sequestrate</option>
                <option value="366971">----Debt Review</option>
                <option value="366972">----Fraud</option>
                <option value="366973">----Investigation</option>
                <option value="366974">----Legal</option>
                <option value="366975">----Write-Off</option>
                <option value="9">Denied</option>
                <option value="17">Not Taken Up</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label for="inputLoanIds" class="col-sm-3 control-label">Loans: </label>
            <div class="col-xs-9">
              <select class="form-control loan_ids_select" name="loan_ids[]" id="inputLoanIds" multiple="multiple" style="width: 100%;">
                <option value="6919926">#1000001, Balance: 615,000.00</option>
              </select>
            </div>
          </div>

          <div class="form-group">

            <label for="inputStatementFromDate" class="col-sm-3 control-label">From Date: </label>
            <div class="col-xs-4">
              <input type="text" name="statement_from_date" class="form-control date_select" id="inputStatementFromDate" placeholder="From Date: dd/mm/yyyy" value="">
            </div>
            <div class="col-sm-offset-3 col-xs-12">
              <small>Leave this empty if you would like to generate the statement from the beginning of the loan schedules.</small>
            </div>
          </div>

          <div class="form-group">

            <label for="inputStatementToDate" class="col-sm-3 control-label">To Date: </label>
            <div class="col-xs-4">
              <input type="text" name="statement_to_date" class="form-control date_select" id="inputStatementToDate" placeholder="To Date: dd/mm/yyyy" value="">
            </div>
            <div class="col-sm-offset-3 col-xs-12">
              <small>Leave this empty if you would like to generate the statement till the last date of the loan schedules.</small>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-3 control-label">Order of transactions: </label>
            <div class="col-xs-9">
              <div class="radio">
                <label>
                  <input type="radio" name="statement_order" id="inputOrderAsc" value="asc" checked>
                  Ascending Order &nbsp;&nbsp;
                </label>
                <label>
                  <input type="radio" name="statement_order" id="inputOrderDesc" value="desc">
                  Descending Order
                </label>
              </div>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-3 control-label">Generate Statement:</label>
            <div class="col-xs-9">
              <div class="radio">
                <label>
                  <input type="radio" name="download_type" id="inputStatementPdf" value="pdf" checked>
                  Download in PDF &nbsp;&nbsp;
                </label>
                <label>
                  <input type="radio" name="download_type" id="inputStatementExcel" value="excel">
                  Download in Excel
                </label>
                &nbsp;&nbsp;&nbsp;
                <label>
                  <input type="radio" name="download_type" id="inputStatementPrint" value="print">
                  Print Statement
                </label>
              </div>
            </div>
          </div>
        </div>
        <div class="box-footer">
          <span class="input-group-btn">
            <button type="button" class="btn bg-purple btn-flat pull-left" onClick="parent.location='/loans/downloads/client_statement/generate_statement.php?borrower_id=5704614&type=download'">Reset!</button>
            <button type="submit" class="btn bg-olive btn-flat pull-right">Generate Statement!</button>
          </span>
        </div>
      </form>
    </div><button type="button" class="btn btn-default" onclick="self.close()">Close Window</button>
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
  $(function() {
    //Initialize Select2 Elements
    $(".loan_status_id_select").select2({
      placeholder: "All Loans Status"

        ,
      allowClear: true
    });

  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".loan_ids_select").select2({
      placeholder: "All Loans of Borrower"

        ,
      allowClear: true
    });

  });
</script>
<script type="text/javascript">
  $('#form').on('submit', function(e) {

    $('.submit-button').prop('disabled', true);
    $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
    return true;
  });
</script>
<script>
  $(function() {
    $('.date_select').datepick({

      defaultDate: '24/10/2024',
      showTrigger: '#calImg',
      yearRange: 'c-20:c+20',
      showTrigger: '#calImg',

      dateFormat: 'dd/mm/yyyy',
      minDate: '01/01/1980'
    });
  });
</script>
@endpush