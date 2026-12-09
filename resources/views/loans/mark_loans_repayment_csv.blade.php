@extends('layouts.admin')

@section('page-title')
{{__('Project Dashboard')}}
@endsection

@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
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
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Mark Loan Repayment from CSV file</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <script type="text/javascript">
            $(document).ready(function() {
                if (window.FormData) {
                    $('#data_files').bind({
                        change: function() {
                            var input = document.getElementById('data_files');
                            files = input.files;

                            if (files.length > 40) {
                                alert('You can only upload max of 40 files');
                                $('#data_files').val("");
                                return false;
                            } else {
                                var regExp = new RegExp('(application/pdf|application/acrobat|applications/vnd.pdf|text/pdf|text/x-pdf|application/msword|application/x-msword|application/vnd.openxmlformats-officedocument.wordprocessingml.document|application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|text/csv|text/plain|application/csv|application/x-csv|text/comma-separated-values|application/zip|application/excel|application/ms-excel|application/vnd.ms-excel|application/vnd.msexcel|text/anytext|application/octet-stream|application/txt|image/png|image/jpeg|image/gif|application/zip|application/x-zip|application/octet-stream|application/x-zip-compressed|text/x-fortran)', 'i');
                                for (var i = 0; i < files.length; i++) {
                                    var file = files[i];
                                    var filesize = file.size;
                                    if (file.type != '') {
                                        var matcher = regExp.test(file.type);
                                        if (!matcher) {
                                            $.alert({
                                                title: "Error",
                                                content: "You can only upload text, word, pdf, image, zip, csv, or excel files.",
                                                type: "red"
                                            });
                                            $('#data_files').val("");
                                            return false;
                                        }
                                    }
                                    if (filesize > 30000000) {
                                        $.alert({
                                            title: "Error",
                                            content: "File must not be more than 30mb.",
                                            type: "red"
                                        });

                                        $('#data_files').val("");
                                        return false;
                                    }
                                }
                            }
                        }
                    });
                    $('#photo_file').bind({
                        change: function() {
                            var input = document.getElementById('photo_file');
                            files = input.files;

                            if (files.length > 1) {
                                $.alert({
                                    title: "Error",
                                    content: "You can only upload max of 1 file.",
                                    type: "red"
                                });
                                $('#photo_file').val("");
                                return false;
                            } else {
                                var regExp = new RegExp('(image/png|image/jpeg|image/gif)', 'i');
                                for (var i = 0; i < files.length; i++) {
                                    var file = files[i];
                                    var filesize = file.size;
                                    if (file.type != '') {
                                        var matcher = regExp.test(file.type);
                                        if (!matcher) {
                                            $.alert({
                                                title: "Error",
                                                content: "You can only upload png, jpeg, or gif files.",
                                                type: "red"
                                            });
                                            $('#photo_file').val("");
                                            return false;
                                        }
                                    }
                                    if (filesize > 30000000) {
                                        $.alert({
                                            title: "Error",
                                            content: "File must not be more than 30mb.",
                                            type: "red"
                                        });
                                        $('#photo_file').val("");
                                        return false;
                                    }
                                }
                            }
                        }
                    });
                    $('#csv_file').bind({
                        change: function() {
                            var input = document.getElementById('csv_file');
                            files = input.files;

                            if (files.length > 1) {
                                $.alert({
                                    title: "Error",
                                    content: "You can only upload max of 1 file.",
                                    type: "red"
                                });
                                $('#csv_file').val("");
                                return false;
                            } else {
                                var regExp = new RegExp('(text/csv|text/plain|application/csv|application/x-csv|text/comma-separated-values|application/excel|application/ms-excel|application/vnd.ms-excel|application/vnd.msexcel|text/anytext|application/octet-stream|application/txt|text/x-fortran|text/x-c|text/x-Algol68)', 'i');
                                for (var i = 0; i < files.length; i++) {
                                    var file = files[i];
                                    var matcher = regExp.test(file.type);
                                    if (file.type != '') {
                                        var filesize = file.size;
                                        if (!matcher) {
                                            $.alert({
                                                title: "Error",
                                                content: "You can only upload csv file.",
                                                type: "red"
                                            });
                                            $('#csv_file').val("");
                                            return false;
                                        }
                                    }
                                    if (filesize > 30000000) {
                                        $.alert({
                                            title: "Error",
                                            content: "File must not be more than 30mb.",
                                            type: "red"
                                        });
                                        $('#csv_file').val("");
                                        return false;
                                    }
                                }
                            }
                        }
                    });
                }
            });
        </script>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><b>Mark Repayments</b></h3>
            </div>
            <div class="box-body">
                <form class="form-horizontal" method="post" enctype="multipart/form-data" id="bulk_upload_form">
                    @csrf()
                    <input type="hidden" name="bulk_upload_step" value="2">
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Borrower Unique Number:</div>
                    </div>
                    <div class="form-group">
                        <label for="inputUniqueNumber" class="col-sm-5 control-label">Do you want to disburse the loans to customer accounts?</label>
                        <div class="col-sm-7">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="disburseloan" id="inputLoanNo" value="0" required> No

                                </label>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <label>
                                    <input type="radio" name="disburseloan" id="inputLoanYes" value="1" required> Yes
                                </label>
                            </div><br>
                            <u><b>No:</b></u><br>
                            If you select <b>No</b> above, a <b>Customers</b> accounts will not be credited with the loan amount.<br><br>
                            <u><b>Yes:</b></u><br>
                            If you select <b>Yes</b>, customer accounts will be credited with loan amount and fees deducted if applicable.
                        </div>
                    </div>
                    <div class="well">
                        <h4 class="text-bold">Maximum Fields Allowed in File:</h4>
                        If you select <b>No</b> above, you can upload a <u>maximum of 4,500 fields in 1 file</u>.<br><br>

                        If you select <b>Yes</b> above, you can upload <u>approximately 180,000 fields (maximum of 3,000 rows) in 1 file</u>.
                    </div>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Generate Repayment Schedule options:</div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-5 control-label">Do you want to generate schedule automatically? </label>
                        <div class="col-sm-7">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="generate_schedule" id="inputSaveOptionsNo" value="0" checked required> No

                                </label>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <label>
                                    <input type="radio" name="generate_schedule" id="inputSaveOptionsYes" value="1" required> Yes
                                </label>
                            </div><br>
                            If you select <b>Yes</b> above, the repayment schedule will generated automatically based on Disbursement Date and Maturity Date. If Next Repayment Date is present, that date will be used instead of disbursement date.<br><br>
                        </div>
                    </div>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Upload your file:</div>
                    </div>


                    <div class="form-group">
                        <label for="csv_file" class="col-sm-5 control-label">Upload CSV File(.csv)</label>
                        <div class="col-sm-7">
                            <input type="file" id="csv_file" name="csv_file" required>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="button" class="btn btn-default" onClick="parent.location='/loans/add_bulk_loans_csv'">Reset</button>
                        <button type="submit" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait.">Go to Step 2</button>

                        <script type="text/javascript">
                            $('#bulk_upload_form').on('submit', function(e) {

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
                    </div><!-- /.box-footer -->
                </form>
            </div>
        </div>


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
    function enableDisableMethod() {
        var inputLoanInterestMethod = document.getElementById("inputLoanInterestMethod").value;
        if ((inputLoanInterestMethod == "flat_rate") || (inputLoanInterestMethod == "interest_only")) {
            document.getElementById("inputInterestTypeFixed").disabled = false;
        } else {
            document.getElementById("inputInterestTypeFixed").disabled = true;
            document.getElementById("inputInterestTypePercentage").checked = true;
        }
    }
    enableDisableMethod();
</script>
<script>
    $("#pre_loader").hide();
</script>
@endpush