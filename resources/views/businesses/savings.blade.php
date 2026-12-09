@extends('layouts.admin')

@section('page-title')
{{ __('Business Savings Accounts') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>
            Business Savings Accounts
            <div style="float:right;">Financial Date: {{ optional(\App\Models\Company::find(auth()->user()?->company_id))->business_date }}</div>
        </h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Business Details</h3>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-sm-6">
                        <p><strong>Name:</strong> {{ $business->business_name ?? '—' }}</p>
                        <p><strong>Type:</strong> {{ $business->business_type ?? '—' }}</p>
                        <p><strong>Status:</strong> {{ $business->status ?? '—' }}</p>
                    </div>
                    <div class="col-sm-6">
                        <p><strong>Borrower:</strong> {{ optional($business->borrower)->first_name }} {{ optional($business->borrower)->last_name }}</p>
                        <p><strong>Phone:</strong> {{ optional($business->borrower)->phone ?? '—' }}</p>
                        <p><strong>Email:</strong> {{ optional($business->borrower)->email ?? '—' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Create Savings Account</h3>
            </div>
            <div class="box-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul style="margin:0; padding-left: 18px;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('businesses.savings.store', base64_encode($business->id)) }}">
                    @csrf
                    <div class="row">
                        <div class="col-sm-5">
                            <div class="form-group">
                                <label for="account_name">Account Name</label>
                                <input type="text" id="account_name" name="account_name" class="form-control" placeholder="Account name" value="{{ old('account_name') }}" required>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="sequence_slug">Account Number Sequence</label>
                                <select id="sequence_slug" name="sequence_slug" class="form-control">
                                    <option value="">— Provider default —</option>
                                    @foreach($sequences as $seq)
                                        <option value="{{ $seq->slug }}"
                                            {{ old('sequence_slug') === $seq->slug ? 'selected' : '' }}>
                                            {{ $seq->label }}
                                            ({{ number_format($seq->remaining_count) }} remaining)
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Leave blank to use the virtual account provider.</small>
                            </div>
                        </div>
                        <div class="col-sm-3" style="padding-top:25px;">
                            <button type="submit" class="btn btn-primary">Create Savings Account</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Savings Accounts</h3>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Account No</th>
                            <th>Account Name</th>
                            <th>Product</th>
                            <th>Status</th>
                            <th class="text-right">Available</th>
                            <th class="text-right">Ledger</th>
                            <th>Created</th>
                            <th>Business Account</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($savings as $account)
                            <tr @if($account->id === ($businessSavingsId ?? null)) class="success" @endif>
                                <td>{{ $account->account_number ?? '—' }}</td>
                                <td>{{ $account->account_name ?? '—' }}</td>
                                <td>{{ optional($account->savings_product)->product_name ?? '—' }}</td>
                                <td>{{ $account->status ?? '—' }}</td>
                                <td class="text-right">{{ number_format((float) $account->available_balance, 2) }}</td>
                                <td class="text-right">{{ number_format((float) $account->ledger_balance, 2) }}</td>
                                <td>{{ $account->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td>
                                    @if($account->id === ($businessSavingsId ?? null))
                                        <span class="label label-success">Business account</span>
                                        <form method="POST" action="{{ route('businesses.savings.unlink', base64_encode($business->id)) }}" style="display:inline;margin-left:6px;"
                                              onsubmit="return confirm('Unlink {{ $account->account_number }} as this business\'s account?');">
                                            @csrf
                                            <input type="hidden" name="savings_id" value="{{ $account->id }}">
                                            <button type="submit" class="btn btn-xs btn-default">Unlink</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('businesses.savings.link', base64_encode($business->id)) }}" style="display:inline;"
                                              @if($businessSavingsId) onsubmit="return confirm('This will replace {{ optional($businessSavings)->account_number }} as the business account. Continue?');" @endif>
                                            @csrf
                                            <input type="hidden" name="savings_id" value="{{ $account->id }}">
                                            @if($businessSavingsId)<input type="hidden" name="confirm_replace" value="1">@endif
                                            <button type="submit" class="btn btn-xs btn-primary">Set as business account</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">No savings accounts found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Create Savings Sub-Account</h3>
            </div>
            <div class="box-body">
                <p class="text-muted">Creates a lightweight, unassigned sub-account under this business's own savings account. Assign it to a terminal afterward on the <a href="{{ route('businesses.reassign-savings', base64_encode($business->id)) }}">Reassign Savings</a> page.</p>
                @if(!($businessSavingsId ?? null))
                    <div class="alert alert-warning" style="margin-bottom:12px;">
                        This business has no linked business account yet. Use <strong>“Set as business account”</strong> on one of the accounts above, or create a new one — sub-accounts are minted under it.
                    </div>
                @else
                    <p class="text-muted"><strong>Parent:</strong> {{ optional($businessSavings)->account_number }} — {{ optional($businessSavings)->account_name }}</p>
                @endif
                <form method="POST" action="{{ route('businesses.sub-accounts.store', base64_encode($business->id)) }}">
                    @csrf
                    <div class="row">
                        <div class="col-sm-5">
                            <div class="form-group">
                                <label for="sub_account_name">Account Name</label>
                                <input type="text" id="sub_account_name" name="sub_account_name" class="form-control" placeholder="Sub-account name" value="{{ old('sub_account_name') }}" required>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="sub_account_label">Label</label>
                                <input type="text" id="sub_account_label" name="sub_account_label" class="form-control" placeholder="e.g. Front counter terminal" value="{{ old('sub_account_label') }}">
                            </div>
                        </div>
                        <div class="col-sm-3" style="padding-top:25px;">
                            <button type="submit" class="btn btn-primary">Create Sub-Account</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Savings Sub-Accounts</h3>
            </div>
            <div class="box-body table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Account No</th>
                            <th>Account Name</th>
                            <th>Label</th>
                            <th>Terminal</th>
                            <th>Status</th>
                            <th class="text-right">Total Received</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subAccounts as $account)
                            <tr>
                                <td>{{ $account->account_number ?? '—' }}</td>
                                <td>{{ $account->account_name ?? '—' }}</td>
                                <td>{{ $account->label ?? '—' }}</td>
                                <td>{{ $account->terminal?->serial_no ?? 'Unassigned' }}</td>
                                <td>{{ $account->status ?? '—' }}</td>
                                <td class="text-right">{{ number_format((float) ($subAccountTotals[$account->account_number] ?? 0), 2) }}</td>
                                <td>{{ $account->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">No savings sub-accounts found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="box-footer clearfix">
                <a href="{{ route('businesses.index') }}" class="btn btn-default">Back to Businesses</a>
            </div>
        </div>
    </section>
</div>
@endsection
@push('script')
@endpush
