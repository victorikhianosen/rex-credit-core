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
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>View Savings Transactions</h1>
    </section>

    <!-- Main content -->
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

                <form class="form-horizontal" method="get" enctype="multipart/form-data"
                    action="/savings_transactions/view_savings_transactions_filter">
                    @csrf

                    <div class="box-body">
                        All fields are optional. You can type or select as many fields as you like.
                    </div><!-- /.box-body -->
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-3">
                                <small>From Date</small>
                                <input type="date" name="from_date" class="form-control"
                                    id="inputSavingsTransSearchFromDate_" placeholder="From Date: dd/mm/yyyy"
                                    value="{{ $from_date ?? '' }}"
                                    onclick="setSens('inputSavingsTransSearchToDate', 'max');">
                            </div>
                            <div class="col-xs-3">
                                <div class="bootstrap-timepicker">
                                    <small>From Time</small>
                                    <input type="time" name="from_time" class="form-control timepicker_"
                                        value="{{ $from_time ?? '' }}">
                                </div>
                            </div>
                            <div class="col-xs-3">
                                <small>To Date</small>
                                <input type="date" name="to_date" class="form-control"
                                    id="inputSavingsTransSearchToDate_" placeholder="To Date: dd/mm/yyyy"
                                    value="{{ $to_date ?? '' }}"
                                    onclick="setSens('inputSavingsTransSearchFromDate', 'min');">
                            </div>
                            <div class="col-xs-3">
                                <div class="bootstrap-timepicker">
                                    <small>To Time</small>
                                    <input type="time" name="to_time" class="form-control timepicker_"
                                        value="{{ $to_time ?? '' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="number" name="from_amount" class="form-control decimal-2-places"
                                    id="inputSavingsTransSearchFromAmount" placeholder="From Amount"
                                    value="{{ $from_amount ?? '' }}">
                            </div>
                            <div class="col-xs-6">
                                <input type="number" name="to_amount" class="form-control decimal-2-places"
                                    id="inputSavingsTransSearchToAmount" placeholder="To Amount"
                                    value="{{ $to_amount ?? '' }}">
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="savings_borrower_name" class="form-control"
                                    id="inputSavingsBorrowerName" placeholder="Borrower Name or Business Name"
                                    value="{{ $borrowerName ?? '' }}">
                            </div>
                            <div class="col-xs-6">
                                <input type="number" name="savings_account_number" class="form-control"
                                    id="inputSavingsAccountNumber" placeholder="Savings Account #"
                                    value="{{ $account_number ?? '' }}">
                            </div>
                        </div>
                    </div>

                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <select class="form-control savings_product_id_select" name="savings_product_id[]"
                                    id="inputProductId" multiple="multiple" style="width: 100%;">
                                    @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->product_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            {{-- <div class="col-xs-6">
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
                                </div> --}}
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <select class="form-control savings_status_id_select" name="savings_status_ids[]"
                                    id="inputSavingsStatusId" multiple="multiple" style="width: 100%;">
                                    @foreach ($savings_statuses as $savings_s)
                                    <option value="{{ $savings_s->id }}">{{ $savings_s->status }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-xs-6">
                                <select class="form-control trans_loan_officer_select" name="trans_loan_officer[]"
                                    id="inputLoanOfficer" multiple="multiple" style="width: 100%;">
                                    @foreach ($loan_officers as $officer)
                                    <option value="{{ $officer->id }}">
                                        {{ $officer->first_name . ' ' . $officer->last_name }}
                                    </option>
                                    @endforeach
                                </select>
                                <small>These are loan officers who have been assigned to borrowers at the time of adding
                                    a new borrower.<br>
                                    You can see the loan officers by visiting <b>Admin</b> &#62;&#62; <b><a
                                            href="/admin/view_loan_officers">Manage Loan
                                            Officers.</a></b></small>
                            </div>
                        </div>
                    </div><!-- /.box-body -->
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <select class="form-control trans_staff_id_select" name="trans_staff_id[]"
                                    id="inputTransStaffId" multiple="multiple" style="width: 100%;">
                                    @foreach ($staffs as $staff)
                                    <option value="{{ $staff->id }}">
                                        {{ $staff->name() }}
                                    </option>
                                    @endforeach
                                </select>
                                <small>Only staff who have entered transactions are shown.<br>
                                    If you are searching for System Generated Interest/Fees, select All Staff.</small>
                            </div>
                        </div>
                    </div><!-- /.box-body -->
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-12"><b>Bank Accounts:</b><br>
                                <select class="form-control bank_account_select" name="search_dea_cash_bank_account[]"
                                    id="inputSearchDeaCashBankAccount" multiple="multiple" style="width: 100%;">
                                    <option value="">Select Bank Account</option>
                                    @foreach ($bank_accounts as $ba)
                                    <option value="{{ $ba->id }}">{{ $ba->bank_account_name }}</option>
                                    @endforeach
                                    {{-- <option value="3">Cash</option>
                                        <option value="29566">Operating Account</option> --}}
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-12">
                                <span class="input-group-btn">
                                    <button type="button" class="btn bg-purple  btn-flat"
                                        onClick="parent.location='/savings_transactions/view_savings_transactions_branch'">Reset!</button>
                                    <button type="submit" class="btn bg-olive btn-flat pull-right">Search!</button>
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
                <div class="pull-right">

                    <div class="btn-group-horizontal">
                        {{-- <a type="button" class="btn btn-default margin-right"
                                href="/datatable_download/download_data?step=1&filter_type=savings_transactions_branch">Export
                                Data for all pages</a> --}}

                        <a type="button" class="btn btn-default margin-right"
                            href="/savings_transactions/bulk_delete_savings_transactions_branch">Bulk
                            Delete</a>

                        {{-- <a type="button" class="btn btn-default"
                                href="/home/filter_table_columns?filter_type=view_branch_savings_transactions">Show/Hide
                                Columns</a> --}}
                    </div>
                </div>
            </div>
        </div>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-branch-savings-transactions" class="table table-condensed table-hover dataTable"
                        style="width: 100%;">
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
                                        <a type="button" class="btn btn-default btn-xs" href="/savings/view_savings_account?savings_id={{$txn->savings->id}}">
                                            <span class="fa fa-arrow" aria-hidden="true"></span> View
                                        </a>
                                    </td>
                                    <td>
                                        {{null!==$txn->borrower ? $txn->borrower->name() : '' }}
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
                                        {{null!==$txn->transactionType ? $txn->transactionType->name : '' }}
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

                                    <td class=" text-right">
                                        <a type="button" class="btn btn-default btn-xs" href="/savings_transactions/view_savings_transaction_receipt?transaction_id={{ $txn->id }}" target="_blank">
                                            <span class="fa fa-print" aria-hidden="true"></span>
                                        </a>
                                        <a type="button" class="btn btn-default btn-xs" href="/savings_transactions/generate_savings_transaction_receipt?transaction_id={{ $txn->id }}" target="_blank">
                                            <span class="fa fa-file-pdf-o" aria-hidden="true"></span>
                                        </a>
                                        <!-- <a type="button" class="btn btn-default btn-xs" href="/send_messages/send_email_to_borrower?borrower_id=5704614&amp;send_receipt=1&amp;transaction_id={{ $txn->id }}" target="_blank">
                                            <span class="fa fa-envelope" aria-hidden="true"></span>
                                        </a> -->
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
            <div class="text-muted text-center">
                Showing {{ $records->firstItem() }} to {{ $records->lastItem() }} of {{ $records->total() }} records
            </div>
        </div>

    </section>
</div>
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
@endpush