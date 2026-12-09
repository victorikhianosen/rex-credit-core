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
        <h1>Mifos Transaction Migration — Upload from CSV</h1>
    </section>

    <!-- Main content -->
    <section class="content"><small><a href="/admin/index">Back to Admin</a></small>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><b>Step 1: Upload File</b></h3>
            </div>
            <div class="box-body">
                <p>Backfills transaction history for savings accounts already created by the Mifos borrower+savings migration. This is a transaction-log/audit backfill only — it does not recompute or touch account balances.</p>

                <div class="alert alert-warning" role="alert">The savings account must already exist — matched by <b>account_no</b> against the account's account number. Rows with no matching account are recorded as an error and nothing is created for them.</div>
                <div class="alert alert-info" role="alert">Rows whose <b>payment_rsp_code</b> is not exactly <b>000</b> are skipped entirely — no transaction is created for them.</div>

                <div class="well">
                    <h4 class="text-bold">Columns used from your file:</h4>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold"><u>Column</u></div>
                            <div class="col-sm-7 text-bold"><u>Used for</u></div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">account_no</div>
                            <div class="col-sm-7">Matches the existing savings account. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">tran_ref_no</div>
                            <div class="col-sm-7">Stored as the transaction's reference — also the dedup key on re-upload. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">tran_date</div>
                            <div class="col-sm-7">Transaction date/time. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">amount</div>
                            <div class="col-sm-7">Transaction amount. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">cr_dr</div>
                            <div class="col-sm-7"><b>C</b> = credit, <b>D</b> = debit. Determines which column (debit/credit) the amount lands in. Required — any other value is a row error.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">payment_rsp_code</div>
                            <div class="col-sm-7">Row is skipped unless this is exactly <b>000</b>. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">tran_desc</div>
                            <div class="col-sm-7">Transaction description.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">status</div>
                            <div class="col-sm-7">"Success" (any case) is normalized to "Successful"; any other value is stored as-is.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">card_no</div>
                            <div class="col-sm-7">Stored as a comment on the transaction, only if not empty.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">value_date, notes, created_date, geo_location, beneficiary_account, beneficiary_name, sender_name, sender_account, channel_type</div>
                            <div class="col-sm-7">Preserved as-is in the transaction's raw data field — none of these have a dedicated column (channel_type included: the app's own "channel" column has a fixed internal meaning unrelated to a bank channel type, so it's not used for this).</div>
                        </div>
                    </div>
                </div>
                <hr>

                <h4 class="text-bold">Tips:</h4>
                <ul>
                    <li><a class="btn btn-primary btn-sm" href="/sample_file_bulk_mifos_transaction_migration.csv" target="_blank">Download sample file</a></li>
                    <li>Re-uploading the same file is safe: transactions already migrated (matched by tran_ref_no) are skipped, not duplicated.</li>
                    <li>You can upload a maximum of 50,000 rows in 1 file.</li>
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
                    <button type="button" class="btn btn-default" onClick="parent.location='/admin/bulk_upload_mifos_transaction_migration_csv'">Reset</button>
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
