@extends('layouts.admin')

@section('page-title', 'Card Request #' . $cardRequest->id)

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Card Request #{{ $cardRequest->id }}
            <a href="{{ route('admin.cards.index') }}" class="btn btn-default btn-sm" style="margin-left:10px;">
                <i class="fa fa-arrow-left"></i> Back to List
            </a>
        </h1>
    </section>

    <section class="content">
        <div class="row">
            {{-- Request Details --}}
            <div class="col-md-8">
                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title">
                            Request Details
                            @php
                                $cls = match($cardRequest->status) {
                                    'PENDING'    => 'warning',
                                    'APPROVED'   => 'info',
                                    'SHIPPED'    => 'primary',
                                    'DELIVERED'  => 'success',
                                    'ACTIVE'     => 'success',
                                    'BLOCKED'    => 'danger',
                                    'REJECTED'   => 'danger',
                                    default      => 'default',
                                };
                            @endphp
                            <span class="label label-{{ $cls }}" style="font-size:13px;vertical-align:middle;margin-left:8px;">
                                {{ $cardRequest->status }}
                            </span>
                        </h3>
                    </div>
                    <div class="box-body">
                        @if (session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif

                        <table class="table table-condensed">
                            <tr>
                                <td width="200"><strong>Customer</strong></td>
                                <td>{{ $cardRequest->borrower?->first_name }} {{ $cardRequest->borrower?->last_name }}<br>
                                    <small class="text-muted">{{ $cardRequest->borrower?->email }} &bull; {{ $cardRequest->borrower?->phone }}</small>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Account No.</strong></td>
                                <td>{{ $cardRequest->savings?->account_number ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Card Type</strong></td>
                                <td><span class="label label-default">{{ $cardRequest->card_type }}</span>
                                    @if($cardRequest->is_replacement) <span class="label label-warning">REPLACEMENT</span> @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Delivery Method</strong></td>
                                <td>{{ $cardRequest->delivery_type ?? '—' }}</td>
                            </tr>
                            @if($cardRequest->address)
                            <tr>
                                <td><strong>Address</strong></td>
                                <td>{{ $cardRequest->address }}{{ $cardRequest->city ? ', ' . $cardRequest->city : '' }}{{ $cardRequest->state ? ', ' . $cardRequest->state : '' }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td><strong>Issuance Fee</strong></td>
                                <td>
                                    ₦{{ number_format($cardRequest->issuance_fee, 2) }}
                                    @if($cardRequest->fee_journal_ref)
                                        <span class="label label-success">PAID</span>
                                    @else
                                        <span class="label label-warning">DUE ON LINK</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Submitted</strong></td>
                                <td>{{ $cardRequest->created_at->format('M j, Y H:i') }}</td>
                            </tr>
                            @if($cardRequest->rejection_reason)
                            <tr>
                                <td><strong>Rejection Reason</strong></td>
                                <td class="text-danger">{{ $cardRequest->rejection_reason }}</td>
                            </tr>
                            @endif
                        </table>

                        @if($cardRequest->card)
                        <hr>
                        <h4>Linked Card</h4>
                        <table class="table table-condensed">
                            <tr><td width="200"><strong>Masked PAN</strong></td><td>{{ $cardRequest->card->masked_pan ?? '—' }}</td></tr>
                            <tr><td><strong>Card Status</strong></td><td>{{ $cardRequest->card->card_status }}</td></tr>
                            <tr><td><strong>Expiry</strong></td><td>{{ $cardRequest->card->expiry_date?->format('M Y') ?? '—' }}</td></tr>
                            <tr><td><strong>Force PIN Change</strong></td><td>{{ $cardRequest->card->force_pin_change ? 'Yes' : 'No' }}</td></tr>
                            <tr><td><strong>Linked At</strong></td><td>{{ $cardRequest->card->linked_at?->format('M j, Y H:i') ?? '—' }}</td></tr>
                            <tr><td><strong>Activated At</strong></td><td>{{ $cardRequest->card->activated_at?->format('M j, Y H:i') ?? '—' }}</td></tr>
                        </table>
                        @endif
                    </div>
                </div>

                {{-- Tracking Timeline --}}
                <div class="box box-default">
                    <div class="box-header with-border">
                        <h3 class="box-title">Tracking Timeline</h3>
                    </div>
                    <div class="box-body">
                        @php $stages = $cardRequest->current_stage ?? []; @endphp
                        @if(count($stages))
                        <ul class="list-unstyled" style="line-height:2.4;">
                            @foreach($stages as $stage)
                            <li>
                                @if($stage['status'])
                                    <span class="glyphicon glyphicon-ok-circle text-success"></span>
                                @else
                                    <span class="glyphicon glyphicon-circle-arrow-right text-muted"></span>
                                @endif
                                <strong>{{ $stage['name'] }}</strong>
                                @if($stage['date'])
                                    <br><small class="text-muted" style="margin-left:22px;">
                                        {{ \Carbon\Carbon::parse($stage['date'])->format('M j, Y H:i') }}
                                    </small>
                                @endif
                            </li>
                            @endforeach
                        </ul>
                        @else
                        <p class="text-muted">No tracking data yet.</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Actions Panel --}}
            <div class="col-md-4">
                <div class="box box-default">
                    <div class="box-header with-border"><h3 class="box-title">Actions</h3></div>
                    <div class="box-body">

                        @if ($cardRequest->status === 'PENDING')
                            <button class="btn btn-success btn-block" data-toggle="modal" data-target="#modal-link-card">
                                <i class="fa fa-link"></i> Link Card
                            </button>
                            <hr>
                            <button class="btn btn-danger btn-block" data-toggle="modal" data-target="#modal-reject">
                                <i class="fa fa-times"></i> Reject Request
                            </button>
                        @endif

                        @if ($cardRequest->status === 'APPROVED')
                            <form method="POST" action="{{ route('admin.cards.dispatch', $cardRequest->id) }}">
                                @csrf
                                <button class="btn btn-primary btn-block"
                                        onclick="return confirm('Mark this card as shipped?')">
                                    <i class="fa fa-truck"></i> Mark as Shipped
                                </button>
                            </form>
                        @endif

                        @if ($cardRequest->status === 'SHIPPED')
                            <form method="POST" action="{{ route('admin.cards.deliver', $cardRequest->id) }}">
                                @csrf
                                <button class="btn btn-success btn-block"
                                        onclick="return confirm('Mark this card as delivered?')">
                                    <i class="fa fa-check"></i> Mark as Delivered
                                </button>
                            </form>
                        @endif

                        @if($cardRequest->card && $cardRequest->card->card_status !== 'BLOCKED')
                            <hr>
                            <form method="POST" action="{{ route('admin.cards.block', $cardRequest->id) }}">
                                @csrf
                                <button class="btn btn-danger btn-block"
                                        onclick="return confirm('Block this card? This cannot be undone and the customer will be notified immediately.')">
                                    <i class="fa fa-ban"></i> Block Card
                                </button>
                            </form>
                        @endif

                        @if(in_array($cardRequest->status, ['DELIVERED', 'ACTIVE', 'APPROVED', 'SHIPPED', 'REJECTED']))
                            <hr>
                        @endif
                        <a href="{{ route('admin.cards.index') }}" class="btn btn-default btn-block">
                            <i class="fa fa-arrow-left"></i> Back to List
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- Link Card from Inventory Modal --}}
@if($cardRequest->status === 'PENDING')
<div class="modal fade" id="modal-link-card" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.cards.link', $cardRequest->id) }}">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Link Card from Inventory</h4>
                    <p class="text-muted" style="font-size:12px;margin-top:4px;">
                        Select a card to link to
                        <strong>{{ $cardRequest->borrower?->first_name }} {{ $cardRequest->borrower?->last_name }}</strong>
                        — Account {{ $cardRequest->savings?->account_number }}
                    </p>
                </div>
                <div class="modal-body">
                    @if($availableCards->isEmpty())
                        <div class="alert alert-warning">
                            <i class="fa fa-warning"></i>
                            No cards available in inventory.
                            <a href="{{ route('admin.cards.supply') }}">Fetch cards from Providus supply</a> first.
                        </div>
                    @else
                        <div class="form-group">
                            <label>Available Cards ({{ $availableCards->count() }})</label>
                            <select name="inventory_id" id="inventory-select" class="form-control" required
                                    style="width:100%;">
                                <option value="">— Select a card —</option>
                                @foreach($availableCards as $card)
                                    <option value="{{ $card->id }}">{{ $card->masked_pan }}{{ $card->card_product_code ? ' (' . $card->card_product_code . ')' : '' }}{{ $card->expiry_date ? ' — Exp: ' . $card->expiry_date->format('m/Y') : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="alert alert-info" style="font-size:12px;">
                            This will:<br>
                            &bull; Debit ₦{{ number_format($cardRequest->issuance_fee, 2) }} from customer's account (if not yet collected)<br>
                            &bull; Call Providus to link this card to account {{ $cardRequest->savings?->account_number }}<br>
                            &bull; Set a default PIN using the customer's birth year<br>
                            &bull; Notify the customer by email
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    @if(!$availableCards->isEmpty())
                        <button type="submit" class="btn btn-success"
                                onclick="return confirm('Link this card to the customer? This will call Providus.')">
                            <i class="fa fa-link"></i> Confirm — Link Card
                        </button>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Reject Modal --}}
@if($cardRequest->status === 'PENDING')
<div class="modal fade" id="modal-reject" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.cards.reject', $cardRequest->id) }}">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Reject Card Request</h4>
                </div>
                <div class="modal-body">
                    @if($cardRequest->fee_journal_ref)
                        <p>The ₦{{ number_format($cardRequest->issuance_fee, 2) }} issuance fee will be refunded to the customer's account.</p>
                    @endif
                    <div class="form-group">
                        <label>Reason for Rejection <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="3" required
                                  placeholder="e.g. Incomplete KYC, invalid address..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Confirm — Reject</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('script')
<script>
// Initialize Select2 on the inventory dropdown if available
(function () {
    var sel = document.getElementById('inventory-select');
    if (!sel) return;
    if (typeof $ !== 'undefined' && $.fn && $.fn.select2) {
        $(sel).select2({ dropdownParent: $('#modal-link-card'), width: '100%' });
    }
})();
</script>
@endpush
