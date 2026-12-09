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
    <h1>View Account Ledger</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="box box-success">
      <form class="form-horizontal" id="ledger-report-form" method="get" enctype="multipart/form-data">
        <input type="hidden" name="search_account_ledger" value="1">

        <div class="box-body">
          <div class="row">
            <div class="col-xs-12">
              <select class="form-control coa_id_select" name="coa_id" id="inputCoaId" style="width: 100%;">
                @if($coas->isNotEmpty())
                @foreach ($coas as $coa)
                @php
                if( isset($coa_id) && $coa->id == $coa_id) $page_name = $coa->name;
                @endphp
                <option {{isset($coa_id) && $coa->id == $coa_id ? 'selected' : ''}} value="{{$coa->id}}">{{$coa->name}}</option>
                @endforeach
                @endif
              </select>
            </div>
          </div>
        </div>
        <!-- <div class="box-body">
          <div class="row">
            <div class="col-xs-12">
              <label>
                <input type="checkbox" name="do_not_show_opening_balance" id="inputDoNotShowOpeningBalance" value="1">
                Do not show Opening Balance
              </label>
            </div>
          </div>
        </div> -->
        <div class="box-body">
          <div class="row">
            <div class="col-xs-6">
              <script>
                $(function() {
                  $('#inputSearchFromDate,#inputSearchToDate').datepick({
                    onSelect: customRange,
                    showTrigger: '#calImg',
                    dateFormat: 'dd/mm/yyyy',
                    defaultDate: new Date(),
                  });

                  function customRange(dates) {
                    if (this.id == 'inputSearchFromDate') {
                      $('#inputSearchToDate').datepick({
                        minDate: new Date(), // Set minimum date to today
                        defaultDate: new Date() // Set default selection to today
                      });
                    } else {
                      $('#inputSearchFromDate').datepick({
                        minDate: new Date(), // Set minimum date to today
                        defaultDate: new Date() // Set default selection to today
                      });
                    }
                  }
                });
              </script>
              <input type="text" name="search_box_from_date" class="form-control" id="inputSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="" required>
            </div>
            <div class="col-xs-6">
              <input type="text" name="search_box_to_date" class="form-control" id="inputSearchToDate" placeholder="To Date: dd/mm/yyyy" value="" required>
            </div>
          </div>
        </div>
        <div class="box-body">
          <div class="row">
            <div class="col-xs-6">
              <input type="text" name="search_box_from_amount" class="form-control decimal-2-places" id="inputSearchFromAmount" placeholder="From Amount" value="">
            </div>
            <div class="col-xs-6">
              <input type="text" name="search_box_to_amount" class="form-control decimal-2-places" id="inputSearchToAmount" placeholder="To Amount" value="">
            </div>
          </div>
        </div>
        <div class="box-body">
          <div class="row">
            <div class="col-xs-2">
              <span class="input-group-btn">
                <button type="submit" class="btn bg-olive btn-flat">Search!</button>
              </span>
              <span class="input-group-btn">
                <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id='">Reset!</button>
              </span>
            </div>
          </div>
        </div><!-- /.box-body -->
      </form>
    </div><!-- /.box -->

    <div id="report-results">
    </div>

    @if(isset($reports) && count($reports) > 0)
    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title">{{$page_name ?? ''}} - Past Reports</h3>
      </div>
      <div class="box-body">
        <table class="table table-bordered table-hover">
          <thead>
            <tr class="bg-gray">
              <td class="text-bold">Generated On</td>
              <td class="text-bold">Date Range</td>
              <td class="text-bold">Action</td>
            </tr>
          </thead>
          <tbody>
            @foreach($reports as $r)
            <tr>
              <td>{{$r->created_at}}</td>
              <td>From Date: {{$r->from_date}}<br>To Date: {{$r->to_date}}<br>
              </td>
              <td class="text-bold">
                <div class="btn-group-horizontal">
                  <a type="button" class="btn bg-white btn-xs text-bold" href="/accounting/view_report/{{$r->id}}">View Report</a>
                  <!-- <a type="button" class="btn bg-white btn-xs text-bold" href="/accounting/export_report/{{$r->id}}">Export Report</a> -->
                  @canDelete <a type="button" class="btn bg-white btn-xs text-bold confirm_action" href="/accounting/delete_report/{{Crypt::encrypt($r->id)}}" actionconfirm="Delete Report">Delete Report</a> @endcanDelete

                  <a href="{{ route('ledger.download.csv', $r->id) }}" class="btn btn-success">
                    Download CSV
                  </a>
                </div>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>


    @elseif(isset($report) && $reportData && count($reportData['journals']) > 0)
    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title">
          Ledger Report {{ isset($page_name) ? 'for ' . $page_name : $report->title }}:
          {{ $report->from_date }} to {{ $report->to_date }}
        </h3>

        <h3 class="box-title">
          <a href="{{ route('ledger.download.csv', $report->id) }}" class="btn btn-success">
            Download CSV
          </a>
        </h3>

      </div>

      <div class="box-body">
        @php
        $totalDebit = $reportData['total_debit'] ?? 0;
        $totalCredit = $reportData['total_credit'] ?? 0;
        $openingDebit = $reportData['opening_debit'] ?? 0;
        $openingCredit = $reportData['opening_credit'] ?? 0;
        $runningBalance = ($openingCredit - $openingDebit);
        @endphp

        <table class="table table-bordered table-hover">
          <thead>
            <tr class="bg-gray">
              <td class="text-bold">Date</td>
              <td class="text-bold">Narration</td>
              <td class="text-bold">Debit</td>
              <td class="text-bold">Credit</td>
              <td class="text-bold">Balance</td>
            </tr>
          </thead>
          <tbody>

            @php
            $runningBalance = 0;
            @endphp


            @foreach ($reportData['journals'] as $d)

            @continue(strtolower(trim($d['narration'] ?? '')) === 'opening balance')

            @php
            $debit = floatval($d['debit_amount'] ?? 0);
            $credit = floatval($d['credit_amount'] ?? 0);
            $runningBalance += $debit - $credit;
            @endphp

            <tr>
              <td>{{ $d['journal_date'] ?? '-' }}</td>
              <td>{{ $d['description'] ?? $d['narration'] ?? '-' }}</td>
              <td>{{ number_format($debit, 2) }}</td>
              <td>{{ number_format($credit, 2) }}</td>
              <td>
                {{ $runningBalance < 0
                ? '(' . number_format(abs($runningBalance), 2) . ')'
                : number_format($runningBalance, 2) }}
              </td>
            </tr>
            @endforeach

            {{-- Closing Balance --}}
            <tr class="bg-gray text-bold">
              <td>{{ \Carbon\Carbon::now()->format('Y-m-d') }}</td>
              <td>Closing Balance</td>
              <td>{{ number_format($totalDebit, 2) }}</td>
              <td>{{ number_format($totalCredit, 2) }}</td>
              <td>
                {{ $runningBalance < 0
                ? '(' . number_format(abs($runningBalance), 2) . ')'
                : number_format($runningBalance, 2) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    @endif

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
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".coa_id_select").select2({
      placeholder: ""


    });

  });
