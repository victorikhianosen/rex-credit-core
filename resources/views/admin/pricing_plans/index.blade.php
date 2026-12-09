@extends('layouts.admin')

@section('page-title')
    Pricing Concession
@endsection

@push('page-script')
    <link rel="stylesheet" href="/plugins/select2/select2.min.css">
    <style>
        .fee-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 10px;
        }

        .badge-active {
            background: #dcfce7;
            color: #166534;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-inactive {
            background: #fee2e2;
            color: #991b1b;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
    </style>
@endpush

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')

        <section class="content-header">
            <h1>Pricing Concession</h1>
            <p style="color:#6b7280; font-size:13px;">
                Fees assigned to a specific borrower (customer) — these override the savings product's fee for that
                borrower.
            </p>
        </section>

        <section class="content">

            <div class="alert alert-info alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                This page is for customer-specific fees only. To set a fee for an entire savings product, go to
                <a href="/savings/view_savings_product">Savings Products</a> and open that product's Fees page.
            </div>

            @if (session('message'))
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {{ session('message') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    @foreach ($errors->all() as $e)
                        <div>{{ $e }}</div>
                    @endforeach
                </div>
            @endif

            <div class="row">

                {{-- ── Left: existing pricing plans ── --}}
                <div class="col-md-8">
                    <div class="box box-info">
                        <div class="box-header with-border">
                            <h3 class="box-title">Pricing Concession ({{ $fees->count() }})</h3>
                        </div>
                        <div class="box-body">
                            @if ($fees->isEmpty())
                                <p style="color:#9ca3af; font-size:13px;">No pricing plans configured yet.</p>
                            @else
                                <table class="table table-condensed table-hover" style="font-size:13px;">
                                    <thead>
                                        <tr style="background:#f9fafb;">
                                            <th>Name</th>
                                            <th>Assigned To</th>
                                            <th>Type</th>
                                            <th>Value</th>
                                            <th>Trigger</th>
                                            <th>Status</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($fees as $fee)
                                            <tr>
                                                <td><strong>{{ $fee->name }}</strong></td>
                                                <td style="font-size:11px;">
                                                    @if ($fee->assignable_type === 'borrower')
                                                        <span style="color:#1d4ed8;">Borrower:</span>
                                                        {{ $fee->assignedBorrower?->first_name }}
                                                        {{ $fee->assignedBorrower?->last_name }}
                                                        ({{ $fee->assignedBorrower?->unique_number }})
                                                    @else
                                                        <span style="color:#166534;">Savings Product:</span>
                                                        {{ $fee->savingsProduct?->product_name ?? '— deleted —' }}
                                                    @endif
                                                </td>
                                                <td>{{ ucfirst($fee->fee_type) }}</td>
                                                <td>
                                                    @if ($fee->fee_type === 'percentage')
                                                        {{ $fee->fee_value }}%
                                                    @else
                                                        ₦{{ number_format($fee->fee_value, 2) }}
                                                    @endif
                                                </td>
                                                <td>
                                                    {{ str_replace('_', ' ', $fee->applies_to) }}
                                                    @if ($fee->isCautionLock())
                                                        <br><span style="font-size:11px; color:#6b7280;">Lock · release after {{ $fee->lock_release_txn_count }} txns</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($fee->is_active)
                                                        <span class="badge-active">Active</span>
                                                    @else
                                                        <span class="badge-inactive">Inactive</span>
                                                    @endif
                                                </td>
                                                <td style="white-space:nowrap;">
                                                    @if ($fee->assignable_type === 'borrower')
                                                        <a href="{{ route('admin.pricing_plans.edit', $fee->id) }}"
                                                            class="btn btn-xs btn-default">Edit</a>
                                                    @elseif ($fee->savingsProduct)
                                                        <a href="/savings/product/{{ $fee->savingsProduct->id }}/fees"
                                                            class="btn btn-xs btn-default">Manage on Product</a>
                                                    @endif
                                                    <form method="POST"
                                                        action="{{ route('admin.pricing_plans.toggle', $fee->id) }}"
                                                        style="display:inline;">
                                                        @csrf
                                                        <button type="submit"
                                                            class="btn btn-xs {{ $fee->is_active ? 'btn-warning' : 'btn-success' }}"
                                                            title="{{ $fee->is_active ? 'Deactivate' : 'Activate' }}">
                                                            {{ $fee->is_active ? 'Disable' : 'Enable' }}
                                                        </button>
                                                    </form>
                                                    @canDelete <form method="POST"
                                                        action="{{ route('admin.pricing_plans.destroy', $fee->id) }}"
                                                        style="display:inline;"
                                                        onsubmit="return confirm('Delete pricing plan \'{{ addslashes($fee->name) }}\'? This cannot be undone.');">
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

                {{-- ── Right: create/edit form ── --}}
                <div class="col-md-4">
                    <div class="box box-primary">
                        <div class="box-header with-border">
                            <h3 class="box-title">{{ $editing ? 'Edit Pricing Concession' : 'Add New Pricing Concession' }}</h3>
                        </div>
                        <div class="box-body">
                            <form method="POST"
                                action="{{ $editing ? route('admin.pricing_plans.update', $editing->id) : route('admin.pricing_plans.store') }}">
                                @csrf

                                <div class="form-group">
                                    <label style="font-size:12px; font-weight:600;">Plan Name <span
                                            style="color:red;">*</span></label>
                                    <input type="text" name="name" class="form-control input-sm"
                                        placeholder="e.g. VIP Maintenance Fee, Merchant Service Charge"
                                        value="{{ old('name', $editing->name ?? '') }}" required>
                                </div>

                                <div class="form-group">
                                    <label style="font-size:12px; font-weight:600;">Borrower <span
                                            style="color:red;">*</span></label>
                                    <select name="target_id" class="form-control select-2-borrower"
                                        style="width:100%;" required>
                                        @if ($editing?->assignedBorrower)
                                            <option value="{{ $editing->assignedBorrower->id }}" selected>
                                                {{ $editing->assignedBorrower->first_name }}
                                                {{ $editing->assignedBorrower->last_name }}
                                                ({{ $editing->assignedBorrower->unique_number }})
                                            </option>
                                        @endif
                                    </select>
                                    <span style="font-size:11px; color:#9ca3af;">Type at least 3 characters to search by
                                        name, phone, or unique number.</span>
                                </div>

                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label style="font-size:12px; font-weight:600;">Fee Type <span
                                                    style="color:red;">*</span></label>
                                            <select name="fee_type" id="feeType" class="form-control input-sm" required
                                                onchange="updateValueLabel()">
                                                @php $feeType = old('fee_type', $editing->fee_type ?? 'flat'); @endphp
                                                <option value="flat" {{ $feeType === 'flat' ? 'selected' : '' }}>
                                                    Flat (₦)</option>
                                                <option value="percentage"
                                                    {{ $feeType === 'percentage' ? 'selected' : '' }}>Percentage (%)
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label id="valueLabel" style="font-size:12px; font-weight:600;">Amount (₦)
                                                <span style="color:red;">*</span></label>
                                            <input type="number" step="0.01" min="0" name="fee_value"
                                                class="form-control input-sm" placeholder="0.00"
                                                value="{{ old('fee_value', $editing->fee_value ?? '') }}" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group" id="capAmountGroup"
                                    style="{{ $feeType === 'percentage' ? '' : 'display:none;' }}">
                                    <label style="font-size:12px; font-weight:600;">Capped at (₦) <span
                                            style="font-weight:400; color:#9ca3af;">optional</span></label>
                                    <input type="number" step="0.01" min="0" name="cap_amount"
                                        class="form-control input-sm" placeholder="Leave blank for no cap"
                                        value="{{ old('cap_amount', $editing->cap_amount ?? '') }}">
                                </div>

                                <div class="form-group">
                                    <label style="font-size:12px; font-weight:600;">Trigger</label>
                                    @php $appliesTo = old('applies_to', $editing->applies_to ?? 'outward_transfer'); @endphp
                                    <select name="applies_to" class="form-control input-sm">
                                        <option value="outward_transfer"
                                            {{ $appliesTo === 'outward_transfer' ? 'selected' : '' }}>Outward Transfer
                                        </option>
                                        <option value="inward_transfer"
                                            {{ $appliesTo === 'inward_transfer' ? 'selected' : '' }}>Inward Transfer
                                        </option>
                                        <option value="card_purchase"
                                            {{ $appliesTo === 'card_purchase' ? 'selected' : '' }}>Card Purchase</option>
                                        <option value="{{ \App\Models\SavingsProductFee::CAUTION_FEE_TRIGGER }}"
                                            {{ $appliesTo === \App\Models\SavingsProductFee::CAUTION_FEE_TRIGGER ? 'selected' : '' }}>Caution Fee</option>
                                    </select>
                                    <span style="font-size:11px; color:#9ca3af;">Caution Fee is not charged on transactions: it is settled once, when a terminal is assigned to the merchant. It must be a flat amount; in Debit mode it also needs an income GL account.</span>
                                </div>

                                @include('savings._caution_fee_mode_fields', ['fee' => $editing])

                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label style="font-size:12px; font-weight:600;">Min Amount (₦)</label>
                                            <input type="number" step="0.01" min="0"
                                                name="min_transaction_amount" class="form-control input-sm"
                                                placeholder="No minimum"
                                                value="{{ old('min_transaction_amount', $editing->min_transaction_amount ?? '') }}">
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group">
                                            <label style="font-size:12px; font-weight:600;">Max Amount (₦)</label>
                                            <input type="number" step="0.01" min="0"
                                                name="max_transaction_amount" class="form-control input-sm"
                                                placeholder="No maximum"
                                                value="{{ old('max_transaction_amount', $editing->max_transaction_amount ?? '') }}">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label style="font-size:12px; font-weight:600;">Income GL Account</label>
                                    <select name="income_gl_id" id="income_gl_id" class="form-control select-2"
                                        style="width:100%;">
                                        <option value="">— Use product GL mapping default (fees_income_gl)</option>
                                        @foreach ($chartOfAccounts as $coa)
                                            <option value="{{ $coa->id }}"
                                                {{ (string) old('income_gl_id', $editing->income_gl_id ?? '') === (string) $coa->id ? 'selected' : '' }}>
                                                {{ $coa->code ?? '' }} {{ $coa->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label style="font-size:12px; font-weight:600;">
                                        <input type="checkbox" name="is_active" value="1"
                                            {{ old('is_active', $editing->is_active ?? true) ? 'checked' : '' }}>
                                        Active (fee will be charged immediately)
                                    </label>
                                </div>

                                <button type="submit" class="btn btn-primary btn-sm btn-block">
                                    <i class="fa fa-{{ $editing ? 'save' : 'plus' }}"></i>
                                    {{ $editing ? 'Update Pricing Plan' : 'Add Pricing Plan' }}
                                </button>
                                @if ($editing)
                                    <a href="{{ route('admin.pricing_plans.index') }}"
                                        class="btn btn-default btn-sm btn-block">Cancel</a>
                                @endif
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </section>
    </div>

    <script src="/plugins/select2/select2.full.min.js"></script>
    <script>
        function updateValueLabel() {
            var type = document.getElementById('feeType').value;
            document.getElementById('valueLabel').innerHTML =
                type === 'percentage' ?
                'Percentage (%) <span style="color:red;">*</span>' :
                'Amount (₦) <span style="color:red;">*</span>';

            var capGroup = document.getElementById('capAmountGroup');
            if (type === 'percentage') {
                capGroup.style.display = '';
            } else {
                capGroup.style.display = 'none';
                capGroup.querySelector('input').value = '';
            }
        }

        $(document).ready(function() {
            $('.select-2').select2({
                width: '100%'
            });

            $('.select-2-borrower').select2({
                width: '100%',
                minimumInputLength: 3,
                placeholder: '— Search borrower by name, phone, or unique number —',
                ajax: {
                    url: '{{ route('admin.pricing_plans.search_borrowers') }}',
                    dataType: 'json',
                    delay: 300,
                    data: function(params) {
                        return {
                            q: params.term
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: data
                        };
                    },
                    cache: true
                }
            });
        });
    </script>
@endsection
