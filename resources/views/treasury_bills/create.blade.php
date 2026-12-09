@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
@endsection


@push('page-script')
    <link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
    <script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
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
            <h1>Treasury Bill
                <!-- <small><a href="/support/solutions/articles/17000016003-add-expense" target="_blank">Help</a></small> -->
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-info">
                <div class="box-body">
                    <form
                        action="{{ isset($treasuryBill) ? route('treasury_bills.update', $treasuryBill->id) : route('treasury_bills.store') }}"
                        class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">

                        @csrf()
                        @if (isset($treasuryBill))
                            @method('PUT')
                        @endif

                        <input type="hidden" name="back_url" value="/treasury-bills/view">
                        <input type="hidden" name="add_treasury_bill" value="1">

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Required Fields:</div>
                        </div>

                        <div class="form-group">
                            <label for="inputFaceValue" class="col-sm-3 control-label">Future Value (Maturity
                                Amount)</label>
                            <div class="col-sm-9">
                                <input type="text" name="face_value" class="form-control numeral" id="inputFaceValue"
                                    placeholder="Enter Future Value" required
                                    value="{{ old('face_value', $treasuryBill->face_value ?? '') }}">
                                <small class="help-block">Amount to be received at maturity</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputDiscountRate" class="col-sm-3 control-label">Discount Rate (%)</label>
                            <div class="col-sm-9">
                                <input type="text" name="discount_rate" class="form-control numeral"
                                    id="inputDiscountRate" placeholder="Enter discount rate" required
                                    value="{{ old('discount_rate', $treasuryBill->discount_rate ?? '') }}">
                                <small class="help-block">Annual discount rate</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputTenorDays" class="col-sm-3 control-label">Tenor (Days)</label>
                            <div class="col-sm-9">
                                <input type="text" name="duration_days" class="form-control numeral" id="inputTenorDays"
                                    placeholder="Enter tenor in Days" required
                                    value="{{ old('duration_days', $treasuryBill->duration_days ?? '') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputPurchasePrice" class="col-sm-3 control-label">Discounted Value
                                (Calculated)</label>
                            <div class="col-sm-9">
                                <input type="text" name="purchase_price" class="form-control" id="inputPurchasePrice"
                                    placeholder="Will be calculated automatically" readonly
                                    value="{{ old('purchase_price', $treasuryBill->purchase_price ?? '') }}">
                                <small class="help-block">Actual amount to be paid (Future Value - Discount)</small>
                            </div>
                        </div>



                        <!-- Customer Selection -->
                        <div class="form-group" id="customerSection">
                            <label for="inputBankAccount" class="col-sm-3 control-label">Customer</label>
                            <div class="col-sm-5">
                                <select class="form-control select2" name="owner_id" id="inputBankAccount">
                                    @if (isset($borrowers))
                                        @foreach ($borrowers as $id => $fullName)
                                            <option value="{{ $id }}"
                                                {{ old('owner_id', $treasuryBill->owner_id ?? '') == $id ? 'selected' : '' }}>
                                                {{ $fullName }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>

                        <script>
                            function toggleFields() {
                                const ownerType = $("input[name='owner']:checked").val();
                                if (ownerType === "customer") {
                                    $("#customerSection").show();
                                    $("#customerFields").show();
                                    $("#bankFields").hide();
                                } else {
                                    $("#customerSection").hide();
                                    $("#customerFields").hide();
                                    $("#bankFields").show();
                                }
                            }

                            $(document).ready(function() {
                                toggleFields(); // Set visibility on page load

                                $("input[name='owner']").change(function() {
                                    toggleFields();
                                });
                            });
                        </script>








                        <div class="form-group">
                            <label for="inputStartDate" class="col-sm-3 control-label">Start Date</label>
                            <div class="col-sm-9">
                                <input type="text" name="start_date" class="form-control date_select" id="inputStartDate"
                                    placeholder="dd/mm/yyyy" required
                                    value="{{ old('start_date', isset($treasuryBill) ? $treasuryBill->start_date->format('d/m/Y') : '') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputInvestmentDescription" class="col-sm-3 control-label">Description</label>
                            <div class="col-sm-9">
                                <textarea name="description" class="form-control" id="inputInvestmentDescription" required rows="3">{{ old('description', $treasuryBill->description ?? '') }}</textarea>
                            </div>
                        </div>

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Optional Fields:</div>
                        </div>

                        <div class="form-group">
                            <label for="inputRecurring" class="col-sm-3 control-label">Should Roll-over at
                                Maturity?</label>
                            <div class="col-sm-9">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="recurring" id="inputInvestmentRecurringNo"
                                            value="0"
                                            {{ old('recurring', $treasuryBill->recurring ?? 0) == 0 ? 'checked' : '' }}> No
                                    </label>
                                    &nbsp;&nbsp;&nbsp;&nbsp;
                                    <label>
                                        <input type="radio" name="recurring" id="inputInvestmentRecurringYes"
                                            value="1"
                                            {{ old('recurring', $treasuryBill->recurring ?? 0) == 1 ? 'checked' : '' }}>
                                        Yes
                                    </label>
                                </div>
                                If you select Yes, this investment will be automatically renewed upon maturity.
                            </div>
                        </div>

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Accounting:</div>
                        </div>

                        <p class="text-blue margin text-bold">Select your financial account for treasury bill allocation:
                        </p>


                        <!-- Dynamic GL Fields -->
                        <div id="bankFields">
                            <div class="form-group">
                                <label class="col-sm-3 control-label">TBill GL</label>
                                <div class="col-sm-5">
                                    <select class="form-control select2" name="control_gl">
                                        @foreach ($accounts as $a)
                                            <option value="{{ $a->id }}"
                                                {{ old('control_gl', $treasuryBill->control_gl ?? '') == $a->id ? 'selected' : '' }}>
                                                {{ $a->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Bank GL</label>
                                <div class="col-sm-5">
                                    <select class="form-control select2" name="bank_gl">
                                        @foreach ($accounts as $a)
                                            <option value="{{ $a->id }}"
                                                {{ old('bank_gl', $treasuryBill->bank_gl ?? '') == $a->id ? 'selected' : '' }}>
                                                {{ $a->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Interest Receivable GL</label>
                                <div class="col-sm-5">
                                    <select class="form-control select2" name="interest_receivable_gl">
                                        @foreach ($accounts as $a)
                                            <option value="{{ $a->id }}"
                                                {{ old('interest_receivable_gl', $treasuryBill->interest_receivable_gl ?? '') == $a->id ? 'selected' : '' }}>
                                                {{ $a->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Interest Income GL</label>
                                <div class="col-sm-5">
                                    <select class="form-control select2" name="interest_income_gl">
                                        @foreach ($accounts as $a)
                                            <option value="{{ $a->id }}"
                                                {{ old('interest_income_gl', $treasuryBill->interest_income_gl ?? '') == $a->id ? 'selected' : '' }}>
                                                {{ $a->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div id="customerFields">
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Treasury Bills Account</label>
                                <div class="col-sm-5">
                                    <select class="form-control select2" name="control_gl">
                                        @foreach ($accounts as $a)
                                            <option value="{{ $a->id }}"
                                                {{ old('control_gl', $treasuryBill->control_gl ?? '') == $a->id ? 'selected' : '' }}>
                                                {{ $a->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Interest Expense GL</label>
                                <div class="col-sm-5">
                                    <select class="form-control select2" name="interest_expense_gl">
                                        @foreach ($accounts as $a)
                                            <option value="{{ $a->id }}"
                                                {{ old('interest_expense_gl', $treasuryBill->interest_expense_gl ?? '') == $a->id ? 'selected' : '' }}>
                                                {{ $a->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-3 control-label">Interest Payable GL</label>
                                <div class="col-sm-5">
                                    <select class="form-control select2" name="interest_payable_gl">
                                        @foreach ($accounts as $a)
                                            <option value="{{ $a->id }}"
                                                {{ old('interest_payable_gl', $treasuryBill->interest_payable_gl ?? '') == $a->id ? 'selected' : '' }}>
                                                {{ $a->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="box-footer">
                            <button type="button" class="btn btn-default"
                                onClick="parent.location='/treasury-bills/view'">Back</button>
                            <button type="submit"
                                class="btn btn-info pull-right submit-button">{{ isset($treasuryBill) ? 'Update' : 'Submit' }}</button>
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
    <script>
        $('.delete_file').unbind().click(function(e) {
            e.preventDefault();
            var id_val = $(this).attr('id');
            $.confirm({
                title: 'Please Confirm',
                content: 'Do you want to delete?',
                type: 'green',
                buttons: {
                    confirm: function() {
                        var split_id = id_val.split("_");
                        var file_id = split_id[1];
                        $('#list_' + file_id).html(
                            '<i class="fa fa-spinner fa-spin"></i> Please wait..');
                        var delete_file = 1;
                        $.ajax({
                            url: '/uploads/index.php',
                            type: 'POST',
                            data: {
                                'file_id': file_id,
                                'delete_file': delete_file
                            },
                            success: function(response) {
                                if (response == 1) {
                                    $('#list_' + file_id).css('font-weight', 'bold');
                                    $('#list_' + file_id).text('File Deleted');
                                    return true;
                                }
                            }
                        });
                    },
                    cancel: function() {
                        return true;
                    }
                }
            });
        });
        $('.delete_file_form_error').unbind().click(function(e) {
            e.preventDefault();
            var id_val = $(this).attr('id');
            $.confirm({
                title: 'Please Confirm',
                content: 'Do you want to delete?',
                type: 'green',
                buttons: {
                    confirm: function() {
                        $('#divdeletefileerror_' + id_val).html(
                            '<i class="fa fa-spinner fa-spin"></i> Please wait..');
                        $.ajax({
                            url: '/s3_uploader/delete_file_form_error.php',
                            type: 'POST',
                            data: {
                                'file_id': id_val
                            },
                            success: function(response) {
                                if (response == 1) {
                                    $('#divdeletefileerror_' + id_val).css('font-weight',
                                        'bold');
                                    $('#divdeletefileerror_' + id_val).text(
                                        'File Deleted!');
                                    return true;
                                }
                            }
                        });
                    },
                    cancel: function() {
                        return true;
                    }
                }
            });
        });

        function makeid(filename) {
            var unique_id_str = '';
            jQuery.ajax({
                url: '/s3_uploader/generate_unique_id.php',
                type: 'post',
                data: {
                    filename: filename
                },
                success: function(data) {
                    data = JSON.parse(data);
                    if (data !== null) {
                        unique_id_str = data.unique_filename;
                    }
                },
                async: false
            });
            return unique_id_str;
        }

        function storetemp(filename) {
            $.post('/s3_uploader/save_temp_files.php', {
                    filename: filename
                })
                .done(function(data) {});
        }
    </script>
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
    <!-- REQUIRED JS SCRIPTS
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
                                </script> -->
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".select2").select2({
                placeholder: "Choose Loan or Search by Borrower Name"


            });

        });
    </script>
    <script>
        $(function() {
            $('.date_select').datepick({

                defaultDate: new Date(),
                showTrigger: '#calImg',
                yearRange: 'c-20:c+20',
                showTrigger: '#calImg',

                dateFormat: 'dd/mm/yyyy',
                minDate: '01/01/1980'
            });
        });
    </script>
    <script type="text/javascript">
        $('#form').on('submit', function(e) {

            $('.submit-button').prop('disabled', true);
            $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
            return true;
        });
    </script>

    <script>
        function calculatePurchasePrice() {
            const faceValue = parseFloat($('#inputFaceValue').val().replace(/,/g, '')) || 0;
            const discountRate = parseFloat($('#inputDiscountRate').val().replace(/,/g, '')) || 0;
            const tenorMonths = parseFloat($('#inputTenorDays').val().replace(/,/g, '')) || 0;

            if (faceValue > 0 && discountRate > 0 && tenorMonths > 0) {
                // Calculate discount amount: Future Value * Discount Rate * (Days / 365)
                const discountAmount = (faceValue * discountRate * tenorMonths) / (365 * 100);
                const purchasePrice = faceValue - discountAmount;

                // Format and display
                const formatter = new Intl.NumberFormat('en', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                $('#inputPurchasePrice').val(formatter.format(purchasePrice));
            }
        }

        $(document).ready(function() {
            $('#inputFaceValue, #inputDiscountRate, #inputTenorDays').on('keyup change paste', function() {
                calculatePurchasePrice();
            });

            // Calculate on page load if editing
            calculatePurchasePrice();
        });
    </script>
@endpush
