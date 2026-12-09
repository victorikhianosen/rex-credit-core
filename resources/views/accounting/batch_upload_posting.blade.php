@extends('layouts.admin')

@section('page-title')
{{ __('Batch Upload Posting') }}
@endsection

@push('page-script')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
@endpush

@section('content')
<div class="preload"></div>
<div class="wrapper">

    <div class="content-wrapper" style="background: #f8fafc;">
        <section class="content-header">
            <h1 class="text-center" style="font-weight:700; color:#2c3e50;">
                <i class="fas fa-upload"></i> Batch Upload Posting
            </h1>
            <p class="text-center text-muted mb-4">Upload your batch posting file (.xlsx or .csv) and process transactions automatically.</p>
            <h3 class="text-center text-muted mb-4">Financial Date: {{$businessDate}}</h3>
        </section>

        <div class="container" style="max-width: 800px; margin: 0 auto;">
            @php
                $grouped = collect($batchItems ?? [])->groupBy('batch_ref');
            @endphp
            @if(session('success'))
            <script>
                window.onload = function() {
                    toastr.success("{{ session('success') }}");
                }
            </script>
            @endif
            @if(session('error'))
            <div class="alert alert-danger shadow-sm rounded">
                <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
            </div>
            @endif
            @if(isset($errors) && $errors->any())
            <div class="alert alert-danger shadow-sm rounded">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                    <li><i class="fas fa-exclamation-circle"></i> {{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif


            <div class="card shadow-lg border-0 mt-4">
                <div class="card-body">
                    <form action="/posting/batch_upload_posting" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="batch_action" id="batch_action" value="preview">
                        <div class="form-group mb-4">
                            <label for="batch_file" class="font-weight-bold">
                                <i class="fas fa-file-upload"></i> Select Batch File (.xlsx or .csv):
                            </label>
                            <input type="file" name="batch_file" id="batch_file" class="form-control border-primary">
                            <small class="text-muted">Preview reads the file only. Submit will post using your current posting logic.</small>
                        </div>
                        <div class="d-flex" style="gap: 10px;">
                            <button type="submit" class="btn btn-gradient-primary flex-fill" id="preview_btn" style="background: linear-gradient(90deg,#007bff,#00c6ff); color:#fff; font-weight:600;">
                                <i class="fas fa-search"></i> Preview
                            </button>
                            <button
                                type="submit"
                                class="btn btn-success flex-fill"
                                id="submit_btn"
                                data-has-preview="{{ $previewMeta ? '1' : '0' }}"
                                {{ $previewMeta ? '' : 'disabled' }}
                                style="font-weight:600;"
                            >
                                <i class="fas fa-check-circle"></i> Submit
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            @if($previewMeta)
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-header bg-info text-white">
                    <strong>Preview (Read-Only)</strong>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <span class="badge badge-primary">File: {{ $previewMeta['original_name'] ?? '-' }}</span>
                        <span class="badge badge-secondary">Rows: {{ $previewMeta['row_count'] ?? 0 }}</span>
                        <span class="badge badge-success">Total Debit: {{ number_format((float)($previewMeta['total_debit'] ?? 0), 2) }}</span>
                        <span class="badge badge-success">Total Credit: {{ number_format((float)($previewMeta['total_credit'] ?? 0), 2) }}</span>
                    </div>

                    @if(!empty($previewRows))
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th>Row</th>
                                    <th>Account No</th>
                                    <th>Account Name</th>
                                    <th>Available Balance</th>
                                    <th>Debit</th>
                                    <th>Credit</th>
                                    <th>Posting Code</th>
                                    <th>Narration</th>
                                    <th>Instrument No</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($previewRows as $previewRow)
                                <tr>
                                    <td>{{ $previewRow['row_no'] ?? '-' }}</td>
                                    <td>{{ $previewRow['account_no'] ?? '' }}</td>
                                    <td>{{ $previewRow['account_name'] ?? '' }}</td>
                                    <td>
                                        @if(array_key_exists('available_balance', $previewRow) && $previewRow['available_balance'] !== null)
                                            &#8358;{{ number_format((float) $previewRow['available_balance'], 2) }}
                                        @else
                                            <span class="text-muted">N/A</span>
                                        @endif
                                    </td>
                                    <td>{{ number_format((float)($previewRow['debit'] ?? 0), 2) }}</td>
                                    <td>{{ number_format((float)($previewRow['credit'] ?? 0), 2) }}</td>
                                    <td>{{ $previewRow['posting_code'] ?? '' }}</td>
                                    <td>{{ $previewRow['narration'] ?? '' }}</td>
                                    <td>{{ $previewRow['instrument_no'] ?? '' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="alert alert-warning mb-0">No preview rows available.</div>
                    @endif
                </div>
            </div>
            @endif

            @if(session('posting_result'))
            @php($postingResult = session('posting_result'))
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-header bg-success text-white">
                    <strong>Posting Result</strong>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-bordered mb-0">
                        <tbody>
                            <tr>
                                <th style="width: 260px;">File</th>
                                <td>{{ $postingResult['original_name'] ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>{{ strtoupper($postingResult['status'] ?? 'UNKNOWN') }}</td>
                            </tr>
                            <tr>
                                <th>Batch Ref</th>
                                <td>{{ $postingResult['batch_ref'] ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Rows Processed</th>
                                <td>{{ $postingResult['row_count'] ?? 0 }}</td>
                            </tr>
                            <tr>
                                <th>Total Debit</th>
                                <td>{{ number_format((float)($postingResult['total_debit'] ?? 0), 2) }}</td>
                            </tr>
                            <tr>
                                <th>Total Credit</th>
                                <td>{{ number_format((float)($postingResult['total_credit'] ?? 0), 2) }}</td>
                            </tr>
                            <tr>
                                <th>GL Rows Prepared</th>
                                <td>{{ $postingResult['gl_rows_prepared'] ?? 0 }}</td>
                            </tr>
                            <tr>
                                <th>Savings Events Prepared</th>
                                <td>{{ $postingResult['savings_events_prepared'] ?? 0 }}</td>
                            </tr>
                            <tr>
                                <th>Journals Created</th>
                                <td>{{ $postingResult['journals_created'] ?? 0 }}</td>
                            </tr>
                            <tr>
                                <th>Savings Transactions Created</th>
                                <td>{{ $postingResult['savings_transactions_created'] ?? 0 }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            <div class="mt-5 text-center text-muted">
                <small>
                    <i class="fas fa-info-circle"></i>
                    The batch file should contain the following headers:<br>
                    <span class="badge badge-secondary">ACCOUNT NO</span>
                    <span class="badge badge-secondary">BRANCH CODE</span>
                    <span class="badge badge-secondary">DEBIT</span>
                    <span class="badge badge-secondary">CREDIT</span>
                    <span class="badge badge-secondary">POSTING CODE</span>
                    <span class="badge badge-secondary">NARRATION</span>
                    <span class="badge badge-secondary">INSTRUMENT NO</span>
                </small>
            </div>





            @if($grouped->isEmpty())
            <br>
            @else
            <h2 class="mb-4">Pending Batch Preview</h2>

            <style>
                #approvaldiv form {
                    display: inline;
                }
                .card-header strong {
                    padding: 0px 10px;
                }

            </style>

            @foreach($grouped as $batchRef => $items)
            <div class="card mb-5 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Batch Ref: {{ $batchRef }}</h4>
                    <div class="d-flex gap-2" id="approvaldiv">
                        {{-- Approve --}}
                        <form action="{{ route('batch.approve', $batchRef) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm"
                                onclick="return confirm('Approve this batch ({{ $batchRef }})?');">
                                Approve Batch
                            </button>
                        </form>

                        {{-- Reject --}}
                        <form action="{{ route('batch.reject', $batchRef) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm"
                                onclick="return confirm('Reject this batch ({{ $batchRef }})? This will delete entries.');">
                                Reject Batch
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card-body">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>GL / Account</th>
                                <th>Debit</th>
                                <th>Credit</th>
                                <th>Narration</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $item->link_type=='savings' ? $item->getBorrowerFirstName()  : $item->coa->name }}</td>
                                <td>{{ number_format($item->debit_amount, 2) }}</td>
                                <td>{{ number_format($item->credit_amount, 2) }}</td>
                                <td>{{ $item->narration }}</td>
                                <td>{{ ucfirst($item->status) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach
            @endif


        </div>
    </div>
</div>
@endsection

@push('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script>
    (function() {
        const actionInput = document.getElementById('batch_action');
        const fileInput = document.getElementById('batch_file');
        const previewBtn = document.getElementById('preview_btn');
        const submitBtn = document.getElementById('submit_btn');

        if (!actionInput || !fileInput || !previewBtn || !submitBtn) {
            return;
        }

        previewBtn.addEventListener('click', function() {
            actionInput.value = 'preview';
            fileInput.required = true;
        });

        submitBtn.addEventListener('click', function(event) {
            const hasPreview = submitBtn.dataset.hasPreview === '1';
            if (!hasPreview) {
                event.preventDefault();
                return false;
            }

            actionInput.value = 'submit';
            fileInput.required = false;
        });
    })();
</script>
@endpush
