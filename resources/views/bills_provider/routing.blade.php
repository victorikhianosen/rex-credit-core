@extends('layouts.admin')

@section('page-title')
{{ __('Bill Routing') }}
@endsection

@section('content')
<div class="content-wrapper">

    <section class="content-header">
        <h2>Bill Routing
            <a href="/bill-providers" class="btn btn-default mb-3 pull-right">View Providers</a>
        </h2>
    </section>

    <section class="content">
        @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
        <div class="alert alert-danger">
            <ul style="margin-bottom:0;">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Provider per bill type</h3>
                <p class="text-muted" style="margin:6px 0 0;">
                    Each bill type is vended by its own provider. Airtime and data may also name a fallback,
                    tried only when the primary fails outright. Only providers that support the bill type and
                    have a GL mapping are listed. Changes take effect within a minute.
                </p>
            </div>

            <form action="{{ route('bill_routing.update') }}" method="POST">
                @csrf
                <div class="box-body">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width:20%">Bill type</th>
                                <th>Primary provider</th>
                                <th>Fallback provider</th>
                                <th style="width:20%">Float (primary)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($billTypes as $billType => $label)
                            @php
                                $chain = $routes->get($billType, collect());
                                $primaryId = old("routes.$billType.primary", optional($chain->get(0))->bill_provider_id);
                                $fallbackId = old("routes.$billType.fallback", optional($chain->get(1))->bill_provider_id);
                                $primary = $providers->firstWhere('id', (int) $primaryId);
                            @endphp
                            <tr>
                                <td><strong>{{ $label }}</strong></td>
                                <td>
                                    <select name="routes[{{ $billType }}][primary]" class="form-control" required>
                                        <option value="">Select provider</option>
                                        @foreach($options[$billType] as $provider)
                                        <option value="{{ $provider->id }}" {{ (int) $primaryId === $provider->id ? 'selected' : '' }}>
                                            {{ $provider->display_name }}
                                        </option>
                                        @endforeach
                                    </select>
                                    @if($options[$billType]->isEmpty())
                                    <small class="text-danger">No provider supports {{ strtolower($label) }} with a GL mapping yet.</small>
                                    @endif
                                </td>
                                <td>
                                    @if(in_array($billType, $fallbackTypes, true))
                                    <select name="routes[{{ $billType }}][fallback]" class="form-control">
                                        <option value="">None</option>
                                        @foreach($options[$billType] as $provider)
                                        <option value="{{ $provider->id }}" {{ (int) $fallbackId === $provider->id ? 'selected' : '' }}>
                                            {{ $provider->display_name }}
                                        </option>
                                        @endforeach
                                    </select>
                                    @else
                                    <span class="text-muted">Not available — plan codes are provider-specific</span>
                                    @endif
                                </td>
                                <td>
                                    @if($primary)
                                    N{{ number_format((float) ($primary->balance ?? 0), 2) }}
                                    @else
                                    <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="box-footer">
                    <button type="submit" class="btn btn-primary pull-right"
                        onclick="return confirm('Change which provider vends each bill type?')">Save routing</button>
                </div>
            </form>
        </div>

        <div class="box box-warning">
            <div class="box-header with-border">
                <h3 class="box-title">Pending bill payments ({{ $pendingVends->count() }})</h3>
                <p class="text-muted" style="margin:6px 0 0;">
                    Purchases the provider neither confirmed nor rejected. The customer's debit is on hold and is
                    re-checked with the provider automatically — confirmed ones are completed, rejected ones refunded.
                    <strong>Manual review</strong> means it has been unresolved for over two hours: confirm with the
                    provider before acting.
                </p>
            </div>
            <div class="box-body">
                <table class="table table-bordered table-condensed">
                    <thead>
                        <tr>
                            <th>Started</th>
                            <th>Reference</th>
                            <th>Provider</th>
                            <th>Bill</th>
                            <th>Recipient</th>
                            <th>Amount</th>
                            <th>Channel</th>
                            <th>Status</th>
                            <th>Checks</th>
                            <th>Last provider message</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingVends as $vend)
                        <tr class="{{ $vend->status === 'manual_review' ? 'danger' : '' }}">
                            <td>{{ $vend->created_at?->format('Y-m-d H:i') }}</td>
                            <td>
                                {{ $vend->reference }}
                                @if($vend->request_reference !== $vend->reference)
                                <br><small class="text-muted">{{ $vend->request_reference }}</small>
                                @endif
                            </td>
                            <td>{{ $vend->provider }}</td>
                            <td>{{ ucfirst($vend->bill_type) }}</td>
                            <td>{{ $vend->recipient }}</td>
                            <td>N{{ number_format((float) $vend->amount, 2) }}</td>
                            <td>{{ $vend->channel }}</td>
                            <td>{{ $vend->status === 'manual_review' ? 'Manual review' : 'Pending' }}</td>
                            <td>
                                {{ $vend->requery_attempts }}
                                @if($vend->next_requery_at)
                                <br><small class="text-muted">next {{ $vend->next_requery_at->format('H:i') }}</small>
                                @endif
                            </td>
                            <td><small>{{ $vend->provider_code }} {{ \Illuminate\Support\Str::limit((string) $vend->message, 80) }}</small></td>
                            <td>
                                <form action="{{ route('bill_routing.requery', $vend->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    <button class="btn btn-xs btn-default">Re-check now</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-muted">No pending bill payments.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection
