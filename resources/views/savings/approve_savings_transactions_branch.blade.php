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
<script type="text/javascript" src="/gyrocode.github.io/jquery-datatables-checkboxes/1.2.11/js/dataTables.checkboxes.min.js"></script>
@endpush

@section('content')


<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
   @include('partials.search_bar')
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Approve Transactions</h1>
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

        <form class="form-horizontal" method="get" enctype="multipart/form-data">
          <input type="hidden" name="search_savings_trans" value="1">
          <div class="box-body">
            All fields are optional. You can type or select as many fields as you like.
          </div><!-- /.box-body -->
          <div class="box-body">
            <div class="row">
              <div class="col-xs-3">
                <small>From Date</small>
                <input type="text" name="trans_search_from_date" class="form-control" id="inputSavingsTransSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="" onclick="setSens('inputSavingsTransSearchToDate', 'max');">
              </div>
              <div class="col-xs-3">
                <div class="bootstrap-timepicker">
                  <small>From Time</small>
                  <input type="text" name="trans_search_from_time" class="form-control timepicker" value="12:00 AM">
                </div>
              </div>
              <div class="col-xs-3">
                <small>To Date</small>
                <input type="text" name="trans_search_to_date" class="form-control" id="inputSavingsTransSearchToDate" placeholder="To Date: dd/mm/yyyy" value="" onclick="setSens('inputSavingsTransSearchFromDate', 'min');">
              </div>
              <div class="col-xs-3">
                <div class="bootstrap-timepicker">
                  <small>To Time</small>
                  <input type="text" name="trans_search_to_time" class="form-control timepicker" value="11:59 PM">
                </div>
              </div>
            </div>
          </div><!-- /.box-body -->
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <input type="text" name="trans_search_from_amount" class="form-control decimal-2-places" id="inputSavingsTransSearchFromAmount" placeholder="From Amount" value="">
              </div>
              <div class="col-xs-6">
                <input type="text" name="trans_search_to_amount" class="form-control decimal-2-places" id="inputSavingsTransSearchToAmount" placeholder="To Amount" value="">
              </div>
            </div>
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <input type="text" name="savings_borrower_name" class="form-control" id="inputSavingsBorrowerName" placeholder="Borrower Name or Business Name" value="">
              </div>
              <div class="col-xs-6">
                <input type="text" name="savings_account_number" class="form-control" id="inputSavingsAccountNumber" placeholder="Savings Account #" value="">
              </div>
            </div>
          </div><!-- /.box-body -->

          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <select class="form-control savings_product_id_select" name="savings_product_id[]" id="inputProductId" multiple="multiple" style="width: 100%;">
                  <option value="6500">Hida Savings</option>
                </select>
              </div>
              <div class="col-xs-6">
                <select class="form-control trans_type_id_select" name="trans_type_id[]" id="inputTransTypeId" multiple="multiple" style="width: 100%;">
                  <option value="1">Deposit</option>
                  <option value="2">Withdrawal</option>
                  <option value="8">Bank Fees</option>
                  <option value="9">Interest</option>
                  <option value="10">Dividend</option>
                  <option value="11">System Generated Interest</option>
                  <option value="12">System Generated Fee</option>
                  <option value="13">Transfer In</option>
                  <option value="14">Transfer Out</option>
                  <option value="15">Commission</option>
                  <option value="17">System Generated Withdrawal Fee</option>
                </select>
              </div>
            </div>
          </div><!-- /.box-body -->
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <select class="form-control savings_status_id_select" name="savings_status_ids[]" id="inputSavingsStatusId" multiple="multiple" style="width: 100%;">
                  <option value="1">Active</option>
                  <option value="4">Zero Balance</option>
                  <option value="2">Overdrawn</option>
                  <option value="3">Closed</option>
                </select>
              </div>
              <div class="col-xs-6">
                <select class="form-control trans_loan_officer_select" name="trans_loan_officer[]" id="inputLoanOfficer" multiple="multiple" style="width: 100%;">
                  <option value="77028">ope emma
                  </option>
                </select>
                <small>These are loan officers who have been assigned to borrowers at the time of adding a new borrower.<br>
                  You can see the loan officers by visiting <b>Admin</b> &#62;&#62; <b><a href="/admin/view_loan_officers">Manage Loan Officers.</a></b></small>
              </div>
            </div>
          </div><!-- /.box-body -->
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <select class="form-control trans_staff_id_select" name="trans_staff_id[]" id="inputTransStaffId" multiple="multiple" style="width: 100%;">
                  <option value="66320">ope emma</option>
                </select>
                <small>Only staff who have entered transactions are shown.<br>
                  If you are searching for System Generated Interest/Fees, select All Staff.</small>
              </div>
            </div>
          </div><!-- /.box-body -->
          <div class="box-body">
            <div class="row">
              <div class="col-xs-12"><b>Bank Accounts:</b><br>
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
              <div class="col-xs-12">
                <span class="input-group-btn">
                  <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/savings_transactions/approve_savings_transactions_branch'">Reset!</button>
                  <button type="submit" class="btn bg-olive btn-flat pull-right">Search!</button>
                </span>
              </div>
            </div>
          </div><!-- /.box-body -->
        </form>
      </div><!-- /.box -->
    </div>
    <form action="/savings_transactions/approve_savings_transactions_branch" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="approve_form">
      @csrf()
      <button type="submit" name="approve_savings_transactions_bt" id="inputApproveButton" value="Approve Transactions" class="btn btn-primary" style="margin-bottom: 10px">Approve Transactions</button>

      @canDelete <button type="submit" name="approve_savings_transactions_bt" value="Delete Transactions" class="btn btn-danger pull-right" style="margin-bottom: 10px">Delete Transactions</button> @endcanDelete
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
              <a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=approve_savings_transactions_branch">Show/Hide Columns</a>
            </div>
          </div> -->
        </div>
      </div>
      <div class="box box-info">
        <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
          <div class="col-sm-12 table-responsive">
            <table class="table table-condensed table-hover dataTable" style="width: 100%;">
              <thead>
                <tr style="background-color: #F9FAFB">
                  <th>
                    <input name="select_all" value="1" id="datatables-select-all" type="checkbox">
                  </th>
                  <th class="not-export-col">
                    Action
                  </th>
                  <th class="text-right">
                    Debit
                  </th>
                  <th class="text-right">
                    Credit
                  </th>
                  <th>
                    Date
                  </th>
                  <th>
                    Name
                  </th>
                  <th>
                    Account#
                  </th>
                  <th>
                    Staff
                  </th>
                  <th>
                    Status
                  </th>
                </tr>
              </thead>
              <tbody>
                @if($transactions->isNotEmpty())
                @foreach($transactions as $transaction)

                <tr style="background-color: #F9FAFB">
                  <td>
                    <input name="transaction_ids[]" value="{{$transaction->id}}" id="datatables-select-all" type="checkbox">
                  </td>
                  <td class="not-export-col">
                    <div class=\"btn-group-horizontal\">
                      <a type=\"button\" class=\"btn bg-white btn-xs text-bold\" href="/savings_transactions/add_transaction?edit_transaction=1&transaction_id={{$transaction->id}}">Edit</a>
                      @canDelete <a type=\"button\" class=\"btn bg-white btn-xs text-bold confirm_action\" href="/savings/view_savings_account?delete_transaction=delete&transaction_id={{$transaction->id}}" actionconfirm="Delete">Delete</a> @endcanDelete
                    </div>
                  </td>
                  <td class="text-right">
                    {{$transaction->transaction_type != 5 ? number_format($transaction->transaction_amount, 2) : ''}}
                  </td>
                  <td class="text-right">
                    {{ $transaction->transaction_type == 5 ? number_format($transaction->transaction_amount, 2) : ''}}
                  </td>
                  <td>
                    {{ date('d/m/Y', strtotime($transaction->transaction_date))}} <br> {{date('g:i a', strtotime($transaction->transaction_time))}}
                  </td>
                  <td>
                    {{$transaction->borrower->name() ?? 'Borrower Name'}}
                  </td>
                  <td>
                    {{$transaction->savings->account_number ?? 'Account Number'}}
                  </td>
                  <td>
                    {{$transaction->staff->first_name ?? 'N/A'}}
                  </td>
                  <td>
                    {{ $transaction->status_id ?? 'N/A'}}
                  </td>
                </tr>
                @endforeach
                @else

                  <tr> 
                    <td></td>
                    <td colspan="8" style="text-align:center;">No pending savings transactions found for approval. To restrict staff so they can only add transactions for approval, visit <a href="/admin/index"><b>Admin</b></a>(top menu) --- <b><a href="/staff/view_staff_account">Staff</a></b> --- <b>Edit</b>. There, check <b>Restrict Add/Edit Savings Transactions for Approval?</b>.</td></tr>

                @endif
              </tbody>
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
    </form>
    <script>
      $("#inputApproveButton").click(function() {
        var checked = $("#approve_form input:checked").length > 0;
        if (!checked) {

          $.alert({
            title: "Error",
            content: "Please check at least one transaction.",
            type: "red"
          });
          return false;
        }
      });
    </script>
    <script type="text/javascript" language="javascript">
      $(document).ready(function() {


        $.ajaxSetup({
          headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
          }
        });

        // var dataTable = $('#view-branch-savings-transactions').DataTable({
        //   "dom": '<"pull-left"f>r<"pull-right"l>tip',
        //   "fixedHeader": {
        //     "header": true
        //   },
        //   "autoWidth": true,
        //   "lengthMenu": [
        //     [50, 100, 250, 500, 1000, 2500],
        //     [50, 100, 250, 500, 1000, 2500]
        //   ],
        //   "iDisplayLength": 20,
        //   "processing": true,
        //   "serverSide": true,
        //   "language": {
        //     "processing": "<img src='/images/ajax-loader.gif'> Processing..",
        //     "searchPlaceholder": "Search transactions",
        //     "emptyTable": "No pending savings transactions found for approval. To restrict staff so they can only add transactions for approval, visit <a href=\"/admin/index\"><b>Admin</b></a>(top menu) ---  <b><a href=\"/staff/view_staff_account\">Staff</a></b> ---  <b>Edit</b>. There, check <b>Restrict Add/Edit Savings Transactions for Approval?</b>.",
        //     search: ""
        //   },
        //   "columnDefs": [{
        //       "targets": [1, 2, 3, 7], // column or columns numbers
        //       "orderable": false
        //     },

        //     {
        //       "targets": 0,
        //       "searchable": false,
        //       "orderable": false,
        //       "className": "dt-body-center",
        //       "render": function(data, type, full, meta) {
        //         console.log(data)
        //         return '<input type="checkbox" name="transaction_ids[]" value="' + $('<div/>').text(data).html() + '">';
        //       }
        //     },

        //     {
        //       className: "text-right",
        //       "targets": [2, 3]
        //     }
        //   ],
        //   "ajax": {
        //     url: "/savings_transactions/process_savings_transactions?page_current=approve_savings_transactions_branch", // json datasource
        //     type: "post", // method  , by default get
        //     error: function() { // error handling
        //       $(".view-branch-savings-transactions-error").html("");
        //       $("#view-branch-savings-transactions").append('<tbody class="borrowers-list-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
        //       $("#view-branch-savings-transactions-processing").css("display", "none");

        //     }
        //   },
        //   stateSave: false,
        //   "footerCallback": function(row, data, start, end, display) {
        //     var api = this.api(),
        //       data;
        //     var sumVal = function(nStr, inD, outD, sep) {
        //       nStr += '';
        //       var dpos = nStr.indexOf(inD);
        //       var nStrEnd = '';
        //       if (dpos != -1) {
        //         nStrEnd = outD + nStr.substring(dpos + 1, nStr.length);
        //         nStr = nStr.substring(0, dpos);
        //       }
        //       var rgx = /(\d+)(\d{3})/;
        //       while (rgx.test(nStr)) {
        //         nStr = nStr.replace(rgx, '$1' + sep + '$2');
        //       }
        //       return nStr + nStrEnd;
        //     };
        //     // Remove the formatting to get integer data for summation
        //     var intVal = function(i) {
        //       if (typeof i === 'string') {
        //         i = i.replace(/[\$,]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '');
        //         i = i.replace(/[\$.]|<(\w+)\b[^<>]*>[\s\S]*?<\/\1>|<br\s*[\/]?>/g, '.');
        //         i = i * 1;

        //         return i;
        //       } else if (typeof i === 'number') {

        //         return i;
        //       } else {
        //         return 0;
        //       }
        //     };
        //     // Total over this page
        //     pageTotal2 = api
        //       .column(2, {
        //         page: 'current'
        //       })
        //       .data()
        //       .reduce(function(a, b) {
        //         return intVal(a) + intVal(b);
        //       }, 0);

        //     // Update footer
        //     var ss = '' + pageTotal2.toFixed(2).toString() + '';
        //     ss = sumVal(ss, ".", ".", ",");
        //     $(api.column(2).footer()).html(ss + '');
        //     // Total over this page
        //     pageTotal3 = api
        //       .column(3, {
        //         page: 'current'
        //       })
        //       .data()
        //       .reduce(function(a, b) {
        //         return intVal(a) + intVal(b);
        //       }, 0);

        //     // Update footer
        //     var ss = '' + pageTotal3.toFixed(2).toString() + '';
        //     ss = sumVal(ss, ".", ".", ",");
        //     $(api.column(3).footer()).html(ss + '');
        //   }
        // });

        // var buttons = new $.fn.dataTable.Buttons(dataTable, {
        //   buttons: [{
        //     extend: 'collection',
        //     text: 'Export Data',
        //     buttons: [{
        //         text: 'Print',
        //         extend: 'print',
        //         exportOptions: {
        //           columns: ':visible:not(.not-export-col)'
        //         },
        //         footer: true
        //       },
        //       {
        //         text: 'Copy',
        //         extend: 'copyHtml5',
        //         exportOptions: {
        //           columns: ':visible:not(.not-export-col)'
        //         },
        //         footer: true
        //       },
        //       {
        //         text: 'Excel',
        //         extend: 'excelHtml5',
        //         exportOptions: {
        //           columns: ':visible:not(.not-export-col)'
        //         },
        //         footer: true
        //       },
        //       {
        //         text: 'CSV',
        //         extend: 'csvHtml5',
        //         exportOptions: {
        //           columns: ':visible:not(.not-export-col)'
        //         },
        //         footer: true
        //       }
        //     ]
        //   }]
        // }).container().appendTo($('#export_button'));
        // // Handle click on Select all control
        // $('#datatables-select-all').on('click', function() {
        //   // Get all rows with search applied
        //   var rows = dataTable.rows({
        //     'search': 'applied'
        //   }).nodes();
        //   // Check/uncheck checkboxes for all rows in the table
        //   $('input[type="checkbox"]', rows).prop('checked', this.checked);
        // });

        // $('#example tbody').on('change', 'input[type="checkbox"]', function() {
        //   // If checkbox is not checked
        //   if (!this.checked) {
        //     var el = $('#datatables-select-all').get(0);
        //     if (el && el.checked && ('indeterminate' in el)) {
        //       // Set visual state of "Select all" control
        //       // as 'indeterminate'
        //       el.indeterminate = true;
        //     }
        //   }
        // });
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
    $('#inputSavingsTransSearchFromDate,#inputSavingsTransSearchToDate').datepick({
      onSelect: customRange,
      showTrigger: '#calImg',
      dateFormat: 'dd/mm/yyyy'
    });

    function customRange(dates) {
      if (this.id == 'inputSavingsTransSearchFromDate') {
        $('#inputSavingsTransSearchToDate').datepick('option', 'minDate', dates[0] || null);
      } else {
        $('#inputSavingsTransSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
      }
    }
  });
</script>
<script src="/plugins/timepicker/bootstrap-timepicker.min.js"></script>
<script>
  $(function() {
    $('.timepicker').timepicker({
      showInputs: false
    })
  })
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".savings_product_id_select").select2({
      placeholder: "All Savings Products"

        ,
      allowClear: true
    });

  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".trans_type_id_select").select2({
      placeholder: "All Transaction Types"

        ,
      allowClear: true
    });

  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".trans_staff_id_select").select2({
      placeholder: "All Staff"

        ,
      allowClear: true
    });

  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".trans_loan_officer_select").select2({
      placeholder: "All Loan Officers"

        ,
      allowClear: true
    });

  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".savings_status_id_select").select2({
      placeholder: "All Savings Status"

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
<script type="text/javascript">
  $('#approve_form').on('submit', function(e) {

    $('.submit-button').prop('disabled', true);
    $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
    return true;
  });
</script>
@endpush