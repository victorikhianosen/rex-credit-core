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
    <h1>Outstanding Report</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <p>This report shows the outstanding amounts as at the date selected below. </p>
    <div id="search_template" style="display:none">
      <form action="/reports/outstanding_report" class="form-horizontal" method="get" enctype="multipart/form-data">
        <input type="hidden" name="search" value="1">
        <div class="box box-success">
          <div class="box-header with-border">
            <h3 class="box-title">Select Report</h3>
          </div>
          <div class="row">
            <div class="col-xs-11 margin">
              <select class="form-control" name="report_type" id="inputReportType">
                <option value="borrowers" selected>Borrowers Report</option>
                <option value="loans">Loans Report</option>
                <option value="loan_products">Loan Products Report</option>
                <option value="loan_officers">Loan Officer Report</option>
              </select>
            </div>
          </div>
        </div>
        <div class="box box-success">
          <div class="box-header with-border">
            <h3 class="box-title">Outstanding at</h3>
          </div>
          <div class="box-body">
            <div class="row">
              <script>
                $(function() {
                  $('#startPicker,#endPicker').datepick({
                      onSelect: customRange,
                      showTrigger: '#calImg',
                      dateFormat: 'dd/mm/yyyy'
                  });

                  function customRange(dates) {
                    if (this.id == 'startPicker') {
                      $('#endPicker').datepick('option', 'minDate', dates[0] || null);
                    } else {
                      $('#startPicker').datepick('option', 'maxDate', dates[0] || null);
                    }
                  }
                });
              </script>

              <div class="col-xs-11">
                <input type="text" name="end_date" class="form-control" id="endPicker" placeholder="To Date" value="{{ $endDate->format('d/m/Y') }}">
                <small>Only loans released on or before this date will be calculated. Outstanding amount is calculated as total due (all time) - total payments received until the above date.</small>
              </div>
              <button type="submit" class="btn btn-primary">Generate Report</button>

            </div>
            <div class="row">
              <div class="col-xs-12">
                <label>
                  <input type="radio" name="loan_search_date_type" id="inputLoanSearchTypeDateOpenLoans" value="Open" checked>
                  Open Loans &nbsp;&nbsp;
                </label>
                <label>
                  <input type="radio" name="loan_search_date_type" id="inputLoanSearchTypeDateAllLoans" value="All">
                  All Loans (incl. Open, Fully Paid, Default)
                </label>
              </div>
            </div>
            <div class="row search_str">
              <br>
              <div class="col-xs-11">
                <input type="text" name="search_str" class="form-control" id="inputSearchStr" placeholder="Borrower Name or Business Name or Group Name" value="">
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
                  <button type="button" class="btn bg-purple  btn-flat pull-right" onClick="parent.location='/reports/outstanding_report'">Reset!</button>
                </span>
              </div>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </form>
    </div>
    <div class="btn-group-horizontal">
      <!-- <a type="button" class="btn btn-info margin-bottom" href="/reports/download/download_data?step=1&filter_type=borrowers_outstanding_report&crdt_id=17692">Export Data for all pages</a> -->
    </div>
    <div class="box">
      <div class="box-body">
        <div class="row">
          <div class="col-xs-6">
            <div id="export_button"></div>
          </div>
          <div class="col-xs-6 text-right">
            <h4 class="text-bold">Outstanding at {{date('d-m-Y',strtotime($endDate))}} <small>(change dates above)</small></h4>
          </div>
        </div>
        <div class="box">
          <div class="box-body">
            <table id="reports_table" class="table table-bordered table-condensed table-hover">
              <thead>
                <tr class="bg-gray">
                  <th>Borrower</th>
                  <th>Principal</th>
                  <th>Interest</th>
                  <th>Fees</th>
                  <th>Penalty</th>
                  <th>Outstanding Amount</th>
                </tr>
              </thead>
              <tbody>
                @php
                $totalPrincipal = 0;
                $totalInterest = 0;
                $totalFees = 0;
                $totalPenalty = 0;
                $totalOutstanding = 0;
                @endphp

                @foreach ($outstandingLoans as $loan)
                <tr>
                  <td class="text-bold">{{ $loan['borrower'] }}</td>
                  <td class="text-right">{{ number_format($loan['loan_amount'], 2) }}</td>
                  <td class="text-right">{{ number_format($loan['interest_amount'], 2) }}</td>
                  <td class="text-right">{{ number_format($loan['fees_amount'], 2) }}</td>
                  <td class="text-right">{{ number_format($loan['penalty_amount'], 2) }}</td>
                  <td class="text-right">{{ number_format($loan['outstanding_amount'], 2) }}</td>
                </tr>

                @php
                $totalPrincipal += $loan['loan_amount'];
                $totalInterest += $loan['interest_amount'];
                $totalFees += $loan['fees_amount'];
                $totalPenalty += $loan['penalty_amount'];
                $totalOutstanding += $loan['outstanding_amount'];
                @endphp
                @endforeach

                <tr>
                  <td class="text-bold bg-navy disabled color-palette">Total</td>
                  <td class="text-right">{{ number_format($totalPrincipal, 2) }}</td>
                  <td class="text-right">{{ number_format($totalInterest, 2) }}</td>
                  <td class="text-right">{{ number_format($totalFees, 2) }}</td>
                  <td class="text-right">{{ number_format($totalPenalty, 2) }}</td>
                  <td class="text-right">{{ number_format($totalOutstanding, 2) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
    <script type="text/javascript" language="javascript">
      $(document).ready(function() {
        var dataTable = $('#reports_table').DataTable({
          "paging": false,
          "fixedHeader": {
            "header": false,
            "footer": false
          },
          "lengthChange": true,
          "searching": false,
          "ordering": false,
          "info": false,
          "autoWidth": true,


          "order": [
            [0, "asc"]
          ],
          "drawCallback": function(settings) {
            $("#reports_table").wrap("<div class='table-responsive'></div>");
          }
        });
        var buttons = new $.fn.dataTable.Buttons(dataTable, {
          "buttons": [{
            extend: 'collection',
            text: 'Export Data for this page',
            buttons: [
              'copyHtml5',
              'excelHtml5',
              'csvHtml5',
              'print'
            ]
          }]
        }).container().appendTo($('#export_button'));

      });
    </script>
    <script>
      $("#pre_loader").hide();
      $("#search_template").show();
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
<script type="text/javascript" src="/include/js/reports_show_hide_search_box.js"></script>
@endpush