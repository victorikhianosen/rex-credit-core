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
        <h1>Upload Loans from CSV file</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        @if(session('bulk_upload_result'))
        @php($bulkUploadResult = session('bulk_upload_result'))
        <div class="alert {{ !empty($bulkUploadResult['success']) ? 'alert-success' : 'alert-danger' }}">
            <h4 class="text-bold" style="margin-top:0;">Bulk Upload Summary</h4>
            <p style="margin-bottom:8px;">
                <strong>Inserted:</strong> {{ number_format((int) ($bulkUploadResult['inserted_count'] ?? 0)) }}<br>
                <strong>Processed:</strong> {{ number_format((int) ($bulkUploadResult['processed_count'] ?? 0)) }}
            </p>
            @if(!empty($bulkUploadResult['loan_account_numbers']) && is_array($bulkUploadResult['loan_account_numbers']))
            <p class="text-bold" style="margin-bottom:6px;">Loan Account Numbers</p>
            <div style="max-height:220px;overflow:auto;padding:10px;border:1px solid #ddd;">
                <code>{{ implode(', ', $bulkUploadResult['loan_account_numbers']) }}</code>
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
                <p>If you have loans data in an Excel or CSV file, you can import the data using this page.</p>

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
                <!-- <div class="well">
                    <h4 class="text-bold">Prepare your loans file:</h4>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold text-red"><u>Required Columns</u></div>
                            <div class="col-sm-7 text-bold"><u>Allowed Values</u></div>
                            <div class="col-sm-3 text-right text-bold">Borrower Unique Number</div>
                            <div class="col-sm-7">Unique Borrower Number. If you don't enter a borrower unique number, a Borrower column will be added in Step 2 so you can select the corresponding borrower for each loan. <Br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Loan Product</div>
                            <div class="col-sm-7">Business Loan<br>Loan@work<br>Micro Loan<br>Personal<br>Staff<br>Supplier Financing/ LPO/POF<br><small><a href="/admin/view_loan_products" target="_blank">Add/Edit Loan Products</a></small><br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Disbursed By</div>
                            <div class="col-sm-7">Cash<br>Cheque<br>Wire Transfer<br>Online Transfer<br><small><a href="/admin/view_loan_disbursed_by" target="_blank">Add/Edit Disbursed By</a></small><br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Principal Amount</div>
                            <div class="col-sm-7">Numbers or Decimals only<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Loan Release Date</div>
                            <div class="col-sm-7">dd/mm/yyyy<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Loan Interest</div>
                            <div class="col-sm-7">Numbers or Decimals only<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Loan Interest Period</div>
                            <div class="col-sm-7">Per Day<br>Per Week<br>Per Month<br>Per Year<br>Per Loan<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Loan Duration</div>
                            <div class="col-sm-7">Numbers only<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Loan Duration Period</div>
                            <div class="col-sm-7">Days<br>Weeks<br>Months<br>Years<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Repayment Cycle</div>
                            <div class="col-sm-7">Daily<br>Weekly<br>Biweekly<br>Monthly<br>Bimonthly<br>Quarterly<br>Every 4 Months<br>Semi-Annual<br>Every 9 Months<br>Yearly<br>Lump-Sum<br><small><a href="/admin/view_repayment_cycles" target="_blank">Add Repayment Cycle</a><br></small>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Number of Repayments</div>
                            <div class="col-sm-7">Numbers only<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold text-yellow"><u>Optional Columns</u></div>
                            <div class="col-sm-7 text-bold"><u>Allowed Values</u></div>
                            <div class="col-sm-3 text-right text-bold">Loan Unique Number</div>
                            <div class="col-sm-7">Unique Loan Number. If you don't enter a loan unique number, system will auto generate it<Br>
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
                            <div class="col-sm-3 text-right text-bold">Interest Start Date</div>
                            <div class="col-sm-7">dd/mm/yyyy<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">First Repayment Date</div>
                            <div class="col-sm-7">dd/mm/yyyy<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-xs-offset-3 col-sm-3 text-right text-bold">Calculate first repayment on pro-rata basis</div>
                            <div class="col-sm-6">Yes<br>No<br><i>(If you select <b>Yes</b>, then <b>First Repayment Date</b> must be not be empty above)</i><br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-xs-offset-4 col-sm-4 text-right text-bold">Adjust Fees in first repayment on pro-rata basis</div>
                            <div class="col-sm-4">Yes<br>No<br><i>(If you select <b>Yes</b>, then <b>First Repayment Date</b> and <b>Calculate first repayment on pro-rata basis</b> must be not be empty above)</i><br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-xs-offset-4 col-sm-4 text-right text-bold">Do not adjust remaining repayments</div>
                            <div class="col-sm-4">Yes<br>No<br><i>(If you select <b>Yes</b>, then <b>First Repayment Date</b> and <b>Calculate first repayment on pro-rata basis</b> must be not be empty above. Also the <b>Interest Method</b> dropdown on the bottom of the page must be Flat-Rate or Interest-Only.)</i><br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">First Repayment Amount</div>
                            <div class="col-sm-7">Numbers or Decimals only<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Last Repayment Amount</div>
                            <div class="col-sm-7">Numbers or Decimals only<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Override Maturity Date</div>
                            <div class="col-sm-7">dd/mm/yyyy<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Override Each Repayment Amount to</div>
                            <div class="col-sm-7">Numbers or Decimals only<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Calculate Interest in Each Repayment on Pro-Rata Basis?</div>
                            <div class="col-sm-7">No<br>Yes<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">How should Interest be charged in Loan Schedule?</div>
                            <div class="col-sm-7">Include interest normally as per Interest Method<br>Charge All Interest on the Released Date<br>Charge All Interest on the First Repayment<br>Charge All Interest on the Last Repayment<br>Do Not Charge Interest on the Last Repayment<br>Do Not Charge Interest on the First 1 Repayment<br>Do Not Charge Interest on the First 2 Repayments<br>Do Not Charge Interest on the First 3 Repayments<br>Do Not Charge Interest on the First 4 Repayments<br>Do Not Charge Interest on the First 5 Repayments<br>Do Not Charge Interest on the First 6 Repayments<br>Do Not Charge Interest on the First 7 Repayments<br>Do Not Charge Interest on the First 8 Repayments<br>Do Not Charge Interest on the First 9 Repayments<br>Do Not Charge Interest on the First 10 Repayments<br>Do Not Charge Interest on the First 11 Repayments<br>Do Not Charge Interest on the First 12 Repayments<br>Do Not Charge Interest on the First 13 Repayments<br>Do Not Charge Interest on the First 14 Repayments<br>Do Not Charge Interest on the First 15 Repayments<br>Do Not Charge Interest on the First 16 Repayments<br>Do Not Charge Interest on the First 17 Repayments<br>Do Not Charge Interest on the First 18 Repayments<br>Do Not Charge Interest on the First 19 Repayments<br>Do Not Charge Interest on the First 20 Repayments<br>Do Not Charge Interest on the First 21 Repayments<br>Do Not Charge Interest on the First 22 Repayments<br>Do Not Charge Interest on the First 23 Repayments<br>Do Not Charge Interest on the First 24 Repayments<br>Do Not Charge Interest on the First 25 Repayments<br>Do Not Charge Interest on the First 26 Repayments<br>Do Not Charge Interest on the First 27 Repayments<br>Do Not Charge Interest on the First 28 Repayments<br>Do Not Charge Interest on the First 29 Repayments<br>Do Not Charge Interest on the First 30 Repayments<br>Do Not Charge Interest on the First 31 Repayments<br>Do Not Charge Interest on the First 32 Repayments<br>Do Not Charge Interest on the First 33 Repayments<br>Do Not Charge Interest on the First 34 Repayments<br>Do Not Charge Interest on the First 35 Repayments<br>Do Not Charge Interest on the First 36 Repayments<br>Do Not Charge Interest on the First 37 Repayments<br>Do Not Charge Interest on the First 38 Repayments<br>Do Not Charge Interest on the First 39 Repayments<br>Do Not Charge Interest on the First 40 Repayments<br>Do Not Charge Interest on the First 41 Repayments<br>Do Not Charge Interest on the First 42 Repayments<br>Do Not Charge Interest on the First 43 Repayments<br>Do Not Charge Interest on the First 44 Repayments<br>Do Not Charge Interest on the First 45 Repayments<br>Do Not Charge Interest on the First 46 Repayments<br>Do Not Charge Interest on the First 47 Repayments<br>Do Not Charge Interest on the First 48 Repayments<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">How should Principal be charged in Loan Schedule?</div>
                            <div class="col-sm-7">Include principal normally as per Interest Method<br>Charge All Principal on the Released Date<br>Charge All Principal on the First Repayment<br>Charge All Principal on the Last Repayment<br>Do Not Charge Principal on the Last Repayment<br>Do Not Charge Principal on the First 1 Repayment<br>Do Not Charge Principal on the First 2 Repayments<br>Do Not Charge Principal on the First 3 Repayments<br>Do Not Charge Principal on the First 4 Repayments<br>Do Not Charge Principal on the First 5 Repayments<br>Do Not Charge Principal on the First 6 Repayments<br>Do Not Charge Principal on the First 7 Repayments<br>Do Not Charge Principal on the First 8 Repayments<br>Do Not Charge Principal on the First 9 Repayments<br>Do Not Charge Principal on the First 10 Repayments<br>Do Not Charge Principal on the First 11 Repayments<br>Do Not Charge Principal on the First 12 Repayments<br>Do Not Charge Principal on the First 13 Repayments<br>Do Not Charge Principal on the First 14 Repayments<br>Do Not Charge Principal on the First 15 Repayments<br>Do Not Charge Principal on the First 16 Repayments<br>Do Not Charge Principal on the First 17 Repayments<br>Do Not Charge Principal on the First 18 Repayments<br>Do Not Charge Principal on the First 19 Repayments<br>Do Not Charge Principal on the First 20 Repayments<br>Do Not Charge Principal on the First 21 Repayments<br>Do Not Charge Principal on the First 22 Repayments<br>Do Not Charge Principal on the First 23 Repayments<br>Do Not Charge Principal on the First 24 Repayments<br>Do Not Charge Principal on the First 25 Repayments<br>Do Not Charge Principal on the First 26 Repayments<br>Do Not Charge Principal on the First 27 Repayments<br>Do Not Charge Principal on the First 28 Repayments<br>Do Not Charge Principal on the First 29 Repayments<br>Do Not Charge Principal on the First 30 Repayments<br>Do Not Charge Principal on the First 31 Repayments<br>Do Not Charge Principal on the First 32 Repayments<br>Do Not Charge Principal on the First 33 Repayments<br>Do Not Charge Principal on the First 34 Repayments<br>Do Not Charge Principal on the First 35 Repayments<br>Do Not Charge Principal on the First 36 Repayments<br>Do Not Charge Principal on the First 37 Repayments<br>Do Not Charge Principal on the First 38 Repayments<br>Do Not Charge Principal on the First 39 Repayments<br>Do Not Charge Principal on the First 40 Repayments<br>Do Not Charge Principal on the First 41 Repayments<br>Do Not Charge Principal on the First 42 Repayments<br>Do Not Charge Principal on the First 43 Repayments<br>Do Not Charge Principal on the First 44 Repayments<br>Do Not Charge Principal on the First 45 Repayments<br>Do Not Charge Principal on the First 46 Repayments<br>Do Not Charge Principal on the First 47 Repayments<br>Do Not Charge Principal on the First 48 Repayments<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Balloon Repayment Amount</div>
                            <div class="col-sm-7">Numbers or Decimals only<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Move First Repayment Date if number of days from Loan Released Date is less than</div>
                            <div class="col-sm-7">Numbers only<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Round Up/Off Interest for all repayments in the loan schedule even if it exceeds total interest of loan.</div>
                            <div class="col-sm-7">No<br>Yes<br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold text-yellow"><u>Accounting</u></div>
                            <div class="col-sm-7 text-bold"><u>Allowed Values</u></div>
                            <div class="col-sm-3 text-right text-bold">Source of Funds for Principal Amount</div>
                            <div class="col-sm-7">Cash<br><small>
                                    <a href="/accounting/dea/bank_accounts/view_bank_accounts" target="_blank">Add/Edit Bank Accounts</a></small><br>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Branch</div>
                            <div class="col-sm-7">
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold text-yellow"><u>Loan Fees</u></div>
                            <div class="col-sm-7 text-bold"><u>Allowed Values</u></div>
                        </div>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Processing Fees</div>
                            <div class="col-sm-7">Numbers or Decimals only<br><br></div>
                        </div>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Processing Fees Schedule</div>
                            <div class="col-sm-7">Don't include in the loan schedule<br>Distribute Fee Evenly Among All Repayments<br>Charge Fee on the Released Date<br>Charge Fee on the First Repayment<br>Charge Fee on the Last Repayment<br>Charge Same Fee on All Repayments<br>
                                X<br>
                                <i>(Where <b>X</b> is a <u>number</u> and fee is distributed evenly among first <b>X</b> repayments. For example, if you want to distribute fee evenly among first 4 repayments, enter 4)</i><br>
                                <br>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Insurance Fees</div>
                            <div class="col-sm-7">Numbers or Decimals only<br><br></div>
                        </div>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Insurance Fees Schedule</div>
                            <div class="col-sm-7">Don't include in the loan schedule<br>Distribute Fee Evenly Among All Repayments<br>Charge Fee on the Released Date<br>Charge Fee on the First Repayment<br>Charge Fee on the Last Repayment<br>Charge Same Fee on All Repayments<br>
                                X<br>
                                <i>(Where <b>X</b> is a <u>number</u> and fee is distributed evenly among first <b>X</b> repayments. For example, if you want to distribute fee evenly among first 4 repayments, enter 4)</i><br>
                                <br>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Police loan Processing fees</div>
                            <div class="col-sm-7">Numbers or Decimals only<br><br></div>
                        </div>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Police loan Insurance fees</div>
                            <div class="col-sm-7">Numbers or Decimals only<br><br></div>
                        </div>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Loan@work Insurance Fees</div>
                            <div class="col-sm-7">Numbers or Decimals only<br><br></div>
                        </div>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Polices loan Transfer charges</div>
                            <div class="col-sm-7">Numbers or Decimals only<br><br></div>
                        </div>
                    </div>
                </div>
                <hr> -->

                <h4 class="text-bold">Tips:</h4>
                <ul>
                    <li><a class="btn btn-primary btn-sm" href="/sample_file_bulk_loans.csv" target="_blank">Download sample file</a></li>
                    <li>Please delete commas and currency symbols from amounts.</li>
                    <li>Dates must be in the <b>dd/mm/yyyy</b> format.</li>

                </ul>

                <div class="panel panel-default">
                    <div class="panel-body bg-gray text-bold">Select the options that apply to all loans in the file:</div>
                </div>
                <form class="form-horizontal" method="post" enctype="multipart/form-data" id="bulk_upload_form">
                    @csrf()
                    <input type="hidden" name="bulk_upload_step" value="2">
                    <div class="form-group">
                        <label for="inputLoanInterestMethod" class="col-sm-5 control-label">Interest Method</label>
                        <div class="col-sm-4">
                            <select class="form-control" name="loan_interest_method" id="inputLoanInterestMethod" required onChange="enableDisableMethod();">
                                <option value="flat_rate"> Flat Rate</option>
                                <option value="reducing_rate_equal_installments">Reducing Balance - Equal Installments</option>
                                <option value="reducing_rate_equal_principal">Reducing Balance - Equal Principal</option>
                                <option value="interest_only">Interest-Only</option>
                                <option value="compound_interest">Compound Interest</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputLoanInterestType" class="col-sm-5 control-label">Interest Type</label>
                        <div class="col-sm-4 text-bold">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="loan_interest_type" id="inputInterestTypePercentage" value="percentage" checked> I want Interest to be percentage % interest_type

                                </label>
                            </div>
                            <div class="radio">
                                <label>
                                    <input type="radio" name="loan_interest_type" id="inputInterestTypeFixed" value="fixed"> I want Interest to be a fixed amount Per Cycle
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputLoanDecimalPlaces" class="col-sm-5 control-label">Decimal Places</label>
                        <div class="col-sm-4">
                            <select class="form-control" name="loan_decimal_places" id="inputLoanDecimalPlaces">
                                <option value="round_off_to_two_decimal">Round Off to 2 Decimal Places</option>
                                <option value="round_off_to_integer">Round Off to Integer</option>
                                <option value="round_down_to_integer">Round Down to Integer</option>
                                <option value="round_up_to_integer">Round Up to Integer</option>
                                <option value="round_off_to_one_decimal">Round Off to 1 Decimal Place</option>
                                <option value="round_up_to_one_decimal">Round Up to 1 Decimal Place</option>
                                <option value="round_up_to_five">Round Off to Nearest 5</option>
                                <option value="round_up_to_ten">Round Up to Nearest 10</option>
                                <option value="round_off_to_hundred">Round Off to Nearest 100</option>
                            </select>
                        </div>
                    </div>

                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Migration Options</div>
                    </div>
                    <div class="form-group">
                        <label for="isMigration" class="col-sm-5 control-label">Is this migration?</label>
                        <div class="col-sm-4">
                            <select class="form-control" name="isMigration" id="isMigration" required>
                                <option value="0" selected>No</option>
                                <option value="1">Yes</option>
                            </select>
                        </div>
                    </div>
                    <input type="hidden" name="postJournals" id="postJournals" value="0">
                    <input type="hidden" name="disburseloan" id="disburseloan" value="1">
                    <input type="hidden" name="generate_schedule" id="generate_schedule" value="1">
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Upload your file:</div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-5 control-label">Tenure is in ?</label>
                        <div class="col-sm-6">
                            <select class="form-control" name="loan_duration_period" id="inputSeparator">
                                <option></option>
                                <option value="days">Days</option>
                                <option value="months">Months</option>
                                <option value="years">Years</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-5 control-label">Interest Rate is ?</label>
                        <div class="col-sm-6">
                            <select class="form-control" name="loan_interest_period" id="inputSeparator">
                                <option></option>
                                <option value="day">Per Day</option>
                                <option value="month">Per Month</option>
                                <option value="year">Per Annum</option>
                            </select>
                        </div>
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
    function syncMigrationOptions() {
        var isMigration = document.getElementById('isMigration');
        if (!isMigration) {
            return;
        }
        var isYes = isMigration.value === '1';
        document.getElementById('postJournals').value = isYes ? '1' : '0';
        document.getElementById('disburseloan').value = isYes ? '0' : '1';
        document.getElementById('generate_schedule').value = '1';
    }

    document.addEventListener('change', function(e) {
        if (e.target && e.target.id === 'isMigration') {
            syncMigrationOptions();
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        syncMigrationOptions();
    });
</script>
<script>
    $("#pre_loader").hide();
</script>
@endpush
