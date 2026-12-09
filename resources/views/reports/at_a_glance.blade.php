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
    <h1>At a Glance Report</h1>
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
                <input type="text" name="start_date" class="form-control" id="startPicker" placeholder="From Date" value="30/04/2023" required>
              </div>
              <div class="col-xs-1  text-center" style="padding-top: 5px;">
                to
              </div>
              <div class="col-xs-5">
                <input type="text" name="end_date" class="form-control" id="endPicker" placeholder="To Date" value="30/04/2024" required>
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
                  <button type="button" class="btn bg-purple  btn-flat pull-right" onClick="parent.location='/reports/at_a_glance.php'">Reset!</button>
                </span>
              </div>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </form>
    </div>
    <p>You can use this page to see an overview of your branch.</p>
    <div class="row">
      <div class="col-xs-12">
        <div id="export_button2"></div>
      </div>
    </div>
    <div class="box">
      <div class="box-body">
        <div class="col-xs-8">
          <table id="example1" class="table table-bordered table-condensed table-hover">
            <thead>
              <tr style="background-color: #F2F8FF">
                <th width="5%"><b>No.</b></th>
                <th width="70%"><b>Description</b></th>
                <th width="25%" class="text-right"></th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>1</td>
                <td><b>Number of Registered Borrowers</b> as at 30/04/2024</td>
                <td class="text-right">1</td>
              </tr>
              <tr>
                <td>2</td>
                <td><b>Number of Active Borrowers</b> from 30/04/2023 to 30/04/2024</td>
                <td class="text-right">1</td>
              </tr>
              <tr>
                <td>3</td>
                <td><b>Principal Portfolio Disbursed (cumulative)</b> </td>
                <td class="text-right">500,000.00</td>
              </tr>
              <tr>
                <td>4</td>
                <td><b>No. of Fully Paid Loans</b> from 30/04/2023 to 30/04/2024</td>
                <td class="text-right">0</td>
              </tr>
              <tr>
                <td>5</td>
                <td><b>Open Loans</b></td>
                <td class="text-right"></td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;5a</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>No. of Open Loans</b> as at 30/04/2024</td>
                <td class="text-right">1</td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;5b</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>No. of Open Loans Created</b> from 30/04/2023 to 30/04/2024</td>
                <td class="text-right">1</td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;5c</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Opening Balance</b> as at 30/04/2023</td>
                <td class="text-right">0</td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;5d</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Closing Balance</b> as at 30/04/2024</td>
                <td class="text-right">-83,000.00</td>
              </tr>
              <tr>
                <td>6</td>
                <td><b>Total Outstanding Balance (All Loans)</b> as at 30/04/2024***</td>
                <td class="text-right">522,000.00</td>
              </tr>
              <tr>
                <td>7</td>
                <td><b>Total Outstanding Balance (Open Loans)</b> as at 30/04/2024***</td>
                <td class="text-right">522,000.00</td>
              </tr>
              <tr>
                <td>8</td>
                <td><b>Payments</b> from 30/04/2023 to 30/04/2024</td>
                <td class="text-right"></td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;8a</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Principal</b></td>
                <td class="text-right">65,500.00</td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;8b</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Interest</b></td>
                <td class="text-right">17,500.00</td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;8c</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Fees</b></td>
                <td class="text-right">0</td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;8d</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Penalty</b></td>
                <td class="text-right">0</td>
              </tr>
              <tr>
                <td>9</td>
                <td><b>Recovery Rate (All Loans) as at 30/04/2024</b></td>
                <td class="text-right">%</td>
              </tr>
              <tr>
                <td>10</td>
                <td><b>Recovery Rate (Open Loans) as at 30/04/2024</b></td>
                <td class="text-right">0%</td>
              </tr>
              <tr>
                <td>11</td>
                <td><b>Portfolio at Risk</b> as at 30/04/2024</td>
                <td class="text-right"></td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;11a</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>PAR 30</b></td>
                <td class="text-right">0%</td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;11b</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>PAR 60</b></td>
                <td class="text-right">0%</td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;11c</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>PAR 90</b></td>
                <td class="text-right">0%</td>
              </tr>
              <tr>
                <td>12</td>
                <td><b>No. of Default Loans</b> from 30/04/2023 to 30/04/2024</td>
                <td class="text-right">0</td>
              </tr>
              <tr>
                <td>13</td>
                <td><b>% of Default Loans</b> from 30/04/2023 to 30/04/2024</td>
                <td class="text-right">0</td>
              </tr>
              <tr>
                <td>14</td>
                <td><b>Default Loans Outstanding</b> as at 30/04/2024</td>
                <td class="text-right"></td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;14a</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Principal</b></td>
                <td class="text-right">0</td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;14b</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Interest</b></td>
                <td class="text-right">0</td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;14c</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Fees</b></td>
                <td class="text-right">0</td>
              </tr>
              <tr>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;14d</td>
                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Penalty</b></td>
                <td class="text-right">0</td>
              </tr>
              <tr>
                <td>15</td>
                <td><b>Amount of Past Due</b> as at 30/04/2024</td>
                <td class="text-right">-83,000.00</td>
              </tr>
              <tr>
                <td>16</td>
                <td><b>Amount of Portfolio at Risk(PAR 90)</b></td>
                <td class="text-right">0</td>
              </tr>
            </tbody>
          </table>
          *** The <b>Total Outstanding Balance (All Loans)</b> and <b>Total Outstanding Balance (Open Loans)</b> only counts penalties due until the To Date(30/04/2024) selected above. This is because penalties after 30/04/2024 are not outstanding as at 30/04/2024 since they are only added if future amounts after 30/04/2024 don't get paid on time.
          <br><br>
          ALl Loans includes Open, Fully Paid, and Default loans.
        </div>
      </div><!-- /.box-body -->
    </div><!-- /.box -->
    <script type="text/javascript" language="javascript">
      $(document).ready(function() {
        var dataTable = $('#example1').DataTable({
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
        }).container().appendTo($('#export_button2'));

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