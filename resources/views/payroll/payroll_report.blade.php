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
    <h1>Payroll Report</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <form action="/payroll/payroll_report.php" class="form-horizontal" method="get" enctype="multipart/form-data">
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
          <br>
          <div class="row">
            <div class="col-xs-11">
              <select class="form-control payroll_staff_id_select" name="payroll_staff_id[]" id="inputStaffId" multiple="multiple" style="width: 100%;">
                <option value="staff_66320">ope emma</option>
              </select>
            </div>
          </div>
        </div>
        <div class="box-body">
          <div class="row">
            <div class="col-xs-11"><b>Bank Account (Paid from)</b>
              <select class="form-control bank_account_select" name="search_dea_cash_bank_account[]" id="inputSearchDeaCashBankAccount" multiple="multiple" style="width: 100%;">
                <option value="">Select Bank Account</option>
                <option value="3">Cash</option>
                <option value="29566">Operating Account</option>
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
                <button type="button" class="btn bg-purple  btn-flat pull-right" onClick="parent.location='/payroll/payroll_report.php'">Reset!</button>
              </span>
            </div>
          </div>
        </div><!-- /.box-body -->
      </div><!-- /.box -->
    </form>
    <div class="row">
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua"><i class="fa fa-plus"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Total Gross<br>Amount&#8358;</span>
            <span class="info-box-number">0</span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua"><i class="fa fa-minus"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Total Deductions<br>Amount &#8358;</span>
            <span class="info-box-number">0</span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua"><i class="fa fa-balance-scale"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Total Net<br>Amount &#8358;</span>
            <span class="info-box-number">0</span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua"><i class="fa fa-dollar"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Total Paid<br>Amount &#8358;</span>
            <span class="info-box-number">0</span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
    </div>
    <div class="row">
      <div class="col-xs-6">
        <div class="pull-left">
          <div id="export_button">
          </div>
        </div>
      </div>
      <div class="col-xs-6">
        <div class="pull-right">

          <div class="btn-group-horizontal">
            <a type="button" class="btn btn-default margin-right" href="/datatable_download/download_data?step=1&filter_type=payroll_report">Export Data for all pages</a><a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=payroll_report">Show/Hide Columns</a>
          </div>
        </div>
      </div>
    </div>
    <div class="box box-info">
      <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
        <div class="col-sm-12 table-responsive">
          <table id="view-payroll-report" class="table table-condensed table-hover dataTable" style="width: 100%;">
            <thead>
              <tr style="background-color: #F9FAFB">
                <th>
                  Pay Date
                </th>
                <th>
                  Staff
                </th>
                <th>
                  Pay Period
                </th>
                <th class="text-right">
                  Gross
                </th>
                <th class="text-right">
                  Deductions
                </th>
                <th class="text-right">
                  Net
                </th>
                <th class="text-right">
                  Paid
                </th>
                <th class="not-export-col text-right">
                  Recurring
                </th>
                <th class="not-export-col text-right">
                  Payslip
                </th>
                <th class="not-export-col">
                  Action
                </th>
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

        var dataTable = $('#view-payroll-report').DataTable({
          "dom": '<"pull-left"f>r<"pull-right"l>tip',
          "order": [0, 'desc'],
          "fixedHeader": {
            "header": true
          },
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
            "searchPlaceholder": "Search payroll",
            "emptyTable": "No data found. No payroll found.",
            search: ""
          },
          "columnDefs": [{
              "targets": [7, 8, 9], // column or columns numbers
              "orderable": false
            },

            {
              className: "text-right",
              "targets": [3, 4, 5, 6, 7, 8]
            }
          ],
          "ajax": {
            url: "/payroll/process_payroll_report?page_current=payroll_report", // json datasource
            type: "post", // method  , by default get
            error: function() { // error handling
              $(".view-payroll-report-error").html("");
              $("#view-payroll-report").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
              $("#view-payroll-report-processing").css("display", "none");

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
            pageTotal3 = api
              .column(3, {
                page: 'current'
              })
              .data()
              .reduce(function(a, b) {
                return intVal(a) + intVal(b);
              }, 0);

            // Update footer
            var ss = '' + pageTotal3.toFixed(2).toString() + '';
            ss = sumVal(ss, ".", ".", ",");
            $(api.column(3).footer()).html(ss + '');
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
            // Total over this page
            pageTotal6 = api
              .column(6, {
                page: 'current'
              })
              .data()
              .reduce(function(a, b) {
                return intVal(a) + intVal(b);
              }, 0);

            // Update footer
            var ss = '' + pageTotal6.toFixed(2).toString() + '';
            ss = sumVal(ss, ".", ".", ",");
            $(api.column(6).footer()).html(ss + '');
          }
        });

        var buttons = new $.fn.dataTable.Buttons(dataTable, {
          buttons: [{
            extend: 'collection',
            text: 'Export Data for this page',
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
    $(".payroll_staff_id_select").select2({
      placeholder: "All Staff"

        ,
      allowClear: true
    });

  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".bank_account_select").select2({
      placeholder: "All Bank Accounts"

        ,
      allowClear: true
    });

  });
</script>
@endpush