@extends('layouts.admin')

@section('page-title')
{{__('Mifos KYC Backfill')}}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')
    <section class="content-header">
        <h1>Mifos KYC Backfill — Upload from CSV</h1>
    </section>

    <section class="content"><small><a href="/admin/index">Back to Admin</a></small>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><b>Step 1: Upload Both Files</b></h3>
            </div>
            <div class="box-body">
                <p>Fills in KYC fields (date of birth, BVN, NIN, address, city, state, LGA, gender, photo, name parts) that were left blank when the borrower was first created from the Mifos migration. Never creates a Borrower or Savings account, and <b>never overwrites a field that already has a value</b> — this only fills gaps.</p>

                <div class="alert alert-warning" role="alert">
                    This needs <b>two files</b>, because neither export alone carries a usable link back to the borrower:
                    <ul style="margin-bottom:0;">
                        <li>The <b>same account-owner file</b> used for the original Mifos migration (has <code>account_owner_id</code> and <code>account_no</code>).</li>
                        <li>The <b>staff/customer profile export</b> carrying the actual KYC data (has <code>username</code>, which matches <code>account_owner_id</code> in the other file).</li>
                    </ul>
                </div>
                <div class="alert alert-info" role="alert">A borrower is only ever touched if it's still marked as a migrated record that hasn't been through real KYC since — matched, in order, by account owner, then customer ID, then email, then phone. Rows that can't be matched, or that match more than one borrower, are skipped and listed in the completion email, never guessed at.</div>

                <div class="well">
                    <h4 class="text-bold">Columns used from your files:</h4>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold"><u>Column</u></div>
                            <div class="col-sm-7 text-bold"><u>Used for</u></div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">account_owner_id, account_no <small>(account-owner file)</small></div>
                            <div class="col-sm-7">Required. Matches to the borrower via <code>username</code> in the profile file.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">customer_id <small>(both files)</small></div>
                            <div class="col-sm-7">Secondary match, used only when account_owner_id / username is blank on both sides.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">username, email, mobile_no <small>(profile file)</small></div>
                            <div class="col-sm-7">Required. Email and phone are also used as fallback matches when the account-owner link is blank.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">firstname, lastname, middlename, city, state, lga, gender, address (or residential_address)</div>
                            <div class="col-sm-7">Filled in only if currently blank on the borrower.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">dob</div>
                            <div class="col-sm-7">Only accepted if it parses to a plausible age (16–100). Implausible values are left blank and flagged in the report instead of being written.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">bvn</div>
                            <div class="col-sm-7">Only accepted if it's exactly 11 digits.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">identity_type + identity_no</div>
                            <div class="col-sm-7">Used as NIN only when identity_type is exactly "NIN" and identity_no is 11 digits — on older rows this column pair actually holds a customer classification, not a document type, and is correctly ignored.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-4 text-right text-bold">photo_link</div>
                            <div class="col-sm-7">Only accepted if it's a full http(s) URL.</div>
                        </div>
                    </div>
                </div>
                <hr>

                <h4 class="text-bold">Tips:</h4>
                <ul>
                    <li><b>Run a preview first.</b> It computes and reports everything that would change without writing anything — review the skipped/flagged list in the email before applying for real.</li>
                    <li>Re-running is safe: once a field is filled, it's never touched again on a later run.</li>
                    <li>You can upload a maximum of 10,000 rows per file.</li>
                    <li>This always runs in the background — you'll get an email and in-app notification when it's done.</li>
                </ul>
            </div>

            <form class="form-horizontal" method="post" enctype="multipart/form-data" id="bulk_upload_form">
                @csrf()
                <div class="panel panel-default">
                    <div class="panel-body bg-gray text-bold">Upload your files:</div>
                </div>

                <div class="form-group">
                    <label for="owner_accounts_csv" class="col-sm-5 control-label">Account-Owner CSV (.csv)</label>
                    <div class="col-sm-7">
                        <input type="file" name="owner_accounts_csv" id="owner_accounts_csv" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="profile_csv" class="col-sm-5 control-label">Staff/Customer Profile CSV (.csv)</label>
                    <div class="col-sm-7">
                        <input type="file" name="profile_csv" id="profile_csv" required>
                    </div>
                </div>
                <div class="box-footer">
                    <button type="button" class="btn btn-default" onClick="parent.location='/admin/bulk_upload_mifos_kyc_backfill_csv'">Reset</button>
                    <button type="submit" name="mode" value="preview" class="btn btn-warning pull-right" style="margin-left:8px;" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait.">Preview (Dry Run)</button>
                    <button type="submit" name="mode" value="apply" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait." onclick="return confirm('This will WRITE changes to borrower KYC data. Have you already reviewed a preview run? Continue?');">Apply Changes</button>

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
