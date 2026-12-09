@extends('layouts.admin')

@section('page-title')
{{ __('Home Branch') }}
@endsection


@push('page-script')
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
<div class="content-wrapper">

    <section class="content-header">
        <h1>Add Bills Provider
            <!-- <small><a href="http://support.loandisk.com/support/solutions/articles/17000013626-add-savings-product" target="_blank">Help</a></small> -->
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-info">
            @if ($errors->any())
            <div class="alert alert-danger">
                <ul style="margin-bottom:0;">
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <form action="{{ !empty($provider?->id) ? url('/bill-providers/create/' . base64_encode((string) $provider->id)) : url('/bill-providers/create') }}"
                class="form-horizontal"
                method="post"
                enctype="multipart/form-data">
                @csrf

                <div class="box-body">
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Required Fields:</div>
                    </div>
                    <div class="form-group">

                        <label for="inputName" class="col-sm-3 control-label">Provider Name</label>
                        <div class="col-sm-8">
                            <input type="text" name="name" class="form-control" id="inputName"
                                placeholder="Enter Name"
                                value="{{ old('name', $provider->name ?? '') }}" required>
                            <small class="text-muted">One of: {{ implode(', ', array_keys((array) config('bills.capabilities', []))) }}</small>
                        </div>

                    </div>

                    <div class="form-group">

                        <label for="inputName" class="col-sm-3 control-label">Display Name</label>
                        <div class="col-sm-8">
                            <input type="text" name="display_name" class="form-control" id="inputName"
                                placeholder="Enter Name"
                                value="{{ old('display_name', $provider->display_name ?? '') }}" required>
                        </div>

                    </div>
                    <div class="form-group">
                        <label for="inputName" class="col-sm-3 control-label" style="padding-top:0">Bills Type</label>
                        <div class="col-sm-8">
                            <div class="checkbox">
                                @php
                                // Ensure $provider->type is always an array
                                $selectedTypes = old('type', is_array($provider->type) ? $provider->type : explode(',', $provider->type ?? ''));
                                $billTypes = ['airtime' => 'Airtime', 'data' => 'Data', 'cable' => 'Cable', 'electricity' => 'Electricity'];
                                @endphp

                                @foreach ($billTypes as $key => $label)
                                <label style="margin-right:20px;">
                                    <input type="checkbox" name="type[]" value="{{ $key }}"
                                        {{ in_array($key, $selectedTypes) ? 'checked' : '' }}>
                                    {{ $label }}
                                </label>
                                @endforeach
                            </div>
                            <small class="text-muted">For reference only — which provider vends each bill type is set on <a href="/bill-routing">Bill Routing</a>.</small>
                        </div>
                    </div>

                    <div class="form-group">

                        <label for="inputName" class="col-sm-3 control-label">Status</label>
                        <div class="col-sm-8">
                            <select name="status" class="form-control" id="inputName" required>
                                <option value="" disabled {{ old('status', $provider->status ?? '') == '' ? 'selected' : '' }}>
                                    Select
                                </option>
                                <option value="active" {{ old('status', $provider->status ?? '') == 'active' ? 'selected' : '' }}>
                                    Activate
                                </option>
                                <option value="inactive" {{ old('status', $provider->status ?? '') == 'inactive' ? 'selected' : '' }}>
                                    Deactivate
                                </option>
                            </select>
                        </div>

                    </div>


                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Optional Fields:</div>
                    </div>
                    <div class="form-group">
                        <label for="inputDuplicate" class="col-sm-3 control-label">Configuration</label>
                        <div class="col-sm-8">
                            <textarea name="configuration" style="width:100%;"
                                class="form-control">{{ old('configuration', $provider->configuration)}}</textarea>
                        </div>
                    </div>

                </div>

                <div class="form-group">
                    <label class="col-sm-3 control-label">Specify GL Mapping</label>
                    <div class="col-sm-8">
                        @php
                            $glFields = ['control_gl' => 'Provider GL (Credit)', 'income_gl' => 'Fee Income GL (Credit)'];
                            $billTypes = ['airtime' => 'Airtime', 'data' => 'Data', 'cable' => 'Cable', 'electricity' => 'Electricity'];
                            $savedFees = old('bill_type_fees', $mapping->bill_type_fees ?? []);
                        @endphp

                        @foreach ($glFields as $glField => $glLabel)
                        <div class="form-group">
                            <label for="{{ $glField }}">{{ $glLabel }}</label>
                            <select name="{{ $glField }}" id="{{ $glField }}" class="form-control select2-gl">
                                <option value="">Select GL Account</option>
                                @foreach($data['chartOfAccounts'] as $account)
                                @php
                                    $selectedVal = $glField === 'income_gl'
                                        ? old($glField, $mapping->interest_income_gl ?? '')
                                        : old($glField, $mapping->$glField ?? '');
                                @endphp
                                <option value="{{ $account->id }}" {{ $selectedVal == $account->id ? 'selected' : '' }}>
                                    {{ $account->code }} ({{ $account->name }})
                                </option>
                                @endforeach
                            </select>
                        </div>
                        @endforeach

                        {{-- Income mode --}}
                        <div class="form-group" style="margin-top:12px;">
                            <label for="income_mode">Income Mode</label>
                            <select name="income_mode" id="income_mode" class="form-control" required>
                                <option value="instant" {{ old('income_mode', $mapping->income_mode ?? 'instant') === 'instant' ? 'selected' : '' }}>
                                    Instant — fee posted at transaction time
                                </option>
                                <option value="deferred" {{ old('income_mode', $mapping->income_mode ?? '') === 'deferred' ? 'selected' : '' }}>
                                    Deferred — provider pays fee at month-end
                                </option>
                            </select>
                        </div>

                        {{-- Per-type fee amounts --}}
                        <div style="margin-top:16px;">
                            <label style="display:block;margin-bottom:8px;font-weight:600;">
                                Fee Amount per Bill Type
                                <small class="text-muted" style="font-weight:normal;">
                                    — the amount credited to Fee Income GL per transaction (leave 0 for no income split)
                                </small>
                            </label>
                            <table class="table table-condensed table-bordered" style="max-width:420px;">
                                <thead>
                                    <tr>
                                        <th>Bill Type</th>
                                        <th style="width:160px;">Fee Amount (₦)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($billTypes as $typeKey => $typeLabel)
                                    <tr>
                                        <td>{{ $typeLabel }}</td>
                                        <td>
                                            <input
                                                type="number"
                                                name="bill_type_fees[{{ $typeKey }}]"
                                                class="form-control input-sm positive decimal-2-places"
                                                step="0.01"
                                                min="0"
                                                placeholder="0.00"
                                                value="{{ old('bill_type_fees.'.$typeKey, $savedFees[$typeKey] ?? '0.00') }}"
                                            >
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <p class="text-muted" style="font-size:12px;margin-top:4px;">
                                Example: if a customer pays ₦100 for airtime and the provider earns ₦2,
                                set <strong>Airtime</strong> fee to <strong>2.00</strong>.
                                The Provider GL will be credited ₦98 and Fee Income GL credited ₦2.
                            </p>
                        </div>
                    </div>
                </div>

                <hr>


                <div class="box-footer">
                    <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
                    <button type="submit" class="btn btn-info pull-right">Submit</button>
                </div><!-- /.box-footer -->
            </form>
        </div>
        <script>
            $("#pre_loader").hide();
        </script>
    </section>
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
<script src="/include/js/add_provider.js"></script>

<script>
    $(document).ready(function() {
        // Initialize Select2 for the GL Accounts dropdowns
        $('.select2-gl').select2({
            placeholder: 'Select GL Account',
            allowClear: true,
            width: '100%',
            minimumResultsForSearch: 0, // Ensures all options are shown when opened
            matcher: function(params, data) {
                if ($.trim(params.term) === '') {
                    return data;
                }
                if (data.text.toLowerCase().includes(params.term.toLowerCase())) {
                    return data;
                }
                return null;
            }
        });

        // Initialize Select2 for the branches dropdown
        $(".branches_select").select2({
            placeholder: "Select a branch",
            allowClear: true
        });
    });
</script>
@endpush
