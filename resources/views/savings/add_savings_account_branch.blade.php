@extends('layouts.admin')

@section('page-title')
{{ __('Home Branch') }}
@endsection


@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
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
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Add Savings Account</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-info">
            <div class="box-body">
                <form action="/savings/add_savings_account_branch/post" class="form-horizontal" method="post"
                    enctype="multipart/form-data" name="form" id="form">
                    @csrf
                    <input type="hidden" name="savings_id" value="{{ $savings->id ?? '' }}">
                    <input type="hidden" name="add_savings" value="1">
                    <input type="hidden" name="left_menu_add_savings" value="1">

                    <div class="form-group">
                        <label class="col-sm-3 control-label">Account Type</label>
                        <div class="col-sm-6">
                            @php
                                $accountType = isset($savings) && !empty($savings->business_id) ? 'business' : 'individual';
                            @endphp
                            <label class="radio-inline">
                                <input type="radio" name="account_type" value="individual" {{ $accountType === 'individual' ? 'checked' : '' }}> Individual
                            </label>
                            <label class="radio-inline">
                                <input type="radio" name="account_type" value="business" {{ $accountType === 'business' ? 'checked' : '' }}> Business
                            </label>
                        </div>
                    </div>

                    <div class="form-group" id="borrowerGroup">
                        <label for="inputBorrowerId" class="col-sm-3 control-label">Borrower</label>
                        <div class="col-sm-6">
                            <select class="form-control select2" name="borrower_id" id="inputBorrowerId" style="width: 100%;">
                                <option value=""></option>
                                @foreach ($borrowers as $borrower)
                                <option {{ (isset($savings) && $savings->borrower_id == $borrower->id) ? 'selected' : '' }}
                                    value="{{ $borrower->id }}"
                                    data-name="{{ trim($borrower->first_name . ' ' . $borrower->last_name) }}">
                                    {{ $borrower->first_name . ' ' . $borrower->last_name }}{{ $borrower->unique_number ? ' (' . $borrower->unique_number . ')' : '' }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group" id="businessGroup">
                        <label for="inputBusinessId" class="col-sm-3 control-label">Business</label>
                        <div class="col-sm-6">
                            <select class="form-control select2" name="business_application_id" id="inputBusinessId" style="width: 100%;">
                                <option value=""></option>
                                @foreach ($businessApplications as $business)
                                <option
                                    value="{{ $business->id }}"
                                    data-borrower-id="{{ $business->borrower_id }}"
                                    {{ (isset($savings) && $savings->business_id == $business->id) ? 'selected' : '' }}>
                                    {{ $business->business_name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputSavingsProducts" class="col-sm-3 control-label">Savings Product</label>
                        <div class="col-sm-6">
                            <select class="form-control" name="savings_product_id" id="inputSavingsProducts" required>
                                <option value="">Select Savings Product</option>
                                @foreach ($products as $product)
                                <option value="{{ $product->id }}"
                                    {{ (isset($savings) && $savings->savings_product_id == $product->id) ? 'selected' : '' }}>
                                    {{ $product->product_name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <div class="pull-left" style="margin-top:5px">
                                <a href="/admin/view_savings_products" target="_blank">Add/Edit Savings Products</a>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputSavingsAccountNumber" class="col-sm-3 control-label">Savings Account #</label>
                        <div class="col-sm-6">
                            <input type="text" name="savings_account_number" class="form-control" id="inputSavingsAccountNumber"
                                required maxlength="10" pattern="\d{10}" title="Must be exactly 10 digits"
                                oninput="this.value = this.value.replace(/\D/g, '').slice(0, 10)"
                                value="{{ $savings->account_number ?? generateCustomerAccountNumber() }}">
                        </div>
                        <div class="col-sm-3">
                            <div class="pull-left" style="margin-top:5px">
                                <a href="#" id="get_account">Get NUBAN Account Number</a>
                            </div>
                        </div>
                    </div>

                    <script>
                        document.getElementById('get_account').addEventListener('click', function(e) {
                            e.preventDefault();

                            let borrowerId = document.getElementById('inputBorrowerId').value;

                            if (!borrowerId) {
                                alert('Borrower ID not found');
                                return;
                            }

                            fetch('/admin/get_account', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                                    },
                                    body: JSON.stringify({
                                        borrower_id: borrowerId
                                    })
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.account_number) {
                                        document.getElementById('inputSavingsAccountNumber').value = data.account_number;
                                    } else {
                                        alert('Failed to retrieve account number.');
                                    }
                                })
                                .catch(error => {
                                    console.error(error);
                                    alert('Error occurred while fetching account number.');
                                });
                        });
                    </script>

                    <script>
                        (function() {
                            function toggleAccountType() {
                                const accountType = document.querySelector('input[name="account_type"]:checked')?.value;
                                const borrowerGroup = document.getElementById('borrowerGroup');
                                const businessGroup = document.getElementById('businessGroup');

                                if (accountType === 'business') {
                                    borrowerGroup.style.display = 'none';
                                    businessGroup.style.display = 'block';
                                    const businessSelect = document.getElementById('inputBusinessId');
                                    const borrowerSelect = document.getElementById('inputBorrowerId');
                                    const borrowerId = businessSelect?.selectedOptions?.[0]?.getAttribute('data-borrower-id');
                                    if (borrowerId) {
                                        borrowerSelect.value = borrowerId;
                                    }
                                } else {
                                    borrowerGroup.style.display = 'block';
                                    businessGroup.style.display = 'none';
                                }
                            }

                            document.querySelectorAll('input[name="account_type"]').forEach(function(el) {
                                el.addEventListener('change', toggleAccountType);
                            });
                            document.getElementById('inputBusinessId')?.addEventListener('change', toggleAccountType);
                            toggleAccountType();
                        })();
                    </script>


                    <div class="form-group">
                        <label for="inputAccountName" class="col-sm-3 control-label">Account Name</label>
                        <div class="col-sm-6">
                            <input type="text" name="account_name" class="form-control" id="inputAccountName"
                                placeholder="Leave blank to auto-fill from borrower name"
                                value="{{ old('account_name', $savings->account_name ?? '') }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputOldAccountNumber" class="col-sm-3 control-label">
                            Old Account Number
                            <small class="text-muted">(optional)</small>
                        </label>
                        <div class="col-sm-6">
                            <input type="text" name="old_account_number" class="form-control" id="inputOldAccountNumber"
                                placeholder="Previous / migrated account number"
                                value="{{ old('old_account_number', $savings->old_account_number ?? '') }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inputTransDescription" class="col-sm-3 control-label">Description</label>
                        <div class="col-sm-9">
                            <textarea name="savings_description" class="form-control" id="inputTransDescription" rows="3">{{ $savings->savings_description ?? '' }}</textarea>
                        </div>
                    </div>

                    @if(isset($savings))
                    <div class="form-group">
                        <label for="inputAccountCotRate" class="col-sm-3 control-label">COT Rate (%)</label>
                        <div class="col-sm-6">
                            <input type="number" step="0.0001" min="0" name="cot_rate" class="form-control"
                                id="inputAccountCotRate"
                                placeholder="Leave blank to use product default"
                                value="{{ old('cot_rate', isset($savings->cot_rate) ? (string) $savings->cot_rate : '') }}">
                            <p class="help-block">Leave blank to inherit the product's COT rate. Set to <strong>0</strong> to disable COT for this account.</p>
                        </div>
                    </div>

                    @php
                        // Keep in sync with rexmobileapp's config/tier_limits.php / TierLimitService::DEFAULT_DAILY_LIMITS.
                        $tierDailyLimits = [1 => 20000, 2 => 100000, 3 => 1000000, 4 => 5000000, 5 => 10000000, 6 => 200000000, 7 => 500000000];
                        $currentAccountTier = old('account_tier', is_numeric($savings->account_tier ?? null) ? (int) $savings->account_tier : null);
                    @endphp
                    <div class="form-group">
                        <label for="inputAccountTier" class="col-sm-3 control-label">Account Tier</label>
                        <div class="col-sm-6">
                            <select class="form-control" name="account_tier" id="inputAccountTier">
                                <option value="">— unchanged —</option>
                                @foreach ($tierDailyLimits as $tierNum => $tierLimit)
                                <option value="{{ $tierNum }}" {{ (int) $currentAccountTier === $tierNum ? 'selected' : '' }}>
                                    Tier {{ $tierNum }} (₦{{ number_format($tierLimit) }}/day)
                                </option>
                                @endforeach
                            </select>
                            <p class="help-block">
                                This is normally advanced automatically as KYC/compliance requirements are completed
                                (<code>savings.account_tier</code> — this is what actually caps the customer's daily transaction
                                limit, separate from the borrower's KYC Tier badge). Only change this manually to correct an
                                account that's stuck below the borrower's real KYC tier. Leave on
                                <strong>— unchanged —</strong> to leave it alone.
                            </p>
                        </div>
                    </div>
                    @php
                        $currentStaffId = old('staff_id', $savings->staff_id ?? null);
                    @endphp
                    <div class="form-group">
                        <label for="inputRelationshipOfficer" class="col-sm-3 control-label">Relationship Officer</label>
                        <div class="col-sm-6">
                            <select class="form-control" name="staff_id" id="inputRelationshipOfficer">
                                <option value="">— unchanged —</option>
                                <option value="none" {{ $currentStaffId === null || $currentStaffId === 'none' ? 'selected' : '' }}>— none —</option>
                                @foreach ($staffMembers as $staffMember)
                                <option value="{{ $staffMember->id }}" {{ (string) $currentStaffId === (string) $staffMember->id ? 'selected' : '' }}>
                                    {{ $staffMember->first_name }} {{ $staffMember->last_name }}
                                </option>
                                @endforeach
                            </select>
                            <p class="help-block">The staff member shown as this account's Relationship Officer. Leave on <strong>— unchanged —</strong> to leave it alone, or pick <strong>— none —</strong> to unassign.</p>
                        </div>
                    </div>
                    @endif

                    <div class="box-footer">
                        <button type="button" class="btn btn-default" onClick="parent.location='/savings/view_savings_branch'">Back</button>
                        <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div><!-- /.content-wrapper -->
@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
{{-- <script>
        $('.delete_file').unbind().click(function(e) {
            e.preventDefault();
            var id_val = $(this).attr('id');
            $.confirm({
                title: 'Please Confirm',
                content: 'Do you want to delete?',
                type: 'green',
                buttons: {
                    confirm: function() {
                        var split_id = id_val.split("_");
                        var file_id = split_id[1];
                        $('#list_' + file_id).html(
                            '<i class="fa fa-spinner fa-spin"></i> Please wait..');
                        var delete_file = 1;
                        $.ajax({
                            url: '/uploads/index.php',
                            type: 'POST',
                            data: {
                                'file_id': file_id,
                                'delete_file': delete_file
                            },
                            success: function(response) {
                                if (response == 1) {
                                    $('#list_' + file_id).css('font-weight', 'bold');
                                    $('#list_' + file_id).text('File Deleted');
                                    return true;
                                }
                            }
                        });
                    },
                    cancel: function() {
                        return true;
                    }
                }
            });
        });
        $('.delete_file_form_error').unbind().click(function(e) {
            e.preventDefault();
            var id_val = $(this).attr('id');
            $.confirm({
                title: 'Please Confirm',
                content: 'Do you want to delete?',
                type: 'green',
                buttons: {
                    confirm: function() {
                        $('#divdeletefileerror_' + id_val).html(
                            '<i class="fa fa-spinner fa-spin"></i> Please wait..');
                        $.ajax({
                            url: '/s3_uploader/delete_file_form_error.php',
                            type: 'POST',
                            data: {
                                'file_id': id_val
                            },
                            success: function(response) {
                                if (response == 1) {
                                    $('#divdeletefileerror_' + id_val).css('font-weight',
                                        'bold');
                                    $('#divdeletefileerror_' + id_val).text(
                                        'File Deleted!');
                                    return true;
                                }
                            }
                        });
                    },
                    cancel: function() {
                        return true;
                    }
                }
            });
        });

        function makeid(filename) {
            var unique_id_str = '';
            jQuery.ajax({
                url: '/s3_uploader/generate_unique_id.php',
                type: 'post',
                data: {
                    filename: filename
                },
                success: function(data) {
                    data = JSON.parse(data);
                    if (data !== null) {
                        unique_id_str = data.unique_filename;
                    }
                },
                async: false
            });
            return unique_id_str;
        }

        function storetemp(filename) {
            $.post('/s3_uploader/save_temp_files.php', {
                    filename: filename
                })
                .done(function(data) {});
        }
    </script> --}}
<!-- <script src="/include/js/analytics_live.js"></script> -->
<!-- REQUIRED JS SCRIPTS -->
{{-- <script type="text/javascript">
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
    </script> --}}
<script>
    $(function() {
        $(".select2").select2({ placeholder: "Choose Borrower or Search by Name" });

        // Auto-fill account name from borrower selection
        function syncAccountName() {
            var $opt = $('#inputBorrowerId').find(':selected');
            var name = $opt.data('name') || '';
            var $field = $('#inputAccountName');
            // Only overwrite if the field is blank or was auto-filled previously
            if (name && !$field.data('user-edited')) {
                $field.val(name);
            }
        }

        $('#inputBorrowerId').on('change', syncAccountName);
        $('#inputAccountName').on('input', function() {
            $(this).data('user-edited', $(this).val() !== '');
        });

        // Run on load (handles edit mode where borrower is pre-selected)
        @if(!isset($savings) || empty($savings->account_name))
        syncAccountName();
        @endif
    });
</script>
{{-- <script type="text/javascript" src="/include/js/add_savings_account.js"></script> --}}
@endpush
