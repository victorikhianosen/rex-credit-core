@extends('layouts.admin')

@section('page-title') My Submissions @endsection

@section('content')
<div class="content-wrapper">
    @includeIf('partials.search_bar')

    <section class="content-header">
        <h1>My Submissions <small>Maker–Checker</small></h1>
        <ol class="breadcrumb">
            <li><a href="/admin/index"><i class="fa fa-home"></i> Admin</a></li>
            <li class="active">My Submissions</li>
        </ol>
    </section>

    <section class="content">
        <div class="box box-primary">
            <div class="box-body table-responsive" style="padding:0;">
                <table class="table table-hover" style="margin:0;">
                    <thead>
                        <tr>
                            <th style="width:60px;">#</th>
                            <th>Action</th>
                            <th>Summary</th>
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
                            <td>{{ $a->approvalCount() }} / {{ $a->approvals_required }}</td>
                            <td>@include('admin.approvals._status', ['status' => $a->status])</td>
                            <td>{{ optional($a->made_at)->format('Y-m-d H:i') }}</td>
                            <td><a href="{{ route('admin.approvals.show', $a->id) }}" class="btn btn-xs btn-default">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted" style="padding:24px;">You haven't submitted anything for approval.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="box-footer clearfix">{{ $pendingActions->links() }}</div>
        </div>
    </section>
</div>
@endsection
