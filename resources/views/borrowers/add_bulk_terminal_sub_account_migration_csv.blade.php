@extends('layouts.admin')

@section('page-title')
{{__('Project Dashboard')}}
@endsection

@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
@endpush

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Terminal Savings Sub-Account Migration — Upload from CSV</h1>
    </section>

    <!-- Main content -->
    <section class="content"><small><a href="/admin/index">Back to Admin</a></small>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><b>Step 1: Upload File</b></h3>
            </div>
            <div class="box-body">
                <p>Imports legacy terminal/merchant data where the terminal may not exist in this system yet, and the sub-account number is a real, already-issued account number from the old system — reused exactly as given, never freshly generated. The export can contain any number of columns — only the ones below are read, everything else is ignored.</p>

                <div class="alert alert-warning" role="alert">The business's own savings account, matched by <b>account_no</b>, must already exist — rows with no matching savings account are recorded as an error and nothing is created for them.</div>
                <div class="alert alert-info" role="alert">The terminal, matched by <b>serial_no</b>, is created automatically if it doesn't already exist. If it does exist, its savings-account linkage is always updated to match this file — treat the file as authoritative.</div>
                <div class="alert alert-info" role="alert">A terminal that already has a savings sub-account is skipped, not treated as an error — safe to re-upload the same file. A <b>terminal_virtual_account_no</b> that's already claimed by another account anywhere in the system is recorded as an error, naming which table it collides with.</div>
                <div class="alert alert-info" role="alert">This does not change how the terminal's own regular POS transactions are posted — they keep landing on the business's shared savings account exactly as before. The sub-account only receives money sent directly to its own, separate account number.</div>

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
                            <div class="col-sm-7">Matches the business's existing savings account number. Required — must already exist.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">serial_no</div>
                            <div class="col-sm-7">The terminal's serial number. Required. Created if it doesn't exist yet.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">terminal_virtual_account_no</div>
                            <div class="col-sm-7">The sub-account's real account number, exactly as issued by the old system — used verbatim, never regenerated. The column is required, but the value may be <b>blank</b> for a terminal that had no sub-account of its own: it then gets a newly issued 9973 sub-account number. Rows with a number are always processed before blank ones.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">business_code</div>
                            <div class="col-sm-7">The business this terminal belongs to (the business_code used in the Business Applications upload). Optional — when blank, the parent account's business is used. Set it when one account owns more than one business.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">merchant_id</div>
                            <div class="col-sm-7">Stored on the terminal. Optional — only used when creating a new terminal.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">terminal_id</div>
                            <div class="col-sm-7">Stored on the terminal (a separate identifier field, not this system's own row id). Optional — only used when creating a new terminal.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">terminal_status</div>
                            <div class="col-sm-7">Stored on the terminal when it is created (defaults to "active"). <b>inactive</b> also creates the sub-account as inactive, so it keeps its number but receives no credits.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">merchant_name</div>
                            <div class="col-sm-7">Not stored on the terminal — used only to help build the sub-account's account name if <b>account_name</b> isn't given. Optional.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">account_name</div>
                            <div class="col-sm-7">Name shown on the sub-account. Optional — defaults to merchant_name (or the business name) plus the terminal's label.</div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-sm-3 text-right text-bold">label</div>
                            <div class="col-sm-7">Free-text label for the sub-account, e.g. "Front counter terminal". Optional — defaults to "Terminal &lt;serial_no&gt;".</div>
                        </div>
                        <br>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group">
                        <label for="csv_file">Choose CSV file</label>
                        <input type="file" name="csv_file" id="csv_file" class="form-control" accept=".csv,.txt" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Upload &amp; Import</button>
                </form>
            </div>
        </div>
    </section>
</div>
@endsection
