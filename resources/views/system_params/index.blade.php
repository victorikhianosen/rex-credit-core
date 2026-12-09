@extends('layouts.admin')

@section('page-title')
    System GL Mappings
@endsection

@push('page-script')
    <link rel="stylesheet" href="/plugins/select2/select2.min.css">
@endpush

@section('content')
<div class="content-wrapper">
    @include('partials.admin_search')

    <div class="container-fluid" style="padding: 20px;">

        <div class="row">
            <div class="col-md-12">
                <h3 style="margin-bottom: 5px;">System GL Mappings</h3>
                <p class="text-muted" style="margin-bottom: 20px;">
                    System-wide GL accounts used for transfers, fees, and card purchases.
                    These apply across all products.
                </p>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif
            </div>
        </div>

        <form action="{{ route('system-params.update') }}" method="POST">
            @csrf
            @method('PUT')

            @foreach($groupLabels as $groupKey => $groupName)
                @if(isset($params[$groupKey]) && $params[$groupKey]->isNotEmpty())
                <div class="card" style="margin-bottom: 24px; border: 1px solid #ddd; border-radius: 6px;">
                    <div class="card-header" style="background: #f4f6f9; padding: 12px 20px; border-bottom: 1px solid #ddd; border-radius: 6px 6px 0 0;">
                        <h5 style="margin: 0; font-weight: 600; color: #333;">{{ $groupName }}</h5>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <table class="table table-striped" style="margin: 0;">
                            <thead>
                                <tr style="background: #fafafa;">
                                    <th style="width: 45%; padding: 10px 20px; font-weight: 600; color: #555;">Description</th>
                                    <th style="width: 15%; padding: 10px 20px; font-weight: 600; color: #555;">Key</th>
                                    <th style="width: 40%; padding: 10px 20px; font-weight: 600; color: #555;">GL Account</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($params[$groupKey]->sortBy('sort_order') as $param)
                                <tr>
                                    <td style="padding: 10px 20px; vertical-align: middle;">
                                        {{ $param->label }}
                                    </td>
                                    <td style="padding: 10px 20px; vertical-align: middle;">
                                        <code style="font-size: 11px; color: #666;">{{ $param->key }}</code>
                                    </td>
                                    <td style="padding: 10px 20px; vertical-align: middle;">
                                        @if($param->type === 'config')
                                            <input
                                                type="text"
                                                name="params[{{ $param->key }}]"
                                                value="{{ $param->value ?? '' }}"
                                                class="form-control"
                                                placeholder="Enter value"
                                                style="width: 100%;">
                                        @else
                                        <select
                                            name="params[{{ $param->key }}]"
                                            class="form-control select2-gl"
                                            style="width: 100%;">
                                            <option value="">— Not configured —</option>
                                            @foreach($glAccounts as $gl)
                                                <option value="{{ $gl->id }}"
                                                    {{ (string) $param->value === (string) $gl->id ? 'selected' : '' }}>
                                                    {{ $gl->code }} — {{ $gl->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            @endforeach

            <div style="margin-top: 10px;">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fa fa-save"></i> Save All GL Mappings
                </button>
            </div>

        </form>
    </div>
</div>
@endsection

@push('script')
    <script src="/plugins/select2/select2.full.min.js"></script>
    <script>
        $(document).ready(function () {
            $('.select2-gl').select2({
                placeholder: 'Search GL by code or name...',
                allowClear: true,
                width: '100%',
            });
        });
    </script>
@endpush
