@extends('layouts.admin')

@section('page-title')
{{__('Collection Sheet')}}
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
    <h1>Collection Sheet</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="box box-info">
      <div class="box-body">
        <form action="{{ route('view_collection_sheet_template') }}" method="post" class="form-horizontal" target="_blank">
          @csrf

          @if($message=='view_daily_collection')
          <p>This will show all loans whose <b>amortization is <u>due in between the below selected dates</u></b>. </p>
          <input type="hidden" name="view_daily_collection" value="1">
          <div class="form-group">
            <label for="inputProductId" class="col-sm-3 control-label">Loan Products</label>
            <div class="col-sm-5">
              <select class="form-control" name="loan_product_id" id="inputProductId">
                <option value="" disabled selected>Select Loan Product</option>
                @foreach($loanProducts as $product)
                <option value="{{ $product->id }}">{{ $product->loan_product_name }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="form-group">
            <label for="inputGroupId" class="col-sm-3 control-label">Borrower Groups</label>
            <div class="col-sm-5">
              <select class="form-control" name="group_id" id="inputGroupId">
                <option value="" disabled selected>Select Borrower Group</option>
                <option value="37089">Sahal Group</option>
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

          <div class="form-group">
            <label for="inputStaffId" class="col-sm-3 control-label">Select Staff</label>
            <div class="col-sm-5">
              <select class="form-control" name="collector_access_id" id="inputStaffId">
                <option value="" disabled selected>Select Staff</option>
                @foreach($staffs as $staff)
                <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="row">
            <div class="col-sm-offset-3 col-sm-9">
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="borrowers_with_zero_due" id="optionsCheckbox" value="1">
                  Include borrowers with zero due amounts?
                </label>
              </div>
            </div>
            <div class="col-sm-offset-3 col-sm-9">
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="loan_last_collection_only" id="optionsCheckbox2" value="1">
                  Show last collection only if a loan has multiple collections due between the above <b>From Date</b> and <b>To Date</b>
                </label>
              </div>
            </div>
            <div class="col-sm-offset-3 col-sm-9">
              <div class="checkbox">
                <label>
                  <input type="checkbox" name="do_not_include_sys_gen_penalties" id="optionsCheckbox3" value="1">
                  Do not include System Generated Penalties that are due between the above <b>From Date</b> and <b>To Date</b>
                </label>
              </div>
            </div>
            <div class="col-sm-offset-3 col-sm-9">
              <div class="radio">
                <label>
                  <input type="radio" name="loan_type" id="optionsRadios1" value="individual">
                  Individual Loans
                </label>
              </div>
              <div class="radio">
                <label>
                  <input type="radio" name="loan_type" id="optionsRadios2" value="group">
                  Group Loans (if you give group loans, this is for you)
                </label>
              </div>
            </div>
          </div>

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

          @elseif ($message=='view_missed_repayments_sheet')

          <p>This will show all loans that have <b>missed repayments until the below selected missed repayment date</b>.</p>
          <input type="hidden" name="view_missed_repayments_sheet" value="1">
          <div class="form-group">
            <label for="inputProductId" class="col-sm-3 control-label">Loan Products</label>
            <div class="col-sm-5">
              <select class="form-control" name="loan_product_id" id="inputProductId" >
                <option value="" disabled selected>Select Loan Product</option>
                @foreach($loanProducts as $product)
                <option value="{{ $product->id }}">{{ $product->loan_product_name }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="form-group">
            <label for="inputToCollectionDate" class="col-sm-3 control-label">Missed Repayment Date</label>
            <div class="col-sm-5">
              <input type="text" name="to_collection_date" class="form-control" id="inputToCollectionDate" placeholder="dd/mm/yyyy" >
            </div>
          </div>

          <div class="form-group">
            <label for="inputStaffId" class="col-sm-3 control-label">Select Staff</label>
            <div class="col-sm-5">
              <select class="form-control" name="collector_access_id" id="inputStaffId" >
                <option value="" disabled selected>Select Staff</option>
                @foreach($staffs as $staff)
                <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="row">
            <div class="col-sm-offset-3 col-sm-9">
              <div class="radio">
                <label>
                  <input type="radio" name="loan_type" id="optionsRadios1" value="individual" >
                  Individual Loans
                </label>
              </div>
              <div class="radio">
                <label>
                  <input type="radio" name="loan_type" id="optionsRadios2" value="group">
                  Group Loans (if you give group loans, this is for you)
                </label>
              </div>
            </div>
          </div>

          <script>
            $(function() {
              $('#inputToCollectionDate').datepick({
                maxDate: '02/09/2024',
                showTrigger: '#calImg',
                yearRange: 'c-20:c+20',
                dateFormat: 'dd/mm/yyyy',
                minDate: '01/01/1980'
              });
            });
          </script>


          @elseif ($message=='view_past_maturity_date')
          <p>This will show all <b>overdue loans</b> that are <b><u>equal to</u> or <u>past</u> the below selected maturity date</b>.</p>
          <input type="hidden" name="view_past_maturity_date" value="1">
          <div class="form-group">
            <label for="inputProductId" class="col-sm-3 control-label">Loan Products</label>
            <div class="col-sm-5">
              <select class="form-control" name="loan_product_id" id="inputProductId">
                <option value="0">All Loan Products</option>
                @foreach($loanProducts as $product)
                <option value="{{ $product->id }}">{{ $product->loan_product_name }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <script>
            $(function() {
              $('#inputToCollectionDate').datepick({

                defaultDate: '03/09/2024',
                showTrigger: '#calImg',
                yearRange: 'c-20:c+20',
                showTrigger: '#calImg',

                dateFormat: 'dd/mm/yyyy',
                minDate: '01/01/1980'
              });
            });
          </script>
          <div class="form-group">
            <label for="inputToCollectionDate" class="col-sm-3 control-label">Maturity Date</label>
            <div class="col-sm-5">
              <input type="text" name="to_collection_date" class="form-control" id="inputToCollectionDate" placeholder="dd/mm/yyyy" value="03/09/2024">
            </div>
          </div>
          <div class="form-group">
            <label for="inputStaffId" class="col-sm-3 control-label">Select Staff</label>
            <div class="col-sm-5">
              <select class="form-control" name="collector_access_id" id="inputStaffId">
                <option value="0">All</option>
                @foreach($staffs as $staff)
                <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="row">
            <div class="col-sm-offset-3 col-sm-9">
              <div class="radio">
                <label>
                  <input type="radio" name="loan_type" id="optionsRadios1" value="individual" checked>
                  Individual Loans
                </label>
              </div>
              <div class="radio">
                <label>
                  <input type="radio" name="loan_type" id="optionsRadios2" value="group">
                  Group Loans (if you give group loans, this is for you)
                </label>
              </div>
            </div>
          </div>

          @endif

          <hr>
          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Choose which columns to show in the collection sheet:</div>
          </div>
          <div class="row">
            <div class="col-xs-5">
              <h3>Available Columns</h3>
              <select name="available_columns[]" class="form-control" multiple="multiple" size="20" id="multiselect">
                <option value="maturity_due">Maturity Due</option>
                <option value="days_past_due">Days Past Due</option>
                <option value="past_due_30days">Past Due 30days+</option>
                <option value="loan_balance">Loan Balance</option>
                <option value="loan_product_name">Loan Product Name</option>
                <option value="principal_released">Principal Released</option>
                <option value="last_repayment">Last Repayment</option>
                <option value="loan_status">Loan Status</option>
                <option value="borrower_create_date">Borrower Create Date</option>
                <option value="savings_balance_cumulative">Total Savings Balance</option>
                <option value="savings_balance_individual">Savings Balance</option>
                <option value="last_comment">Last Comment</option>
                <option value="group_name">Group Name</option>
                <option value="borrower_first_name">First Name</option>
                <option value="borrower_last_name">Last Name</option>
                <option value="borrower_zipcode">Zipcode</option>
                <option value="borrower_province">Province</option>
                <option value="borrower_city">City</option>
                <option value="loan_officer" selected>Loan Officer</option>
              </select>
            </div>
            <div class="col-sm-2">
              <button type="button" id="multiselect_rightSelected" class="btn btn-block" style="margin: 140px 0 0 0"><i class="fa fa-arrow-right"></i></button>
              <button type="button" id="multiselect_leftSelected" class="btn btn-block"><i class="fa fa-arrow-left"></i></button>
            </div>
            <div class="col-xs-5">
              <h3>Shown Columns</h3>
              <select name="show_columns[]" class="form-control" multiple="multiple" id="multiselect_to" size="20">
                <option value="number">01 - #</option>
                <option value="full_name">02 - Full Name</option>
                <option value="loan_number">03 - Loan #</option>
                <option value="principal">04 - Principal</option>
                <option value="interest">05 - Interest</option>
                <option value="fees">06 - Fees</option>
                <option value="penalty">07 - Penalty</option>
                <option value="past_due">08 - Past Due</option>
                <option value="amortization_due">09 - Amortization Due</option>
                <option value="pending_due">10 - Pending Due</option>
                <option value="due_date">11 - Due Date</option>
                <option value="business_name">12 - Business</option>
                <option value="address">13 - Address</option>
                <option value="mobile">14 - Mobile</option>
                <option value="landline">15 - Landline</option>
                <option value="email_address" selected>16 - Email</option>
              </select>
              <div class="row">
                <div class="col-sm-6">
                  <button type="button" id="multiselect_move_up" class="btn btn-block"><i class="fa fa-arrow-up"></i></button>
                </div>
                <div class="col-sm-6">
                  <button type="button" id="multiselect_move_down" class="btn btn-block col-sm-6"><i class="fa fa-arrow-down"></i></button>
                </div>
              </div>
            </div>
          </div><br>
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

              <button type="submit" name="submit" value="print" class="btn btn-info pull-left margin">Print</button>
              <button type="submit" name="submit" value="excel" class="btn  pull-left margin">Download in Excel</button>
              <button type="submit" name="submit" value="csv" class="btn  pull-left margin">Download in CSV</button>
            </div>
          </div>
          <hr>
          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Add generated collections to bulk repayments:</div>
          </div>
          <div class="well">If you click the below button, you will be able to add the generated collections to the <b><a href="/repayments/add_bulk_repayments" target="_blank">Add Bulk Repayments</a></b> page. There you can edit the amounts on the <b>Add Bulk Repayments</b> page and add the collections in bulk to the loans. This will save time from manually adding each collection to the loans.</div>
          <div class="form-group">
            <div class="col-sm-offset-3 col-sm-9">
              <button type="submit" name="submit" value="add_bulk_repayments" class="btn pull-left margin">Add Collections to Bulk Repayments</button>
            </div>
          </div>
          <hr>
          <div class="panel panel-default">
            <div class="panel-body bg-gray text-bold">Add generated collections to bulk savings transactions:</div>
          </div>
          <div class="well">If you click the below button, you will be able to add the generated collections to the <b><a href="/savings_transactions/add_bulk_transactions" target="_blank">Add Bulk Transactions</a></b> page. There you can edit the amounts on the <b>Add Bulk Transactions</b> page and add the collections in bulk to the savings account. The savings accounts of the borrower will show in each row.</div>
          <div class="form-group">
            <div class="col-sm-offset-3 col-sm-9">
              <button type="submit" name="submit" value="add_bulk_transactions" class="btn pull-left margin">Add Collections to Bulk Savings Transactions</button>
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
<script type="text/javascript">
  $(document).ready(function() {
    $('#multiselect').multiselect({
      search: {
        left: '<input type="text" name="q" class="form-control" placeholder="Search..." />',
        right: '<input type="text" name="q" class="form-control" placeholder="Search..." />',
      },
      fireSearch: function(value) {
        return value.length > 0;
      }
    });
    $("#multiselect_move_up, #multiselect_move_down").click(function() {
      up_down();
    });

  });
</script>
@endpush