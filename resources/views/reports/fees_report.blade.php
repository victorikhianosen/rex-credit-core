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
    <h1>Fees Report</h1>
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
                  <button type="button" class="btn bg-purple  btn-flat pull-right" onClick="parent.location='/reports/fees_report.php'">Reset!</button>
                </span>
              </div>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </form>
    </div>
    <div class="well">
      Please note that below fee tables might show <b>excess fees paid or fees that you have not allocated</b>. The reason is if the total repayment is more than the total due for a loan, the system allocates the excess amount to fees so you can decide what to do with it. For example if the loan due amount is 100 and the total paid is 110, then remaining 10 will go to fees assuming there are no penalties due.
    </div>
    <div class="row">
      <div class="col-xs-12">
        <div id="export_button2"></div>
      </div>
    </div>
    <div class="box box-info">
      <div class="box-body">
        <div class="col-xs-12">
          <table id="example1" class="table table-bordered table-condensed table-hover">
            <thead>
              <tr style="background-color: #F2F8FF">
                <th>
                  <h4 class="text-bold">Fees</h4>
                </th>
                <th class="text-right">
                  <h4 class="text-bold">All Released Loans (Not Including Restructured Loans) &#8358;</h4>
                </th>
                <th class="text-right">
                  <h4 class="text-bold">Restructured Loans &#8358;</h4>
                </th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td class="text-red text-bold">Due</td>
                <td></td>
                <td></td>
              </tr>
              <tr>
                <td>
                  There are no active fees in the account. <a href="/admin/view_loan_fees" target="_blank">Click here to add fees.</a>
                </td>
                <td style="text-align:right" class="">
                  N/A
                </td>
                <td style="text-align:right" class="">
                  N/A
                </td>
              </tr>
              <tr class="bg-gray">
                <td style="border-bottom:1px solid #000000" class="text-red"><b>Total Fees Due (A)</b></td>
                <td style="text-align:right; border-bottom:1px solid #000000" class="text-bold text-red"></td>
                <td style="text-align:right; border-bottom:1px solid #000000" class="text-bold text-red"></td>
              </tr>
              <tr>
                <td class="text-green text-bold"><b>Fees Paid</b></td>
                <td></td>
                <td></td>
              </tr>
              <tr>
                <td class="text-bold">All Fee Payments</td>
                <td style="text-align:right" class="">0 </td>
                <td style="text-align:right" class="">0 </td>
              </tr>
              <tr class="bg-gray">
                <td style="border-bottom:1px solid #000000" class="text-green"><b>Total Fees Payments (B)</b></td>
                <td style="text-align:right; border-bottom:1px solid #000000 " class="text-green text-bold">0</td>
                <td style="text-align:right; border-bottom:1px solid #000000 " class="text-green text-bold">0</td>
              </tr>
              <tr class="danger">
                <td><b>Total Fees Balance (A) - (B)</b></td>
                <td style="text-align:right"><b>0</b></td>
                <td style="text-align:right"><b>0</b></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <br>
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
    <div class="row">
      <div class="col-xs-12">
        <div class="pull-left">
          <div id="export_button">
          </div>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-xs-12">
        <div id="export_button"></div>
      </div>
    </div>
    <div class="box box-info">
      <div class="box-body">
        <br>
        <div class="col-sm-12 table-responsive">
          <table id="view-fees-report" class="table table-bordered table-condensed table-hover dataTable" style="width: 100%;">
            <thead>
              <tr>
                <th class="">Borrower</th>
                <th class="">Loan#</th>
                <th class="">Released</th>
                <th class="">Principal</th>
                <th style="text-align:right" class="success">Paid Fees</th>
                <th style="text-align:right" class="bg-blue">Pending</th>
              </tr>
            </thead>
            <tfoot class="bg-gray">
              <tr>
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
    <script type="text/javascript" language="javascript">
      $(document).ready(function() {

        var dataTable = $('#view-fees-report').DataTable({
          "info": false,
          "dom": '<"pull-left"f>r<"pull-right"l>tip',
          "autoWidth": true,
          "lengthMenu": [
            [20, 50, 100, 250, 500, 2500],
            [20, 50, 100, 250, 500, "2500 (Slow)"]
          ],
          "iDisplayLength": 20,
          "processing": true,
          "serverSide": true,
          "language": {
            "processing": "<img src='/images/ajax-loader.gif'> Processing..",
            "searchPlaceholder": "Search loans",
            "emptyTable": "No data found. No loans found.",
            search: ""
          },
          "columnDefs": [{
              "targets": [4, 5], // column or columns numbers
              "orderable": false
            },

            {
              className: "text-right",
              "targets": [4, 5]
            }
          ],
          "ajax": {
            url: "/reports/process_fees_report?page_current=fees_report&", // json datasource
            type: "post", // method  , by default get
            error: function() { // error handling
              $(".view-fees-report-error").html("");
              $("#view-fees-report").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
              $("#view-fees-report-processing").css("display", "none");

            }
          },
          stateSave: false,
          "footerCallback": function(row, data, start, end, display) {
            var api = this.api(),
              data;
            var sumVal = function(nStr, inD, outD, sep) {
              nStr += '';
              var dpos = nStr.indexOf(inD);
              var nStrEnd = '';
              if (dpos != -1) {
                nStrEnd = outD + nStr.substring(dpos + 1, nStr.length);
                nStr = nStr.substring(0, dpos);
              }
              var rgx = /(\d+)(\d{3})/;
              while (rgx.test(nStr)) {
                nStr = nStr.replace(rgx, '$1' + sep + '$2');
              }
              return nStr + nStrEnd;
            };
            // Remove the formatting to get integer data for summation
            var intVal = function(i) {
              if (typeof i === 'string') {
                i = i.replace(/[\$,]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '');
                i = i.replace(/[\$.]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '.');
                i = i * 1;

                return i;
              } else if (typeof i === 'number') {

                return i;
              } else {
                return 0;
              }
            };
            // Total over this page
            pageTotal4 = api
              .column(4, {
                page: 'current'
              })
              .data()
              .reduce(function(a, b) {
                return intVal(a) + intVal(b);
              }, 0);

            // Update footer
            var ss = '' + pageTotal4.toFixed(2).toString() + '';
            ss = sumVal(ss, ".", ".", ",");
            $(api.column(4).footer()).html(ss + '');
            // Total over this page
            pageTotal5 = api
              .column(5, {
                page: 'current'
              })
              .data()
              .reduce(function(a, b) {
                return intVal(a) + intVal(b);
              }, 0);

            // Update footer
            var ss = '' + pageTotal5.toFixed(2).toString() + '';
            ss = sumVal(ss, ".", ".", ",");
            $(api.column(5).footer()).html(ss + '');
          }
        });

        var buttons = new $.fn.dataTable.Buttons(dataTable, {
          buttons: [{
            extend: 'collection',
            text: 'Export Data',
            buttons: [{
                text: 'Print',
                extend: 'print',
                exportOptions: {
                  columns: ':visible:not(.not-export-col)'
                },
                footer: true
              },
              {
                text: 'Copy',
                extend: 'copyHtml5',
                exportOptions: {
                  columns: ':visible:not(.not-export-col)'
                },
                footer: true
              },
              {
                text: 'Excel',
                extend: 'excelHtml5',
                exportOptions: {
                  columns: ':visible:not(.not-export-col)'
                },
                footer: true
              },
              {
                text: 'CSV',
                extend: 'csvHtml5',
                exportOptions: {
                  columns: ':visible:not(.not-export-col)'
                },
                footer: true
              }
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