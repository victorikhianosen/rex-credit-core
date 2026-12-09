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
            <h1>Edit Placement
                <!-- <small><a href="/support/solutions/articles/17000016003-add-expense" target="_blank">Help</a></small> -->
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-info">
                <div class="box-body">
                    <form action="{{ route('placement.update', $deposit->id) }}" method="POST" class="form-horizontal"
                        id="form" name="form">
                        @csrf
                        @method('PUT')

                        <input type="hidden" name="back_url" value="/placement/view">
                        <input type="hidden" name="add_placement" value="1">

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Required Fields:</div>
                        </div>

                        <input type="hidden" name="owner" id="inputInvestmentRecurringNo" value="bank" />

                        <!-- Business Selection -->
                        <div class="form-group" id="businessSection">
                            <label for="inputBankAccount" class="col-sm-3 control-label">Business</label>
                            <div class="col-sm-5">
                                <select class="form-control select2" name="owner_id" id="inputBankAccount">
                                    @foreach ($businesses as $id => $fullName)
                                        <option value="{{ $id }}"
                                            {{ old('owner_id', $deposit->owner_id ?? '') == $id ? 'selected' : '' }}>
                                            {{ $fullName }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputDepositProduct" class="col-sm-3 control-label">Placement Product</label>
                            <div class="col-sm-9">
                                <select class="form-control select2" name="fd_product_id" id="inputDepositProduct" required>
                                    @foreach ($fd_products as $id => $prd)
                                        <option value="{{ $prd->id }}"
                                            {{ old('fd_product_id', $deposit->fd_product_id ?? '') == $prd->id ? 'selected' : '' }}>
                                            {{ $prd->product_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputDepositAmount" class="col-sm-3 control-label">Deposit Amount</label>
                            <div class="col-sm-9">
                                <input type="text" name="amount" class="form-control numeral" id="inputDepositAmount"
                                    placeholder="Enter deposit amount" value="{{ old('amount', $deposit->amount) }}"
                                    required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputInterestRate" class="col-sm-3 control-label">Interest Rate (%)</label>
                            <div class="col-sm-9">
                                <input type="text" name="interest_rate" class="form-control numeral"
                                    id="inputInterestRate" placeholder="Enter interest rate"
                                    value="{{ old('interest_rate', $deposit->interest_rate) }}" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputDuration" class="col-sm-3 control-label">Duration in Days</label>
                            <div class="col-sm-9">
                                <input type="text" name="duration_days" class="form-control numeral" id="inputDuration"
                                    placeholder="Enter duration in days"
                                    value="{{ old('duration_days', $deposit->duration_days) }}" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputStartDate" class="col-sm-3 control-label">Start Date</label>
                            <div class="col-sm-9">
                                <input type="text" name="start_date" class="form-control date_select" id="inputStartDate"
                                    placeholder="dd/mm/yyyy"
                                    value="{{ old('start_date', \Carbon\Carbon::createFromFormat('Y-m-d', $deposit->start_date)->format('d/m/Y')) }}"
                                    required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputDepositDescription" class="col-sm-3 control-label">Description</label>
                            <div class="col-sm-9">
                                <textarea name="deposit_description" class="form-control" id="inputDepositDescription" required rows="3">{{ old('deposit_description', $deposit->deposit_description) }}</textarea>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputWithholdingTaxRate" class="col-sm-3 control-label">WHT Rate (%) at
                                Maturity</label>
                            <div class="col-sm-9">
                                <input type="text" name="withholding_tax_rate" class="form-control numeral"
                                    id="inputWithholdingTaxRate" placeholder="Enter WHT rate"
                                    value="{{ old('withholding_tax_rate', $deposit->withholding_tax_rate) }}" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputPenaltyRate" class="col-sm-3 control-label">Penalty Rate (%) for
                                Liquidation</label>
                            <div class="col-sm-9">
                                <input type="text" name="penalty_rate" class="form-control numeral"
                                    id="inputPenaltyRate" placeholder="Enter Penalty rate"
                                    value="{{ old('penalty_rate', $deposit->penalty_rate) }}" required>
                            </div>
                        </div>

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">GL Mapping:</div>
                        </div>

                        <!-- GL Accounts from Product Settings (Read-Only) -->
                        <div class="form-group">
                            <label class="col-sm-3 control-label">Interest Receivable GL</label>
                            <div class="col-sm-9">
                                <p class="form-control-static">{{ $glAccountNames['interest_receivable_gl'] ?? 'Not configured' }}</p>
                                <small>From Placement Product Settings.</small>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">Interest Income GL</label>
                            <div class="col-sm-9">
                                <p class="form-control-static">{{ $glAccountNames['interest_income_gl'] ?? 'Not configured' }}</p>
                                <small>From Placement Product Settings.</small>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">Withholding Tax GL</label>
                            <div class="col-sm-9">
                                <p class="form-control-static">{{ $glAccountNames['wht_gl'] ?? 'Not configured' }}</p>
                                <small>From Placement Product Settings.</small>
                            </div>
                        </div>

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Optional Fields:</div>
                        </div>

                        @php
                            $rollOverOptionValue = old('roll_over_option', $deposit->roll_over_option ?? '');
                            if (is_array($rollOverOptionValue)) {
                                $rollOverOptionValue = $rollOverOptionValue[0] ?? '';
                            }
                            $rollOverOptions = old('roll_over_option', $deposit->roll_over_option ?? []);
                            if (!is_array($rollOverOptions)) {
                                $rollOverOptions = [$rollOverOptions];
                            }
                        @endphp

                        <!-- Roll Over -->
                        <div class="form-group">
                            <label class="col-sm-3 control-label">No Roll Over</label>
                            <div class="col-sm-9">
                                <div class="checkbox">
                                    <label>
                                        <input type="radio" required name="roll_over_option" value="no_rollover"
                                            {{ $rollOverOptionValue === 'no_rollover' ? 'checked' : '' }}> Yes
                                    </label>
                                </div>
                                <small>If checked, the deposit will automatically roll over at maturity.</small>
                            </div>
                        </div>


                        <!-- Roll Over -->
                        <div class="form-group">
                            <label class="col-sm-3 control-label">Roll Over Principal Only</label>
                            <div class="col-sm-9">
                                <div class="checkbox">
                                    <label>
                                        <input type="radio" required name="roll_over_option" value="only_principal"
                                            {{ $rollOverOptionValue === 'only_principal' ? 'checked' : '' }}>
                                        Yes
                                    </label>
                                </div>
                                <small>If checked, the deposit will automatically roll over at maturity.</small>
                            </div>
                        </div>

                        <!-- Roll Over with Interest -->
                        <div class="form-group">
                            <label class="col-sm-3 control-label">Roll Over Principal with Interest</label>
                            <div class="col-sm-9">
                                <div class="checkbox">
                                    <label>
                                        <input type="radio" required name="roll_over_option"
                                            value="roll_over_with_interest"
                                            {{ $rollOverOptionValue === 'roll_over_with_interest' ? 'checked' : '' }}> Yes
                                    </label>
                                </div>
                                <small>If checked, both principal and accrued interest will roll over together.</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="col-sm-3 control-label">Interest Payment Type</label>
                            <div class="col-sm-9">
                                <select name="interest_payment_type" class="form-control" required>
                                    <option value="">Select Type</option>
                                    <option value="upfront"
                                        {{ old('interest_payment_type', $deposit->interest_payment_type) == 'upfront' ? 'selected' : '' }}>
                                        Upfront - Pay Interest at Booking</option>
                                    <option value="drop_interest_monthly"
                                        {{ old('interest_payment_type', $deposit->interest_payment_type) == 'drop_interest_monthly' ? 'selected' : '' }}>
                                        Drop Interest Monthly</option>
                                    <option value="end_of_contract"
                                        {{ old('interest_payment_type', $deposit->interest_payment_type) == 'end_of_contract' ? 'selected' : '' }}>
                                        End of Contract - Pay Interest at Maturity</option>
                                </select>
                                <small>Choose when interest should be paid to the customer.</small>
                            </div>
                        </div>

                        <!-- Has Lien -->
                        <div class="form-group">
                            <label class="col-sm-3 control-label">Has Lien?</label>
                            <div class="col-sm-9">
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="roll_over_option[]" value="has_lien"
                                            {{ in_array('has_lien', $rollOverOptions, true) ? 'checked' : '' }}> Yes
                                    </label>
                                </div>
                                <small>If checked, the deposit will be marked as liened and not withdrawable until
                                    cleared.</small>
                            </div>
                        </div>



                        <div class="box-footer">
                            <button type="button" class="btn btn-default"
                                onClick="parent.location='/placement/view'">Back</button>
                            <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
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
            $(".select2").select2({
                placeholder: "Choose or Search by Business Name"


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
@endpush
