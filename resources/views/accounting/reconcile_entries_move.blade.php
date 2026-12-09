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
    <h1>Move Entries to Another Account</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="btn-group-horizontal">
      <a type="button" class="btn bg-gray" href="/accounting/dea/reconcile/reconcile_entries">Back to Reconcile Entries</a>
    </div><br>
    <div class="well well-sm text-center"> The below entries are in the <b>Cash</b> account.</div>
    <form action="/accounting/dea/reconcile/reconcile_entries" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="sync_form">
      <input type="hidden" name="bank_account_coa_id" value="3">
      <input type="hidden" name="cat_name" value="loan_repayments">
      <div class="form-group">
        <label for="inputStatusId" class="col-sm-4 control-label">Move below <i class="fa fa-fw fa-check"></i> entries to Cash/Bank Account: </label>
        <div class="col-sm-4">
          <select class="form-control" name="move_bank_account_coa_id" id="inputMoveBankAccountCoaId" required>
            <option value="">Select Bank Account</option>
            <option value="29566">Operating Account</option>
          </select>
        </div>
        <div class="col-sm-4">
          <button type="submit" name="move_entries_bt" id="inputMoveButton" value="Move Entries" class="btn btn-primary" style="margin-bottom: 10px">Move Entries</button>
        </div>
      </div>
      <div class="row">
        <div class="col-xs-12">
          <div class="pull-left">
            <div id="export_button">
            </div>
          </div>
        </div>
      </div>
      <div class="box box-info">
        <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
          <div class="col-sm-12 table-responsive">
            <table id="reconcile_entries" class="table table-condensed table-hover dataTable" style="width: 100%;">
              <thead>
                <tr style="background-color: #F9FAFB">
                  <th class="not-export-col">
                    <input name="select_all" value="1" id="datatables-select-all" type="checkbox">
                  </th>
                  <th>
                    Collection Date
                  </th>
                  <th class="text-right">
                    Amount
                  </th>
                  <th>
                    Name
                  </th>
                  <th>
                    Loan#
                  </th>
                  <th>
                    Collected By
                  </th>
                  <th>
                    Method
                  </th>
                  <th class="not-export-col">
                    Staff
                  </th>
                  <th class="not-export-col">
                    Edit Date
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
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
      <script type="text/javascript" language="javascript">
        $(document).ready(function() {

          var dataTable = $('#reconcile_entries').DataTable({
            "dom": '<"pull-left"f>r<"pull-right"l>tip',
            "fixedHeader": {
              "header": true
            },
            "autoWidth": true,
            "lengthMenu": [
              [50, 100, 250, 500],
              [50, 100, 250, 500]
            ],
            "iDisplayLength": 20,
            "processing": true,
            "serverSide": true,
            "language": {
              "processing": "<img src='/images/ajax-loader.gif'> Processing..",
              "searchPlaceholder": "Search",
              "emptyTable": "No records found",
              search: ""
            },
            "columnDefs": [{
                "targets": [7, 8], // column or columns numbers
                "orderable": false
              },

              {
                "targets": 0,
                "searchable": false,
                "orderable": false,
                "className": "dt-body-center",
                "render": function(data, type, full, meta) {
                  return '<input type="checkbox" name="entry_ids[]" value="' + $('<div/>').text(data).html() + '">';
                }
              },

              {
                className: "text-right",
                "targets": [2]
              }
            ],
            "ajax": {
              url: "/repayments/process_repayments?page_current=reconcile_entries&bank_account_coa_id=3&cat_name=loan_repayments", // json datasource
              type: "post", // method  , by default get
              error: function() { // error handling
                $(".reconcile_entries-error").html("");
                $("#reconcile_entries").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
                $("#reconcile_entries-processing").css("display", "none");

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
              pageTotal2 = api
                .column(2, {
                  page: 'current'
                })
                .data()
                .reduce(function(a, b) {
                  return intVal(a) + intVal(b);
                }, 0);

              // Update footer
              var ss = '' + pageTotal2.toFixed(2).toString() + '';
              ss = sumVal(ss, ".", ".", ",");
              $(api.column(2).footer()).html(ss + '');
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
          // Handle click on Select all control
          $('#datatables-select-all').on('click', function() {
            // Get all rows with search applied
            var rows = dataTable.rows({
              'search': 'applied'
            }).nodes();
            // Check/uncheck checkboxes for all rows in the table
            $('input[type="checkbox"]', rows).prop('checked', this.checked);
          });

          $('#example tbody').on('change', 'input[type="checkbox"]', function() {
            // If checkbox is not checked
            if (!this.checked) {
              var el = $('#datatables-select-all').get(0);
              if (el && el.checked && ('indeterminate' in el)) {
                // Set visual state of "Select all" control
                // as 'indeterminate'
                el.indeterminate = true;
              }
            }
          });
        });
      </script>

    </form>
    <script>
      $("#inputMoveButton").click(function() {
        var checked = $("#sync_form input:checked").length > 0;
        if (!checked) {

          $.alert({
            title: "Error",
            content: "Please check at least one entry.",
            type: "red"
          });
          return false;
        }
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