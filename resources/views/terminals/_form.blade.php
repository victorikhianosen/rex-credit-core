@if ($errors->any())
<div class="alert alert-danger">
    <ul style="margin-bottom: 0;">
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif
<div class="box-body">
    <div class="row">
        <div class="col-sm-6">
            <div class="form-group">
                <label for="serial_no">Serial No</label>
                <input type="text" name="serial_no" id="serial_no" class="form-control" value="{{ old('serial_no', $terminal->serial_no ?? '') }}" required>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="terminal_id">Terminal ID</label>
                <input type="text" name="terminal_id" id="terminal_id" class="form-control" value="{{ old('terminal_id', $terminal->terminal_id ?? '') }}">
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="merchant_id">Merchant ID</label>
                <input type="text" name="merchant_id" id="merchant_id" class="form-control" value="{{ old('merchant_id', $terminal->merchant_id ?? '') }}">
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="terminal_model">Terminal Model</label>
                <input type="text" name="terminal_model" id="terminal_model" class="form-control" value="{{ old('terminal_model', $terminal->terminal_model ?? '') }}">
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="terminal_app_version">Terminal App Version</label>
                <input type="text" name="terminal_app_version" id="terminal_app_version" class="form-control" value="{{ old('terminal_app_version', $terminal->terminal_app_version ?? '') }}">
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="base_app_version">Base App Version</label>
                <input type="text" name="base_app_version" id="base_app_version" class="form-control" value="{{ old('base_app_version', $terminal->base_app_version ?? '') }}">
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status" class="form-control">
                    @php($currentStatus = old('status', $terminal->status ?? ''))
                    <option value="">-- Select status --</option>
                    <option value="Active" {{ $currentStatus === 'Active' ? 'selected' : '' }}>Active</option>
                    <option value="Pending" {{ $currentStatus === 'Pending' ? 'selected' : '' }}>Pending</option>
                    <option value="Inactive" {{ $currentStatus === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="webhook_url">Webhook URL</label>
                <input type="text" name="webhook_url" id="webhook_url" class="form-control" value="{{ old('webhook_url', $terminal->webhook_url ?? '') }}">
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="tipping_enabled">
                    <input type="checkbox" name="tipping_enabled" id="tipping_enabled" value="1"
                        {{ old('tipping_enabled', $terminal->tipping_enabled ?? false) ? 'checked' : '' }}>
                    Tipping Enabled
                </label>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="invoice_enabled">
                    <input type="checkbox" name="invoice_enabled" id="invoice_enabled" value="1"
                        {{ old('invoice_enabled', $terminal->invoice_enabled ?? false) ? 'checked' : '' }}>
                    Invoice Enabled
                </label>
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="geo_location">Geo Location</label>
                <input type="text" name="geo_location" id="geo_location" class="form-control" value="{{ old('geo_location', $terminal->geo_location ?? '') }}">
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="state">State</label>
                <input type="text" name="state" id="state" class="form-control" value="{{ old('state', $terminal->state ?? '') }}">
            </div>
        </div>
        <div class="col-sm-6">
            <div class="form-group">
                <label for="city">City</label>
                <input type="text" name="city" id="city" class="form-control" value="{{ old('city', $terminal->city ?? '') }}">
            </div>
        </div>
        <div class="col-sm-12">
            <div class="form-group">
                <label for="business_id">Assign to Business</label>
                <select name="business_id" id="business_id" class="form-control select-2" style="width: 100%;">
                    <option value="">-- Unassigned --</option>
                    @foreach($businesses as $business)
                    <option value="{{ $business->id }}" {{ (string) old('business_id', $terminal->business_id ?? '') === (string) $business->id ? 'selected' : '' }}>
                        {{ $business->business_name }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="checkbox">
                <label>
                    <input type="checkbox" name="{{ \App\Services\CautionFeeGate::CONFIRM_FIELD }}" value="1" {{ old(\App\Services\CautionFeeGate::CONFIRM_FIELD) ? 'checked' : '' }}>
                    Confirm caution fee
                </label>
                <p class="help-block">If this merchant's caution fee is still outstanding and funded, it is debited from their account (or, for a lock-mode fee, locked in it) when the terminal is assigned.</p>
            </div>
        </div>
    </div>
</div>
