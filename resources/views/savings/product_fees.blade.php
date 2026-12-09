@extends('layouts.admin')

@section('page-title')
    Transaction Fees — {{ $product->product_name }}
@endsection

@push('page-script')
<style>
    .fee-card { background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:16px; margin-bottom:10px; }
    .badge-active   { background:#dcfce7; color:#166534; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; }
    .badge-inactive { background:#fee2e2; color:#991b1b; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; }
    .section-title  { font-size:12px; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.05em; margin-bottom:12px; padding-bottom:6px; border-bottom:1px solid #f3f4f6; }
</style>
@endpush

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1 style="display:flex; justify-content:space-between; align-items:center;">
            <span>Transaction Fees &mdash; <strong>{{ $product->product_name }}</strong></span>
            <span>
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addFeeModal">
                    <i class="fa fa-plus"></i> Add New Fee
                </button>
                <a href="/savings/view_savings_product" class="btn btn-default btn-sm">
                    <i class="fa fa-arrow-left"></i> Back to Products
                </a>
            </span>
        </h1>
    </section>

    <section class="content">

        <div class="alert alert-info alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            Fees added here apply to every customer on this product. To give a specific customer a different fee (which overrides the product's fee for them), use <a href="{{ route('admin.pricing_plans.index') }}">Pricing Concession</a> instead.
        </div>

        @if(session('message'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('message') }}
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
            </div>
        @endif

        <div class="row">
            <div class="col-md-12">
                <div class="box box-info">
                    <div class="box-header with-border">
                        <h3 class="box-title">Configured Fees ({{ $fees->count() }})</h3>
                    </div>
                    <div class="box-body">
                        @if($fees->isEmpty())
                            <p style="color:#9ca3af; font-size:13px;">No fees configured for this product yet.</p>
                        @else
                        <table class="table table-condensed table-hover" style="font-size:13px;">
                            <thead>
                                <tr style="background:#f9fafb;">
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Value</th>
                                    <th>Cap (₦)</th>
                                    <th>Applies To</th>
                                    <th>Min / Max (₦)</th>
                                    <th>Income GL</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($fees as $fee)
                                <tr>
                                    <td><strong>{{ $fee->name }}</strong></td>
                                    <td>{{ ucfirst($fee->fee_type) }}</td>
                                    <td>
                                        @if($fee->fee_type === 'percentage')
                                            {{ $fee->fee_value }}%
                                        @else
                                            ₦{{ number_format($fee->fee_value, 2) }}
                                        @endif
                                    </td>
                                    <td style="font-size:11px; color:#6b7280;">
                                        @if($fee->fee_type === 'percentage' && $fee->cap_amount)
                                            ₦{{ number_format($fee->cap_amount, 2) }}
                                        @else
                                            <span style="color:#d1d5db;">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ str_replace('_', ' ', $fee->applies_to) }}
                                        @if($fee->isCautionLock())
                                            <br><span style="font-size:11px; color:#6b7280;">Lock · release after {{ $fee->lock_release_txn_count }} txns</span>
                                        @endif
                                    </td>
                                    <td style="font-size:11px; color:#6b7280;">
                                        @if($fee->min_transaction_amount || $fee->max_transaction_amount)
                                            {{ $fee->min_transaction_amount ? '₦'.number_format($fee->min_transaction_amount,0) : '—' }}
                                            /
                                            {{ $fee->max_transaction_amount ? '₦'.number_format($fee->max_transaction_amount,0) : '—' }}
                                        @else
                                            <span style="color:#d1d5db;">all amounts</span>
                                        @endif
                                    </td>
                                    <td style="font-size:11px; color:#6b7280;">
                                        {{ $fee->incomeGl?->name ?? '— (GL mapping default)' }}
                                    </td>
                                    <td>
                                        @if($fee->is_active)
                                            <span class="badge-active">Active</span>
                                        @else
                                            <span class="badge-inactive">Inactive</span>
                                        @endif
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <button type="button" class="btn btn-xs btn-default" data-toggle="modal" data-target="#editFeeModal{{ $fee->id }}">
                                            Edit
                                        </button>
                                        <form method="POST" action="/savings/product/fee/{{ $fee->id }}/toggle" style="display:inline;">
                                            @csrf
                                            <button type="submit" class="btn btn-xs {{ $fee->is_active ? 'btn-warning' : 'btn-success' }}"
                                                title="{{ $fee->is_active ? 'Deactivate' : 'Activate' }}">
                                                {{ $fee->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                        @canDelete <form method="POST" action="/savings/product/fee/{{ $fee->id }}/delete" style="display:inline;"
                                            onsubmit="return confirm('Delete fee \'{{ addslashes($fee->name) }}\'? This cannot be undone.');">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-danger">Delete</button>
                                        </form> @endcanDelete
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- ── Add New Fee modal ── --}}
<div class="modal fade" id="addFeeModal" tabindex="-1" role="dialog" aria-labelledby="addFeeModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form method="POST" action="/savings/product/{{ $product->id }}/fees">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="addFeeModalLabel">Add New Fee</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label style="font-size:12px; font-weight:600;">Fee Name <span style="color:red;">*</span></label>
                        <input type="text" name="name" class="form-control input-sm"
                            placeholder="e.g. Processing Fee, VAT, Stamp Duty"
                            value="{{ old('name') }}" required>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label style="font-size:12px; font-weight:600;">Fee Type <span style="color:red;">*</span></label>
                                <select name="fee_type" id="feeType_add" class="form-control input-sm" required onchange="updateValueLabel('add')">
                                    <option value="flat"       {{ old('fee_type') === 'flat'       ? 'selected' : '' }}>Flat (₦)</option>
                                    <option value="percentage" {{ old('fee_type') === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label id="valueLabel_add" style="font-size:12px; font-weight:600;">Amount (₦) <span style="color:red;">*</span></label>
                                <input type="number" step="0.01" min="0" name="fee_value" class="form-control input-sm"
                                    placeholder="0.00" value="{{ old('fee_value') }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" id="capAmountGroup_add" style="{{ old('fee_type') === 'percentage' ? '' : 'display:none;' }}">
                        <label style="font-size:12px; font-weight:600;">Capped at (₦) <span style="font-weight:400; color:#9ca3af;">optional</span></label>
                        <input type="number" step="0.01" min="0" name="cap_amount" class="form-control input-sm"
                            placeholder="Leave blank for no cap"
                            value="{{ old('cap_amount') }}">
                        <span style="font-size:11px; color:#9ca3af;">The computed percentage will not exceed this amount.</span>
                    </div>

                    <div class="form-group">
                        <label style="font-size:12px; font-weight:600;">Trigger</label>
                        <select name="applies_to" class="form-control input-sm">
                            <option value="outward_transfer" {{ old('applies_to', 'outward_transfer') === 'outward_transfer' ? 'selected' : '' }}>Outward Transfer</option>
                            <option value="inward_transfer" {{ old('applies_to') === 'inward_transfer' ? 'selected' : '' }}>Inward Transfer</option>
                            <option value="internal_transfer" {{ old('applies_to') === 'internal_transfer' ? 'selected' : '' }}>Internal Transfer</option>
                            <option value="card_purchase" {{ old('applies_to') === 'card_purchase' ? 'selected' : '' }}>Card Purchase</option>
                            <option value="{{ \App\Models\SavingsProductFee::CAUTION_FEE_TRIGGER }}" {{ old('applies_to') === \App\Models\SavingsProductFee::CAUTION_FEE_TRIGGER ? 'selected' : '' }}>Caution Fee</option>
                        </select>
                        <span style="font-size:11px; color:#9ca3af;">Caution Fee is not charged on transactions: it is settled once, when a terminal is assigned to the merchant. It must be a flat amount; in Debit mode it also needs an income GL account.</span>
                    </div>

                    @include('savings._caution_fee_mode_fields', ['fee' => null])

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label style="font-size:12px; font-weight:600;">Min Transfer Amount (₦)</label>
                                <input type="number" step="0.01" min="0" name="min_transaction_amount"
                                    class="form-control input-sm" placeholder="Leave blank for no minimum"
                                    value="{{ old('min_transaction_amount') }}">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label style="font-size:12px; font-weight:600;">Max Transfer Amount (₦)</label>
                                <input type="number" step="0.01" min="0" name="max_transaction_amount"
                                    class="form-control input-sm" placeholder="Leave blank for no maximum"
                                    value="{{ old('max_transaction_amount') }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="font-size:12px; font-weight:600;">Income GL Account</label>
                        <select name="income_gl_id" id="income_gl_id_add" class="form-control select-2" style="width:100%;">
                            <option value="">— Use product GL mapping default (fees_income_gl) —</option>
                            @foreach($chartOfAccounts as $coa)
                                <option value="{{ $coa->id }}" {{ old('income_gl_id') == $coa->id ? 'selected' : '' }}>
                                    {{ $coa->code ?? '' }} {{ $coa->name }}
                                </option>
                            @endforeach
                        </select>
                        <span style="font-size:11px; color:#9ca3af;">Leave blank to use the GL mapping's fees income account.</span>
                    </div>

                    <div class="form-group">
                        <label style="font-size:12px; font-weight:600;">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                            Active (fee will be charged immediately)
                        </label>
                    </div>

                    <div style="font-size:12px; color:#6b7280; background:#f9fafb; border:1px solid #f3f4f6; border-radius:6px; padding:10px;">
                        <strong>How fees work:</strong><br>
                        Fees are charged automatically after a successful outward transfer.
                        If a customer's balance is insufficient for the fee, it is skipped and logged.
                        Multiple active fees are all applied per transfer.
                        <br><br>
                        <strong>Percentage</strong> fees are calculated on the transfer amount (e.g. 1.5% on ₦10,000 = ₦150).<br>
                        <strong>Flat</strong> fees deduct a fixed amount regardless of transfer size.<br>
                        <strong>Cap</strong> sets a maximum charge for percentage fees (e.g. 1.5% capped at ₦500 means a ₦50,000 transfer costs ₦500, not ₦750).<br>
                        <strong>Min / Max</strong> limits only apply the fee when the transfer amount falls within that range.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Add Fee</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ── Edit Fee modals (one per fee row) ── --}}
@foreach($fees as $fee)
<div class="modal fade" id="editFeeModal{{ $fee->id }}" tabindex="-1" role="dialog" aria-labelledby="editFeeModalLabel{{ $fee->id }}" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form method="POST" action="/savings/product/fee/{{ $fee->id }}/update">
            @csrf
            @method('PUT')
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="editFeeModalLabel{{ $fee->id }}">Edit Fee &mdash; {{ $fee->name }}</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label style="font-size:12px; font-weight:600;">Fee Name <span style="color:red;">*</span></label>
                        <input type="text" name="name" class="form-control input-sm"
                            value="{{ old('name', $fee->name) }}" required>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label style="font-size:12px; font-weight:600;">Fee Type <span style="color:red;">*</span></label>
                                <select name="fee_type" id="feeType_{{ $fee->id }}" class="form-control input-sm" required onchange="updateValueLabel('{{ $fee->id }}')">
                                    <option value="flat"       {{ old('fee_type', $fee->fee_type) === 'flat'       ? 'selected' : '' }}>Flat (₦)</option>
                                    <option value="percentage" {{ old('fee_type', $fee->fee_type) === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label id="valueLabel_{{ $fee->id }}" style="font-size:12px; font-weight:600;">
                                    {{ $fee->fee_type === 'percentage' ? 'Percentage (%)' : 'Amount (₦)' }} <span style="color:red;">*</span>
                                </label>
                                <input type="number" step="0.01" min="0" name="fee_value" class="form-control input-sm"
                                    value="{{ old('fee_value', $fee->fee_value) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" id="capAmountGroup_{{ $fee->id }}" style="{{ old('fee_type', $fee->fee_type) === 'percentage' ? '' : 'display:none;' }}">
                        <label style="font-size:12px; font-weight:600;">Capped at (₦) <span style="font-weight:400; color:#9ca3af;">optional</span></label>
                        <input type="number" step="0.01" min="0" name="cap_amount" class="form-control input-sm"
                            placeholder="Leave blank for no cap"
                            value="{{ old('cap_amount', $fee->cap_amount) }}">
                        <span style="font-size:11px; color:#9ca3af;">The computed percentage will not exceed this amount.</span>
                    </div>

                    <div class="form-group">
                        <label style="font-size:12px; font-weight:600;">Trigger</label>
                        <select name="applies_to" class="form-control input-sm">
                            <option value="outward_transfer" {{ old('applies_to', $fee->applies_to) === 'outward_transfer' ? 'selected' : '' }}>Outward Transfer</option>
                            <option value="inward_transfer" {{ old('applies_to', $fee->applies_to) === 'inward_transfer' ? 'selected' : '' }}>Inward Transfer</option>
                            <option value="internal_transfer" {{ old('applies_to', $fee->applies_to) === 'internal_transfer' ? 'selected' : '' }}>Internal Transfer</option>
                            <option value="card_purchase" {{ old('applies_to', $fee->applies_to) === 'card_purchase' ? 'selected' : '' }}>Card Purchase</option>
                            <option value="{{ \App\Models\SavingsProductFee::CAUTION_FEE_TRIGGER }}" {{ old('applies_to', $fee->applies_to) === \App\Models\SavingsProductFee::CAUTION_FEE_TRIGGER ? 'selected' : '' }}>Caution Fee</option>
                        </select>
                        <span style="font-size:11px; color:#9ca3af;">Caution Fee is not charged on transactions: it is settled once, when a terminal is assigned to the merchant. It must be a flat amount; in Debit mode it also needs an income GL account.</span>
                    </div>

                    @include('savings._caution_fee_mode_fields', ['fee' => $fee])

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label style="font-size:12px; font-weight:600;">Min Transfer Amount (₦)</label>
                                <input type="number" step="0.01" min="0" name="min_transaction_amount"
                                    class="form-control input-sm" placeholder="Leave blank for no minimum"
                                    value="{{ old('min_transaction_amount', $fee->min_transaction_amount) }}">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label style="font-size:12px; font-weight:600;">Max Transfer Amount (₦)</label>
                                <input type="number" step="0.01" min="0" name="max_transaction_amount"
                                    class="form-control input-sm" placeholder="Leave blank for no maximum"
                                    value="{{ old('max_transaction_amount', $fee->max_transaction_amount) }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="font-size:12px; font-weight:600;">Income GL Account</label>
                        <select name="income_gl_id" id="income_gl_id_{{ $fee->id }}" class="form-control select-2" style="width:100%;">
                            <option value="">— Use product GL mapping default (fees_income_gl) —</option>
                            @foreach($chartOfAccounts as $coa)
                                <option value="{{ $coa->id }}" {{ old('income_gl_id', $fee->income_gl_id) == $coa->id ? 'selected' : '' }}>
                                    {{ $coa->code ?? '' }} {{ $coa->name }}
                                </option>
                            @endforeach
                        </select>
                        <span style="font-size:11px; color:#9ca3af;">Leave blank to use the GL mapping's fees income account.</span>
                    </div>

                    <div class="form-group">
                        <label style="font-size:12px; font-weight:600;">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $fee->is_active) ? 'checked' : '' }}>
                            Active (fee will be charged immediately)
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endforeach

<script>
function updateValueLabel(suffix) {
    var type = document.getElementById('feeType_' + suffix).value;
    document.getElementById('valueLabel_' + suffix).innerHTML =
        type === 'percentage'
            ? 'Percentage (%) <span style="color:red;">*</span>'
            : 'Amount (₦) <span style="color:red;">*</span>';

    var capGroup = document.getElementById('capAmountGroup_' + suffix);
    if (type === 'percentage') {
        capGroup.style.display = '';
    } else {
        capGroup.style.display = 'none';
        capGroup.querySelector('input').value = '';
    }
}

$('.modal').on('shown.bs.modal', function () {
    $(this).find('select.select-2').each(function () {
        if ($(this).hasClass('select2-hidden-accessible')) {
            $(this).select2('destroy');
        }
        $(this).select2({ width: '100%', dropdownParent: $(this).closest('.modal') });
    });
});
</script>
@endsection
