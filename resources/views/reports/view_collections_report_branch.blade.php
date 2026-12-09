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
    <h1>Collections Report</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div id="search_template" style="display:none">
      <form class="form-horizontal" method="get" enctype="multipart/form-data">
        <input type="hidden" name="search" value="1">
        <div class="box box-success">
          <div class="box-header with-border">
            <h3 class="box-title">Date Range</h3>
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
              <div class="col-xs-5">
                <input type="text" name="start_date" class="form-control" id="startPicker" placeholder="From Date" value="">
              </div>
              <div class="col-xs-1  text-center" style="padding-top: 5px;">
                to
              </div>
              <div class="col-xs-5">
                <input type="text" name="end_date" class="form-control" id="endPicker" placeholder="To Date" value="">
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
                  <button type="button" class="btn bg-purple  btn-flat pull-right" onClick="parent.location='/reports/view_collections_report_branch'">Reset!</button>
                </span>
              </div>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </form>
    </div>
    <div class="box">
      <div class="box-body">
        <div class="row">
          <div class="col-xs-12">
            <div id="export_button"></div>
          </div>
        </div>
        <div class="row">
          <div class="col-xs-12">
            <div id="export_button"></div>
          </div>
        </div>
        <table id="reports_table" class="table table-bordered table-condensed  table-hover">
          <thead>
            <tr style="background-color: #F0FF4D">
              <th width="20%">
                <b>Loan Status</b>
              </th>
              <th width="15%">
              </th>
              <th style="text-align:right;" width="17%">
                <b>Principal</b>
              </th>
              <th style="text-align:right;" width="17%">
                <b>Interest</b>
              </th>
              <th style="text-align:right;" width="17%">
                <b>Fees</b>
              </th>
              <th style="text-align:right;" width="17%">
                <b>Penalty</b>
              </th>
              <th style="text-align:right" width="17%">
                <b>Total</b>
              </th>
            </tr>
          </thead>
          <tr>
            <td class="bg-gray">
              <b>Open Loans (On Schedule)</b>
            </td>
            <td class="text-red text-right">
              Gross Due
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class=" text-right">
              0
            </td>
            <td class="text-red text-right">
              0
            </td>
          </tr>
          <tr>
            <td>
            </td>
            <td class="text-green text-right">
              Paid
            </td>
            <td class="text-right">
              65,500.00
            </td>
            <td class="text-right">
              17,500.00
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-green text-right">
              83,000.00
            </td>
          </tr>
          <tr>
            <td style="border-bottom: 1px solid #000"></td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000">
              Net Due
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              -65,500.00
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              -17,500.00
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000;">
              -83,000.00
            </td>
          </tr>
          <tr>
            <td class="bg-gray">
              <b>Missed Repayment Loans</b>
            </td>
            <td class="text-red text-right">
              Gross Due
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class=" text-right">
              0
            </td>
            <td class="text-red text-right">
              0
            </td>
          </tr>
          <tr>
            <td>
            </td>
            <td class="text-green text-right">
              Paid
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-green text-right">
              0
            </td>
          </tr>
          <tr>
            <td style="border-bottom: 1px solid #000"></td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000">
              Net Due
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
          </tr>
          <tr>
            <td class="bg-gray">
              <b>Arrears Loans</b>
            </td>
            <td class="text-red text-right">
              Gross Due
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class=" text-right">
              0
            </td>
            <td class="text-red text-right">
              0
            </td>
          </tr>
          <tr>
            <td>
            </td>
            <td class="text-green text-right">
              Paid
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-green text-right">
              0
            </td>
          </tr>
          <tr>
            <td style="border-bottom: 1px solid #000"></td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000">
              Net Due
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
          </tr>
          <tr>
            <td class="bg-gray">
              <b>Past Maturity Loans</b>
            </td>
            <td class="text-red text-right">
              Gross Due
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class=" text-right">
              0
            </td>
            <td class="text-red text-right">
              0
            </td>
          </tr>
          <tr>
            <td>
            </td>
            <td class="text-green text-right">
              Paid
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-green text-right">
              0
            </td>
          </tr>
          <tr>
            <td style="border-bottom: 1px solid #000"></td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000">
              Net Due
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
          </tr>
          <tr>
            <td class="bg-gray">
              <b>Fully Paid Loans</b>
            </td>
            <td class="text-red text-right">
              Gross Due
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class=" text-right">
              0
            </td>
            <td class="text-red text-right">
              0
            </td>
          </tr>
          <tr>
            <td>
            </td>
            <td class="text-green text-right">
              Paid
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-green text-right">
              0
            </td>
          </tr>
          <tr>
            <td style="border-bottom: 1px solid #000"></td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000">
              Net Due
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
          </tr>
          <tr>
            <td class="bg-gray">
              <b>Default Loans</b>
            </td>
            <td class="text-red text-right">
              Gross Due
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class=" text-right">
              0
            </td>
            <td class="text-red text-right">
              0
            </td>
          </tr>
          <tr>
            <td>
            </td>
            <td class="text-green text-right">
              Paid
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-green text-right">
              0
            </td>
          </tr>
          <tr>
            <td style="border-bottom: 1px solid #000"></td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000">
              Net Due
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
          </tr>
          <tr>
            <td class="bg-gray">
              <b>Restructured Loans</b>
            </td>
            <td class="text-red text-right">
              Gross Due
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class=" text-right">
              0
            </td>
            <td class="text-red text-right">
              0
            </td>
          </tr>
          <tr>
            <td>
            </td>
            <td class="text-green text-right">
              Paid
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-right">
              0
            </td>
            <td class="text-green text-right">
              0
            </td>
          </tr>
          <tr>
            <td style="border-bottom: 1px solid #000"></td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000">
              Net Due
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
            <td class="text-bold text-right" style="border-bottom: 1px solid #000;">
              0
            </td>
          </tr>
          </tbody>
        </table>
        **Please note that the above might not show the actual money released to borrowers since it may include restructured loans or overriden due amount loans where the due amount is less than the principal amount.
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
      $("#search_template").show();
    </script>

  </section>
</div><!-- /.content-wrapper -->
@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
<script src="/include/js/chart.min.js"></script>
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