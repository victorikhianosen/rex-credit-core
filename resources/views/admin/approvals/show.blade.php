@extends('layouts.admin')

@section('page-title') Approval #{{ $pendingAction->id }} @endsection

@section('content')
<div class="content-wrapper">
    @includeIf('partials.search_bar')

    <section class="content-header">
        <h1>Approval #{{ $pendingAction->id }} <small>{{ $pendingAction->action_key }}</small></h1>
        <ol class="breadcrumb">
            <li><a href="/admin/index"><i class="fa fa-home"></i> Admin</a></li>
            <li><a href="{{ route('admin.approvals.index') }}">Approvals</a></li>
            <li class="active">#{{ $pendingAction->id }}</li>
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
            <div class="col-md-7">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">{{ $pendingAction->title }}</h3>
                        <div class="box-tools pull-right">@include('admin.approvals._status', ['status' => $pendingAction->status])</div>
                    </div>
                    <div class="box-body">
                        <p><strong>What will happen:</strong><br>{{ $pendingAction->summary }}</p>
                        <table class="table table-condensed">
                            <tr><th style="width:180px;">Maker</th><td>{{ $pendingAction->maker_name }}</td></tr>
                            <tr><th>Submitted</th><td>{{ optional($pendingAction->made_at)->format('Y-m-d H:i:s') }}</td></tr>
                            <tr><th>Amount</th><td>{{ $pendingAction->amount !== null ? number_format((float) $pendingAction->amount, 2) . ' ' . $pendingAction->currency : '—' }}</td></tr>
                            <tr><th>Approvals required</th><td>{{ $pendingAction->approvalCount() }} of {{ $pendingAction->approvals_required }}</td></tr>
                            <tr><th>Expires</th><td>{{ optional($pendingAction->ttl_expires_at)->format('Y-m-d H:i') }}</td></tr>
                            <tr><th>Subject</th><td>{{ $pendingAction->subject_type ? class_basename($pendingAction->subject_type) . ' #' . $pendingAction->subject_id : '—' }}</td></tr>
                            <tr><th>Payload hash</th><td><code style="font-size:11px;">{{ $pendingAction->payload_hash }}</code></td></tr>
                        </table>

                        <p><strong>Captured payload</strong></p>
                        <pre style="max-height:320px;overflow:auto;">{{ json_encode($pendingAction->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>

                        @if($pendingAction->execution_error)
                            <div class="alert alert-danger"><strong>Execution error:</strong> {{ $pendingAction->execution_error }}</div>
                        @endif
                        @if($pendingAction->execution_result)
                            <p><strong>Execution result</strong></p>
                            <pre>{{ json_encode($pendingAction->execution_result, JSON_PRETTY_PRINT) }}</pre>
                        @endif
                    </div>

                    @if(in_array($pendingAction->status, ['pending']) && auth()->id() !== (int) $pendingAction->maker_id)
                    <div class="box-footer">
                        <form method="POST" action="{{ route('admin.approvals.approve', $pendingAction->id) }}" style="display:inline-block;width:100%;">
                            @csrf
                            <div class="form-group">
                                <label>Decision comment <span class="text-red">*</span></label>
                                <textarea name="comment" class="form-control" rows="2" required maxlength="1000"></textarea>
                            </div>
                            <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> Approve &amp; execute</button>
                            <button type="submit" class="btn btn-danger" formaction="{{ route('admin.approvals.reject', $pendingAction->id) }}"><i class="fa fa-times"></i> Reject</button>
                        </form>
                    </div>
                    @elseif(auth()->id() === (int) $pendingAction->maker_id)
                    <div class="box-footer"><em class="text-muted">You submitted this action — a different authoriser must review it.</em></div>
                    @endif
                </div>
            </div>

            <div class="col-md-5">
                <div class="box box-default">
                    <div class="box-header with-border"><h3 class="box-title">Decisions</h3></div>
                    <div class="box-body">
                        @forelse($pendingAction->approvals as $ap)
                            <p>
                                <span class="label {{ $ap->decision === 'approved' ? 'label-success' : 'label-danger' }}">{{ ucfirst($ap->decision) }}</span>
                                <strong>{{ $ap->checker_name }}</strong> ({{ $ap->checker_role_snapshot ?: 'n/a' }})<br>
                                <small class="text-muted">{{ optional($ap->decided_at)->format('Y-m-d H:i') }}</small><br>
                                {{ $ap->comment }}
                            </p>
                            <hr style="margin:8px 0;">
                        @empty
                            <p class="text-muted">No decisions yet.</p>
                        @endforelse
                    </div>
                </div>

                <div class="box box-default">
                    <div class="box-header with-border"><h3 class="box-title">History</h3></div>
                    <div class="box-body">
                        <ul class="list-unstyled">
                        @foreach($pendingAction->events as $ev)
                            <li><code>{{ $ev->event }}</code> — {{ $ev->actor_name ?: 'system' }}
                                <small class="text-muted">{{ optional($ev->created_at)->format('Y-m-d H:i:s') }}</small></li>
                        @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>

    </section>
</div>
@endsection
