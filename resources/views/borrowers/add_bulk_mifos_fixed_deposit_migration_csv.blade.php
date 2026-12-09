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
        <h1>Mifos Fixed Deposit Migration — Upload from CSV</h1>
    </section>

    <!-- Main content -->
    <section class="content"><small><a href="/admin/index">Back to Admin</a></small>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><b>Step 1: Upload File</b></h3>
            </div>
            <div class="box-body">
                <p>Backfills fixed deposits from a Mifos term-deposit export. Rows whose Status is Paid, Completed, or Terminated are historical/closed and created as-is. Active and Waiting Approval rows are still live, so their interest accrued is recalculated after creation — the same backdated catch-up accrual the app already runs elsewhere — rather than trusting the CSV's own stale snapshot value.</p>

                <div class="alert alert-warning" role="alert">The customer's savings account must already exist — matched by <b>source_account</b> against the account's account number. Rows with no matching account are recorded as an error and nothing is created for them.</div>
                <div class="alert alert-info" role="alert">Requires exactly one <b>fixed_deposit</b> savings product to exist for your company (with a GL mapping configured) — the upload is rejected up front if there's none or more than one.</div>

                <div class="well">
                    <h4 class="text-bold">Columns used from your file:</h4>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold"><u>Column</u></div>
                            <div class="col-sm-7 text-bold"><u>Used for</u></div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">id</div>
                            <div class="col-sm-7">Used to build a unique deposit account number ("MIFOS-FD-{id}") — also the dedup key on re-upload. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">source_account</div>
                            <div class="col-sm-7">Matches the existing savings account that owns this deposit. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Status</div>
                            <div class="col-sm-7">Active, Waiting Approval, Paid, Completed, or Terminated. Required — any other value is a row error. Only Active/Waiting Approval trigger an interest recalculation.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">amount</div>
                            <div class="col-sm-7">Principal.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">Duration</div>
                            <div class="col-sm-7">Duration in days.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">created_date</div>
                            <div class="col-sm-7">Used as the deposit's start date. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">maturity_date</div>
                            <div class="col-sm-7">Maturity date. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">interest_rate</div>
                            <div class="col-sm-7">Annual interest rate. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">interest_type</div>
                            <div class="col-sm-7">Matched against end_of_tenure/upfront/monthly; unrecognized values default to end-of-contract.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">rollover</div>
                            <div class="col-sm-7">Matched against no-rollover / principal-only / principal-and-interest; unrecognized values default to no-rollover.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">withholding_tax, penalty_rate, expected_interest</div>
                            <div class="col-sm-7">Stored directly.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">interest_accrued</div>
                            <div class="col-sm-7">Used as the initial accrued-interest figure for closed deposits (Paid/Completed/Terminated). For Active/Waiting Approval, this is overwritten by a fresh calculation instead of trusted as-is.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">last_accrued_interest</div>
                            <div class="col-sm-7">Date Mifos last accrued interest up to (e.g. 9/27/2026). For Active/Waiting Approval deposits the fresh calculation stops at this date and daily accrual resumes the day after. If blank, it runs up to the business date.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">plan_name, funding_source_type, document_url, payment_stage, request_status, created_by</div>
                            <div class="col-sm-7">Folded into the deposit's description for traceability — none have a dedicated column.</div>
                        </div>
                    </div>
                </div>
                <hr>

                <h4 class="text-bold">Tips:</h4>
                <ul>
                    <li><a class="btn btn-primary btn-sm" href="/sample_file_bulk_mifos_fixed_deposit_migration.csv" target="_blank">Download sample file</a></li>
                    <li>Re-uploading the same file is safe: deposits already migrated (matched by the generated account number) are skipped, not duplicated.</li>
                    <li>You can upload a maximum of 20,000 rows in 1 file.</li>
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
                    <button type="button" class="btn btn-default" onClick="parent.location='/admin/bulk_upload_mifos_fixed_deposit_migration_csv'">Reset</button>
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
