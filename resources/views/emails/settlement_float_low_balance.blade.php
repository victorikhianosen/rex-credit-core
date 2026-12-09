@extends('layouts.email')

@section('title', $level === 'critical' ? 'Float Critically Low' : 'Float Running Low')

@section('body')
    <p>
        The tracked <strong>{{ strtoupper($float->provider) }}</strong> settlement float is
        {{ $level === 'critical' ? 'critically low' : 'running low' }}.
        Outward transfers routed through {{ strtoupper($float->provider) }} will start failing once it is exhausted.
    </p>

    @include('emails.partials.info_box', [
        'rows' => array_filter([
            ['label' => 'Tracked Balance', 'value' => '₦' . number_format($float->balance, 2)],
            ['label' => 'Low Threshold', 'value' => '₦' . number_format($float->low_threshold, 2)],
            ['label' => 'Critical Threshold', 'value' => '₦' . number_format($float->critical_threshold, 2)],
            $hoursRemaining !== null
                ? ['label' => 'Estimated Time Left', 'value' => $hoursRemaining < 1 ? 'Under 1 hour' : ('About ' . number_format($hoursRemaining, 1) . ' hours at the last 24h rate')]
                : null,
            ['label' => 'Last Synced', 'value' => optional($float->last_synced_at)->format('d M Y H:i')],
        ]),
    ])

    <p>
        Please fund the float, then record the funding on the Settlement Float page
        (<a href="{{ route('admin.settlement_float.index') }}">{{ route('admin.settlement_float.index') }}</a>)
        so the tracked balance and alerts reset.
    </p>

    @if($level === 'critical')
        <p>This alert repeats hourly while the balance stays below the critical threshold.</p>
    @endif
@endsection
