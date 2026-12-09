@extends('layouts.admin')

@section('page-title', 'Fraud Review - Held Accounts')

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>Fraud Review</h1>
    </section>

    <section class="content">
        <div class="box box-default">
            <div class="box-body">

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                @include('admin.fraud-review._subnav', ['active' => 'held'])

                <p class="text-muted" style="margin-bottom:16px;">
                    Accounts currently frozen by a fraud rule's auto-freeze (not a
                    manually-set PND — that's on the borrower's own Account Status
                    action). Releasing only restores the ability to transact; the
                    transaction that triggered the freeze was never debited in the
                    first place, so there's nothing to "complete" — the customer
                    simply retries.
                </p>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Status</th>
                                <th>Triggering Rule</th>
                                <th>Frozen Since</th>
                                <th style="width:120px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($held as $borrower)
                                @php $decision = $latestDecisions[$borrower->id] ?? null; @endphp
                                <tr>
                                    <td>
                                        <a href="/borrowers/kyc-review?borrower_id={{ $borrower->id }}">{{ $borrower->first_name }} {{ $borrower->last_name }}</a><br>
                                        <small class="text-muted">{{ $borrower->phone }}</small>
                                    </td>
                                    <td><span class="label label-warning">{{ ucfirst(str_replace('_', ' ', $borrower->status)) }}</span></td>
                                    <td>{{ $decision->rule ?? '—' }}</td>
                                    <td>{{ $decision ? \Carbon\Carbon::parse($decision->created_at)->format('M j, Y H:i') : '—' }}</td>
                                    <td>
                                        <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#release-{{ $borrower->id }}">Release</button>
                                    </td>
                                </tr>

                                <div class="modal fade" id="release-{{ $borrower->id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('admin.fraud_review.release') }}">
                                            @csrf
                                            <input type="hidden" name="borrower_id" value="{{ $borrower->id }}">
                                            <input type="hidden" name="risk_decision_id" value="{{ $decision->id ?? '' }}">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                    <h4 class="modal-title">Release {{ $borrower->first_name }} {{ $borrower->last_name }}</h4>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="text-muted">Triggering rule: <strong>{{ $decision->rule ?? 'unknown' }}</strong></p>

                                                    <div class="form-group">
                                                        <label>Review note (required)</label>
                                                        <textarea name="note" class="form-control" rows="3" required placeholder="Why is this legitimate? What did you check?"></textarea>
                                                    </div>

                                                    <div class="checkbox">
                                                        <label>
                                                            <input type="checkbox" name="create_exception" value="1" onchange="document.getElementById('exc-{{ $borrower->id }}').style.display = this.checked ? 'block' : 'none';">
                                                            Also stop this rule from flagging this customer again
                                                        </label>
                                                    </div>

                                                    <div id="exc-{{ $borrower->id }}" style="display:none; padding-left:20px; border-left:2px solid #ddd;">
                                                        <div class="form-group">
                                                            <label>Rule to exempt</label>
                                                            <input type="text" name="exception_rule" class="form-control" value="{{ $decision->rule ?? '' }}" placeholder="Leave as-is to exempt only the triggering rule">
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Exception type</label>
                                                            <select name="exception_mode" class="form-control">
                                                                <option value="suppress">Stop flagging entirely</option>
                                                                <option value="raise_threshold">Just raise this rule's amount floor</option>
                                                            </select>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>New floor amount (only used for "raise threshold")</label>
                                                            <input type="number" step="0.01" name="exception_floor" class="form-control" placeholder="e.g. 1000000">
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Expires after (months)</label>
                                                            <input type="number" name="exception_months" class="form-control" value="12" min="1" max="36">
                                                            <p class="help-block">Exceptions are never permanent by default — this one stops applying automatically after this many months unless renewed.</p>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-success">Release Account</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <tr><td colspan="5" class="text-center">No accounts currently held by an auto-freeze.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $held->links() }}

            </div>
        </div>
    </section>
</div>
@endsection
