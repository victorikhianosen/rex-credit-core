@php
    $map = [
        'pending' => 'label-warning', 'approved' => 'label-info', 'executing' => 'label-info',
        'executed' => 'label-success', 'failed' => 'label-danger', 'rejected' => 'label-default',
        'expired' => 'label-default', 'cancelled' => 'label-default',
    ];
@endphp
<span class="label {{ $map[$status] ?? 'label-default' }}">{{ ucfirst($status) }}</span>
