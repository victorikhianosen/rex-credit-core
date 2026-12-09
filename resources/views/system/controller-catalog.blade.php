@extends('layouts.admin')

@section('page-title')
{{ __('Controller Catalog') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>
            Controller Catalog
            <div style="float:right;">Financial Date: {{ optional(\App\Models\Company::find(auth()->user()?->company_id))->business_date }}</div>
        </h1>
    </section>

    <section class="content">
        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Summary</h3>
            </div>
            <div class="box-body">
                <p>This page lists controllers and their public methods, highlights unused methods (not in routes), and flags potential duplicates by method name.</p>
            </div>
        </div>

        @if(!empty($duplicates))
        <div class="box box-warning">
            <div class="box-header with-border">
                <h3 class="box-title">Potential Duplicates (Same Method Name)</h3>
            </div>
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Method</th>
                                <th>Controllers</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($duplicates as $dup)
                                <tr>
                                    <td>{{ $dup['method'] }}</td>
                                    <td>
                                        @foreach($dup['controllers'] as $ctrl)
                                            <div>{{ $ctrl }}</div>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        @if(!empty($similar))
        <div class="box box-warning">
            <div class="box-header with-border">
                <h3 class="box-title">Potential Duplicates (Same Method Body)</h3>
            </div>
            <div class="box-body">
                <p>These methods have identical code after whitespace/comment normalization.</p>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Group</th>
                                <th>Methods</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($similar as $index => $dup)
                                <tr>
                                    <td>#{{ $index + 1 }}</td>
                                    <td>
                                        @foreach($dup['methods'] as $method)
                                            <div>{{ $method }}</div>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        @foreach($controllers as $controller)
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">{{ $controller['class'] }}</h3>
                    <div class="pull-right" style="font-size:12px; color:#666;">{{ $controller['file'] }}</div>
                </div>
                <div class="box-body">
                    @if(empty($controller['methods']))
                        <p>No public methods found.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Method</th>
                                        <th>Description</th>
                                        <th>Routes</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($controller['methods'] as $method)
                                        <tr>
                                            <td>{{ $method['name'] }}</td>
                                            <td>{{ $method['summary'] }}</td>
                                            <td>
                                                @if(!empty($method['routes']))
                                                    @foreach($method['routes'] as $route)
                                                        <div>
                                                            <strong>{{ implode('|', $route['methods']) }}</strong> /{{ $route['uri'] }}
                                                            @if(!empty($route['name']))
                                                                <span class="text-muted">({{ $route['name'] }})</span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($method['used'])
                                                    <span class="label label-success">Used</span>
                                                @else
                                                    <span class="label label-default">Unused</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </section>
</div>
@endsection
