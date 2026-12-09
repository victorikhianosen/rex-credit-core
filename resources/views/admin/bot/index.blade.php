@extends('layouts.admin')

@section('page-title')
In-App Bot
@endsection

@section('content')
<div class="content-wrapper">

    <section class="content-header">
        <h2>In-App Bot <small>Active in-app chat sessions</small></h2>
    </section>

    <section class="content">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif

        {{-- ── Start new chat ──────────────────────────────────────────────── --}}
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-plus-circle"></i> Start New Chat Session</h3>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-user"></i></span>
                            <input type="number" id="newBorrowerId" class="form-control"
                                   placeholder="Enter Borrower ID (e.g. 456780)"
                                   onkeydown="if(event.key==='Enter') openChat()">
                            <span class="input-group-btn">
                                <button class="btn btn-primary" type="button" onclick="openChat()">
                                    <i class="fa fa-comments"></i> Open Chat
                                </button>
                            </span>
                        </div>
                        <p class="help-block" style="margin-top:6px;">
                            <i class="fa fa-info-circle"></i>
                            Opens the chat tester for any borrower — even if they haven't started a session yet.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-comments"></i> Active In-App Bot Sessions</h3>
                <div class="box-tools pull-right">
                    <span class="badge bg-blue">{{ $conversations->total() }} total</span>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover table-bordered">
                    <thead>
                        <tr>
                            <th>Borrower</th>
                            <th>Session ID</th>
                            <th>State</th>
                            <th>Pending Action</th>
                            <th>Last Activity</th>
                            <th style="width:180px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($conversations as $conv)
                        @php
                            $stateColors = [
                                'idle'               => 'default',
                                'registering'        => 'warning',
                                'opening_account'    => 'info',
                                'sending_money'      => 'primary',
                                'buying_airtime'     => 'success',
                                'buying_data'        => 'success',
                                'buying_electricity' => 'success',
                                'buying_cable_tv'    => 'success',
                                'awaiting_otp'       => 'danger',
                                'awaiting_identity'  => 'warning',
                            ];
                            $borrowerId = str_replace('app:', '', $conv->phone);
                        @endphp
                        <tr>
                            <td>
                                @if($conv->borrower)
                                    <a href="/borrowers/{{ $conv->borrower->id }}" target="_blank">
                                        {{ $conv->borrower->first_name }} {{ $conv->borrower->last_name }}
                                    </a><br>
                                    <small class="text-muted">{{ $conv->borrower->email }}</small>
                                @else
                                    <span class="text-muted">Borrower #{{ $borrowerId }}</span>
                                @endif
                            </td>
                            <td><code>{{ $conv->phone }}</code></td>
                            <td>
                                <span class="label label-{{ $stateColors[$conv->state] ?? 'default' }}">
                                    {{ $conv->state ?? 'idle' }}
                                </span>
                            </td>
                            <td>{{ $conv->pending_action ?? '—' }}</td>
                            <td>{{ $conv->updated_at ? $conv->updated_at->diffForHumans() : '—' }}</td>
                            <td>
                                <a href="{{ route('admin.bot.chat', $borrowerId) }}"
                                   class="btn btn-xs btn-primary">
                                    <i class="fa fa-comments"></i> Chat
                                </a>

                                <form method="POST" action="{{ route('admin.bot.clear-session') }}"
                                      style="display:inline;"
                                      onsubmit="return confirm('Reset session for {{ $conv->phone }}?')">
                                    @csrf
                                    <input type="hidden" name="conversation_id" value="{{ $conv->id }}">
                                    <button type="submit" class="btn btn-xs btn-warning">
                                        <i class="fa fa-refresh"></i> Reset
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                No in-app bot sessions yet. Sessions appear here once a borrower chats in the app.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($conversations->hasPages())
            <div class="box-footer">
                {{ $conversations->links() }}
            </div>
            @endif
        </div>

    </section>
</div>
@endsection

@push('script')
<script>
function openChat() {
    var id = document.getElementById('newBorrowerId').value.trim();
    if (!id || isNaN(id)) {
        alert('Please enter a valid numeric Borrower ID.');
        return;
    }
    window.location.href = '/admin/bot/chat/' + id;
}
</script>
@endpush
