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
@endpush

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Mifos Migration — Upload Borrowers + Savings from CSV</h1>
    </section>

    <!-- Main content -->
    <section class="content"><small><a href="/admin/index">Back to Admin</a></small>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><b>Step 1: Upload File</b></h3>
            </div>
            <div class="box-body">
                <p>Upload a Mifos customer/account export. One row creates a Borrower (if one doesn't already exist for that account number) and a linked Savings account together. The export can contain any number of columns — only the ones below are read, everything else is ignored.</p>

                <div class="alert alert-warning" role="alert">Rows whose <b>status</b> column is not exactly <b>ACTIVE</b> are skipped entirely — no Borrower or Savings record is created for them.</div>
                <div class="alert alert-info" role="alert">Requires all three fallback savings products — <b>"Rex Channels"</b> (individual), <b>"RexBiz"</b> (business), and <b>"Rex Merchants"</b> (merchant) — to already exist for your company. The upload will be rejected up front if any are missing.</div>

                <div class="well">
                    <h4 class="text-bold">Columns used from your file:</h4>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold"><u>Column</u></div>
                            <div class="col-sm-7 text-bold"><u>Used for</u></div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">account_name</div>
                            <div class="col-sm-7">Borrower name (split into first/last) and the Savings account name. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">account_no</div>
                            <div class="col-sm-7">Borrower unique number and Savings account number. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">status</div>
                            <div class="col-sm-7">Row is skipped unless this is exactly <b>ACTIVE</b>. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">bvn</div>
                            <div class="col-sm-7">Stored encrypted on the borrower record.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">national_id</div>
                            <div class="col-sm-7">Stored encrypted as the borrower's NIN.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">customer_category</div>
                            <div class="col-sm-7">Borrower customer type. Also the fallback Savings product when <b>savings_product</b> is blank or unknown: <b>individual</b> &rarr; Rex Channels, <b>business</b> &rarr; RexBiz, <b>merchant</b> &rarr; Rex Merchants (not case sensitive).</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">savings_product</div>
                            <div class="col-sm-7">Name of the Savings product to open the account on (e.g. <b>Rex Merchants</b>, not case sensitive). Must exist for your company with a savings control GL; otherwise the customer_category fallback is used and the report says so.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">customer_tier</div>
                            <div class="col-sm-7">Tier (1–7), set on the borrower's KYC tier and on each new savings account's account tier. Defaults to 1 if missing or out of range.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">email</div>
                            <div class="col-sm-7">Borrower email.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">mobile_no</div>
                            <div class="col-sm-7">Borrower phone.</div>
                        </div>
                    </div>
                </div>
                <hr>

                <h4 class="text-bold">Tips:</h4>
                <ul>
                    <li><a class="btn btn-primary btn-sm" href="/sample_file_bulk_mifos_migration.csv" target="_blank">Download sample file</a></li>
                    <li>Migrated borrowers are created with <b>kyc_status = is_migrated_user</b>, <b>status = active</b> and no PIN set — they'll go through the normal PIN-setup flow on first login.</li>
                    <li>Each account's live balance is read from SLS. If <b>availableBalance</b> and <b>currentBalance</b> differ, the balance is negative, or the lookup fails, the customer is skipped and listed in the report. Otherwise the balance is posted as an opening-balance transaction (Dr Migration GL 99999999 / Cr savings control GL).</li>
                    <li>Balance lookups take about 10–15 seconds per batch of 10 accounts, so large files take a while. Freeze the source accounts during the migration so the balances don't move.</li>
                    <li>A customer with several accounts gets <b>one borrower</b> with all their savings accounts. Accounts are grouped by BVN (or by email when BVN is missing); the first is created first and the rest attach to it in later passes. An account whose email matches an existing borrower with no conflicting BVN is attached to that borrower — the borrower record itself is never changed.</li>
                    <li>Re-uploading the same file is safe: accounts that already exist are skipped rather than duplicated, and new ones attach to the borrower that already owns the customer's other accounts.</li>
                    <li>You can upload a maximum of 10,000 rows in 1 file.</li>
                    <li>This always runs in the background — you'll get an email and in-app notification when it's done.</li>
                </ul>
            </div>

            <form class="form-horizontal" method="post" enctype="multipart/form-data" id="bulk_upload_form">
                @csrf()
                <div class="panel panel-default">
                    <div class="panel-body bg-gray text-bold">Upload your file:</div>
                </div>

                <div class="form-group">
                    <label for="csv_file" class="col-sm-5 control-label">Upload CSV File(.csv)</label>
                    <div class="col-sm-7">
                        <input type="file" name="csv_file" id="csv_file" required>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="button" class="btn btn-default" onClick="parent.location='/admin/bulk_upload_mifos_migration_csv'">Reset</button>
                    <button type="submit" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait.">Upload</button>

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
<script type="text/javascript">
    $(".numeric").numeric();
</script>
@endpush
