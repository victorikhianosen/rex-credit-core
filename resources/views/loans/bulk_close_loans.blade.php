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
<script type="text/javascript" src="/gyrocode.github.io/jquery-datatables-checkboxes/1.2.11/js/dataTables.checkboxes.min.js"></script>

@endpush

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
   @include('partials.search_bar')
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Close Multiple Loans</h1>
    <div>You can close severals loans by uploading a file or by selecting the loans below</div>
    <hr>
    <div class="show_hide">Search Loans</div>
  </section>

  <!-- Main content -->
  <section class="content">
    @if(session('bulk_close_results'))
      @php($bulkCloseResults = session('bulk_close_results'))
      @if(!empty($bulkCloseResults['closed']))
        <div class="box box-success">
          <div class="box-header with-border">
            <h3 class="box-title">Closed Loans ({{ count($bulkCloseResults['closed']) }})</h3>
          </div>
          <div class="box-body table-responsive">
            <table class="table table-condensed table-bordered">
              <thead>
                <tr>
                  <th>Loan Account Number</th>
                  <th>Borrower</th>
                  <th class="text-right">Principal</th>
                  <th class="text-right">Default Interest</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                @foreach($bulkCloseResults['closed'] as $closedLoan)
                  <tr>
                    <td>{{ $closedLoan['loan_account_number'] ?? '' }}</td>
                    <td>{{ $closedLoan['borrower_name'] ?? '' }}</td>
                    <td class="text-right">{{ number_format((float)($closedLoan['principal'] ?? 0), 2) }}</td>
                    <td class="text-right">{{ number_format((float)($closedLoan['default_interest'] ?? 0), 2) }}</td>
                    <td>{{ $closedLoan['message'] ?? 'Loan closed successfully.' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif

      @if(!empty($bulkCloseResults['failed']))
        <div class="box box-danger">
          <div class="box-header with-border">
            <h3 class="box-title">Failed Loan Closures ({{ count($bulkCloseResults['failed']) }})</h3>
          </div>
          <div class="box-body table-responsive">
            <table class="table table-condensed table-bordered">
              <thead>
                <tr>
                  <th>Loan Account Number</th>
                  <th>Borrower</th>
                  <th class="text-right">Principal</th>
                  <th class="text-right">Default Interest</th>
                  <th>Error</th>
                </tr>
              </thead>
              <tbody>
                @foreach($bulkCloseResults['failed'] as $failedLoan)
                  <tr>
                    <td>{{ $failedLoan['loan_account_number'] ?? '' }}</td>
                    <td>{{ $failedLoan['borrower_name'] ?? '' }}</td>
                    <td class="text-right">{{ number_format((float)($failedLoan['principal'] ?? 0), 2) }}</td>
                    <td class="text-right">{{ number_format((float)($failedLoan['default_interest'] ?? 0), 2) }}</td>
                    <td>{{ $failedLoan['error'] ?? 'Loan closure failed.' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif
    @endif

    <script>
      $(document).ready(function() {
        $(".slidingDiv").hide();
        $('.show_hide').click(function(e) {
          $(".slidingDiv").slideToggle("fast");
          var val = $(this).text() == "Click here to Hide" ? "Click here to Show" : "Click here to Hide";
          $(this).hide().text(val).fadeIn("fast");
          e.preventDefault();
        });

      });
    </script>
    <div class="slidingDiv">

      <div class="box box-success">

        <form action="/loans/search_loans" class="form-horizontal" method="get" enctype="multipart/form-data">
          <input type="hidden" name="search_loans" value="1">
          <div class="box-body">
            <p>All fields are optional. You can type or select as many fields as you like.</p>
            <div class="row">
              <div class="col-xs-6">
                <input type="text" name="loan_account_number" class="form-control" id="" placeholder="Loan account number" value="">
              </div>
              <div class="col-xs-6">
                <input type="text" name="nuban" class="form-control" id="" placeholder="NUBAN" value="">
              </div>
            </div>
          </div><!-- /.box-body -->

          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <script>
                  $(function() {
                    $('#inputLoanSearchFromDate,#inputLoanSearchToDate').datepick({
                      onSelect: customRange,
                      showTrigger: '#calImg',
                      dateFormat: 'dd/mm/yyyy'
                    });

                    function customRange(dates) {
                      if (this.id == 'inputLoanSearchFromDate') {
                        $('#inputLoanSearchToDate').datepick('option', 'minDate', dates[0] || null);
                      } else {
                        $('#inputLoanSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
                      }
                    }
                  });
                </script>
                <small>From Disbursement Date</small>
                <input type="text" name="disbursement_date" class="form-control" id="inputLoanSearchFromDate" placeholder="From Disbursement Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchToDate', 'max');">
              </div>
              <div class="col-xs-6">
                <small>To Maturity Date</small>
                <input type="text" name="maturity_date" class="form-control" id="inputLoanSearchToDate" placeholder="To Maturity Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchFromDate', 'min');">
              </div>
            </div>
           
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-3">
                <small>From TribeArc System Date</small>
                <input type="text" name="repayment_system_search_from_date" class="form-control" id="inputFromSystemSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="" onclick="setSens('inputToSystemSearchToDate', 'max');">
              </div>
              <div class="col-xs-3">
                <div class="bootstrap-timepicker">
                  <small>From TribeArc System Time</small>
                  <input type="text" name="repayment_system_search_from_time" class="form-control timepicker" value="12:00 AM">
                </div>
              </div>
              <div class="col-xs-3">
                <small>To TribeArc System Date</small>
                <input type="text" name="repayment_system_search_to_date" class="form-control" id="inputToSystemSearchToDate" placeholder="To Date: dd/mm/yyyy" value="" onclick="setSens('inputFromSystemSearchFromDate', 'min');">
              </div>
              <div class="col-xs-3">
                <div class="bootstrap-timepicker">
                  <small>To TribeArc System Time</small>
                  <input type="text" name="repayment_system_search_to_time" class="form-control timepicker" value="11:59 PM">
                </div>
              </div>
            </div>
          </div><!-- /.box-body -->
          
          <hr>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-2">
                <span class="input-group-btn">
                  <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                </span>
                <span class="input-group-btn">
                  <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/repayments/approve_repayments_branch.php'">Reset!</button>
                </span>
              </div>
            </div>
          </div><!-- /.box-body -->
        </form>
      </div><!-- /.box -->
    </div>
    <form action="/loans/close" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="">
      @csrf
      <div class="mb-3">
          <label class="fw-bold">Or Upload CSV</label>
          <input type="file" name="csv_file" class="form-control" accept=".csv">
          <small class="text-muted">
              Columns required: NUBAN, Loan Principal Liquidation, Accrued Interest and Pre-liquidation Fee
          </small>
      </div>


      <button type="submit" class="btn btn-danger" style="margin-bottom: 10px">Close Selected Loans</button>

      <br>
      <br>
      <hr>
     
      <div class="box box-info">
        <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
          <div class="col-sm-12 table-responsive">
            <table id="view-repayments-approve" class="table table-condensed table-hover dataTable" style="width: 100%;">
              <thead>
                <tr style="background-color: #F9FAFB">
                  <th class="not-export-col">
                    <input name="select_all" value="1" id="datatables-select-all" type="checkbox">
                  </th>
                 
                  <th class="text-right">
                    Loan Account Number
                  </th>
                  <th>
                    Customer Name
                  </th>
                  <th>
                    Loan Amount
                  </th>
                   <th>
                    Principal Balance
                  </th>
                   <th>
                    Disbursement Date
                  </th>
                  <th>
                    Maturity Date
                  </th>
                </tr>
              </thead>
              <tbody>
                @foreach($loans as $loan)
                 <tr role="row" class="odd">
                  <td>
                    <input name="loan_ids[]"
                               value="{{ $loan->id }}" type="checkbox">
                  </td>
                  <td class="sorting_1">
                    <a type="button" class="btn bg-olive btn-xs" href="/loans/view_loan_details?loan_id={{$loan->id}}">
                      {{$loan->loan_account_number}}
                    </a>
                  </td>
                  <td class="text-right">{{ trim(($loan->borrower->first_name ?? '') . ' ' . ($loan->borrower->last_name ?? '')) ?: 'N/A' }} </td>
                  <td>{{$loan->loan_amount}}</td>
                  <td>{{$loan->principal_balance}}</td>
                  <td>{{$loan->disbursement_date}}</td>
                  <td>{{$loan->maturity_date}}</td>
                </tr>
                @endforeach
              </tbody>
              <tfoot class="bg-gray">
                <tr>
                  <th style="text-align:right"></th>
                  <th style="text-align:right"></th>
                  <th style="text-align:right"></th>
                  <th style="text-align:right"></th>
                  <th style="text-align:right"></th>
                  <th style="text-align:right"></th>
                  <th style="text-align:right"></th>
                  <th style="text-align:right"></th>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>

       <!-- <button type="submit" class="btn btn-danger" style="margin-bottom: 10px">Close Selected Loans</button>
      -->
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
<!-- <script src="/include/js/analytics_live.js"></script> -->
<!-- REQUIRED JS SCRIPTS -->
<script type="text/javascript">
   $(document).ready(function() {
        $("#datatables-select-all").change(function() {
          $('input[name="loan_ids[]"]').prop('checked', this.checked);
        })
      });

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
    $('#inputFromSystemSearchFromDate,#inputToSystemSearchToDate').datepick({
      onSelect: customRange,
      showTrigger: '#calImg',
      dateFormat: 'dd/mm/yyyy'
    });

    function customRange(dates) {
      if (this.id == 'inputFromSystemSearchFromDate') {
        $('#inputToSystemSearchToDate').datepick('option', 'minDate', dates[0] || null);
      } else {
        $('#inputFromSystemSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
      }
    }
  });
</script>
<script src="/plugins/timepicker/bootstrap-timepicker.min.js"></script>
<script>
  $(function() {
    $('.timepicker').timepicker({
      showInputs: false
    })
  })
</script>


@endpush
