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
        <h1>Target Savings Migration — Upload from CSV</h1>
    </section>

    <!-- Main content -->
    <section class="content"><small><a href="/admin/index">Back to Admin</a></small>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><b>Step 1: Upload File</b></h3>
            </div>
            <div class="box-body">
                <p>Migrates ACTIVE target-savings plans only — Terminated, Completed, Withdrawn, and Archived rows are skipped (not treated as errors). The export can contain any number of columns — only the ones below are read, everything else is ignored.</p>

                <div class="alert alert-warning" role="alert">The customer's savings account must already exist — matched by <b>source_account</b> against that account's account number. Rows with no matching savings account are recorded as an error and nothing is created for them.</div>
                <div class="alert alert-info" role="alert">Interest already accrued in Mifos (<b>interest_accrued</b>) is imported as-is as the opening accrued balance — it is not recomputed — and dated on <b>last_accrued_interest</b>, the day Mifos last accrued the plan. From the next day, the normal daily interest job continues accruing automatically.</div>

                <div class="well">
                    <h4 class="text-bold">Columns used from your file:</h4>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold"><u>Column</u></div>
                            <div class="col-sm-7 text-bold"><u>Used for</u></div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">source_account</div>
                            <div class="col-sm-7">Matches the customer's existing savings account number. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">plan_name</div>
                            <div class="col-sm-7">Plan description. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">status</div>
                            <div class="col-sm-7">Only "Active" rows are migrated. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">total_amount</div>
                            <div class="col-sm-7">Current plan balance — becomes the migrated plan's principal.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">interest_rate</div>
                            <div class="col-sm-7">Preserved as this plan's own accrual rate going forward.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">interest_accrued</div>
                            <div class="col-sm-7">Imported as the opening accrued-interest balance.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">last_accrued_interest</div>
                            <div class="col-sm-7">Date Mifos last accrued interest up to (e.g. 9/27/2026). The opening accrual is dated on it and daily accrual resumes the day after. If blank, the business date is used.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">created_date</div>
                            <div class="col-sm-7">Plan start date.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">maturity_date</div>
                            <div class="col-sm-7">Plan maturity date.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">account_no</div>
                            <div class="col-sm-7">Stored as the migrated plan's own account number — also the re-upload dedup key.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">target_amount, initial_amount, recurring_amount, frequency, auto_save, next_saving_date, funding_source_type, funding_source_id, withholding_tax, penalty_fee, amount_paid_out</div>
                            <div class="col-sm-7">Stored for reference only — informational, no automated recurring debit runs on these yet.</div>
                        </div>
                    </div>
                </div>
                <hr>

                <h4 class="text-bold">Tips:</h4>
                <ul>
                    <li><a class="btn btn-primary btn-sm" href="/sample_file_bulk_target_savings_migration.csv" target="_blank">Download sample file</a></li>
                    <li>Re-uploading the same file is safe: plans already migrated (matched by account_no, or by plan name + start date when account_no is absent) are skipped, not duplicated.</li>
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
                    <button type="button" class="btn btn-default" onClick="parent.location='/admin/bulk_upload_target_savings_migration_csv'">Reset</button>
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
