@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
@endsection


@push('page-script')
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
    <script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
@endpush

@section('content')
    <div class="content-wrapper">
       @include('partials.search_bar')

        <section class="content-header">
            <h1>Bulk Delete Savings Transactions</h1>
        </section>


        <section class="content">
            <script>
                $(document).ready(function() {
                    $(".slidingDiv").hide();
                    $('.show_hide').click(function(e) {
                        $(".slidingDiv").slideToggle("fast");
                        var val = $(this).text() == "Click here to Hide" ? "Click here to Show" :
                            "Click here to Hide";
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
                                    <input type="text" name="trans_search_from_date" class="form-control"
                                        id="inputSavingsTransSearchFromDate" placeholder="From Date: dd/mm/yyyy"
                                        value="" onclick="setSens('inputSavingsTransSearchToDate', 'max');">
                                </div>
                                <div class="col-xs-3">
                                    <div class="bootstrap-timepicker">
                                        <small>From Time</small>
                                        <input type="text" name="trans_search_from_time" class="form-control timepicker"
                                            value="12:00 AM">
                                    </div>
                                </div>
                                <div class="col-xs-3">
                                    <small>To Date</small>
                                    <input type="text" name="trans_search_to_date" class="form-control"
                                        id="inputSavingsTransSearchToDate" placeholder="To Date: dd/mm/yyyy" value=""
                                        onclick="setSens('inputSavingsTransSearchFromDate', 'min');">
                                </div>
                                <div class="col-xs-3">
                                    <div class="bootstrap-timepicker">
                                        <small>To Time</small>
                                        <input type="text" name="trans_search_to_time" class="form-control timepicker"
                                            value="11:59 PM">
                                    </div>
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="trans_search_from_amount"
                                        class="form-control decimal-2-places" id="inputSavingsTransSearchFromAmount"
                                        placeholder="From Amount" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="trans_search_to_amount"
                                        class="form-control decimal-2-places" id="inputSavingsTransSearchToAmount"
                                        placeholder="To Amount" value="">
                                </div>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="savings_borrower_name" class="form-control"
                                        id="inputSavingsBorrowerName" placeholder="Borrower Name or Business Name"
                                        value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="savings_account_number" class="form-control"
                                        id="inputSavingsAccountNumber" placeholder="Savings Account #" value="">
                                </div>
                            </div>
                        </div><!-- /.box-body -->

                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                </div>
                                <div class="col-xs-6">
                                    <select class="form-control trans_type_id_select" name="trans_type_id[]"
                                        id="inputTransTypeId" multiple="multiple" style="width: 100%;">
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
                                    <select class="form-control savings_status_id_select" name="savings_status_ids[]"
                                        id="inputSavingsStatusId" multiple="multiple" style="width: 100%;">
                                        <option value="1">Active</option>
                                        <option value="4">Zero Balance</option>
                                        <option value="2">Overdrawn</option>
                                        <option value="3">Closed</option>
                                    </select>
                                </div>
                                <div class="col-xs-6">
                                    <select class="form-control trans_loan_officer_select" name="trans_loan_officer[]"
                                        id="inputLoanOfficer" multiple="multiple" style="width: 100%;">
                                        <option value="82176">Opeyemi Toheeb
                                        </option>
                                    </select>
                                    <small>These are loan officers who have been assigned to borrowers at the time
                                        of adding a new borrower.<br>
                                        You can see the loan officers by visiting <b>Admin</b> &#62;&#62; <b><a
                                                href="/admin/view_loan_officers">Manage
                                                Loan Officers.</a></b></small>
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <select class="form-control trans_staff_id_select" name="trans_staff_id[]"
                                        id="inputTransStaffId" multiple="multiple" style="width: 100%;">
                                    </select>
                                    <small>Only staff who have entered transactions are shown.<br>
                                        If you are searching for System Generated Interest/Fees, select All
                                        Staff.</small>
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-12"><b>Bank Accounts:</b><br>
                                    <select class="form-control bank_account_select" name="search_dea_cash_bank_account[]"
                                        id="inputSearchDeaCashBankAccount" multiple="multiple" style="width: 100%;">
                                        <option value="">Select Bank Account</option>
                                        <option value="3">Cash</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-12">
                                    <span class="input-group-btn">
                                        <button type="button" class="btn bg-purple  btn-flat"
                                            onClick="parent.location='/savings_transactions/bulk_delete_savings_transactions_branch.php'">Reset!</button>
                                        <button type="submit" class="btn bg-olive btn-flat pull-right">Search!</button>
                                    </span>
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                    </form>
                </div><!-- /.box -->
            </div>
            <form action="/savings_transactions/bulk_delete_savings_transactions_branch_post"  id="submitBulkDelete" onsubmit="handleFormSubmission(event)" class="form-horizontal"
                method="post" enctype="multipart/form-data" name="form" id="delete_form">
                @csrf
                <div class="well well-sm">
                    Please select the savings transactions below by ticking the checkboxes and then click on the
                    <b>Delete Savings Transactions</b> button.<br>
                    <div class="row">
                        <div class="checkbox col-xs-12">
                            <label>
                                <input type="checkbox" name="agree_terms_privacy" id="inputAgreeTermsPrivacy"
                                    value="1" required> I agree that this will bulk delete the savings transactions
                                I have selected below and that this action can not be <b><u>undone</u>!</b>
                            </label>
                        </div>
                    </div>
                    <br>
                    <button type="submit" id="inputDeleteButton" value="Delete Savings Transactions"
                        class="btn btn-danger" style="margin-bottom: 10px">Delete
                        Savings Transactions</button>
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
                                <a type="button" class="btn btn-default"
                                    href="/home/filter_table_columns?filter_type=delete_branch_savings_transactions">Show/Hide
                                    Columns</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="box box-info">
                    <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                        <div class="col-sm-12 table-responsive">
                            <table id="view-branch-savings-transactions"
                                class="table table-condensed table-hover dataTable" style="width: 100%;">
                                <thead>
                                    <tr style="background-color: #F9FAFB">
                                        <th class="not-export-col">
                                            Action
                                        </th>
                                        <th>
                                            Name
                                        </th>
                                        <th>
                                            Account#
                                        </th>
                                        <th class="text-right">
                                            Ledger Balance
                                        </th>
                                        <th>
                                            Date
                                        </th>
                                        <th>
                                            Type
                                        </th>
                                        <th>
                                            Description
                                        </th>
                                        <th class="text-right">
                                            Debit
                                        </th>
                                        <th class="text-right">
                                            Credit
                                        </th>
                                        <th class="not-export-col text-right">
                                            Receipt
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if (count($records) < 1)
                                        <tr>
                                            <td colspan="12" style="text-align:center;">
                                                <div class="bg-gray"
                                                    style="height: 100px; align-items: center; justify-content: center; display: flex">
                                                    <p class="text-center">No entries found</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                    @foreach ($records as $txn)
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="txn_ids[]" value="{{ $txn->id }}" />
                                            </td>
                                            <td>
                                                {{ $txn->borrower->first_name . ' ' . $txn->borrower->last_name }}
                                            </td>
                                            <td>
                                                {{ $txn->savings->account_number }}
                                            </td>
                                            <td class="text-right">
                                                {{ $txn->savings->ledger_balance }}
                                            </td>
                                            <td>
                                                {{ $txn->transaction_date }}
                                            </td>
                                            <td>
                                                {{ $txn->transaction_type }}
                                            </td>
                                            <td>
                                                {{ $txn->transaction_description }}
                                            </td>
                                            <td class="text-right">
                                                {{ $txn->debit }}
                                            </td>
                                            <td class="text-right">
                                                {{ $txn->credit }}
                                            </td>
                                            <td class="text-right">
                                                Receipt
                                            </td>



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
                                        <th style="text-align:right"></th>
                                        <th style="text-align:right"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="px-15">
                        {{ $records->links() }}
                    </div>
                </div>
            </form>


        </section>
    </div>
@endsection

@push('script')
    <script>
 function handleFormSubmission(event) {
            const userConfirmed = confirm("Do you want to proceed with submitting the form?");

            if (!userConfirmed) {
                event.preventDefault();
            }
          
        }
    </script>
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
@endpush
