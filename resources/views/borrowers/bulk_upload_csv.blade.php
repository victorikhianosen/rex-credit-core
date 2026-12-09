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
        <h1>Upload Borrowers from CSV file</h1>
    </section>

    <!-- Main content -->
    <section class="content"><small><a href=" /admin/index">Back to Admin</a></small>
        @if(session('bulk_upload_result'))
        @php($bulkUploadResult = session('bulk_upload_result'))
        <div class="alert {{ !empty($bulkUploadResult['success']) ? 'alert-success' : 'alert-danger' }}">
            <h4 class="text-bold" style="margin-top:0;">Bulk Upload Summary</h4>
            <p style="margin-bottom:8px;">
                <strong>Inserted:</strong> {{ number_format((int) ($bulkUploadResult['success_count'] ?? 0)) }}<br>
                <strong>Error Rows:</strong> {{ number_format((int) ($bulkUploadResult['error_count'] ?? 0)) }}
            </p>
            @if(!empty($bulkUploadResult['unique_numbers']) && is_array($bulkUploadResult['unique_numbers']))
            <p class="text-bold" style="margin-bottom:6px;">Customer Unique Numbers</p>
            <div style="max-height:220px;overflow:auto;background:#fff;padding:10px;border:1px solid #ddd;">
                <code>{{ implode(', ', $bulkUploadResult['unique_numbers']) }}</code>
            </div>
            @endif
            @if(!empty($bulkUploadResult['errors']) && is_array($bulkUploadResult['errors']))
            <p class="text-bold" style="margin-top:10px;margin-bottom:6px;">Errors</p>
            <div style="max-height:260px;overflow:auto;padding:10px;border:1px solid #ddd;">
                <ul style="margin-bottom:0;">
                    @foreach($bulkUploadResult['errors'] as $bulkError)
                    <li>{{ $bulkError }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
        @endif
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
                <h3 class="box-title"><b>Step 1: Upload File</b></h3>
            </div>
            <div class="box-body">
                <p>If you have borrower data in an Excel or CSV file, you can import the data using this page.</p>

                <h3>How to convert Excel file to CSV</h3>

                <ul>
                    <li>Open your excel file.</li>
                    <li>Click on <b>File</b> and <b>Save as</b>.</li>
                    <li>Select where you would like to save the file (like your desktop or a drive).<br>
                        <img src="/images/save_as_csv.jpg">
                    </li>
                    <li>In the <b>File Name</b> area, name your document.</li>
                    <li>In the <b>Save as Type</b> area, select <b>CSV(Comma Delimited)</b> from the pull down menu.<br>
                        Besides CSV (comma delimited), there is CSV (Macintosh) and CSV (MS-DOS) formats available. Do not save the file as these formats.<br>
                        <img src="/images/save_as_csv2.jpg">
                    </li>
                    <li>Click <b>Save</b>.</li>
                    <li>You may receive one or two warning about the formatting of .csv, click <b>yes</b>.</li>
                </ul>
                <hr>
                <div class="well">
                    <h4 class="text-bold">Prepare your borrowers file:</h4>

                    <div class="box-body">
                        <div class="row">
                            <div class="alert alert-warning" role="alert">You must have <b>Account Name</b> <u>OR</u> <b>First Name</b> <u>OR</u> <b>Business Name</b> column in your borrowers file. Rest of the below columns are optional.</div>
                            <div class="col-sm-3 text-right text-bold text-red"><u>Columns</u></div>
                            <div class="col-sm-7 text-bold"><u>Allowed Values</u></div>
                        </div>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Country</div>
                            <div class="col-sm-7"><a href="/country_list.html" target="blank">Click here to see the allowed Country values.</a><br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Account Name</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">First Name</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Last Name</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Business Name</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Gender</div>
                            <div class="col-sm-7">Male<br>Female<br>Nonbinary<br>Other<br>Decline to state<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Title</div>
                            <div class="col-sm-7">Mr. <br>Mrs. <br>Miss <br>Ms. <br>Dr. <br>Prof. <br>Rev. <br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Mobile</div>
                            <div class="col-sm-7">Numbers only. Please delete the country code from the mobile if it's there.<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Email</div>
                            <div class="col-sm-7">Valid email only<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Unique Number</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Date of Birth</div>
                            <div class="col-sm-7">dd/mm/yyyy<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Address</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">City</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Province / State</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Zipcode</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Landline Phone</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Credit Score</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Working Status</div>
                            <div class="col-sm-7">Employee<br>Government Employee<br>Private Sector Employee<br>Owner<br>Student<br>Overseas Worker<br>Pensioner<br>Unemployed<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Description</div>
                            <div class="col-sm-7">Any<Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Account Officer</div>
                            <div class="col-sm-7">REXCREDIT LIMITED<br><small><a href="/admin/view_loan_officers" target="_blank">Add/Edit Loan Officers</a></small><br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold text-yellow"><u>Custom Field Columns</u></div>
                            <div class="col-sm-7 text-bold"><u>Allowed Values</u></div>
                        </div>
                        @if(count($customFields) > 0)
                        @foreach($customFields as $customField)
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">{{ $customField->field_name }}</div>
                            <div class="col-sm-7">{{ $customField->data_type }}<br>
                                <small>{{json_decode($customField->data_options)}}</small>
                            </div>
                        </div>
                        @endforeach
                        @endif


                    </div>
                </div>
                <hr>

                <h4 class="text-bold">Tips:</h4>

                <ul>
                    <li><a class="btn btn-primary btn-sm" href="/sample_file_bulk_borrowers.csv" target="_blank">Download sample file</a></li>
                    <li>Borrowers will be uploaded in <b>Sandbox</b> since you are currently logged into this branch.</li>
                    <li>It is advisable that you have a <b>Unique Number</b> column where you can put the unique number for each borrower. This will come in handy when you <a href="/loans/add_bulk_loans_csv" target="_blank"> bulk upload loans via csv</a>. You can use the borrower unique number to match borrowers with loans.</li>
                    <li>You can upload a maximum of 4,000 rows in 1 file. If you have more rows, please split them into multiple files.</li>
                </ul>
            </div>


            <form class="form-horizontal" method="post" enctype="multipart/form-data" id="bulk_upload_form">
                @csrf()
                <input type="hidden" name="bulk_upload_step" value="2">
                <div class="panel panel-default">
                    <div class="panel-body bg-gray text-bold">Upload your file:</div>
                </div>
                <div class="form-group">
                    <label class="col-sm-5 control-label">Is this migration?</label>
                    <div class="col-sm-6">
                        <select class="form-control" name="isMigration" id="isMigration" required>
                            <option value="1">Yes</option>
                            <option value="0" selected>No</option>
                        </select>
                        <small>Migration uses background queue and email feedback. Non-migration runs immediately and shows result on this page.</small>
                    </div>
                </div>
                <!-- <div class="form-group">
                    <label class="col-sm-5 control-label">Post Journal Entries?</label>
                    <div class="col-sm-6">
                        <select class="form-control" required name="post_journal" id="inputSeparator">
                            <option>Select</option>
                            <option value="no">No</option>
                            <option value="yes">Yes</option>
                        </select>
                        <small>No is mostly during migration while Yes for normal fixed deposit booking. </small>
                    </div>
                </div> -->

                <div class="form-group">
                    <label for="csv_file" class="col-sm-5 control-label">Upload CSV File(.csv)</label>
                    <div class="col-sm-7">
                        <input type="file" name="csv_file" id="csv_file" required>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="button" class="btn btn-default" onClick="parent.location='/admin/bulk_upload_csv'">Reset</button>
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

@endpush
