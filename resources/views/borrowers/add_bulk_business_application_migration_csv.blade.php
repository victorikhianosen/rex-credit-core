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
        <h1>Business Application Migration — Upload from CSV</h1>
    </section>

    <!-- Main content -->
    <section class="content"><small><a href="/admin/index">Back to Admin</a></small>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><b>Step 1: Upload File</b></h3>
            </div>
            <div class="box-body">
                <p>Attaches business details to an already-existing savings account. The export can contain any number of columns — only the ones below are read, everything else is ignored.</p>

                <div class="alert alert-warning" role="alert">The savings account must already exist — matched by <b>primary_account_no</b> against the account's account number. Rows with no matching savings account are recorded as an error and nothing is created for them. The matched savings account's <b>business_id</b> is set to the newly created business application, so a later terminal sub-account upload can link terminals to the right business.</div>
                <div class="alert alert-info" role="alert"><b>business_code</b> is stored on the business application record and will be used later to attach directors from a separate upload — keep it consistent between the two files.</div>

                <div class="well">
                    <h4 class="text-bold">Columns used from your file:</h4>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold"><u>Column</u></div>
                            <div class="col-sm-7 text-bold"><u>Used for</u></div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">primary_account_no</div>
                            <div class="col-sm-7">Matches the existing borrower's account number. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">business_name</div>
                            <div class="col-sm-7">Business application's name. Required.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">business_code</div>
                            <div class="col-sm-7">Stored as the record's serial number — the join key for a future director upload.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">business_type</div>
                            <div class="col-sm-7">Matched against: Not Registered, Business Name, Limited Liability, Cooperative. Unrecognized values are left blank.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">business_sector</div>
                            <div class="col-sm-7">Industry/sector.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">business_address, state, lga (or lag), country</div>
                            <div class="col-sm-7">Business address fields.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">business_reg_no</div>
                            <div class="col-sm-7">CAC registration number.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">business_tax_id</div>
                            <div class="col-sm-7">Tax ID.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">business_email, business_mobile_no, business_website</div>
                            <div class="col-sm-7">Business contact details.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">next_of_kin_first_name, next_of_kin_last_name, next_of_kin_relationship, next_of_kin_phone (+ optional email/address)</div>
                            <div class="col-sm-7">Creates a next-of-kin record for the borrower, only if all of first name, last name, relationship, and phone are present, and the borrower doesn't already have one.</div>
                        </div>
                    </div>
                </div>
                <hr>

                <h4 class="text-bold">Tips:</h4>
                <ul>
                    <li><a class="btn btn-primary btn-sm" href="/sample_file_bulk_business_application_migration.csv" target="_blank">Download sample file</a></li>
                    <li>Re-uploading the same file is safe: a business_code that already exists is not duplicated. Instead it is re-linked to the borrower who owns primary_account_no, its non-blank columns are updated, and that account becomes its business account. Rows where the account already belongs to another business, or the business already has a different business account, are skipped and reported.</li>
                    <li>New businesses are created with status <b>approved</b>; existing ones that are still <b>pending</b> are set to approved too (other statuses are left alone).</li>
                    <li>Each business_code may appear only once per file.</li>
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
                    <button type="button" class="btn btn-default" onClick="parent.location='/admin/bulk_upload_business_application_migration_csv'">Reset</button>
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
