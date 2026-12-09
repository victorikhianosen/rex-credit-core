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
    <h1>Cash flow</h1>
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
              <select class="form-control" name="cash_flow_compare_periods" id="inputCashFlowComparePeriods" style="width: 100%;">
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
                <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/accounting/view_profit_loss_branch.php'">Reset!</button>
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
          <table id="reports_table" class="table table-bordered table-hover" style="background: #FFF;">
            <thead>
              <tr class="bg-gray-light">
                <th class="text-bold" style="font-size: 22px;">Cash Flow Statement</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td></td>
                <td style="text-align: right;"><b>1st Jan 24</b> - <b>30th Apr 24</b></td>
              </tr>
              <tr>
                <td class="text-bold" style="padding-left: 25px; font-size: 18px; color: #00b226">Receipts</td>
                <td></td>
              </tr>
              <tr>
                <td style="padding-left: 75px">Loan Principal Repayments</td>
                <td class="text-right">65,500.00</td>
              </tr>
              <tr>
                <td style="padding-left: 75px">Loan Interest Repayments</td>
                <td class="text-right">17,500.00</td>
              </tr>
              <tr>
                <td style="padding-left: 75px">Savings Deposits</td>
                <td class="text-right">4,500.00</td>
              </tr>
              <tr class="">
                <td class="text-bold" style="padding-left: 25px; font-size: 15px; border-top: 1px solid #000; color: #00b226">Total Receipts (A)</td>
                <td class="text-bold text-right" style="font-size: 15px; border-top: 1px solid #000">87,500.00</td>
              </tr>
              <tr>
                <td class="text-bold" style="padding-left: 25px; font-size: 18px; color: #ff2d00">Payments</td>
                <td></td>
              </tr>
              <tr>
                <td style="padding-left: 75px">Loans Released (Principal)</td>
                <td class="text-right">500,000.00</td>
              </tr>
              <tr class="">
                <td class="text-bold" style="padding-left: 25px; font-size: 15px; border-top: 1px solid #000; color: #ff2d00">Total Payments (B)</td>
                <td class="text-bold text-right" style="font-size: 15px; border-top: 1px solid #000">500,000.00</td>
              </tr>
              <tr class="bg-gray">
                <td class="text-bold" style="padding-left: 25px; font-size: 15px; border-top: 1px solid #000000; border-bottom: 1px solid #000000">Total Cash Balance (A) - (B)</td>
                <td align="right" class="text-bold" style="font-size: 15px; border-top: 1px solid #000000; border-bottom: 1px solid #000000">(412,500.00)</td>
              </tr>
              <tr class="">
                <td class="text-bold" style="padding-left: 25px; font-size: 15px; border-top: 1px solid #000;">Previous Balance</td>
                <td class="text-right" style="font-size: 15px; border-top: 1px solid #000">Balance at 31/12/2023<br><b>0</b></td>
              </tr>
              <tr class="">
                <td class="text-bold" style="padding-left: 25px; font-size: 15px; border-top: 1px solid #000;">Total Balance</td>
                <td class="text-right" style="font-size: 15px; border-top: 1px solid #000">Balance at 30/04/2024<br><b>(412,500.00)</b></td>
              </tr>
            </tbody>
          </table>
          <br><br>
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