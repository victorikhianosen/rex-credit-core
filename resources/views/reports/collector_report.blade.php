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
    <h1>Collector Report (Staff)</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <p>You can this page to see the performance of your collectors and how much money they are collecting.</p>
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
                <input type="text" name="start_date" class="form-control" id="startPicker" placeholder="From Date" value="29/04/2023" required>
              </div>
              <div class="col-xs-1  text-center" style="padding-top: 5px;">
                to
              </div>
              <div class="col-xs-5">
                <input type="text" name="end_date" class="form-control" id="endPicker" placeholder="To Date" value="29/04/2024" required>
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
                  <button type="button" class="btn bg-purple  btn-flat pull-right" onClick="parent.location='/reports/collector_report.php'">Reset!</button>
                </span>
              </div>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </form>
    </div>
    <div class="row">
      <div class="col-xs-12">
        <div id="export_button"></div>
      </div>
    </div>
    <div class="box">
      <div class="box-body">
        <table id="reports_table" class="table table-bordered table-condensed  table-hover">
          <thead>
            <tr style="background-color: #F0FF4D">
              <th>Collector Name</th>
              <th style="text-align:right">Total Principal</th>
              <th style="text-align:right">Total Interest</th>
              <th style="text-align:right">Total Fees</th>
              <th style="text-align:right">Total Penalty</th>
              <th style="text-align:right">Total Collections</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><b>ope emma</b></td>
              <td style="text-align:right">65,500.00</td>
              <td style="text-align:right">17,500.00</td>
              <td style="text-align:right">0</td>
              <td style="text-align:right">0</td>
              <td style="text-align:right">83,000.00</td>
              <td>
                <div class="btn-group-horizontal">
                  <a type="button" class="btn bg-white btn-xs text-bold" href="/reports/collector_report?collector_id=77391&start_date=29/04/2023&end_date=29/04/2024&branches_select%5B0%5D=58823">View Logs</a>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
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
          "searching": true,
          "ordering": true,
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