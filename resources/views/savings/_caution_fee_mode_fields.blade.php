{{--
    Caution fee settlement mode — only shown while the form's Trigger is "Caution Fee".
    Expects: $fee (the SavingsProductFee being edited, or null when adding).
--}}
@php
    $cautionMode = old('caution_fee_mode', $fee->caution_fee_mode ?? \App\Models\SavingsProductFee::CAUTION_MODE_DEBIT);
    $isCautionTrigger = old('applies_to', $fee->applies_to ?? null) === \App\Models\SavingsProductFee::CAUTION_FEE_TRIGGER;
@endphp
<div class="caution-mode-fields" style="{{ $isCautionTrigger ? '' : 'display:none;' }} background:#f9fafb; border:1px solid #f3f4f6; border-radius:6px; padding:10px; margin-bottom:15px;">
    <div class="row">
        <div class="col-sm-6">
            <div class="form-group" style="margin-bottom:0;">
                <label style="font-size:12px; font-weight:600;">Caution Fee Settlement</label>
                <select name="caution_fee_mode" class="form-control input-sm">
                    <option value="{{ \App\Models\SavingsProductFee::CAUTION_MODE_DEBIT }}" {{ $cautionMode === \App\Models\SavingsProductFee::CAUTION_MODE_DEBIT ? 'selected' : '' }}>Debit (charge to income)</option>
                    <option value="{{ \App\Models\SavingsProductFee::CAUTION_MODE_LOCK }}" {{ $cautionMode === \App\Models\SavingsProductFee::CAUTION_MODE_LOCK ? 'selected' : '' }}>Lock in merchant's account</option>
                </select>
            </div>
        </div>
        <div class="col-sm-6 caution-lock-count" style="{{ $cautionMode === \App\Models\SavingsProductFee::CAUTION_MODE_LOCK ? '' : 'display:none;' }}">
            <div class="form-group" style="margin-bottom:0;">
                <label style="font-size:12px; font-weight:600;">Release after (transactions) <span style="color:red;">*</span></label>
                <input type="number" step="1" min="1" name="lock_release_txn_count" class="form-control input-sm"
                    placeholder="e.g. 5" value="{{ old('lock_release_txn_count', $fee->lock_release_txn_count ?? '') }}">
            </div>
        </div>
    </div>
    <span style="font-size:11px; color:#9ca3af;">
        <strong>Lock</strong>: the fee is not debited. It stays in the merchant's account, but they cannot withdraw below it until
        they have made the set number of transactions; then it is released to them. No income GL is needed.
        Switching back to Debit only affects terminals assigned afterwards — existing locks run to release.
    </span>
</div>

@once
<script>
document.addEventListener('change', function (e) {
    var form = e.target.form;
    if (!form || !form.querySelector('.caution-mode-fields')) return;

    if (e.target.name === 'applies_to') {
        form.querySelector('.caution-mode-fields').style.display =
            e.target.value === '{{ \App\Models\SavingsProductFee::CAUTION_FEE_TRIGGER }}' ? '' : 'none';
    }
    if (e.target.name === 'caution_fee_mode') {
        form.querySelector('.caution-lock-count').style.display =
            e.target.value === '{{ \App\Models\SavingsProductFee::CAUTION_MODE_LOCK }}' ? '' : 'none';
    }
});
</script>
@endonce
