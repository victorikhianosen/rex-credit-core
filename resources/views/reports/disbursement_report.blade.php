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
    <h1>Disbursement Report</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="callout callout-info">The Disbursement Report shows the money that has been released to borrowers.</div>
    <div class="box box-success">
      <div class="box-header with-border">
        <h3 class="box-title">Date Range</h3>
      </div>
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
            <div class="col-xs-6">
              <input type="text" name="start_date" class="form-control" id="startPicker" placeholder="From Date" value="">
            </div>
            <div class="col-xs-5">
              <input type="text" name="end_date" class="form-control" id="endPicker" placeholder="To Date" value="">
            </div>
          </div>
        </div><!-- /.box-body -->

        <div class="box-body">
          <div class="row">
            <div class="col-xs-6">
              <select class="form-control loan_product_id_select" name="loan_product_id[]" id="inputProductId" multiple="multiple" style="width: 100%;">
                <option value="240872">Business Loan</option>
                <option value="240874">Overseas Worker Loan</option>
                <option value="240875">Pensioner Loan</option>
                <option value="240871">Personal Loan</option>
                <option value="240873">Student Loan</option>
              </select>
            </div>
            <div class="col-xs-5">
              <select class="form-control collector_access_id_select" name="collector_access_id[]" id="inputStaffId" multiple="multiple" style="width: 100%;">
                <option value="77028">ope emma
                </option>
              </select>
            </div>
          </div>
        </div><!-- /.box-body -->
        <div class="box-body">
          <div class="row">
            <div class="col-xs-11">
              <select class="form-control loan_status_id_select" name="loan_status_id[]" id="inputStatusId" multiple="multiple" style="width: 100%;">
                <option value="8">Processing</option>
                <option value="1">Open</option>
                <option value="18">----Current</option>
                <option value="10">----Due Today</option>
                <option value="5">----Missed Repayment</option>
                <option value="16">----Arrears</option>
                <option value="6">----Past Maturity</option>
                <option value="4">Restructured</option>
                <option value="2">Fully Paid</option>
                <option value="3">Defaulted</option>
                <option value="371937">----Credit Counseling</option>
                <option value="371938">----Collection Agency</option>
                <option value="371939">----Sequestrate</option>
                <option value="371940">----Debt Review</option>
                <option value="371941">----Fraud</option>
                <option value="371942">----Investigation</option>
                <option value="371943">----Legal</option>
                <option value="371944">----Write-Off</option>
                <option value="9">Denied</option>
                <option value="17">Not Taken Up</option>
              </select>
            </div>
          </div>
          <div class="row">
            <div class="checkbox col-sm-10 margin">
              <label>
                <input type="checkbox" name="do_not_include_restructured_loans" id="inputDniRestructureLoans" value="1"> If a loan has been restructured, show the original restructured loan only
              </label>
            </div>
          </div>
          <div class="row">
            <div class="checkbox col-sm-10 margin">
              <label>
                <input type="checkbox" name="do_not_include_not_released_loans" id="inputDniNotReleasedLoans" value="1"> Do not include loans that have not been released
              </label>
            </div>
          </div>
        </div><!-- /.box-body -->
        <div class="box-body">
          <div class="row">
            <div class="col-xs-2">
              <span class="input-group-btn">
                <button type="submit" class="btn bg-olive btn-flat">Search!</button>
              </span>
              <span class="input-group-btn">
                <button type="button" class="btn bg-purple  btn-flat pull-right" onClick="parent.location='/reports/disbursement_report.php'">Reset!</button>
              </span>
            </div>
          </div>
        </div><!-- /.box-body -->
      </form>
    </div><!-- /.box -->
    <div class="row">
      <div class="col-xs-6">
        <div class="pull-left">
          <div id="export_button">
          </div>
        </div>
      </div>
      <div class="col-xs-6">
        <!-- <div class="pull-right">

          <div class="btn-group-horizontal">
            <a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=view_disbursement_report">Show/Hide Columns</a>
          </div>
        </div> -->
      </div>
    </div>
    <div class="box box-info">
      <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
        <div class="col-sm-12 table-responsive">
          <table id="view-disbursement-report" class="table table-condensed table-hover dataTable" style="width: 100%;">
            <thead>
              <tr style="background-color: #F9FAFB">
                <th class="not-export-col">
                  View
                </th>
                <th>
                  Disbursed Date
                </th>
                <th>
                  Name
                </th>
                <th>
                  Loan Product
                </th>
                <th>
                  Loan#
                </th>
                <th class="text-right">
                  Interest%
                </th>
                <th>
                  Duration
                </th>
                <th class="text-right">
                  Disbursed
                </th>
                <th class="text-right">
                  Outstanding
                </th>
                <th class="text-right">
                  Status
                </th>
                <th class="text-right">
                  Bank Account (Released)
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
                <th style="text-align:right"></th>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
    <p>To change the <b>Bank Account (Released)</b> above, you can bulk reconcile past entries with bank accounts at Accounting(left menu) &#8594; <a href="/accounting/dea/reconcile/reconcile_entries">Reconcile Entries</a></p>
    <p><b>*</b> The asterix are those loans that are used to restructure other loans. Only the <i>Excess Amount</i> entered when restructing the loan is shown.</p>
    <script type="text/javascript" language="javascript">
      $(document).ready(function() {

        var dataTable = $('#view-disbursement-report').DataTable({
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
            "searchPlaceholder": "Search loans",
            "emptyTable": "No data found. No loans found.",
            search: ""
          },
          "columnDefs": [{
              "targets": [0, 6, 8, 9, 10], // column or columns numbers
              "orderable": false
            },

            {
              className: "text-right",
              "targets": [5, 7, 8, 9, 10]
            }
          ],
          "ajax": {
            url: "/reports/process_disbursement_report?page_current=view_disbursement_report&&branches_select%5B0%5D=58823", // json datasource
            type: "post", // method  , by default get
            error: function() { // error handling
              $(".view-disbursement-report-error").html("");
              $("#view-disbursement-report").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
              $("#view-disbursement-report-processing").css("display", "none");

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
            pageTotal7 = api
              .column(7, {
                page: 'current'
              })
              .data()
              .reduce(function(a, b) {
                return intVal(a) + intVal(b);
              }, 0);

            // Update footer
            var ss = '' + pageTotal7.toFixed(2).toString() + '';
            ss = sumVal(ss, ".", ".", ",");
            $(api.column(7).footer()).html(ss + '');
            // Total over this page
            pageTotal8 = api
              .column(8, {
                page: 'current'
              })
              .data()
              .reduce(function(a, b) {
                return intVal(a) + intVal(b);
              }, 0);

            // Update footer
            var ss = '' + pageTotal8.toFixed(2).toString() + '';
            ss = sumVal(ss, ".", ".", ",");
            $(api.column(8).footer()).html(ss + '');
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
    $(".loan_product_id_select").select2({
      placeholder: "All Loan Products"

        ,
      allowClear: true
    });

  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".collector_access_id_select").select2({
      placeholder: "All Loan Officers"

        ,
      allowClear: true
    });

  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".loan_status_id_select").select2({
      placeholder: "All Loans Status"

        ,
      allowClear: true
    });

  });
</script>
@endpush