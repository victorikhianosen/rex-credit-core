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
    <h1>All Entries</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div id="search_template" style="display:none">
      <div class="box box-success">
        <div class="box-header with-border">
          <h3 class="box-title">Search</h3>
        </div>
        <form class="form-horizontal" method="post" enctype="multipart/form-data">
          <input type="hidden" name="show" value="1">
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
              <div class="col-xs-5">
                <input type="text" name="start_date" class="form-control" id="startPicker" placeholder="From Date" value="09/04/2024" required>
              </div>
              <div class="col-xs-1  text-center" style="padding-top: 5px;">
                to
              </div>
              <div class="col-xs-5">
                <input type="text" name="end_date" class="form-control" id="endPicker" placeholder="To Date" value="30/04/2024" required>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="checkbox col-sm-12 margin">
              <b>Select Categories:</b><br>
              <label>
                <input type="checkbox" name="choose_categories[]" value="branches_capital" checked>Branch Capital &nbsp;&nbsp;&nbsp;
              </label>
              <label>
                <input type="checkbox" name="choose_categories[]" value="expenses" checked>Expenses &nbsp;&nbsp;&nbsp;
              </label>
              <label>
                <input type="checkbox" name="choose_categories[]" value="other_income">Other Income &nbsp;&nbsp;&nbsp;
              </label>
              <label>
                <input type="checkbox" name="choose_categories[]" value="payroll">Payroll &nbsp;&nbsp;&nbsp;
              </label>
              <label>
                <input type="checkbox" name="choose_categories[]" value="loans" checked>Loans &nbsp;&nbsp;&nbsp;
              </label>
              <label>
                <input type="checkbox" name="choose_categories[]" value="loan_repayments">Loan Repayments &nbsp;&nbsp;&nbsp;
              </label>
              <label>
                <input type="checkbox" name="choose_categories[]" value="savings_transactions">Savings Transactions &nbsp;&nbsp;&nbsp;
              </label>
            </div>
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-2">
                <span class="input-group-btn">
                  <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                </span>
                <span class="input-group-btn">
                  <button type="button" class="btn bg-purple  btn-flat pull-right" onClick="parent.location='/reports/all_entries.php'">Reset!</button>
                </span>
              </div>
            </div>
          </div><!-- /.box-body -->
        </form>
      </div><!-- /.box -->
    </div>
    <div class="row">
      <div class="col-xs-12">
        <div id="export_button"></div>
      </div>
    </div>
    <div class="box">
      <div class="box-body">
        <table id="example1" class="table table-bordered table-condensed  table-hover">
          <thead>
            <tr style="background-color: #F2F8FF">
              <th><b>Date</b></th>
              <th><b>Type</b></th>
              <th><b>Category</b></th>
              <th><b>Transaction Details</b></th>
              <th style="text-align:right"><b>In</b></th>
              <th style="text-align:right"><b>Out</b></th>
              <th style="text-align:right"><b>Balance</b></th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td data-order="2024-04-15"><b>15/04/2024</b></td>
              <td>Loan Released</td>
              <td>Business Loan</td>
              <td>Mr. James Watson - Loan #1000001</td>
              <td style="text-align:right"></td>
              <td style="text-align:right">500000</td>
              <td style="text-align:right"><b>-500000</b></td>
            </tr>
          </tbody>
        </table>
        <script type="text/javascript" language="javascript">
          $(document).ready(function() {
            var dataTable = $('#example1').DataTable({
              "paging": true,
              "fixedHeader": {
                "header": false,
                "footer": false
              },
              "lengthChange": true,
              "searching": true,
              "ordering": true,
              "info": false,
              "autoWidth": true,
              "iDisplayLength": 1000,
              "lengthMenu": [
                [20, 50, 100, 250, 500, 1000],
                [20, 50, 100, 250, 500, 1000]
              ],
              "order": [
                [0, "asc"]
              ],
              "drawCallback": function(settings) {
                $("#example1").wrap("<div class='table-responsive'></div>");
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
      </div><!-- /.box-body -->
    </div><!-- /.box -->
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