@extends('layouts.admin')

@section('page-title')
{{ __('Transaction Monitor') }}
@endsection

@push('page-script')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<style>
    .type-credit { color: #27ae60; font-weight: 600; }
    .type-debit  { color: #e74c3c; font-weight: 600; }
    #liveDot { display:inline-block; width:9px; height:9px; border-radius:50%; background:#ccc; margin-right:5px; }
    #liveDot.on { background:#e74c3c; box-shadow: 0 0 0 rgba(231,76,60,.6); animation: pulse 1.5s infinite; }
    @keyframes pulse {
        0%   { box-shadow: 0 0 0 0 rgba(231,76,60,.6); }
        70%  { box-shadow: 0 0 0 6px rgba(231,76,60,0); }
        100% { box-shadow: 0 0 0 0 rgba(231,76,60,0); }
    }
    tr.flash-new { animation: flashNew 2s ease-out; }
    @keyframes flashNew {
        0%   { background-color: #fff8c4; }
        100% { background-color: transparent; }
    }
</style>
@endpush

@section('content')
<div class="wrapper">
    <div class="content-wrapper">
        <section class="content-header">
            <h1><i class="fa fa-broadcast-tower"></i> Transaction Monitor</h1>
        </section>
        <section class="content">
            <div class="box box-default">
                <div class="box-header with-border">
                    <form method="GET" action="{{ route('admin.transaction_monitor.index') }}" id="filterForm" class="form-inline" style="gap:8px; flex-wrap:wrap; display:flex;">
                        <span style="display:flex; align-items:center; gap:4px;">
                            <label for="from_date" style="margin:0; font-weight:600; font-size:12px;">From</label>
                            <input type="date" id="from_date" name="from_date" class="form-control input-sm" value="{{ request('from_date') }}">
                        </span>
                        <span style="display:flex; align-items:center; gap:4px;">
                            <label for="to_date" style="margin:0; font-weight:600; font-size:12px;">To</label>
                            <input type="date" id="to_date" name="to_date" class="form-control input-sm" value="{{ request('to_date') }}">
                        </span>
                        <select name="source" class="form-control input-sm">
                            <option value="all">All Sources</option>
                            <option value="savings"      {{ request('source') == 'savings'      ? 'selected' : '' }}>Savings</option>
                            <option value="repayment"    {{ request('source') == 'repayment'    ? 'selected' : '' }}>Loan Repayment</option>
                            <option value="disbursement" {{ request('source') == 'disbursement' ? 'selected' : '' }}>Loan Disbursement</option>
                            <option value="baas_pool"    {{ request('source') == 'baas_pool'    ? 'selected' : '' }}>BaaS Pool (FBO/Master)</option>
                        </select>
                        <select name="direction" class="form-control input-sm">
                            <option value="">Credit &amp; Debit</option>
                            <option value="credit" {{ request('direction') == 'credit' ? 'selected' : '' }}>Credit</option>
                            <option value="debit"  {{ request('direction') == 'debit'  ? 'selected' : '' }}>Debit</option>
                        </select>
                        <select name="channel" class="form-control input-sm">
                            <option value="">All Channels</option>
                            @foreach($channels as $ch)
                            <option value="{{ $ch }}" {{ request('channel') == $ch ? 'selected' : '' }}>{{ ucfirst($ch) }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="search" class="form-control input-sm" value="{{ request('search') }}" placeholder="Ref / Account / Name">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Filter</button>
                        <a href="{{ route('admin.transaction_monitor.index') }}" class="btn btn-default btn-sm">Reset</a>
                        <button type="button" id="exportCsvBtn" class="btn btn-success btn-sm"><i class="fa fa-file-csv"></i> Export CSV</button>

                        <span style="margin-left:auto; display:flex; align-items:center; gap:8px;">
                            <span id="liveDot"></span>
                            <label style="margin:0; font-weight:600; font-size:12px;">
                                <input type="checkbox" id="liveToggle"> Live
                            </label>
                        </span>
                    </form>
                </div>
                <div class="box-body table-responsive" style="padding:0">
                    <table class="table table-bordered table-hover table-condensed" style="font-size:12px;">
                        <thead style="background:#f5f5f5;">
                            <tr>
                                <th>Date / Time</th>
                                <th>Provider</th>
                                <th>Customer</th>
                                <th>Account</th>
                                <th>Type</th>
                                <th class="text-right">Amount</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Description</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="txnBody">
                            @include('admin.transaction_monitor._rows')
                        </tbody>
                    </table>
                </div>
                <div class="box-footer">
                    {{ $transactions->links() }}
                </div>
            </div>
        </section>
    </div>
</div>

@if($canReverse)
<div class="modal fade" id="reverseTxnModal" tabindex="-1" role="dialog" aria-labelledby="reverseTxnTitle">
    <div class="modal-dialog" role="document">
        <form method="POST" id="reverseTxnForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="reverseTxnTitle"><i class="fa fa-undo"></i> Reverse transaction</h4>
            </div>
            <div class="modal-body">
                <table class="table table-condensed" style="font-size:12px; margin-bottom:12px;">
                    <tr><th style="width:110px;">Reference</th><td data-field="reference"></td></tr>
                    <tr><th>Customer</th><td data-field="customer"></td></tr>
                    <tr><th>Account</th><td data-field="account"></td></tr>
                    <tr><th>Amount</th><td>&#8358;<span data-field="amount"></span></td></tr>
                    <tr><th>Category</th><td data-field="category"></td></tr>
                    <tr><th>Status</th><td data-field="status"></td></tr>
                </table>
                <p class="text-muted" style="font-size:12px;">
                    The customer's debit and its GL postings are reversed and the transaction is marked
                    <strong>reversed</strong>. A second authoriser must approve the request before it takes effect.
                </p>
                <div class="form-group">
                    <label for="reverseReason">Reason <span class="text-danger">*</span></label>
                    <textarea id="reverseReason" name="reason" class="form-control" rows="3" maxlength="1000" required></textarea>
                </div>
                @if($canOverride)
                <div class="checkbox" id="reverseOverrideWrap" style="display:none;">
                    <label>
                        <input type="checkbox" name="override" value="1">
                        I have confirmed with the provider that the funds did <strong>not</strong> leave
                        (needed when the provider can't confirm the transfer failed).
                    </label>
                </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger" id="reverseTxnSubmit">Submit reversal</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('script')
<script>
(function () {
    var pollUrl = @json(route('admin.transaction_monitor.poll'));
    var exportUrl = @json(route('admin.transaction_monitor.export'));
    var since = @json($serverTime);
    var seenKeys = new Set();
    document.querySelectorAll('#txnBody tr[data-key]').forEach(function (row) {
        seenKeys.add(row.getAttribute('data-key'));
    });

    var liveToggle = document.getElementById('liveToggle');
    var liveDot = document.getElementById('liveDot');
    var timer = null;

    function currentFilterParams() {
        var form = document.getElementById('filterForm');
        return new URLSearchParams(new FormData(form)).toString();
    }

    function poll() {
        var params = currentFilterParams();
        var url = pollUrl + '?' + params + (params ? '&' : '') + 'since=' + encodeURIComponent(since);

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                since = data.since || since;

                if (data.count > 0) {
                    var wrapper = document.createElement('tbody');
                    wrapper.innerHTML = data.html;
                    var rows = Array.from(wrapper.querySelectorAll('tr[data-key]')).reverse();

                    rows.forEach(function (row) {
                        var key = row.getAttribute('data-key');
                        if (seenKeys.has(key)) {
                            return;
                        }
                        seenKeys.add(key);
                        row.classList.add('flash-new');

                        var noResults = document.querySelector('#txnBody tr.no-results');
                        if (noResults) {
                            noResults.remove();
                        }

                        document.getElementById('txnBody').prepend(row);
                    });
                }
            })
            .catch(function () {
                // Silently ignore a failed poll; the next tick will retry.
            });
    }

    function startLive() {
        liveDot.classList.add('on');
        poll();
        timer = setInterval(poll, 5000);
    }

    function stopLive() {
        liveDot.classList.remove('on');
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
    }

    document.getElementById('exportCsvBtn').addEventListener('click', function () {
        var form = document.getElementById('filterForm');
        var fromDate = form.querySelector('#from_date').value;
        var toDate = form.querySelector('#to_date').value;

        if (!fromDate || !toDate) {
            alert('Please select a From and To date to export (max 5 days).');
            return;
        }

        var params = currentFilterParams();
        window.location.href = exportUrl + '?' + params;
    });

    var reverseUrlTemplate = @json(route('admin.transaction_monitor.reverse', ['id' => 0]));
    var reverseForm = document.getElementById('reverseTxnForm');
    if (reverseForm) {
        // Delegated: live-poll rows are added after page load.
        document.getElementById('txnBody').addEventListener('click', function (e) {
            var btn = e.target.closest('.js-reverse-txn');
            if (!btn) {
                return;
            }
            reverseForm.action = reverseUrlTemplate.replace(/\/0\/reverse$/, '/' + btn.dataset.id + '/reverse');
            ['reference', 'customer', 'account', 'amount', 'category', 'status'].forEach(function (field) {
                reverseForm.querySelector('[data-field="' + field + '"]').textContent = btn.dataset[field] || '—';
            });
            reverseForm.reset();
            var overrideWrap = document.getElementById('reverseOverrideWrap');
            if (overrideWrap) {
                overrideWrap.style.display = btn.dataset.category === 'outward_transfer' ? '' : 'none';
            }
            document.getElementById('reverseTxnSubmit').disabled = false;
            $('#reverseTxnModal').modal('show');
        });

        reverseForm.addEventListener('submit', function () {
            document.getElementById('reverseTxnSubmit').disabled = true;
        });
    }

    liveToggle.addEventListener('change', function () {
        if (this.checked) {
            startLive();
        } else {
            stopLive();
        }
    });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            stopLive();
            if (liveToggle.checked) {
                liveDot.classList.remove('on');
            }
        } else if (liveToggle.checked) {
            startLive();
        }
    });
})();
</script>
@endpush
