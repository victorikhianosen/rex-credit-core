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
    <h1>Approve Repayments</h1>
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
    <div class="slidingDiv" style="display: none;">

      <div class="box box-success">

        <form action="/repayments/approve_repayments_branch.php" class="form-horizontal" method="get" enctype="multipart/form-data">
          <input type="hidden" name="search_repayments" value="1">
          <div class="box-body">
            <p>All fields are optional. You can type or select as many fields as you like.</p>
            <div class="row">
              <div class="col-xs-6">
                <input type="text" name="repayment_borrower_name" class="form-control" id="inputLoanBorrowerName" placeholder="Borrower Name or Business Name" value="">
              </div>
              <div class="col-xs-6">
                <input type="text" name="loan_application_id" class="form-control" id="inputLoanApplicationId" placeholder="Loan#" value="">
              </div>
            </div>
          </div><!-- /.box-body -->

          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <select class="form-control repayment_method_id_select" name="repayment_method_id[]" id="inputRepaymentMethodId" multiple="multiple" style="width: 100%;">
                  <option value="234635">Cash</option>
                  <option value="234636">ATM</option>
                  <option value="234637">Cheque</option>
                  <option value="234638">Paypal</option>
                  <option value="234639">Online Transfer</option>
                </select>
              </div>
              <div class="col-xs-6">
                <select class="form-control repayment_collector_id_select" name="repayment_collector_id[]" id="inputRepaymentCollectorId" multiple="multiple" style="width: 100%;">
                  <option value="77391">ope emma</option>
                </select>
              </div>
            </div>
          </div>

          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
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
                <small><i>Tip:</i> To only show repayments with the above status, visit <a href="/staff/add_staff_account?edit_staff=1&staff_id=66320">Edit Staff</a> and change <i>View All Repayments</i></small>
              </div>
              <div class="col-xs-6">
                <select class="form-control loan_product_id_select" name="loan_product_id[]" id="inputProductId" multiple="multiple" style="width: 100%;">
                  <option value="240872">Business Loan</option>
                  <option value="240874">Overseas Worker Loan</option>
                  <option value="240875">Pensioner Loan</option>
                  <option value="240871">Personal Loan</option>
                  <option value="240873">Student Loan</option>
                </select>
              </div>
            </div>
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <select class="form-control collector_access_id_select" name="collector_access_id[]" id="inputStaffId" multiple="multiple" style="width: 100%;">
                  <option value="77028">ope emma
                  </option>
                </select>
              </div>
            </div>
          </div>
          <hr>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <input type="text" name="repayment_search_from_amount" class="form-control decimal-2-places" id="inputLoanSearchFromAmount" placeholder="From Amount" value="">
              </div>
              <div class="col-xs-6">
                <input type="text" name="repayment_search_to_amount" class="form-control decimal-2-places" id="inputLoanSearchToAmount" placeholder="To Amount" value="">
              </div>
            </div>
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <script>
                  $(function() {
                    $('#inputLoanSearchFromDate,#inputLoanSearchToDate').datepick({
                      onSelect: customRange,
                      showTrigger: '#calImg',
                      dateFormat: 'dd/mm/yyyy'
                    });

                    function customRange(dates) {
                      if (this.id == 'inputLoanSearchFromDate') {
                        $('#inputLoanSearchToDate').datepick('option', 'minDate', dates[0] || null);
                      } else {
                        $('#inputLoanSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
                      }
                    }
                  });
                </script>
                <small>From Collected Date</small>
                <input type="text" name="repayment_search_from_date" class="form-control" id="inputLoanSearchFromDate" placeholder="From Collected Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchToDate', 'max');">
              </div>
              <div class="col-xs-6">
                <small>To Collected Date</small>
                <input type="text" name="repayment_search_to_date" class="form-control" id="inputLoanSearchToDate" placeholder="To Collected Date: dd/mm/yyyy" value="" onclick="setSens('inputLoanSearchFromDate', 'min');">
              </div>
            </div>
            <div class="row">
              <div class="col-xs-12">
                <div class="checkbox">
                  <label>
                    <input type="checkbox" name="repayment_type[]" value="principal"> Principal &gt; 0&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                  </label>
                  <label>
                    <input type="checkbox" name="repayment_type[]" value="interest"> Interest &gt; 0&nbsp; &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                  </label>
                  <label>
                    <input type="checkbox" name="repayment_type[]" value="fees"> Fees &gt; 0&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                  </label>
                  <label>
                    <input type="checkbox" name="repayment_type[]" value="penalty"> Penalty &gt; 0&nbsp;
                  </label>
                </div>
              </div>
            </div>
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-3">
                <small>From TribeArc System Date</small>
                <input type="text" name="repayment_system_search_from_date" class="form-control" id="inputFromSystemSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="" onclick="setSens('inputToSystemSearchToDate', 'max');">
              </div>
              <div class="col-xs-3">
                <div class="bootstrap-timepicker">
                  <small>From TribeArc System Time</small>
                  <input type="text" name="repayment_system_search_from_time" class="form-control timepicker" value="12:00 AM">
                </div>
              </div>
              <div class="col-xs-3">
                <small>To TribeArc System Date</small>
                <input type="text" name="repayment_system_search_to_date" class="form-control" id="inputToSystemSearchToDate" placeholder="To Date: dd/mm/yyyy" value="" onclick="setSens('inputFromSystemSearchFromDate', 'min');">
              </div>
              <div class="col-xs-3">
                <div class="bootstrap-timepicker">
                  <small>To TribeArc System Time</small>
                  <input type="text" name="repayment_system_search_to_time" class="form-control timepicker" value="11:59 PM">
                </div>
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
          <hr>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-2">
                <span class="input-group-btn">
                  <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                </span>
                <span class="input-group-btn">
                  <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/repayments/approve_repayments_branch.php'">Reset!</button>
                </span>
              </div>
            </div>
          </div><!-- /.box-body -->
        </form>
      </div><!-- /.box -->
    </div>
    <form action="/repayments/approve_repayments_branch" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="approve_form">

      <button type="button" name="approve_repayments_bt" id="inputApproveButton" value="Approve Payments" class="btn btn-primary" style="margin-bottom: 10px">Approve Payments</button>

      @canDelete <button type="button" name="delete_repayments_bt" id="inputDeleteButton" value="Delete Payments" class="btn btn-danger pull-right" style="margin-bottom: 10px">Delete Payments</button> @endcanDelete
      <div class="row">
        <div class="col-xs-6">
          <div class="pull-left">
            <div id="export_button">
            </div>
          </div>
        </div>
        <div class="col-xs-6">
        </div>
      </div>
      <div class="box box-info">
        <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
          <div class="col-sm-12 table-responsive">
            <table id="view-repayments-approve" class="table table-condensed table-hover dataTable" style="width: 100%;">
              <thead>
                <tr style="background-color: #F9FAFB">
                  <th class="not-export-col">
                    <input name="select_all" value="1" id="datatables-select-all" type="checkbox">
                  </th>
                  <th class="not-export-col">
                    Action
                  </th>
                  <th class="text-right">
                    Amount
                  </th>
                  <th>
                    Collection Date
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

                </tr>
              </thead>
              <tbody>
                @foreach($repayments as $repayment)
                @php
                $staff = getStaffByID($repayment->collected_by);
                @endphp
                <tr role="row" class="odd">
                  <td>
                    <input name="selected[]" value="{{$repayment->id}}" id="datatables-select{{$repayment->id}}" type="checkbox">
                  </td>
                  <td class="sorting_1">
                    <a type="button" class="btn bg-olive btn-xs confirm_action" actionconfirm="Approve Repayment" href="/repayments/approve_repayments_branch/{{$repayment->id}}">
                      Approve
                    </a>
                    @canDelete <a type="button" class="btn bg-red btn-xs confirm_action" href="/repayments/delete-repayment/{{$repayment->id}}" actionconfirm="Delete Repayment">
                      delete
                    </a> @endcanDelete
                  </td>
                  <td class="text-right">{{$repayment->total_amount_paid}}</td>
                  <td>{{$repayment->collection_date}}</td>
                  <td>{{$repayment->loan && $repayment->loan->borrower && $repayment->loan->borrower->first_name ? $repayment->loan->borrower->first_name : ''}} {{$repayment->loan && $repayment->loan->borrower &&  $repayment->loan->borrower->last_name ? $repayment->loan->borrower->last_name : ''}}</td>
                  <td>{{$repayment->loan && $repayment->loan->application_id ? $repayment->loan->application_id : ''}}</td>
                  <td>{{$staff ? $staff->first_name . ' '. $staff->last_name : ''}}</td>
                  <td>{{getPaymentMethodByID($repayment->repayment_method)->name}}</td>
                </tr>




                @endforeach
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
            content: "Please check at least one repayment.",
            type: "red"
          });
          return false;
        }
      });
    </script>
    <script type="text/javascript" language="javascript">
      $(document).ready(function() {
        $("#datatables-select-all").change(function() {
          $('input[name="selected[]"]').prop('checked', this.checked);
        })

        $("#inputApproveButton").click(function() {
          const checkedValues = $('input[name="selected[]"]:checked').map(function() {
            return this.value;
          }).get();
          if(checkedValues.length > 0) {
            var $this = $(this)
            $this.prop("disabled", true).text("processing...")
            $.ajax({
              url : "/repayments/approve_repayments_branch/bulk",
              method : "POST",
              data : {
                repayments : checkedValues,
                _token : '{{csrf_token()}}'
              },
              success : function(response) {
                if(response.status == true) {
                  toastr.success("Repayments approved succesfully")
                  window.location.reload()
                }else {
                  $this.prop("disabled", false).text("Approve Payments")
                }
              },
              error: function(xhr) {
                console.log(xhr)
                $this.prop("disabled", false).text("Approve Payments")
              }
            })
          }
        })

        $("#inputDeleteButton").click(function() {
          const checkedValues = $('input[name="selected[]"]:checked').map(function() {
            return this.value;
          }).get();
          if(checkedValues.length > 0) {
            var $this = $(this)
            $this.prop("disabled", true).text("processing...")
            $.ajax({
              url : "/repayments/delete_repayments_branch/bulk",
              method : "POST",
              data : {
                repayments : checkedValues,
                _token : '{{csrf_token()}}'
              },
              success : function(response) {
                if(response.status == true) {
                  toastr.error("Repayments deleted succesfully")
                  window.location.reload()
                }else {
                  $this.prop("disabled", false).text("Delete Payments")
                }
              },
              error: function(xhr) {
                console.log(xhr)
                $this.prop("disabled", false).text("Delete Payments")
              }
            })
          }
        })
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
    $('#inputFromSystemSearchFromDate,#inputToSystemSearchToDate').datepick({
      onSelect: customRange,
      showTrigger: '#calImg',
      dateFormat: 'dd/mm/yyyy'
    });

    function customRange(dates) {
      if (this.id == 'inputFromSystemSearchFromDate') {
        $('#inputToSystemSearchToDate').datepick('option', 'minDate', dates[0] || null);
      } else {
        $('#inputFromSystemSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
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
    $(".repayment_method_id_select").select2({
      placeholder: "All Repayment Methods"

        ,
      allowClear: true
    });

  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".repayment_collector_id_select").select2({
      placeholder: "All Collectors"

        ,
      allowClear: true
    });

  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".loan_status_id_select").select2({
      placeholder: "All Loan Status"

        ,
      allowClear: true
    });

  });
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