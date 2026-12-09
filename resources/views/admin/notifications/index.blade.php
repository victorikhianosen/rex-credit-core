@extends('layouts.admin')

@section('page-title')
{{ __('Push Notifications') }}
@endsection

@section('content')
<div class="content-wrapper">
  @include('partials.search_bar')
  <section class="content-header">
    <h1>Push Notifications</h1>
  </section>

  <section class="content">

    {{-- Send Form --}}
    <div class="box box-primary">
      <div class="box-header with-border">
        <h3 class="box-title">Send Push Notification</h3>
      </div>
      <div class="box-body">

        @if(session('success'))
          <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
          <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if($errors->any())
          <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
          </div>
        @endif

        <form method="POST" action="/admin/notifications/send" id="notif-form">
          @csrf

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control" value="{{ old('title') }}" required placeholder="e.g. Deposit Successful 🎉">
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label>Type</label>
                <select name="type" class="form-control">
                  <option value="general">General</option>
                  <option value="deposit">Deposit</option>
                  <option value="withdrawal">Withdrawal</option>
                  <option value="transfer">Transfer</option>
                  <option value="repayment">Repayment</option>
                  <option value="airtime">Airtime</option>
                  <option value="savings">Savings</option>
                  <option value="loan">Loan</option>
                  <option value="promo">Promo</option>
                  <option value="alert">Alert</option>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label>Deep Link URI</label>
                <input type="text" name="uri" class="form-control" value="{{ old('uri') }}" placeholder="/wallet or /loans">
              </div>
            </div>
          </div>

          <div class="form-group">
            <label>Body <span class="text-danger">*</span></label>
            <textarea name="body" class="form-control" rows="3" required placeholder="₦50,000.00 has been credited to your Rex Credit wallet.">{{ old('body') }}</textarea>
          </div>

          <div class="form-group">
            <label>Extra Data <small class="text-muted">(optional — valid JSON object)</small></label>
            <textarea name="data" class="form-control" rows="3" placeholder='{"transactionId":"txn_abc123","amount":"50000.00"}'>{{ old('data') }}</textarea>
          </div>

          <div class="row">
            <div class="col-md-4">
              <div class="form-group">
                <label>Send To <span class="text-danger">*</span></label>
                <select name="target_type" class="form-control" id="target_type_select">
                  <option value="broadcast">All Users (Broadcast)</option>
                  <option value="user">Specific User</option>
                </select>
              </div>
            </div>
            <div class="col-md-8" id="borrower_field" style="display:none;">
              <div class="form-group">
                <label>Borrower ID</label>
                <input type="number" name="target_borrower_id" class="form-control" placeholder="Enter borrower ID">
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-lg">
            <i class="fa fa-paper-plane"></i> Send Notification
          </button>
        </form>
      </div>
    </div>

    {{-- History --}}
    <div class="box box-default">
      <div class="box-header with-border">
        <h3 class="box-title">Recent Notifications <small>(last 50)</small></h3>
      </div>
      <div class="box-body table-responsive no-padding">
        <table class="table table-hover table-striped">
          <thead>
            <tr>
              <th>Date</th>
              <th>Title</th>
              <th>Body</th>
              <th>Type</th>
              <th>Target</th>
              <th>Sent By</th>
              <th class="text-center">✓</th>
              <th class="text-center">✗</th>
            </tr>
          </thead>
          <tbody>
            @forelse($logs as $log)
            <tr>
              <td style="white-space:nowrap;">{{ \Carbon\Carbon::parse($log->created_at)->format('d M Y H:i') }}</td>
              <td>{{ $log->title }}</td>
              <td>{{ \Illuminate\Support\Str::limit($log->body, 60) }}</td>
              <td><span class="label label-default">{{ $log->type }}</span></td>
              <td>
                @if($log->target_type === 'user')
                  <span class="label label-info">User #{{ $log->target_borrower_id }}</span>
                @else
                  <span class="label label-warning">Broadcast</span>
                @endif
              </td>
              <td>{{ $log->sent_by_staff_id ? 'Staff #'.$log->sent_by_staff_id : 'System' }}</td>
              <td class="text-center text-success"><strong>{{ $log->success_count }}</strong></td>
              <td class="text-center text-danger"><strong>{{ $log->failure_count }}</strong></td>
            </tr>
            @empty
            <tr><td colspan="8" class="text-center text-muted">No notifications sent yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

  </section>
</div>
@endsection

@section('scripts')
<script>
document.getElementById('target_type_select').addEventListener('change', function () {
  document.getElementById('borrower_field').style.display = this.value === 'user' ? 'block' : 'none';
});
</script>
@endsection
