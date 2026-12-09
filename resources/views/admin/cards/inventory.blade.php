@extends('layouts.admin')

@section('page-title', 'Card Inventory')

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>
            Card Inventory
            <a href="{{ route('admin.cards.supply') }}" class="btn btn-primary btn-sm pull-right">
                <i class="fa fa-download"></i> Providus Supply
            </a>
            <a href="{{ route('admin.cards.index') }}" class="btn btn-default btn-sm pull-right" style="margin-right:6px;">
                <i class="fa fa-list"></i> Card Requests
            </a>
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
                            ''          => ['label' => 'All',       'cls' => 'default'],
                            'AVAILABLE' => ['label' => 'Available', 'cls' => 'success'],
                            'LINKED'    => ['label' => 'Linked',    'cls' => 'info'],
                            'DEFECTIVE' => ['label' => 'Defective', 'cls' => 'danger'],
                        ];
                        $cur = strtoupper($status ?? '');
                    @endphp
                    @foreach($tabs as $key => $tab)
                    @php $active = $cur === strtoupper($key); @endphp
                    <div class="col-xs-6 col-sm-3" style="margin-bottom:6px;">
                        <a href="{{ route('admin.cards.inventory', $key ? ['status' => strtolower($key)] : []) }}"
                           class="btn btn-{{ $active ? $tab['cls'] : 'default' }} btn-block btn-sm">
                            {{ $tab['label'] }}
                            <span class="badge">{{ $counts[$key] ?? ($key === '' ? $counts->sum() : 0) }}</span>
                        </a>
                    </div>
                    @endforeach
                </div>

                {{-- Search --}}
                <form method="GET" action="{{ route('admin.cards.inventory') }}" style="margin-bottom:16px;">
                    @if($status) <input type="hidden" name="status" value="{{ $status }}"> @endif
                    <div class="input-group" style="max-width:360px;">
                        <input type="text" class="form-control" name="search" value="{{ $search }}"
                               placeholder="Search by masked PAN...">
                        <span class="input-group-btn">
                            <button class="btn btn-default" type="submit">Search</button>
                            @if($search)
                                <a href="{{ route('admin.cards.inventory', $status ? ['status' => $status] : []) }}"
                                   class="btn btn-default">Clear</a>
                            @endif
                        </span>
                    </div>
                </form>

                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Masked PAN</th>
                            <th>Card Type</th>
                            <th>Product Code</th>
                            <th>Expiry</th>
                            <th>Supply Batch</th>
                            <th>Status</th>
                            <th>Linked To</th>
                            <th>Linked At</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($cards as $card)
                        <tr>
                            <td>{{ $card->id }}</td>
                            <td><code>{{ $card->masked_pan ?? '—' }}</code></td>
                            <td>{{ $card->card_type }}</td>
                            <td>{{ $card->card_product_code ?? '—' }}</td>
                            <td>{{ $card->expiry_date?->format('m/Y') ?? '—' }}</td>
                            <td>
                                @if($card->batch)
                                    <small>{{ $card->batch->batch_ref }}</small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $sCls = match($card->status) {
                                        'AVAILABLE' => 'success',
                                        'LINKED'    => 'info',
                                        'DEFECTIVE' => 'danger',
                                        default     => 'default',
                                    };
                                @endphp
                                <span class="label label-{{ $sCls }}">{{ $card->status }}</span>
                            </td>
                            <td>
                                @if($card->request && $card->request->borrower)
                                    {{ $card->request->borrower->first_name }} {{ $card->request->borrower->last_name }}<br>
                                    <small>
                                        <a href="{{ route('admin.cards.show', $card->linked_to_request_id) }}">
                                            Request #{{ $card->linked_to_request_id }}
                                        </a>
                                    </small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                {{ $card->linked_at?->format('M j, Y H:i') ?? '—' }}
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center">No cards found in inventory.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                {{ $cards->links() }}

            </div>
        </div>
    </section>
</div>
@endsection
