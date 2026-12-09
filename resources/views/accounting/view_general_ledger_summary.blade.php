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
   <!--  -->
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>General Ledger Summary</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="box box-success">
      <form class="form-horizontal" method="get" enctype="multipart/form-data">
        <input type="hidden" name="search_general_ledger" value="1">
        
        <div class="box-body">
          <div class="row">
            <div class="col-xs-6">
              <script>
                $(function() {
                  $('#inputSearchFromDate,#inputSearchToDate').datepick({
                    onSelect: customRange,
                    showTrigger: '#calImg',
                    dateFormat: 'dd/mm/yyyy'
                  });

                  function customRange(dates) {
                    if (this.id == 'inputSearchFromDate') {
                      $('#inputSearchToDate').datepick('option', 'minDate', dates[0] || null);
                    } else {
                      $('#inputSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
                    }
                  }
                });
              </script>
              <input type="text" name="search_box_from_date" class="form-control" id="inputSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="01/01/2024" onclick="setSens('inputSearchToDate', 'max');">
            </div>
            <div class="col-xs-6">
              <input type="text" name="search_box_to_date" class="form-control" id="inputSearchToDate" placeholder="To Date: dd/mm/yyyy" value="30/04/2024" onclick="setSens('inputSearchFromDate', 'min');">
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
                <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/accounting/dea/ledger/view_general_ledger_summary.php'">Reset!</button>
              </span>
            </div>
          </div>
        </div><!-- /.box-body -->
      </form>
    </div><!-- /.box -->
    <div class="row">
      <div class="col-xs-12">
        <div id="export_button"></div>
      </div>
    </div>
    <div class="box box-info">
      <div class="box-body table-responsive no-padding">
        <div class="col-sm-9">
          <table id="reports_table" class="table table-bordered table-hover" style="background: #FFF;">
            <thead>
              <tr class="bg-gray-light">
                <th>Code</th>
                <th>Account</th>
                <th style="text-align: right;">Debit</th>
                <th style="text-align: right;">Credit</th>
                <th style="text-align: right;">Balance</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>1010</td>
                <td>Cash</td>
                <td style="text-align: right;">87,500.00</td>
                <td style="text-align: right;">500,000.00</td>
                <td style="text-align: right;"><a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?search_account_ledger=1&search_box_cash_basis=cash&search_box_from_date=01/01/2024&search_box_to_date=30/04/2024&coa_id=3&do_not_show_opening_balance=1" target="_blank">(412,500.00)</a></td>
              </tr>
              <tr>
                <td>1210</td>
                <td>Gross Loans - Principal</td>
                <td style="text-align: right;">500,000.00</td>
                <td style="text-align: right;">65,500.00</td>
                <td style="text-align: right;"><a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?search_account_ledger=1&search_box_cash_basis=cash&search_box_from_date=01/01/2024&search_box_to_date=30/04/2024&coa_id=21&do_not_show_opening_balance=1" target="_blank">434,500.00</a></td>
              </tr>
              <tr>
                <td>2310</td>
                <td>Borrower Saving Deposits</td>
                <td style="text-align: right;">0</td>
                <td style="text-align: right;">4,500.00</td>
                <td style="text-align: right;"><a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?search_account_ledger=1&search_box_cash_basis=cash&search_box_from_date=01/01/2024&search_box_to_date=30/04/2024&coa_id=35&do_not_show_opening_balance=1" target="_blank">4,500.00</a></td>
              </tr>
              <tr>
                <td>4010</td>
                <td>Interest on Loans</td>
                <td style="text-align: right;">0</td>
                <td style="text-align: right;">17,500.00</td>
                <td style="text-align: right;"><a href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?search_account_ledger=1&search_box_cash_basis=cash&search_box_from_date=01/01/2024&search_box_to_date=30/04/2024&coa_id=1&do_not_show_opening_balance=1" target="_blank">17,500.00</a></td>
              </tr>
            </tbody>
          </table>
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