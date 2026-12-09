@extends('layouts.admin')

@section('page-title')
{{ __('Home Branch') }}
@endsection


@push('page-script')
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css"
    href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript"
    src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
</script>
@endpush

@section('content')
<div class="content-wrapper">

    <section class="content-header">
        <h2>Providers
            <a href="/bill-providers/create" class="btn btn-primary mb-3 pull-right">Add Provider</a>
            <a href="/bill-routing" class="btn btn-default mb-3 pull-right" style="margin-right:8px;">Bill Routing</a>
        </h2>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-info">

            <div class="box-body">

                @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Display Name</th>
                            <th>Ledger Balance</th>
                            <th>Provider Balance</th>
                            <th>Status</th>
                            <th>Routed for</th>
                            <th>Actions</th>
                            <th>Funding</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($providers as $provider)
                        <tr>
                            <td>{{ $provider->name }}</td>
                            <td>{{ $provider->display_name }}</td>
                            <td>N{{ number_format((float) ($provider->balance ?? 0), 2) }}</td>
                            <td>N{{ number_format((float) ($provider->balance_with_provider ?? 0), 2) }}</td>
                            <td>{{ $provider->status=='active' ? 'Active' : 'Inactive' }}</td>
                            <td>
                                @foreach(($routedFor[$provider->id] ?? []) as $route)
                                <span class="label {{ $route->priority === 1 ? 'label-primary' : 'label-default' }}">{{ ucfirst($route->bill_type) }}{{ $route->priority === 1 ? '' : ' (fallback)' }}</span>
                                @endforeach
                            </td>
                            <td>
                                <a href="/bill-providers/create/{{base64_encode($provider->id)}}" class="btn btn-sm btn-warning">Edit</a>
                                @canDelete <form action="/bill-providers/destroy/{{base64_encode($provider->id)}}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" onclick="return confirm('Delete provider?')">Delete</button>
                                </form> @endcanDelete
                            </td>
                            <!-- Add this inside your providers table row -->
                            <td>
                                <button class="btn btn-sm btn-success" data-toggle="modal" data-target="#fundWalletModal{{ $provider->id }}">
                                    Fund Wallet
                                </button>
                            </td>

                            <!-- Fund Wallet Modal -->
                            <div class="modal fade" id="fundWalletModal{{ $provider->id }}" tabindex="-1" role="dialog" aria-labelledby="fundWalletModalLabel{{ $provider->id }}" aria-hidden="true">
                                <div class="modal-dialog" role="document">
                                    <form action="{{ route('bills_providers.fund', $provider->id) }}" method="POST">
                                        @csrf
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="fundWalletModalLabel{{ $provider->id }}">Fund {{ $provider->display_name }} Wallet</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="form-group">
                                                    <label>Amount</label>
                                                    <input type="number" name="amount" class="form-control" min="1" required>
                                                </div>
                                                <div class="form-group">
                                                    <label>Bank GL</label>
                                                    <select name="bank_gl" class="form-control js-bank-gl" required>
                                                        <option value="">Select Bank GL</option>
                                                        @foreach($chartOfAccounts as $gl)
                                                        <option value="{{ $gl->id }}">{{ $gl->account_code }} - {{ $gl->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="submit" class="btn btn-primary">Fund Wallet</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8">No providers found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </section>
</div>
@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<script>
    // Searchable GL pickers in the fund-wallet modals. Initialised when the modal opens so
    // select2 measures its width and anchors its dropdown inside the visible modal.
    $(document).on('shown.bs.modal', '[id^="fundWalletModal"]', function () {
        var $modal = $(this);
        $modal.find('select.js-bank-gl').each(function () {
            if ($(this).hasClass('select2-hidden-accessible')) return;
            $(this).select2({
                width: '100%',
                placeholder: 'Select Bank GL',
                dropdownParent: $modal
            });
        });
    });
</script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
<!-- REQUIRED JS SCRIPTS -->
@endpush
