@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
@endsection


@push('page-script')
    <link type="text/css" rel="stylesheet" href="/css/jquery.pwstabs.css">
    <script src="/include/js/jquery.pwstabs.js"></script>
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
    <div class="wrapper">
        <div class="content-wrapper" style="min-height: 1252px;">
            <div class="container-fluid searchBar">
                <form id="searchForm">
                    <div class="input-group" style="width: 100%;">
                        <div class="input-group-btn">
                            <button type="button" class="btn btn-default dropdown-toggle" name="category" id="category"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" value="Borrowers">
                                Borrowers <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a href="#" class="category">Borrowers</a></li>
                                <li><a href="#" class="category">Loans</a></li>
                                <li><a href="#" class="category">Savings</a></li>
                                <li><a href="#" class="category">Investors</a></li>
                            </ul>
                        </div>
                        <div class="input-group-btn">
                            <button type="button" class="btn btn-default dropdown-toggle" name="search_options"
                                id="search_options" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                value="Branch #1">
                                Branch #1 <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a href="#" class="search_options">Branch #1</a></li>
                                <li><a href="#" class="search_options">All Branches</a></li>
                            </ul>
                        </div>
                        <input type="text" class="form-control" name="search" id="search" placeholder="Search">
                        <div class="input-group-btn">
                            <button type="submit" class="btn btn-default" id="searchSubmit"><i class="fa fa-search"
                                    aria-hidden="true"></i></button>
                        </div>
                    </div>
                </form>
                <div class="searchBarResults py-0 ps" id="searchBarResults">
                    <div class="list-group hidden" id="searchResults"></div>
                    <div class="ps__rail-x" style="left: 0px; bottom: 0px;">
                        <div class="ps__thumb-x" tabindex="0" style="left: 0px; width: 0px;"></div>
                    </div>
                    <div class="ps__rail-y" style="top: 0px; right: 0px;">
                        <div class="ps__thumb-y" tabindex="0" style="top: 0px; height: 0px;"></div>
                    </div>
                </div>
            </div>
            <script type="text/template" data-template="searchResultLineHeaderTemplate">
              <a href="#" class="list-group-item">Found ${count} results</a>
          </script>

            <script type="text/template" data-template="searchResultLineTemplate">
              <a href="${url}" class="list-group-item searchBarElement" onClick="searchOpenURL(event, '${url}'); return false;">
                  <i class="searchBarNewWindow fa fa-external-link" aria-hidden="true"></i>
                  <h4 class="list-group-item-heading">${title}</h4>
                  <p class="list-group-item-text">${description}</p>
              </a>
          </script>
            <!-- Content Header (Page header) -->
            <section class="content-header">
                <h1>Upload Inter Bank Transfer from CSV file</h1>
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
                                        var regExp = new RegExp(
                                            '(application/pdf|application/acrobat|applications/vnd.pdf|text/pdf|text/x-pdf|application/msword|application/x-msword|application/vnd.openxmlformats-officedocument.wordprocessingml.document|application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|text/csv|text/plain|application/csv|application/x-csv|text/comma-separated-values|application/zip|application/excel|application/ms-excel|application/vnd.ms-excel|application/vnd.msexcel|text/anytext|application/octet-stream|application/txt|image/png|image/jpeg|image/gif|application/zip|application/x-zip|application/octet-stream|application/x-zip-compressed|text/x-fortran)',
                                            'i');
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
                                        var regExp = new RegExp(
                                            '(text/csv|text/plain|application/csv|application/x-csv|text/comma-separated-values|application/excel|application/ms-excel|application/vnd.ms-excel|application/vnd.msexcel|text/anytext|application/octet-stream|application/txt|text/x-fortran|text/x-c|text/x-Algol68)',
                                            'i');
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
                        <p>If you have inter bank transfer data in an Excel or CSV file, you can import the data using this
                            page.</p>

                        <h3>How to convert Excel file to CSV</h3>

                        <ul>
                            <li>Open your excel file.</li>
                            <li>Click on <b>File</b> and <b>Save as</b>.</li>
                            <li>Select where you would like to save the file (like your desktop or a drive).<br>
                                <img src="/images/save_as_csv.jpg">
                            </li>
                            <li>In the <b>File Name</b> area, name your document.</li>
                            <li>In the <b>Save as Type</b> area, select <b>CSV(Comma Delimited)</b> from the pull down
                                menu.<br>
                                Besides CSV (comma delimited), there is CSV (Macintosh) and CSV (MS-DOS) formats available.
                                Do not save the file as these formats.<br>
                                <img src="/images/save_as_csv2.jpg">
                            </li>
                            <li>Click <b>Save</b>.</li>
                            <li>You may receive one or two warning about the formatting of .csv, click <b>yes</b>.</li>
                        </ul>
                        <hr>
                        <div class="well">
                            <h4 class="text-bold">Prepare your inter bank transfer file:</h4>
                            <div class="box-body">
                                <div class="row">
                                    <div class="col-sm-3 text-right text-bold text-red"><u>Required Columns</u></div>
                                    <div class="col-sm-7 text-bold"><u>Allowed Values</u></div>
                                    <div class="col-sm-3 text-right text-bold">Branch Id</div>
                                    <div class="col-sm-7"><a href="/admin/branch_ids"    target="_blank">Click here to see Branch Ids</a><br>Please note that you will
                                        only be able to upload records in the branches above to which you have access to.
                                        <br>
                                    </div>
                                    <div class="col-sm-3 text-right text-bold">From Bank Account</div>
                                    <div class="col-sm-7">
                                        @foreach ($banks as $bank)
                                            {{ $bank->bank_account_name }} <br>
                                        @endforeach
                                        <small>
                                            <a href="/accounting/bank_accounts/view_bank_accounts"
                                                target="_blank">Add/Edit Bank Accounts</a></small><br>
                                        <br>
                                    </div>
                                    <div class="col-sm-3 text-right text-bold">To Bank Account</div>
                                    <div class="col-sm-7">
                                        @foreach ($banks as $bank)
                                            {{ $bank->bank_account_name }} <br>
                                        @endforeach
                                        <small>
                                            <a href="/accounting/bank_accounts/view_bank_accounts"
                                                target="_blank">Add/Edit Bank Accounts</a></small><br>
                                        <br>
                                    </div>
                                    <div class="col-sm-3 text-right text-bold">Transfer Date</div>
                                    <div class="col-sm-7">dd/mm/yyyy<br>
                                        <br>
                                    </div>
                                    <div class="col-sm-3 text-right text-bold">Transfer Amount</div>
                                    <div class="col-sm-7">Numbers or Decimals only<br>
                                        <br>
                                    </div>
                                    <div class="col-sm-3 text-right text-bold text-yellow"><u>Optional Columns</u></div>
                                    <div class="col-sm-7 text-bold"><u>Allowed Values</u></div>
                                    <div class="col-sm-3 text-right text-bold">Description</div>
                                    <div class="col-sm-7">Any<br>
                                        <br>
                                    </div>
                                </div>
                            </div>
                            <hr>

                            <h4 class="text-bold">Tips:</h4>

                            <ul>
                                <li><a href="/sample_file_bulk_inter_bank_transfer.csv"
                                        target="_blank" class="btn btn-primary btn-sm">Download sample file</a></li>
                                <li>You can upload a maximum of 20000 entries in 1 file. If you have more entries, please
                                    split them into multiple files.</li>
                            </ul>


                        </div>
                        <form class="form-horizontal" method="post" enctype="multipart/form-data"
                            id="bulk_upload_form">
                            <input type="hidden" name="bulk_upload_step" value="2">
                            <div class="panel panel-default">
                                <div class="panel-body bg-gray text-bold">Upload your file:</div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-5 control-label">Columns Separated By (optional)</label>
                                <div class="col-sm-6">
                                    <select class="form-control" name="bulk_upload_separator" id="inputSeparator">
                                        <option value="none"></option>
                                        <option value="comma">Comma,</option>
                                        <option value="semicolon">Semicolon;</option>
                                    </select>
                                    <small>Leave this empty so the system can auto detect. Only select this, if after
                                        uploading, you are seeing all the data in 1 column on Step 2.</small>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="csv_file" class="col-sm-5 control-label">Upload CSV File(.csv)</label>
                                <div class="col-sm-7">
                                    <input type="file" id="csv_file" name="upload_csv_file" required="">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="box-footer">
                        <button type="button" class="btn btn-default"
                            onclick="parent.location='/accounting/dea/inter_bank_transfers_csv'">Reset</button>
                        <button type="submit" class="btn btn-info pull-right"
                            data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait.">Go to Step 2</button>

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

                </div>
                <script>
                    $("#pre_loader").hide();
                </script>

            </section>
        </div>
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
@endpush
