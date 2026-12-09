@extends('layouts.admin')

@section('page-title')
{{__('Report Export')}}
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

  <!-- Main content -->
  <section class="content-header">
    <h1>Report Management</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="box box-info">
      <div class="box-body">
        <form action="/report/export" method="post" class="form-horizontal">
          @csrf
          <div>
            <p>Generate various reports based on selection and date range</u></b>. </p>

            <!-- <div class="form-group">
              <label for="inputProductId" class="col-sm-3 control-label">Loan Products</label>
              <div class="col-sm-5">
                <select class="form-control" name="loan_product_id" id="inputProductId">
                  <option value="" disabled selected>Select Loan Product</option>

                </select>
              </div>
            </div>

            <div class="form-group">
              <label for="inputGroupId" class="col-sm-3 control-label">Customer Groups</label>
              <div class="col-sm-5">
                <select class="form-control" name="group_id" id="inputGroupId">
                  <option value="" disabled selected>Select Borrower Group</option>
                </select>
              </div>
            </div> -->

            <div class="form-group">
              <label for="inputGroupId" class="col-sm-3 control-label">Report Type</label>
              <div class="col-sm-5">
                <select id="report_type" class="form-control" name="report_type" id="inputGroupId">
                  <option value="" disabled selected>Select Report Type</option>
                  <option value="individual_customers">Individual Customers</option>
                  <option value="business_customers">Business Customers</option>
                  <option value="fixed_deposits">Fixed Deposits</option>
                  <option value="callover">Callover</option>
                  <option value="icad">ICAD</option>
                </select>
              </div>
            </div>


            <div class="form-group">
              <label for="inputFromCollectionDate" class="col-sm-3 control-label">From Date</label>
              <div class="col-sm-5">
                <input type="text" name="from_collection_date" class="form-control" id="inputFromCollectionDate" placeholder="dd/mm/yyyy">
              </div>
            </div>

            <div class="form-group">
              <label for="inputToCollectionDate" class="col-sm-3 control-label">To Date</label>
              <div class="col-sm-5">
                <input type="text" name="to_collection_date" class="form-control" id="inputToCollectionDate" placeholder="dd/mm/yyyy">
              </div>
            </div>

            <!-- <div class="row">
              <div class="col-sm-offset-3 col-sm-9">
                <div class="checkbox">
                  <label>
                    <input type="checkbox" name="incomplete_kyc" id="optionsCheckbox" value="1">
                    Include customers with incomplete KYC?
                  </label>
                </div>
              </div>
            </div> -->

            <script>
              $(function() {
                $('#inputFromCollectionDate').datepick({
                  showTrigger: '#calImg',
                  yearRange: 'c-20:c+20',
                  dateFormat: 'dd/mm/yyyy',
                  minDate: '01/01/1980'
                });

                $('#inputToCollectionDate').datepick({
                  showTrigger: '#calImg',
                  yearRange: 'c-20:c+20',
                  dateFormat: 'dd/mm/yyyy',
                  minDate: '01/01/1980'
                });
              });
            </script>
          </div>

          <hr>
          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Choose which columns to show in the report sheet:</div>
          </div>
          <div class="row">
            <div class="col-xs-5">
              <h3>Available Columns</h3>
              <select name="available_columns[]" class="form-control" multiple size="20" id="multiselect">
                <!-- will be filled dynamically -->
              </select>
            </div>
            <div class="col-sm-2">
              <button type="button" id="multiselect_rightSelected" class="btn btn-block" style="margin: 140px 0 0 0">
                <i class="fa fa-arrow-right"></i>
              </button>
              <button type="button" id="multiselect_leftSelected" class="btn btn-block">
                <i class="fa fa-arrow-left"></i>
              </button>
            </div>
            <div class="col-xs-5">
              <h3>Shown Columns</h3>
              <select name="show_columns[]" class="form-control" multiple id="multiselect_to" size="20">
                <!-- will be filled dynamically -->
              </select>
              <div class="row">
                <div class="col-sm-6">
                  <button type="button" id="multiselect_move_up" class="btn btn-block">
                    <i class="fa fa-arrow-up"></i>
                  </button>
                </div>
                <div class="col-sm-6">
                  <button type="button" id="multiselect_move_down" class="btn btn-block col-sm-6">
                    <i class="fa fa-arrow-down"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>


          <br>
          <div class="well">
            <p>You can move the fields from <b>Available Columns</b> to <b>Shown Columns</b> box by using the arrows in the middle. Also you can move the fields up or down in the <b>Shown Columns</b> box by using the arrows below the box. This will affect the order in which they are displayed.</p>
            <p>To change <b>Shown Columns</b> back to the default view, <a href="/collection_sheets/manage_daily_collection_sheet?view_daily_collection=1&delete_show_columns=1">click here</a>.</p>To rename the above columns, visit <b><a href="/admin/index">Admin</a></b>(top menu) &#8594; <b>Borrowers</b> &#8594; <b><a href="/admin/rename_collection_sheet_headings">Rename Collection Sheet Headings</a></b>.
          </div>

          <hr>
          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Print sheet or download the sheet in Excel or CSV:</div>
          </div>
          <div class="form-group">
            <div class="col-sm-offset-3 col-sm-9">
              {{-- Preview button --}}
              <button type="submit" name="submit" value="preview" class="btn btn-primary pull-left margin">
                Preview
              </button>

              <button type="submit" name="submit" value="print" class="btn btn-info pull-left margin">Print</button>
              <button type="submit" name="submit" value="excel" class="btn  pull-left margin">Download in Excel</button>
              <button type="submit" name="submit" value="csv" class="btn  pull-left margin">Download in CSV</button>
            </div>
          </div>

          <hr>
          <div class="well">
            Note: It may take a few mins to view the collection sheet depending on how many loans you have.
          </div>

        </form>
      </div>
    </div>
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
<!--  JS SCRIPTS -->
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
<script type="text/javascript" src="/include/js/multiselectv2.min.js"></script>

</script>


<script>
  $(document).ready(function() {
    // Initialize multiselect
    $('#multiselect').multiselect({
      search: {
        left: '<input type="text" name="q" class="form-control" placeholder="Search..." />',
        right: '<input type="text" name="q" class="form-control" placeholder="Search..." />',
      },
      fireSearch: function(value) {
        return value.length > 0;
      }
    });

    // Load columns dynamically
    function loadColumns() {
      let reportType = $('#report_type').val();

      $.get(`/reports/available-columns?report_type=${reportType}`, function(data) {
        let available = $('#multiselect');
        let shown = $('#multiselect_to');

        available.empty();
        shown.empty();

        if (data.available_columns) {
          $.each(data.available_columns, function(key, label) {
            let option = $('<option>').val(key).text(label);

            if (data.default_columns.includes(key)) {
              shown.append(option.clone());
            } else {
              available.append(option);
            }
          });
        }
      });
    }

    // Run on page load
    loadColumns();

    // 🔹 Run again whenever report_type changes
    $('#report_type').on('change', function() {
      // $('#report_type_selected').val($('#report_type').val());
      loadColumns();
    });

    // Up/down reorder handler
    $("#multiselect_move_up, #multiselect_move_down").click(function() {
      up_down();
    });
  });
</script>


@endpush