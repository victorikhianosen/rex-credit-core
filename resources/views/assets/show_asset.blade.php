@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
@endsection


@push('page-script')
    <link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
    <script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
    <script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
    <script src="/include/js/cleave.min.js"></script>
@endpush

@section('content')

    <div class="content-wrapper">
        <section class="content">
            <h2>Fixed Asset Details</h2>
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">Filter Asset Management</h3>
                </div>


                <div class="card mb-3" style="padding:10px">
                    <div class="card-header">
                        <b>{{ $asset->name }}</b> ({{ $asset->asset_type }})
                    </div>
                    <div class="card-body">
                        <p><b>Serial Number:</b> {{ $asset->serial_number }}</p>
                        <p><b>Purchase/Opening Date:</b> {{ \Carbon\Carbon::parse($asset->date)->format('d/m/Y') }}</p>
                        <p><b>Book Value:</b> {{ number_format($asset->book_value ?? 0, 2) }}</p>
                        <p><b>Useful Life Span:</b> {{ $asset->lifespan ? $asset->lifespan . ' months' : 'N/A' }}</p>
                        <p><b>Scrap/Salvage Value:</b> {{ number_format($asset->scrap_value ?? 0, 2) }}</p>
                        <p><b>Depreciation Rate:</b> {{ $asset->depreciate_rate ? $asset->depreciate_rate . '%' : 'N/A' }}</p>
                        <p><b>Accumulated Depreciation:</b> {{ number_format($asset->accumulated_depreciation ?? 0, 2) }}
                        </p>
                        <p><b>Net Book Value:</b> {{ number_format($asset->net_book_value ?? 0, 2) }}</p>
                        <p><b>Description:</b> {{ $asset->description_of_asset }}</p>
                        <p><b>Status:</b> {{ ucfirst($asset->status) }}</p>
                    </div>
                </div>

                <h4 style="padding:10px">Depreciation Over Time</h4>
                <table class="table table-bordered" style="padding:10px">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Accumulated Depreciation</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $i = 1; @endphp
                        @foreach ($asset->depreciation_value_over_time ?? [] as $entry)
                            @if ($entry['value'] == '')
                                @continue;
                            @endif
                            <tr>
                                <td>{{ $i++ }}</td>
                                <td>{{ $entry['date'] ? (preg_match('#^\d{2}/\d{2}/\d{4}$#', $entry['date']) ? \Carbon\Carbon::createFromFormat('d/m/Y', $entry['date'])->format('d/m/Y') : \Carbon\Carbon::parse($entry['date'])->format('d/m/Y')) : '-' }}
                                </td>

                                <td>{{ number_format(isset($entry['value']) ? (float) $entry['value'] : 0, 2) }}</td>

                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if (!$asset->asset_sold)
                    {{-- @dd($asset) --}}
                    <form action="{{ route('fixed-assets.dispose', ['fixedAsset' => $asset->id]) }}" method="POST"
                        class="mt-3">
                        @csrf
                        <div class="form-group" style="padding:10px">
                            <label for="sold_value">Disposal Amount (Bank/ Cash Received)</label>
                            <input type="text" name="sold_value" id="sold_value" class="form-control numeral" required>
                        </div>

                        <div class="form-group" style="padding:10px">
                            <label for="bank_account_id">Select Bank/ Cash Account</label>
                            <select name="bank_account_id" class="form-control" required>
                                <option value="">-- Select Account --</option>
                                @foreach ($bankAccounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="btn btn-danger">Dispose Asset</button>
                    </form>
                @else
                    <div class="alert alert-info mt-3">
                        This asset has been disposed on {{ \Carbon\Carbon::parse($asset->sold_date)->format('d/m/Y') }} for
                        {{ number_format($asset->sold_value, 2) }}.
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
