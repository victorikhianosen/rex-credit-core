@extends('layouts.admin')

@section('page-title')
    {{ __('Add Placement') }}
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
            <h1>Add Placement
                <small>Place funds at an external bank</small>
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-info">
                <div class="box-body">
                    <form action="/placement/add" class="form-horizontal" method="post" enctype="multipart/form-data"
                        name="form" id="form">
                        @csrf()
                        <input type="hidden" name="back_url" value="/placement">
                        <input type="hidden" name="owner" value="bank" />

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Placement Details:</div>
                        </div>

                        <!-- External Bank Name -->
                        <div class="form-group">
                            <label for="inputExternalBank" class="col-sm-3 control-label">External Bank Name</label>
                            <div class="col-sm-9">
                                <input type="text" name="external_bank_name" class="form-control" id="inputExternalBank"
                                    placeholder="Enter the name of the external bank"
                                    value="{{ old('external_bank_name') }}">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputDepositAmount" class="col-sm-3 control-label">Placement Amount</label>
                            <div class="col-sm-9">
                                <input type="text" name="amount" class="form-control numeral" id="inputDepositAmount"
                                    placeholder="Enter placement amount" value="{{ old('amount') }}" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputInterestRate" class="col-sm-3 control-label">Interest Rate (% p.a.)</label>
                            <div class="col-sm-9">
                                <input type="text" name="interest_rate" class="form-control numeral"
                                    id="inputInterestRate" placeholder="Enter annual interest rate"
                                    value="{{ old('interest_rate') }}" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputDurationDays" class="col-sm-3 control-label">Duration (Days)</label>
                            <div class="col-sm-9">
                                <input type="text" required name="duration_days" class="form-control numeral"
                                    id="inputDurationDays" placeholder="Enter duration in days"
                                    value="{{ old('duration_days') }}" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputStartDate" class="col-sm-3 control-label">Start Date</label>
                            <div class="col-sm-9">
                                <input type="text" name="start_date" class="form-control date_select" id="inputStartDate"
                                    placeholder="dd/mm/yyyy" value="{{ old('start_date') }}" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputDepositDescription" class="col-sm-3 control-label">Description</label>
                            <div class="col-sm-9">
                                <textarea name="deposit_description" class="form-control" id="inputDepositDescription" rows="3"
                                    placeholder="e.g. 90-day placement at First Bank">{{ old('deposit_description') }}</textarea>
                            </div>
                        </div>

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Interest & Tax Settings:</div>
                        </div>

                        <div class="form-group">
                            <label class="col-sm-3 control-label">Interest Payment Type</label>
                            <div class="col-sm-9">
                                <select name="interest_payment_type" class="form-control" required>
                                    <option value="">Select Type</option>
                                    <option value="upfront"
                                        {{ old('interest_payment_type') == 'upfront' ? 'selected' : '' }}>Upfront - Receive
                                        Interest at Booking</option>
                                    <option value="drop_interest_monthly"
                                        {{ old('interest_payment_type') == 'drop_interest_monthly' ? 'selected' : '' }}>
                                        Monthly - Receive Interest Monthly</option>
                                    <option value="end_of_contract"
                                        {{ old('interest_payment_type') == 'end_of_contract' ? 'selected' : '' }}>At
                                        Maturity - Receive Interest at End</option>
                                </select>
                                <small>When the external bank pays interest to the company.</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputWHTRate" class="col-sm-3 control-label">WHT Rate (%) Withheld by Bank</label>
                            <div class="col-sm-9">
                                <input type="text" name="withholding_tax_rate" class="form-control numeral"
                                    id="inputWHTRate" placeholder="e.g. 10"
                                    value="{{ old('withholding_tax_rate', '10') }}" required>
                                <small>Withholding tax deducted by the external bank on interest earned.</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputPenaltyRate" class="col-sm-3 control-label">Penalty Rate (%) for Early
                                Liquidation</label>
                            <div class="col-sm-9">
                                <input type="text" name="penalty_rate" class="form-control numeral"
                                    id="inputPenaltyRate" placeholder="e.g. 5" value="{{ old('penalty_rate', '0') }}"
                                    required>
                            </div>
                        </div>

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Roll Over Options:</div>
                        </div>

                        <div class="form-group">
                            <label class="col-sm-3 control-label">Roll Over Option</label>
                            <div class="col-sm-9">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="roll_over_option" value="no_rollover"
                                            {{ old('roll_over_option', 'no_rollover') == 'no_rollover' ? 'checked' : '' }}>
                                        No Roll Over — Principal and interest returned at maturity
                                    </label>
                                </div>
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="roll_over_option" value="only_principal"
                                            {{ old('roll_over_option') == 'only_principal' ? 'checked' : '' }}>
                                        Roll Over Principal Only — Interest paid out, principal re-invested
                                    </label>
                                </div>
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="roll_over_option" value="roll_over_with_interest"
                                            {{ old('roll_over_option') == 'roll_over_with_interest' ? 'checked' : '' }}>
                                        Roll Over Principal + Interest — Everything re-invested
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Accounting / GL Mapping:</div>
                        </div>

                        <!-- Placement GL -->
                        <div class="form-group">
                            <label for="inputPlacementGl" class="col-sm-3 control-label">Placement GL (Asset
                                Account)</label>
                            <div class="col-sm-9">
                                <select class="form-control select2" name="placement_gl" id="inputPlacementGl" required>
                                    <option value="">Select Placement GL</option>
                                    @foreach ($accounts as $account)
                                        <option value="{{ $account->id }}"
                                            {{ old('placement_gl') == $account->id ? 'selected' : '' }}>
                                            {{ $account->code ?? '' }} - {{ $account->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small>The GL account where the placement will be recorded as an asset.</small>
                            </div>
                        </div>

                        <!-- Bank GL -->
                        <div class="form-group">
                            <label for="inputBankGl" class="col-sm-3 control-label">Bank GL (Source of Funds)</label>
                            <div class="col-sm-9">
                                <select class="form-control select2" name="bank_gl" id="inputBankGl" required>
                                    <option value="">Select Bank GL</option>
                                    @foreach ($accounts as $account)
                                        <option value="{{ $account->id }}"
                                            {{ old('bank_gl') == $account->id ? 'selected' : '' }}>
                                            {{ $account->code ?? '' }} - {{ $account->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small>The bank account from which funds will be sent to the external bank.</small>
                            </div>
                        </div>

                        <!-- GL Accounts from Product Settings (Read-Only) -->
                        @if (isset($productGlMapping) && $productGlMapping)
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Interest Receivable GL</label>
                                <div class="col-sm-9">
                                    <p class="form-control-static">
                                        {{ $glAccountNames['interest_receivable_gl'] ?? 'Not configured' }}</p>
                                    <small>From Placement Product Settings.</small>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-3 control-label">Interest Income GL</label>
                                <div class="col-sm-9">
                                    <p class="form-control-static">
                                        {{ $glAccountNames['interest_income_gl'] ?? 'Not configured' }}</p>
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
                        @else
                            <div class="callout callout-warning">
                                <p><b>Warning:</b> No Placement Product has been configured. Please
                                    <a href="/savings/add_savings_product?p=placement">configure Placement Product
                                        Settings</a>
                                    with GL mappings before creating a placement.
                                </p>
                            </div>
                        @endif

                        <div class="box-footer">
                            <button type="button" class="btn btn-default"
                                onClick="parent.location='/placement'">Back</button>
                            <button type="submit" class="btn btn-info pull-right submit-button">Create Placement</button>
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
                placeholder: "Select Business for Placement"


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
