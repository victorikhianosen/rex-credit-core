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
    <h1>Collateral Register</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <script>
      $(document).ready(function() {
        $(".slidingDiv").hide();
        $('.show_hide').click(function(e) {
          $(".slidingDiv").slideToggle("fast");
          var val = $(this).text() == "Click here to Hide" ? "Click here to Show" : "Click here to Hide";
          $(this).hide().text(val).fadeIn("fast");
          e.preventDefault();
        });

      });
    </script>
    <p><mark><b>Advanced Search: <a href="#" class="show_hide">Click here to Show</a></b></mark></p>
    <div class="slidingDiv" style="display: none;">

      <div class="box box-success">

        <form action="/collateral/collateral_register.php" class="form-horizontal" method="get" enctype="multipart/form-data">
          <input type="hidden" name="search_collateral" value="1">
          <div class="box-body">
            <p>All fields are optional. You can type or select as many fields as you like.</p>
            <div class="row">
              <div class="col-xs-6">
                <select class="form-control collateral_status_id_select" name="collateral_status_id[]" id="inputStatusId" multiple="multiple" style="width: 100%;">
                  <option value="1">Deposited into Branch</option>
                  <option value="2">Collateral with Borrower</option>
                  <option value="3">Returned to Borrower</option>
                  <option value="6">Repossession Initiated</option>
                  <option value="7">Repossesed</option>
                  <option value="8">Under Auction</option>
                  <option value="4">Sold</option>
                  <option value="5">Lost</option>
                </select>
              </div>
              <div class="col-xs-6">
                <select class="form-control collateral_type_id_select" name="collateral_type_id[]" id="inputCollateralTypeId" multiple="multiple" style="width: 100%;">
                  <option value="322870">
                    Automobiles
                  </option>
                  <option value="322874">
                    Electronic Items
                  </option>
                  <option value="322872">
                    Insurance policies
                  </option>
                  <option value="322873">
                    Investments
                  </option>
                  <option value="322875">
                    Machinery and equipment
                  </option>
                  <option value="322876">
                    Real estate
                  </option>
                  <option value="322871">
                    Valuables and collectibles
                  </option>
                </select>
              </div>
            </div>
          </div><!-- /.box-body -->

          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <input type="text" name="collateral_borrower_name" class="form-control" id="inputCollateralBorrowerName" placeholder="Borrower Name" value="">
              </div>
              <div class="col-xs-6">
                <input type="text" name="collateral_serial_number" class="form-control" id="inputCollateralApplicationId" placeholder="Serial#" value="">
              </div>
            </div>
          </div><!-- /.box-body -->

          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <script>
                  $(function() {
                    $('#inputCollateralSearchFromDate,#inputCollateralSearchToDate').datepick({
                      onSelect: customRange,
                      showTrigger: '#calImg',
                      dateFormat: 'dd/mm/yyyy'
                    });

                    function customRange(dates) {
                      if (this.id == 'inputCollateralSearchFromDate') {
                        $('#inputCollateralSearchToDate').datepick('option', 'minDate', dates[0] || null);
                      } else {
                        $('#inputCollateralSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
                      }
                    }
                  });
                </script>
                <input type="text" name="collateral_search_from_date" class="form-control" id="inputCollateralSearchFromDate" placeholder="Register From Date: dd/mm/yyyy" value="" onclick="setSens('inputCollateralSearchToDate', 'max');">
              </div>
              <div class="col-xs-6">
                <input type="text" name="collateral_search_to_date" class="form-control" id="inputCollateralSearchToDate" placeholder="Register To Date: dd/mm/yyyy" value="" onclick="setSens('inputCollateralSearchFromDate', 'min');">
              </div>
            </div>
          </div><!-- /.box-body -->

          <div class="box-body">
            <div class="row">
              <div class="col-xs-1">
                <span class="input-group-btn">
                  <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                </span>
                <span class="input-group-btn">
                  <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/collateral/collateral_register.php'">Reset!</button>
                </span>
              </div>
            </div>
          </div><!-- /.box-body -->
        </form>
      </div><!-- /.box -->
    </div>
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
            <a type="button" class="btn btn-default margin-right" href="/datatable_download/download_data?step=1&filter_type=collateral_branch">Export Data for all pages</a><a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=collateral_register">Show/Hide Columns</a>
          </div>
        </div> -->
      </div>
    </div>
    <div class="box box-info">
      <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
        <div class="col-sm-12 table-responsive">
          <table id="view-collateral" class="table table-condensed table-hover dataTable" style="width: 100%;">
            <thead>
              <tr style="background-color: #F9FAFB">
                <th class="not-export-col">
                  View
                </th>
                <th>
                  Borrower
                </th>
                <th>
                  Name
                </th>
                <th>
                  Model
                </th>
                <th>
                  Serial Number
                </th>
                <th>
                  Status
                </th>
                <th>
                  Condition
                </th>
              </tr>
            </thead>
          </table>
        </div>
      </div>
    </div>
    <script type="text/javascript" language="javascript">
      $(document).ready(function() {

        $.ajaxSetup({
          headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
          }
        });


        var dataTable = $('#view-collateral').DataTable({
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
            "searchPlaceholder": "Search collateral",
            "emptyTable": "No data found. To add a collateral, visit <b>Loans</b>(left menu) ---  <b><a href=\"/loans/view_loans_branch\">View All Loans</a></b> ---  <b>View</b> --- <b>Loan Collateral</b>(tab) --- <b>Add Collateral</b>",
            search: ""
          },
          "columnDefs": [{
              "targets": [0, 5], // column or columns numbers
              "orderable": false
            },

            {
              className: "text-right",
              "targets": []
            }
          ],
          "ajax": {
            url: "/collateral/process_collateral?page_current=view_collateral_branch", // json datasource
            type: "post", // method  , by default get
            error: function() { // error handling
              $(".view-collateral-error").html("");
              $("#view-collateral").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
              $("#view-collateral-processing").css("display", "none");

            }
          },
          stateSave: false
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
    $(".collateral_status_id_select").select2({
      placeholder: "All Status"

        ,
      allowClear: true
    });

  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".collateral_type_id_select").select2({
      placeholder: "All Types"

        ,
      allowClear: true
    });

  });
</script>
@endpush