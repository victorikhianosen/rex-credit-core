@extends('layouts.admin')

@section('page-title') Approval Queue @endsection

@section('content')
<div class="content-wrapper">
    @includeIf('partials.search_bar')

    <section class="content-header">
        <h1>Approval Queue <small>Maker–Checker</small></h1>
        <ol class="breadcrumb">
            <li><a href="/admin/index"><i class="fa fa-home"></i> Admin</a></li>
            <li class="active">Approvals</li>
        </ol>
    </section>

    <section class="content">

        @foreach (['success' => 'success', 'error' => 'danger'] as $key => $level)
            @if(session($key))
                <div class="alert alert-{{ $level }} alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {{ session($key) }}
                </div>
            @endif
        @endforeach

        <div class="row">
            <div class="col-xs-4"><div class="small-box bg-yellow"><div class="inner"><h3>{{ $counts['pending'] }}</h3><p>Pending</p></div><div class="icon"><i class="fa fa-hourglass-half"></i></div></div></div>
            <div class="col-xs-4"><div class="small-box bg-aqua"><div class="inner"><h3>{{ $counts['approved'] }}</h3><p>Approved (executing)</p></div><div class="icon"><i class="fa fa-check"></i></div></div></div>
            <div class="col-xs-4"><div class="small-box bg-red"><div class="inner"><h3>{{ $counts['failed'] }}</h3><p>Failed</p></div><div class="icon"><i class="fa fa-exclamation-triangle"></i></div></div></div>
        </div>

        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">
                    @foreach (['open' => 'Open', 'pending' => 'Pending', 'failed' => 'Failed', 'all' => 'All'] as $k => $label)
                        <a href="{{ route('admin.approvals.index', ['status' => $k]) }}"
                           class="btn btn-xs {{ $status === $k ? 'btn-primary' : 'btn-default' }}">{{ $label }}</a>
                    @endforeach
                </h3>
                <div class="box-tools pull-right">
                    <a href="{{ route('admin.approvals.mine') }}" class="btn btn-xs btn-default"><i class="fa fa-user"></i> My submissions</a>
                </div>
            </div>
            <div class="box-body table-responsive" style="padding:0;">
                <table class="table table-hover" style="margin:0;">
                    <thead>
                        <tr>
                            <th style="width:60px;">#</th>
                            <th>Action</th>
                            <th>Summary</th>
                            <th style="width:130px;">Amount</th>
                            <th style="width:150px;">Maker</th>
                            <th style="width:120px;">Approvals</th>
                            <th style="width:110px;">Status</th>
                            <th style="width:150px;">Submitted</th>
                            <th style="width:80px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($pendingActions as $a)
                        <tr>
                            <td>{{ $a->id }}</td>
                            <td><code>{{ $a->action_key }}</code><br><small>{{ $a->title }}</small></td>
                            <td>{{ \Illuminate\Support\Str::limit($a->summary, 120) }}</td>
                            <td>{{ $a->amount !== null ? number_format((float) $a->amount, 2) : '—' }}</td>
                            <td>{{ $a->maker_name }}</td>
                            <td>{{ $a->approvalCount() }} / {{ $a->approvals_required }}</td>
                            <td>@include('admin.approvals._status', ['status' => $a->status])</td>
                            <td>{{ optional($a->made_at)->format('Y-m-d H:i') }}</td>
                            <td><a href="{{ route('admin.approvals.show', $a->id) }}" class="btn btn-xs btn-default">Review</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted" style="padding:24px;">Nothing here.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="box-footer clearfix">{{ $pendingActions->links() }}</div>
        </div>

    </section>
</div>
@endsection
