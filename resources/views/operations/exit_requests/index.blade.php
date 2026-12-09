@extends('layouts.admin')

@php
    // The sidebar always enters this queue with a product filter, so name the product
    // being reviewed rather than showing both brands on a single-product list.
    $productHeading = match ($productType) {
        'target_savings' => 'RexSave (Target Savings)',
        'fixed_deposit' => 'RexVault (Fixed Deposit)',
        default => 'RexSave / RexVault',
    };
@endphp

@section('page-title', $productHeading . ' Payout Approvals')

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')

        <section class="content-header">
            <h1>{{ $productHeading }} Payout Approvals
                <small>maturities, withdrawals &amp; terminations</small>
            </h1>
        </section>

        <section class="content">
            <div class="box box-default">
                <div class="box-body">

                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    {{-- Status tabs --}}
                    <div class="row" style="margin-bottom:16px;">
                        @php
                            $tabs = [
                                'pending' => ['label' => 'Pending', 'cls' => 'warning'],
                                'approved' => ['label' => 'Approved', 'cls' => 'success'],
                                'rejected' => ['label' => 'Rejected', 'cls' => 'danger'],
                            ];
                            $currentStatus = $status ?? 'pending';
                        @endphp
                        @foreach ($tabs as $key => $tab)
                            <div class="col-xs-4 col-sm-2" style="margin-bottom:6px;">
                                <a href="{{ route('admin.operations.exit_requests.index', array_filter(['status' => $key, 'product_type' => $productType, 'request_type' => $requestType, 'search' => $search])) }}"
                                    class="btn btn-{{ $currentStatus === $key ? $tab['cls'] : 'default' }} btn-block btn-sm">
                                    {{ $tab['label'] }}
                                    <span class="badge">{{ $counts[$key] ?? 0 }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>

                    {{-- Request type filter --}}
                    <div class="row" style="margin-bottom:16px;">
                        @php
                            $typeFilters = [
                                '' => 'All types',
                                'maturity' => 'Maturity',
                                'withdrawal' => 'Withdrawal',
                                'termination' => 'Termination',
                            ];
                        @endphp
                        @foreach ($typeFilters as $key => $label)
                            <div class="col-xs-6 col-sm-2" style="margin-bottom:6px;">
                                <a href="{{ route('admin.operations.exit_requests.index', array_filter(['status' => $currentStatus, 'product_type' => $productType, 'request_type' => $key, 'search' => $search])) }}"
                                    class="btn btn-{{ (string) $requestType === (string) $key ? 'primary' : 'default' }} btn-block btn-sm">
                                    {{ $label }}
                                </a>
                            </div>
                        @endforeach
                    </div>

                    {{-- Search --}}
                    <form method="GET" action="{{ route('admin.operations.exit_requests.index') }}"
                        style="margin-bottom:16px;">
                        <input type="hidden" name="status" value="{{ $currentStatus }}">
                        <input type="hidden" name="product_type" value="{{ $productType }}">
                        <input type="hidden" name="request_type" value="{{ $requestType }}">
                        <div class="input-group" style="max-width:400px;">
                            <input type="text" class="form-control" name="search" value="{{ $search }}"
                                placeholder="Search by customer name, email, phone...">
                            <span class="input-group-btn">
                                <button class="btn btn-default" type="submit">Search</button>
                                @if ($search)
                                    <a href="{{ route('admin.operations.exit_requests.index', array_filter(['status' => $currentStatus, 'product_type' => $productType, 'request_type' => $requestType])) }}"
                                        class="btn btn-default">Clear</a>
                                @endif
                            </span>
                        </div>
                    </form>

                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Plan</th>
                                <th>Type</th>
                                <th>Principal</th>
                                <th>Net Payout</th>
                                <th>Requested</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($requests as $r)
                                <tr>
                                    <td>{{ $requests->firstItem() + $loop->index }}</td>
                                    <td>
                                        {{ trim(($r->borrower->first_name ?? '') . ' ' . ($r->borrower->last_name ?? '')) ?: '—' }}<br>
                                        <small class="text-muted">{{ $r->borrower->email ?? '' }}</small>
                                    </td>
                                    <td>
                                        {{ $r->isTargetSavings() ? 'RexSave' : 'RexVault' }}<br>
                                        <small class="text-muted">{{ $r->productLabel() }}</small>
                                    </td>
                                    <td>
                                        {{ $r->fixedDeposit?->planName() ?? '—' }}<br>
                                        <small class="text-muted">
                                            {{ $r->planReference() }}
                                            @php
                                                $target = $r->fixedDeposit?->targetAmount();
                                            @endphp
                                            @if ($r->isTargetSavings() && $target !== null)
                                                &middot; target ₦{{ number_format($target, 2) }}
                                            @endif
                                        </small>
                                    </td>
                                    <td>{{ ucfirst($r->request_type) }}</td>
                                    <td>₦{{ number_format($r->principal_amount, 2) }}</td>
                                    <td>₦{{ number_format($r->net_payout, 2) }}</td>
                                    <td>
                                        {{ $r->requested_at?->format('M j, Y') }}<br>
                                        <small class="text-muted">{{ $r->requested_at?->format('H:i') }}</small>
                                    </td>
                                    <td>
                                        @php
                                            $cls = match ($r->status) {
                                                'pending' => 'warning',
                                                'approved' => 'success',
                                                'rejected' => 'danger',
                                                default => 'default',
                                            };
                                        @endphp
                                        <span class="label label-{{ $cls }}">{{ ucfirst($r->status) }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.operations.exit_requests.show', $r->id) }}"
                                            class="btn btn-xs btn-info">View</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center">No requests found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    {{ $requests->links() }}

                </div>
            </div>
        </section>
    </div>
@endsection
