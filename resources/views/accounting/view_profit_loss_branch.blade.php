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
    <h1>Profit / Loss</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="box box-success">
      <form class="form-horizontal" method="get" enctype="multipart/form-data">
        <input type="hidden" name="search" value="1">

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
            <div class="col-xs-2">
              <input type="text" name="start_date" class="form-control" id="startPicker" placeholder="From Date" value="01/01/2024" required>
            </div>
            <div class="col-xs-1  text-center" style="padding-top: 5px;">
              to
            </div>
            <div class="col-xs-2">
              <input type="text" name="end_date" class="form-control" id="endPicker" placeholder="To Date" value="30/04/2024" required>
            </div>
            <div class="col-xs-6">
              <select class="form-control" name="profit_loss_compare_periods" id="inputProfitLossComparePeriods" style="width: 100%;">
                <option value="">Compare with Past Periods</option>
                <option value="1">
                  1 period
                </option>
                <option value="2">
                  2 periods
                </option>
                <option value="3">
                  3 periods
                </option>
                <option value="4">
                  4 periods
                </option>
                <option value="5">
                  5 periods
                </option>
                <option value="6">
                  6 periods
                </option>
                <option value="7">
                  7 periods
                </option>
                <option value="8">
                  8 periods
                </option>
                <option value="9">
                  9 periods
                </option>
                <option value="10">
                  10 periods
                </option>
                <option value="11">
                  11 periods
                </option>
                <option value="12">
                  12 periods
                </option>
              </select>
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
                <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/accounting/view_profit_loss_branch'">Reset!</button>
              </span>
            </div>
          </div>
        </div><!-- /.box-body -->
      </form>
    </div>
    <div class="row">
      <div class="col-xs-12">
        <div id="export_button"></div>
      </div>
    </div>
    <div class="box box-info">
      <div class="box-body table-responsive no-padding">
        <div class="col-sm-7">
          <!-- <table id="reports_table" class="table table-bordered table-hover">
            <thead>
              <tr class="bg-gray-light">
                <th class="text-bold" style="font-size: 22px;">Profit / Loss Statement</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td></td>
                <td style="text-align: right;"><b>1st Jan 24</b> - <b>30th Apr 24</b></td>
              </tr>
              <tr>
                <td class="text-bold" style="padding-left: 25px; font-size: 18px; color: #3D9970">Revenue</td>
                <td></td>
              </tr>
              <tr>
                <td class="text-bold" style="padding-left: 50px; font-size: 14px;">Revenue from Loans</td>
                <td></td>
              </tr>
              <tr>
                <td style="padding-left: 75px">Interest on Loans</td>
                <td class="text-right"><a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?search_account_ledger=1&search_box_cash_basis=cash&search_box_from_date=01/01/2024&search_box_to_date=30/04/2024&coa_id=1&branches_select[]=58823" target="_blank">17,500.00</a></td>
              </tr>
              <tr class="">
                <td class="text-bold" style="padding-left: 50px; font-size: 15px;">Total Revenue</td>
                <td class="text-bold text-right" style="font-size: 15px;">17,500.00</td>
              </tr>
              <tr>
                <td class="text-bold" style="padding-left: 25px; font-size: 18px; color: #9c3328">Expenses</td>
                <td></td>
              </tr>
              <tr class="">
                <td class="text-bold" style="padding-left: 50px; font-size: 15px;">Total Expenses</td>
                <td class="text-bold text-right" style="font-size: 15px;"></td>
              </tr>
              <tr>
                <td></td>
                <td></td>
              </tr>
              <tr>
                <td class="text-bold" style="padding-left: 25px; font-size: 15px; border-top: 1px solid #000000; border-bottom: 1px solid #000000">Net Operating Income</td>
                <td align="right" class="text-bold" style="font-size: 15px; border-top: 1px solid #000000; border-bottom: 1px solid #000000">17,500.00</td>
              </tr>
              <tr>
                <td></td>
                <td></td>
              </tr>
              <tr>
                <td class="text-bold" style="padding-left: 25px; font-size: 15px; border-top: 1px solid #000000; border-bottom: 1px solid #000000">Net Income Before Taxes and Subsidy</td>
                <td align="right" class="text-bold" style="font-size: 15px; border-top: 1px solid #000000; border-bottom: 1px solid #000000">17,500.00</td>
              </tr>
              <tr>
                <td class="text-bold" style="padding-left: 25px; font-size: 18px; color: #000000">Taxes</td>
                <td></td>
              </tr>
              <tr>
                <td style="padding-left: 75px">Income Tax Expense</td>
                <td class="text-right"></td>
              </tr>
              <tr class="bg-gray">
                <td class="text-bold" style="padding-left: 25px; font-size: 15px; border-top: 1px solid #000000; border-bottom: 1px solid #000000">Net Income After Taxes and Subsidy</td>
                <td align="right" class="text-bold" style="font-size: 15px; border-top: 1px solid #000000; border-bottom: 1px solid #000000">17,500.00</td>
              </tr>
            </tbody>
          </table> -->
          <br><br>


          <style>
              .table th {
                background-color: #f8f9fa;
              }

              .revenue-header {
                background-color: #d4edda !important;
              }

              .expense-header {
                background-color: #f8d7da !important;
              }

              .positive-amount {
                color: #28a745;
              }

              .negative-amount {
                color: #dc3545;
              }

              .total-row {
                border-top: 2px solid #000 !important;
                border-bottom: 2px solid #000 !important;
              }

              .final-total {
                background-color: #e9ecef;
                font-weight: bold;
              }

              .indent-1 {
                padding-left: 25px !important;
              }

              .indent-2 {
                padding-left: 50px !important;
              }

              .indent-3 {
                padding-left: 75px !important;
              }
            </style>
            <div class="container-fluid mt-4">
              <div class="card">
               
                <div class="card-body">
                  <!-- Header Information -->
                  <div class="row mb-4">
                    <div class="col-md-12">
                      <strong>Period:</strong>
                      {{ \Carbon\Carbon::parse($fromDate)->format('F j, Y') }}
                      to
                      {{ \Carbon\Carbon::parse($toDate)->format('F j, Y') }}
                    </div>
                    <div class="col-md-12 text-end">
                      <strong>Generated:</strong>
                      {{ \Carbon\Carbon::now()->format('F j, Y g:i A') }}
                    </div>
                  </div>

                  @php
                  // Separate income (4xxx) and expense (5xxx) accounts
                  $incomeAccounts = $plData->filter(function($item) {
                  return substr($item->gl_code, 0, 1) == '4';
                  });

                  $expenseAccounts = $plData->filter(function($item) {
                  return substr($item->gl_code, 0, 1) == '5';
                  });

                  $totalRevenue = $incomeAccounts->sum('net_amount');
                  $totalExpenses = $expenseAccounts->sum('net_amount');
                  $netProfit = $totalRevenue - $totalExpenses;
                  @endphp

                  <!-- Revenue Section -->
                  <div class="table-responsive mb-4">
                    <table class="table table-bordered table-hover">
                      <thead class="revenue-header">
                        <tr>
                          <th colspan="2" class="h5">Revenue</th>
                        </tr>
                      </thead>
                      <tbody>
                        @if($incomeAccounts->count() > 0)
                        @foreach($incomeAccounts as $account)
                        <tr>
                          <td class="indent-2">
                            <a href="{{ url('/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id=' . $account->coa_id . '&search_box_from_date=' . date('d/m/Y', strtotime($fromDate)) . '&search_box_to_date=' . date('d/m/Y', strtotime($toDate))) }}"
                              target="_blank"
                              class="text-decoration-none">
                              {{ $account->ledger }}
                              <small class="text-muted">({{ $account->gl_code }})</small>
                            </a>
                          </td>
                          <td class="text-end positive-amount">
                            {{ number_format($account->net_amount, 2) }}
                          </td>
                        </tr>
                        @endforeach

                        <!-- Revenue Total -->
                        <tr class="total-row">
                          <td class="indent-1 fw-bold">Total Revenue</td>
                          <td class="text-end fw-bold positive-amount">
                            {{ number_format($totalRevenue, 2) }}
                          </td>
                        </tr>
                        @else
                        <tr>
                          <td colspan="2" class="text-center text-muted">No revenue accounts with activity</td>
                        </tr>
                        @endif
                      </tbody>
                    </table>
                  </div>

                  <!-- Expenses Section -->
                  <div class="table-responsive mb-4">
                    <table class="table table-bordered table-hover">
                      <thead class="expense-header">
                        <tr>
                          <th colspan="2" class="h5">Expenses</th>
                        </tr>
                      </thead>
                      <tbody>
                        @if($expenseAccounts->count() > 0)
                        @foreach($expenseAccounts as $account)
                        <tr>
                          <td class="indent-2">
                            <a href="{{ url('/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id=' . $account->coa_id . '&search_box_from_date=' . date('d/m/Y', strtotime($fromDate)) . '&search_box_to_date=' . date('d/m/Y', strtotime($toDate))) }}"
                              target="_blank"
                              class="text-decoration-none">
                              {{ $account->ledger }}
                              <small class="text-muted">({{ $account->gl_code }})</small>
                            </a>
                          </td>
                          <td class="text-end negative-amount">
                            {{ number_format(abs($account->net_amount), 2) }}
                          </td>
                        </tr>
                        @endforeach

                        <!-- Expenses Total -->
                        <tr class="total-row">
                          <td class="indent-1 fw-bold">Total Expenses</td>
                          <td class="text-end fw-bold negative-amount">
                            {{ number_format($totalExpenses, 2) }}
                          </td>
                        </tr>
                        @else
                        <tr>
                          <td colspan="2" class="text-center text-muted">No expense accounts with activity</td>
                        </tr>
                        @endif
                      </tbody>
                    </table>
                  </div>

                  <!-- Summary Section -->
                  <div class="table-responsive">
                    <table class="table table-bordered">
                      <tbody>
                        <!-- Gross Profit -->
                        <tr class="total-row">
                          <td class="fw-bold">Gross Profit</td>
                          <td class="text-end fw-bold {{ $totalRevenue >= $totalExpenses ? 'positive-amount' : 'negative-amount' }}">
                            {{ number_format($totalRevenue - $totalExpenses, 2) }}
                          </td>
                        </tr>

                        <!-- Net Profit/Loss -->
                        <tr class="final-total">
                          <td class="fw-bold h5">
                            @if($netProfit >= 0)
                            Net Profit
                            @else
                            Net Loss
                            @endif
                          </td>
                          <td class="text-end fw-bold h5 {{ $netProfit >= 0 ? 'positive-amount' : 'negative-amount' }}">
                            {{ number_format(abs($netProfit), 2) }}
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>

                  <!-- Additional Information -->
                  <div class="row mt-4">
                    <div class="col-md-6">
                      <div class="card">
                        <div class="card-header bg-light">
                          <h6 class="mb-0">Summary</h6>
                        </div>
                        <div class="card-body">
                          <table class="table table-sm">
                            <tr>
                              <td>Revenue Accounts:</td>
                              <td class="text-end">{{ $incomeAccounts->count() }}</td>
                            </tr>
                            <tr>
                              <td>Expense Accounts:</td>
                              <td class="text-end">{{ $expenseAccounts->count() }}</td>
                            </tr>
                            <tr>
                              <td>Total Accounts:</td>
                              <td class="text-end">{{ $plData->count() }}</td>
                            </tr>
                          </table>
                        </div>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="card">
                        <div class="card-header bg-light">
                          <h6 class="mb-0">Key Metrics</h6>
                        </div>
                        <div class="card-body">
                          <table class="table table-sm">
                            <tr>
                              <td>Profit Margin:</td>
                              <td class="text-end {{ $netProfit >= 0 ? 'positive-amount' : 'negative-amount' }}">
                                @if($totalRevenue > 0)
                                {{ number_format(($netProfit / $totalRevenue) * 100, 2) }}%
                                @else
                                0.00%
                                @endif
                              </td>
                            </tr>
                            <tr>
                              <td>Expense Ratio:</td>
                              <td class="text-end">
                                @if($totalRevenue > 0)
                                {{ number_format(($totalExpenses / $totalRevenue) * 100, 2) }}%
                                @else
                                0.00%
                                @endif
                              </td>
                            </tr>
                          </table>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Print Button -->
                  <div class="mt-4 text-center">
                    <button onclick="window.print()" class="btn btn-primary">
                       Print Report
                    </button>
                    <a href="{{ url()->current() }}?export=pdf" class="btn btn-success">
                      Export to PDF
                    </a>
                  </div>
                </div>
              </div>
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
            text: 'Export Data',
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