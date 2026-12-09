@extends('layouts.admin')

@section('page-title')
{{__('Mifos Document Migration')}}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')
    <section class="content-header">
        <h1>Mifos Document Migration — Upload from CSV</h1>
    </section>

    <section class="content"><small><a href="/admin/index">Back to Admin</a></small>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><b>Step 1: Upload the Documents File</b></h3>
            </div>
            <div class="box-body">
                <p>Copies legacy KYC and business documents (and profile photos) from the old RexBank storage into this app, and attaches them to the borrowers and businesses the earlier Mifos steps created. Never creates a borrower, account or business, and <b>never replaces a document or field that already has a value</b> — this only fills gaps.</p>

                <div class="alert alert-warning" role="alert">
                    Export the file with <code>database/mifos_exports/09_documents.sql</code>, and run this only after <b>borrowers + savings</b>, <b>KYC backfill</b> and <b>business applications</b> have been migrated.
                    Files are read using the <code>MIFOS_LEGACY_*</code> settings in <code>.env</code> — run a preview first: it checks every file can be reached.
                </div>
                <div class="alert alert-info" role="alert">A borrower is only ever touched if it's still marked as a migrated record that hasn't been through real KYC since. Documents are matched by the account they were uploaded against, then by the owner's other accounts. Rows that can't be matched are skipped and listed in the completion email, never guessed at.</div>

                <div class="well">
                    <h4 class="text-bold">Where each document goes:</h4>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold"><u>Legacy document</u></div>
                            <div class="col-sm-7 text-bold"><u>Becomes</u></div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">Profile photo (photo_link)</div>
                            <div class="col-sm-7">The borrower's photo, if blank.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">Passport Photo, Signature, NIN Slip</div>
                            <div class="col-sm-7">KYC document (photo / signature / nin_slip), and the borrower's passport photo / signature / NIN slip image if blank.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">Identification document, international passport, driver's license, voter's card</div>
                            <div class="col-sm-7">KYC document "valid_id" (the original type is kept in the description).</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">Utility bill</div>
                            <div class="col-sm-7">The borrower's utility bill, and also the business's when the account is a business's parent account.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">CAC certificate, application for registration, MEMART, forms CO2 / CO7, board resolution, constitution, status report, business logo</div>
                            <div class="col-sm-7">The business's document — only when the account is the parent account of a migrated business. The logo also fills the business logo if blank.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">Others / blank type</div>
                            <div class="col-sm-7">Skipped and listed in the report.</div>
                        </div>
                    </div>
                </div>
                <hr>

                <h4 class="text-bold">Tips:</h4>
                <ul>
                    <li><b>Run a preview first.</b> It reports everything that would be copied, and every file that can't be reached, without writing anything.</li>
                    <li>Approved legacy documents arrive as verified, rejected ones as rejected; when the same document was uploaded several times, only the best (approved, then newest) copy is kept.</li>
                    <li>Re-running is safe: a document that is already there is never copied again.</li>
                    <li>Documents stored only inside the legacy database are migrated separately with <code>php artisan mifos:migrate-document-blobs &lt;your user id&gt;</code>.</li>
                    <li>You can upload a maximum of 10,000 rows per file.</li>
                    <li>This always runs in the background — you'll get an email and in-app notification when it's done.</li>
                </ul>
            </div>

            <form class="form-horizontal" method="post" enctype="multipart/form-data" id="bulk_upload_form">
                @csrf()
                <div class="panel panel-default">
                    <div class="panel-body bg-gray text-bold">Upload your file:</div>
                </div>

                <div class="form-group">
                    <label for="csv_file" class="col-sm-5 control-label">Documents CSV (.csv)</label>
                    <div class="col-sm-7">
                        <input type="file" name="csv_file" id="csv_file" required>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="button" class="btn btn-default" onClick="parent.location='/admin/bulk_upload_mifos_document_migration_csv'">Reset</button>
                    <button type="submit" name="mode" value="preview" class="btn btn-warning pull-right" style="margin-left:8px;" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait.">Preview (Dry Run)</button>
                    <button type="submit" name="mode" value="apply" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait." onclick="return confirm('This will COPY files and attach them to borrowers and businesses. Have you already reviewed a preview run? Continue?');">Apply Changes</button>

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
<script src="/include/js/confirm_dialog1.js"></script>
@endpush
