@extends('layouts.admin')

@section('page-title', 'Providus Card Supply')

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>
            Providus Card Supply
            <a href="{{ route('admin.cards.inventory') }}" class="btn btn-default btn-sm pull-right">
                <i class="fa fa-archive"></i> View Inventory
            </a>
        </h1>
    </section>

    <section class="content">
        {{-- Fetch new batch --}}
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Fetch Cards from Providus</h3>
            </div>
            <div class="box-body">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <form method="POST" action="{{ route('admin.cards.supply.fetch') }}"
                      onsubmit="return confirm('Fetch a new batch of cards from Providus? This will add them to inventory.');">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Card Product Code <span class="text-danger">*</span></label>
                                <input type="text" name="card_product_code" class="form-control"
                                       placeholder="e.g. MCRD001" required
                                       value="{{ old('card_product_code') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" class="form-control"
                                       placeholder="e.g. 50" min="1" max="500" required
                                       value="{{ old('quantity', 50) }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fa fa-download"></i> Fetch Cards
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Supply batches --}}
        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title">Supply Batches</h3>
            </div>
            <div class="box-body">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Batch Ref</th>
                            <th>Product Code</th>
                            <th>Card Type</th>
                            <th>Total</th>
                            <th>Available</th>
                            <th>Linked</th>
                            <th>Fetched By</th>
                            <th>Fetched At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($batches as $batch)
                        <tr>
                            <td>{{ $batch->id }}</td>
                            <td><code>{{ $batch->batch_ref }}</code></td>
                            <td>{{ $batch->card_product_code ?? '—' }}</td>
                            <td>{{ $batch->card_type }}</td>
                            <td>{{ $batch->total_cards }}</td>
                            <td>
                                <span class="badge bg-green">{{ $batch->available_cards }}</span>
                            </td>
                            <td>{{ $batch->total_cards - $batch->available_cards }}</td>
                            <td>{{ $batch->fetchedBy?->name ?? '—' }}</td>
                            <td>{{ $batch->fetched_at?->format('M j, Y H:i') ?? '—' }}</td>
                            <td>
                                <form method="POST"
                                      action="{{ route('admin.cards.supply.sync', $batch->id) }}"
                                      style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-default"
                                            onclick="return confirm('Sync this batch status from Providus?')">
                                        <i class="fa fa-refresh"></i> Sync
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center">
                                No supply batches yet. Fetch cards from Providus above.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                {{ $batches->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
