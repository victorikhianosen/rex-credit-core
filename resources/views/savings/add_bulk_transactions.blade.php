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
<script src="/include/js/cleave.min.js"></script>
@endpush

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Add Bulk Transactions</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <form action="/savings_transactions/add_bulk_transactions_post" class="form-horizontal" method="post"
            enctype="multipart/form-data" name="form" id="form">
            @csrf
            <input type="hidden" name="bulk_upload" value="1">
            <div class="box box-info">
                <div class="box-body">
                    <p>You can use this page to add bulk savings transactions. Please be careful that you select the
                        right savings account. You can enter as many rows as you like. </p>
                    <p>If a mandatory field is left empty, the entire row will be skipped</p>

                    <p>To make this page fullscreen, <a href="#" class="sidebar-toggle" data-toggle="offcanvas"
                            role="button">click here.</a></p>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" role="table">
                            <thead role="rowgroup">
                                <tr class="bg-blue">
                                    <th role="columnheader">Row</th>
                                    <th role="columnheader">Savings</th>
                                    <th role="columnheader">Amount</th>
                                    <th role="columnheader" style="min-width: 150px;">Type</th>
                                    <th role="columnheader">Date</th>
                                    <th role="columnheader">Time</th>
                                    <th role="columnheader">Description (optional)</th>
                                    <th role="columnheader">Accounting: Cash/Bank</th>
                                </tr>
                            </thead>
                            <tbody role="rowgroup">

                                @foreach (array_fill(0, 30, '') as $key => $value)
                                @php
                                $numbering = $key + 1;
                                @endphp
                                <tr role="row">
                                    <td class="text-center bg-gray" role="cell">
                                        {{ $numbering }}
                                    </td>
                                    <td role="cell">
                                        <select class="select2 form-control record_select"
                                            name="savingsid_a[{{ $numbering }}]"
                                            id="inputSavingsId{{ $numbering }}">
                                            <option value="">Select account</option>

                                            @foreach ($savings_accounts as $saving)
                                            <option value="{{ $saving->id }}">{{null!==$saving->borrower && $saving->borrower->name() ? $saving->borrower->name() : 'N/A' }}
                                                (Savings
                                                #{{ $saving->account_number }},
                                                Balance: {{ $saving->available_balance }})
                                            </option>
                                            @endforeach
                                        </select>

                                        @if ($numbering == 1)
                                        <small><a href="#" id="SetDefaultSavings">Set
                                                Default</a></small>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        <input type="text" name="transaction_amount[{{ $numbering }}]"
                                            class="form-control numeral transaction_amount"
                                            id="inputTransactionAmount{{ $numbering }}" value="" placeholder="Amount"
                                            onKeyUp="updatesum()">
                                        @if ($numbering == 1)
                                        <small><a href="#" id="SetDefaultAmounts">Set
                                                Default</a></small>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        <select class="form-control transaction_type_select"
                                            name="transaction_type_id[{{ $numbering }}]"
                                            id="inputTransactionTypeId{{ $numbering }}" style="width:100%">

                                            <optgroup label="Credit">
                                                @foreach ($savings_txn_types as $type)
                                                @if ($type->category === 'credit')
                                                <option value="{{ $type->id }}">{{ $type->name }}
                                                </option>
                                                @endif
                                                @endforeach
                                            </optgroup>



                                            <optgroup label="Debit">
                                                @foreach ($savings_txn_types as $type)
                                                @if ($type->category === 'debit')
                                                <option value="{{ $type->id }}">{{ $type->name }}
                                                </option>
                                                @endif
                                                @endforeach
                                            </optgroup>


                                        </select>
                                        @if ($numbering == 1)
                                        <small><a href="#" id="SetDefaultTypes">Set Default</a></small>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        <input type="date" name="transaction_date[{{ $numbering }}]"
                                            class="form-control transaction_date_select"
                                            id="inputTransactionDate{{ $numbering }}" placeholder="dd/mm/yyyy"
                                            value="">
                                        @if ($numbering == 1)
                                        <small><a href="#" id="SetDefaultDates">Set Default</a></small>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        <div class="bootstrap-timepicker">
                                            <input type="time" name="transaction_time[{{ $numbering }}]"
                                                id="inputTransactionTime{{ $numbering }}"
                                                class="form-control transaction_time" value="">

                                        </div>
                                        @if ($numbering == 1)
                                        <small><a href="#" id="SetDefaultTime">Set Default</a></small>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        <input type="text" name="transaction_description[{{ $numbering }}]"
                                            class="form-control transaction_description"
                                            id="inputDescription{{ $numbering }}" placeholder="Description"
                                            value="">
                                        <small>
                                            @if ($numbering == 1)
                                            <a href="#" id="SetDefaultDescription">Set
                                                Default</a>
                                        </small>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        <select class="form-control" name="dea_cash_bank_account[{{ $numbering }}]"
                                            id="inputDeaCashBankAccount{{ $numbering }}">

                                            @foreach ($banks as $bank)
                                            <option value="{{ $bank->id }}">{{ $bank->name }}</option>
                                            @endforeach
                                        </select>

                                        @if ($numbering == 1)
                                        <small><a href="#" id="SetDefaultDeaCashBankAccount">Set
                                                Default</a></small>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach

                            </tbody>
                        </table>
                        <div class="col-xs-6">
                            <h4><b>Total:</b> <span id="TransactionAmountTotal">0</span></h4>
                        </div>
                        <div class="col-xs-6">
                            <button type="submit" class="btn btn-info pull-right"
                                data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait. This can take a few minutes.">Submit</button>
                        </div>
                    </div>
                </div>
        </form>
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
<script>
    $('.numeral').toArray().forEach(function(field) {
        new Cleave(field, {
            numeral: true,
            numeralDecimalMark: '.',
            delimiter: ','
        })
    });