</script>

<script>
  $('#ledger-report-form').on('submit', function(e) {
    e.preventDefault();

    // Disable the form while the report is being generated
    // $('#ledger-report-form button').attr('disabled', true);
    $('#report-results').html('<p>Generating report, please wait...</p>');

    // Get form values
    var fromDate = $('#inputSearchFromDate').val();
    var toDate = $('#inputSearchToDate').val();
    var coaId = $('#inputCoaId').val();

    // Send AJAX request to generate the report
    $.ajax({
      url: '/accounting/generate_report',
      method: 'POST',
      data: {
        from_date: fromDate,
        to_date: toDate,
        coa_id: coaId,
        _token: '{{ csrf_token() }}',
      },
      success: function(response) {
        $('#loader').hide();
        // On success, display the report or provide options
        var reportId = response.report_id;
        $('#report-results').html('<p>Report generated successfully. <a href="/accounting/view_report/' + reportId + '">View Report</a> | <a href="#" onclick="deleteReport(' + reportId + ')">Delete Report</a></p>');
      },
      error: function() {
        $('#loader').hide();
        // On error, re-enable the form and show an error message
        $('#ledger-report-form button').attr('disabled', false);
        $('#report-results').html('<p>Error generating report. Please try again.</p>');
      }
    });
  });

  function deleteReport(reportId) {
    // Perform the delete action
    $.ajax({
      url: '/accounting/delete_report/' + reportId,
      method: 'DELETE',
      data: {
        _token: '{{ csrf_token() }}',
      },
      success: function() {
        $('#loader').hide();
        // On success, update the UI
        $('#report-results').html('<p>Report deleted successfully.</p>');
      },
      error: function() {
        $('#loader').hide();
        $('#report-results').html('<p>Error deleting report. Please try again.</p>');
      }
    });
  }
</script>
@endpush