@extends('layouts.admin')

@section('page-title', 'Debit Card Requests')

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')

        <section class="content-header">
            <h1>
                Debit Card Requests
                <button class="btn btn-primary btn-sm pull-right" data-toggle="modal" data-target="#modal-create-request">
                    <i class="fa fa-plus"></i> Create Request
                </button>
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
                                'ALL' => ['label' => 'All', 'cls' => 'default'],
                                'PENDING' => ['label' => 'Pending', 'cls' => 'warning'],
                                'APPROVED' => ['label' => 'Approved', 'cls' => 'info'],
                                'SHIPPED' => ['label' => 'Shipped', 'cls' => 'primary'],
                                'DELIVERED' => ['label' => 'Delivered', 'cls' => 'success'],
                                'ACTIVE' => ['label' => 'Active', 'cls' => 'success'],
                                'BLOCKED' => ['label' => 'Blocked', 'cls' => 'danger'],
                                'REJECTED' => ['label' => 'Rejected', 'cls' => 'danger'],
                            ];
                            $currentStatus = strtoupper($status ?? '');
                        @endphp
                        @foreach ($tabs as $key => $tab)
                            @php $active = ($key === 'ALL' && !$currentStatus) || $currentStatus === $key; @endphp
                            <div class="col-xs-6 col-sm-3 col-md-2" style="margin-bottom:6px;">
                                <a href="{{ route('admin.cards.index', $key === 'ALL' ? [] : ['status' => strtolower($key)]) }}"
                                    class="btn btn-{{ $active ? $tab['cls'] : 'default' }} btn-block btn-sm">
                                    {{ $tab['label'] }}
                                    <span
                                        class="badge">{{ $counts[strtoupper($key)] ?? ($key === 'ALL' ? $counts->sum() : 0) }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>

                    {{-- Search --}}
                    <form method="GET" action="{{ route('admin.cards.index') }}" style="margin-bottom:16px;">
                        @if ($status)
                            <input type="hidden" name="status" value="{{ $status }}">
                        @endif
                        <div class="input-group" style="max-width:400px;">
                            <input type="text" class="form-control" name="search" value="{{ $search }}"
                                placeholder="Search by name, email, phone, account...">
                            <span class="input-group-btn">
                                <button class="btn btn-default" type="submit">Search</button>
                                @if ($search)
                                    <a href="{{ route('admin.cards.index', $status ? ['status' => $status] : []) }}"
                                        class="btn btn-default">Clear</a>
                                @endif
                            </span>
                        </div>
                    </form>

                    <table class="table table-striped table-bordered" id="cards-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Customer</th>
                                <th>Account No.</th>
                                <th>Delivery</th>
                                <th>Linked Card</th>
                                <th>Fee</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Card Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($requests as $r)
                                <tr>
                                    <td>{{ $r->id }}</td>
                                    <td>
                                        {{ $r->savings?->business?->business_name ?: trim($r->borrower?->first_name . ' ' . $r->borrower?->last_name) }}<br>
                                        <small class="text-muted">{{ $r->borrower?->email }}</small>
                                    </td>
                                    <td>{{ $r->savings?->account_number ?? '—' }}</td>
                                    <td>
                                        {{ $r->delivery_type ?? '—' }}<br>
                                        @if ($r->address)
                                            <small class="text-muted">{{ Str::limit($r->address, 30) }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($r->card)
                                            <span>{{ $r->card->masked_pan }}</span><br>
                                            <span class="label label-default">{{ $r->card_type }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>₦{{ number_format($r->issuance_fee, 2) }}</td>
                                    <td>{{ $r->created_at->format('M j, Y') }}<br>
                                        <small class="text-muted">{{ $r->created_at->format('H:i') }}</small>
                                    </td>
                                    <td>
                                        @php
                                            $cls = match ($r->status) {
                                                'PENDING' => 'warning',
                                                'APPROVED' => 'info',
                                                'SHIPPED' => 'primary',
                                                'DELIVERED' => 'success',
                                                'ACTIVE' => 'success',
                                                'BLOCKED' => 'danger',
                                                'REJECTED' => 'danger',
                                                default => 'default',
                                            };
                                        @endphp
                                        <span class="label label-{{ $cls }}">{{ $r->status }}</span>
                                    </td>
                                    <td>
                                        @if ($r->card)
                                            @php
                                                $cardCls = match ($r->card->card_status) {
                                                    'PENDING_ACTIVATION' => 'warning',
                                                    'ACTIVE' => 'success',
                                                    'FROZEN' => 'info',
                                                    'BLOCKED' => 'danger',
                                                    default => 'default',
                                                };
                                            @endphp
                                            <span
                                                class="label label-{{ $cardCls }}">{{ $r->card->card_status }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.cards.show', $r->id) }}"
                                            class="btn btn-xs btn-info">View</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center">No card requests found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    {{ $requests->links() }}

                </div>
            </div>
        </section>
    </div>

    {{-- Create Request Modal --}}
    <div class="modal fade" id="modal-create-request" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Create Card Request</h4>
                    <p class="text-muted" style="font-size:12px;margin-top:4px;">Create a new card request on behalf of a
                        customer</p>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Customer Account Number</label>
                        <div class="input-group">
                            <input type="text" id="cr-account-number" class="form-control"
                                placeholder="Enter account number">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-default" id="cr-lookup-btn">
                                    <i class="fa fa-search"></i>
                                </button>
                            </span>
                        </div>
                    </div>

                    <div id="cr-account-details" style="display:none;">
                        <div class="well well-sm">
                            <strong id="cr-name"></strong><br>
                            <small><span id="cr-email"></span> &bull; <span id="cr-phone"></span></small><br>
                            <small>Acct: <span id="cr-acct"></span> &bull; BVN: <span id="cr-bvn"></span></small>
                        </div>
                    </div>

                    <div id="cr-error" class="alert alert-danger" style="display:none;"></div>

                    <div id="cr-form-fields" style="display:none;">
                        <div class="form-group">
                            <label>Card Type</label>
                            <div class="form-control-static">
                                <span class="label label-default" style="font-size:13px;padding:4px 8px;">MASTERCARD</span>
                                <small class="text-muted">&nbsp;Default</small>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Delivery Method</label>
                            <select id="cr-delivery-type" class="form-control">
                                <option value="">Select...</option>
                                <option value="PICKUP">Pickup</option>
                                <option value="DELIVERY">Delivery</option>
                            </select>
                        </div>
                        <div class="form-group" id="cr-address-group" style="display:none;">
                            <label>Delivery Address</label>
                            <textarea id="cr-address" class="form-control" rows="2" placeholder="Full delivery address..."></textarea>
                        </div>
                        <p class="text-muted" style="font-size:12px;">
                            Issuance Fee: <strong>₦1,000.00</strong> (debited when card is linked)
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="cr-submit-btn" disabled>
                        Create Request
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        (function() {
            var lookupUrl = '{{ route('admin.cards.lookup-account') }}';
            var storeUrl = '{{ route('admin.cards.requests.store') }}';
            var csrfToken = '{{ csrf_token() }}';

            var acctInput = document.getElementById('cr-account-number');
            var lookupBtn = document.getElementById('cr-lookup-btn');
            var detailsDiv = document.getElementById('cr-account-details');
            var errorDiv = document.getElementById('cr-error');
            var formFields = document.getElementById('cr-form-fields');
            var deliverySel = document.getElementById('cr-delivery-type');
            var addrGroup = document.getElementById('cr-address-group');
            var submitBtn = document.getElementById('cr-submit-btn');

            var foundAccount = null;

            lookupBtn.addEventListener('click', function() {
                var acct = acctInput.value.trim();
                if (!acct) return;

                lookupBtn.disabled = true;
                lookupBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
                detailsDiv.style.display = 'none';
                errorDiv.style.display = 'none';
                formFields.style.display = 'none';
                submitBtn.disabled = true;
                foundAccount = null;

                fetch(lookupUrl + '?account_number=' + encodeURIComponent(acct), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(function(r) {
                        return r.json().then(function(d) {
                            return {
                                ok: r.ok,
                                data: d
                            };
                        });
                    })
                    .then(function(res) {
                        if (!res.ok) {
                            errorDiv.textContent = res.data.error || 'Account not found.';
                            errorDiv.style.display = 'block';
                            return;
                        }
                        var d = res.data;
                        foundAccount = d;
                        document.getElementById('cr-name').textContent = d.name;
                        document.getElementById('cr-email').textContent = d.email || '—';
                        document.getElementById('cr-phone').textContent = d.phone || '—';
                        document.getElementById('cr-acct').textContent = d.account_number;
                        document.getElementById('cr-bvn').textContent = d.bvn || '—';
                        detailsDiv.style.display = 'block';
                        formFields.style.display = 'block';
                    })
                    .catch(function() {
                        errorDiv.textContent = 'Network error. Please try again.';
                        errorDiv.style.display = 'block';
                    })
                    .finally(function() {
                        lookupBtn.disabled = false;
                        lookupBtn.innerHTML = '<i class="fa fa-search"></i>';
                    });
            });

            acctInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    lookupBtn.click();
                }
            });

            deliverySel.addEventListener('change', function() {
                addrGroup.style.display = this.value === 'DELIVERY' ? 'block' : 'none';
                submitBtn.disabled = !this.value;
            });

            submitBtn.addEventListener('click', function() {
                if (!foundAccount || !deliverySel.value) return;

                submitBtn.disabled = true;
                submitBtn.textContent = 'Creating...';

                fetch(storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            account_number: foundAccount.account_number,
                            delivery_type: deliverySel.value,
                            address: document.getElementById('cr-address').value.trim() || null,
                        }),
                    })
                    .then(function(r) {
                        return r.json().then(function(d) {
                            return {
                                ok: r.ok,
                                data: d
                            };
                        });
                    })
                    .then(function(res) {
                        if (!res.ok) {
                            errorDiv.textContent = res.data.error || 'Failed to create request.';
                            errorDiv.style.display = 'block';
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Create Request';
                            return;
                        }
                        window.location.href = res.data.redirect;
                    })
                    .catch(function() {
                        errorDiv.textContent = 'Network error. Please try again.';
                        errorDiv.style.display = 'block';
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Create Request';
                    });
            });

            // Reset modal on close
            document.getElementById('modal-create-request').addEventListener('hidden.bs.modal', function() {
                acctInput.value = '';
                detailsDiv.style.display = 'none';
                errorDiv.style.display = 'none';
                formFields.style.display = 'none';
                submitBtn.disabled = true;
                deliverySel.value = '';
                addrGroup.style.display = 'none';
                document.getElementById('cr-address').value = '';
                foundAccount = null;
            });
        })();
    </script>
@endpush