</script>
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
<script type="text/javascript">
    function updatesum() {
        var inputTransactionAmountTotal = 0;

        for (var i = 1; i <= 30; i++) {
            var inputTransactionAmount = document.getElementById("inputTransactionAmount" + i).value;
            inputTransactionAmount = inputTransactionAmount.replace(/,/g, "");

            if (inputTransactionAmount == "") {
                inputTransactionAmount = 0;
            }

            inputTransactionAmountTotal = parseFloat(inputTransactionAmountTotal) + parseFloat(inputTransactionAmount) *
                100;
        }

        document.getElementById("TransactionAmountTotal").innerHTML = numberWithCommas((inputTransactionAmountTotal /
            100).toFixed(2));
    }

    function numberWithCommas(x) {
        return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }
    $(function() {
        updatesum();
    })
</script>
{{-- <script>
        $(function() {

            $(".select2").select2({
                placeholder: "Choose Account or Search by Borrower Name",
                allowClear: true
            });

        });
    </script> --}}
<script type="text/javascript">
    $("#SetDefaultSavings").click(function() {
        var inputSavingsId1val = $("#inputSavingsId1 option:selected").val();
        var inputSavingsId1text = $("#inputSavingsId1 option:selected").text();

        if ((inputSavingsId1val != "") && (inputSavingsId1text != "")) {
            for (var i = 2; i <= 30; i++) {
                $("#inputSavingsId" + i).html('').select2({
                    data: [{
                            id: inputSavingsId1val,
                            text: inputSavingsId1text
                        },
                        {
                            id: '',
                            text: 'Ignore'
                        }
                    ]
                });
            }
        }
        return false;
    });
</script>
<script type="text/javascript">
    $("#SetDefaultAmounts").click(function() {
        var inputTransactionAmount1 = $("#inputTransactionAmount1").val();
        $(".transaction_amount").val(inputTransactionAmount1);
        updatesum();
        return false;
    });
</script>
<script type="text/javascript">
    $("#SetDefaultTypes").click(function() {
        var first_val = $("#inputTransactionTypeId1 option:selected").val();
        $(".transaction_type_select").val(first_val);
        $(".transaction_type_select").trigger("change");
        return false;
    });
</script>
<script type="text/javascript">
    $("#SetDefaultDates").click(function() {
        var inputTransactionDate1 = $("#inputTransactionDate1").val();
        $(".transaction_date_select").val(inputTransactionDate1);
        return false;
    });
</script>
<script type="text/javascript">
    $("#SetDefaultTime").click(function() {
        var inputTransactionTime1 = $("#inputTransactionTime1").val();
        $(".transaction_time").val(inputTransactionTime1);
        return false;
    });
</script>
<script type="text/javascript">
    $("#SetDefaultDescription").click(function() {
        var inputDescription1 = $("#inputDescription1").val();
        $(".transaction_description").val(inputDescription1);
        return false;
    });
</script>
<script type="text/javascript">
    $("#SetDefaultDeaCashBankAccount").click(function() {
        var inputDeaCashBankAccount1 = $("#inputDeaCashBankAccount1 option:selected").index() + 1;
        for (var i = 2; i <= 30; i++) {
            $("#inputDeaCashBankAccount" + i + " :nth-child(" + inputDeaCashBankAccount1 + ")").prop("selected",
                true);
        }
        return false;
    });
</script>
<script type="text/javascript">
    $('#form').on('submit', function(e) {

        // Deferred: layouts/admin.blade.php also listens for 'submit' on every
        // form (bound at DOMContentLoaded, so it runs *after* this handler) and
        // reads event.submitter.disabled to detect a duplicate resubmission. If we
        // disable the button synchronously here, that check sees it as already-
        // disabled and cancels the first click via preventDefault() before any
        // request is sent. Deferring lets the global handler's check run first.
        setTimeout(() => {
            $(this).find('button[type=submit]').prop('disabled', true);
            $('.btn').prop('disabled', true);
            $('.btn').button('loading');
        }, 0);
        return true;
    });
</script>
{{-- <script>
        $(function() {
            $('.transaction_date_select').datepick({

                defaultDate: '29/04/2024',
                showTrigger: '#calImg',
                yearRange: 'c-20:c+20',
                showTrigger: '#calImg',

                dateFormat: 'dd/mm/yyyy',
                minDate: '01/01/1980'
            });
        });
    </script> --}}
{{-- <script src="/plugins/timepicker/bootstrap-timepicker.min.js"></script>
    <script>
        $(function() {
            $('.transaction_time').timepicker({
                showInputs: false
            })
        })
    </script> --}}
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".transaction_type_select").select2({
            placeholder: "Select a value"


        });

    });
</script>
@endpush