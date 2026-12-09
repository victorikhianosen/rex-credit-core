@extends('layouts.admin')

@section('page-title')
{{ __('Rollback Business Day') }}
@endsection

@section('content')
<div class="content-wrapper">
    @include('partials.search_bar')

    <section class="content-header">
        <h1>
            Rollback Business Day
            <div style="float:right;">Financial Date: {{ optional(\App\Models\Company::find(auth()->user()?->company_id))->business_date . ' ' . date('H:i:s') ?? '—' }}</div>
        </h1>
    </section>

    <section class="content">
        <div class="box box-default">
            <div class="box-body">
                <form method="POST" action="{{ route('business.rollback.backup') }}" onsubmit="return confirm('Start backup for rollback tables now?');" style="margin:0;">
                    @csrf
                    <div class="form-group" style="max-width: 420px; margin-bottom: 10px;">
                        <label for="backup_label">Backup File Label (optional)</label>
                        <input
                            type="text"
                            class="form-control"
                            id="backup_label"
                            name="backup_label"
                            maxlength="80"
                            placeholder="e.g. before_loan_fix_feb16"
                            value="{{ old('backup_label') }}"
                        >
                        <small class="text-muted">If provided, this will prefix the backup filename.</small>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa fa-database"></i> Create Backup
                    </button>
                </form>
            </div>
        </div>

        <div class="box box-info">
            <div class="box-header with-border">
                <h3 class="box-title">Available Backups</h3>
            </div>
            <div class="box-body">
                @if(session('message'))
                    <div class="alert alert-success">{{ session('message') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                @if(session('backup_cache_key'))
                    <div id="backupStatusBanner" class="alert alert-info">
                        <i class="fa fa-spinner fa-spin"></i> Backup is running in the background&hellip;
                    </div>
                @endif

                @if($backups->isEmpty())
                    <p>No backups found for this company.</p>
                @else
                    <p>Select a backup date to rollback. This action is irreversible.</p>

                    {{-- Bulk-delete form lives OUTSIDE the table so no nesting occurs --}}
                    @canDelete <form id="bulkDeleteForm" method="POST" action="{{ route('business.rollback.bulk-delete') }}" style="margin:0 0 10px;">
                        @csrf
                        <div id="bulkDeleteHiddenInputs"></div>
                        <button type="button" id="bulkDeleteBtn" class="btn btn-danger btn-sm" disabled>
                            <i class="fa fa-trash"></i> Delete Selected (<span id="selectedCount">0</span>)
                        </button>
                    </form> @endcanDelete

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th style="width:36px;">
                                        <input type="checkbox" id="selectAll" title="Select all">
                                    </th>
                                    <th>Date</th>
                                    <th>File</th>
                                    <th>Size</th>
                                    <th>Created</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($backups as $backup)
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="row-check" value="{{ $backup['filename'] }}">
                                        </td>
                                        <td>{{ $backup['date'] ?? 'Unknown' }}</td>
                                        <td>{{ $backup['filename'] }}</td>
                                        <td>{{ $backup['size_human'] }}</td>
                                        <td>{{ $backup['timestamp'] ? date('Y-m-d H:i:s', $backup['timestamp']) : 'Unknown' }}</td>
                                        <td>
                                            <div style="display:flex; gap:8px; align-items:center;">
                                                <form method="POST" action="{{ route('business.rollback.run') }}" onsubmit="return confirm('Are you sure you want to rollback to this backup? This action is irreversible.');" style="margin:0;">
                                                    @csrf
                                                    <input type="hidden" name="backup" value="{{ $backup['filename'] }}">
                                                    <button type="submit" class="btn btn-danger btn-sm">Rollback</button>
                                                </form>
                                                <a href="{{ route('business.rollback.download', ['backup' => $backup['filename']]) }}" class="btn btn-success btn-sm">
                                                    <i class="fa fa-download"></i> Download
                                                </a>
                                                @canDelete <form method="POST" action="{{ route('business.rollback.delete') }}" onsubmit="return confirm('Delete this backup permanently?');" style="margin:0;">
                                                    @csrf
                                                    <input type="hidden" name="backup" value="{{ $backup['filename'] }}">
                                                    <button type="submit" class="btn btn-default btn-sm">Delete</button>
                                                </form> @endcanDelete
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </section>
</div>
@endsection

@push('script')
<script>
// Backup job status polling
(function () {
    var banner   = document.getElementById('backupStatusBanner');
    var cacheKey = @json(session('backup_cache_key'));
    if (!banner || !cacheKey) return;

    var statusUrl = '{{ route('business.rollback.backup-status') }}?key=' + encodeURIComponent(cacheKey);
    var interval = setInterval(function () {
        fetch(statusUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.status === 'done') {
                    clearInterval(interval);
                    banner.className = 'alert alert-success';
                    banner.innerHTML = '<i class="fa fa-check-circle"></i> ' + (data.message || 'Backup completed successfully.');
                    setTimeout(function () { window.location.reload(); }, 3000);
                } else if (data.status === 'failed' || data.status === 'expired') {
                    clearInterval(interval);
                    banner.className = 'alert alert-danger';
                    banner.innerHTML = '<i class="fa fa-times-circle"></i> ' + (data.message || 'Backup failed or timed out. Check the logs.');
                }
                // status === 'pending' — keep polling
            })
            .catch(function () { /* network blip — keep polling */ });
    }, 5000);
})();

// Bulk select + delete
(function () {
    var selectAll = document.getElementById('selectAll');
    var deleteBtn = document.getElementById('bulkDeleteBtn');
    var countSpan = document.getElementById('selectedCount');

    if (!selectAll || !deleteBtn) return;

    function updateBtn() {
        var checked = document.querySelectorAll('.row-check:checked').length;
        var total   = document.querySelectorAll('.row-check').length;
        countSpan.textContent   = checked;
        deleteBtn.disabled      = checked === 0;
        selectAll.checked       = checked === total && total > 0;
        selectAll.indeterminate = checked > 0 && checked < total;
    }

    selectAll.addEventListener('change', function () {
        document.querySelectorAll('.row-check').forEach(function (cb) {
            cb.checked = selectAll.checked;
        });
        updateBtn();
    });

    document.querySelectorAll('.row-check').forEach(function (cb) {
        cb.addEventListener('change', updateBtn);
    });

    // Bulk-delete: inject hidden inputs from checked rows, then submit.
    deleteBtn.addEventListener('click', function () {
        if (!confirm('Delete all selected backups? This cannot be undone.')) return;
        var form      = document.getElementById('bulkDeleteForm');
        var container = document.getElementById('bulkDeleteHiddenInputs');
        container.innerHTML = '';
        document.querySelectorAll('.row-check:checked').forEach(function (cb) {
            var input  = document.createElement('input');
            input.type = 'hidden';
            input.name = 'backups[]';
            input.value = cb.value;
            container.appendChild(input);
        });
        form.submit();
    });
})();
</script>
@endpush
