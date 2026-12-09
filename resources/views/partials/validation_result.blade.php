@extends('layouts.admin')

@section('page-title')
{{__('Project Dashboard')}}
@endsection

@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>

@endpush

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <section class="content-header">
        <h1>{{ $title ?? 'File Validation Result' }}</h1>
    </section>
    <section class="content">
        <div class="box box-danger">
            <div class="box-header with-border">
                <h3 class="box-title text-danger"><i class="fa fa-exclamation-triangle"></i> Validation Issues Found</h3>
            </div>
            <div class="box-body" style="overflow-y: scroll; max-height: 500px;">

                @if(isset($duplicateBVNs) && count($duplicateBVNs))
                <div class=" alert alert-danger">
                    <strong>Duplicate BVNs (already exist in your database):</strong>
                    <ul>
                        @foreach($duplicateBVNs as $dup)
                        <li>
                            <strong>Row {{ $dup['row'] }}:</strong>
                            {{ $dup['bvn'] }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($duplicateAccounts) && count($duplicateAccounts))
                <div class="alert alert-danger">
                    <strong>Duplicate Account Numbers (already exist):</strong>
                    <ul>
                        @foreach($duplicateAccounts as $dup)
                        <li>
                            <strong>Row {{ $dup['row'] }}:</strong>
                            {{ $dup['account_no'] }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($missingRecords) && count($missingRecords))
                <div class="alert alert-warning">
                    <strong>Missing Required Fields:</strong>
                    <ul>
                        @foreach($missingRecords as $rec)
                        <li>
                            <strong>Row {{ $rec['row'] }}:</strong>
                            {{ implode(', ', $rec['missing_fields']) }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($balanceMismatch) && count($balanceMismatch))
                <div class="alert alert-danger">
                    <strong>Validation Result:</strong>

                    {{-- Handle structured format (balanceErrors + rowErrors) --}}
                    @if(isset($balanceMismatch['balanceErrors']) || isset($balanceMismatch['rowErrors']))
                    @if(!empty($balanceMismatch['balanceErrors']))
                    <p class="mt-2"><strong>Balance Errors:</strong></p>
                    <ul>
                        @foreach($balanceMismatch['balanceErrors'] as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    @endif

                    @if(!empty($balanceMismatch['rowErrors']))
                    <p class="mt-3"><strong>Row Errors:</strong></p>
                    <ul>
                        @foreach($balanceMismatch['rowErrors'] as $err)
                        <li>
                            {{ is_array($err) ? json_encode($err) : $err }}
                        </li>
                        @endforeach
                    </ul>
                    @endif

                    {{-- Handle legacy mismatch rows --}}
                    @else
                    <p><strong>Savings Balance Mismatch:</strong></p>
                    <ul>
                        @foreach($balanceMismatch as $inv)
                        <li>
                            @if(is_array($inv))
                            <strong>Row {{ $inv['row'] ?? '-' }}:</strong>
                            {{ 'Account No: ' . ($inv['account_no'] ?? '-') }},
                            {{ 'Uploaded Balance: ' . ($inv['uploaded_balance'] ?? '-') }},
                            {{ 'Actual Balance: ' . ($inv['actual_balance'] ?? '-') }}
                            @else
                            {{ $inv }}
                            @endif
                        </li>
                        @endforeach
                    </ul>
                    @endif
                </div>
                @endif

                @if(isset($missingInterest) && count($missingInterest))
                <div class="alert alert-danger">
                    <strong>Missing Interest:</strong>
                    <ul>
                        @foreach($missingInterest as $inv)
                        <li>
                            <strong>Row {{ $inv['row'] }}:</strong>
                            {{'Account No: ' . $inv['account_no'] }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($invalidProducts) && count($invalidProducts))
                <div class="alert alert-danger">
                    <strong>Invalid Product(s):</strong>
                    <ul>
                        @foreach($invalidProducts as $inv)
                        <li>
                            <strong>Row {{ $inv['row'] }}:</strong>
                            {{ $inv['product'] }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($invalidBVNs) && count($invalidBVNs))
                <div class="alert alert-danger">
                    <strong>Invalid BVNs (not tied to any Customer):</strong>
                    <ul>
                        @foreach($invalidBVNs as $inv)
                        <li>
                            <strong>Row {{ $inv['row'] }}:</strong>
                            {{ $inv['bvn'] }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($ninNotFound) && count($ninNotFound))
                <div class="alert alert-danger">
                    <strong>NIN not tied to any Customer:</strong>
                    <ul>
                        @foreach($ninNotFound as $nin)
                        <li>
                            <strong>Row {{ $nin['row'] }}:</strong>
                            {{ $nin['nin'] }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($otherIssues) && count($otherIssues))
                <div class="alert alert-info">
                    <strong>Other Issues:</strong>
                    <ul>
                        @foreach($otherIssues as $issue)
                        <li>{{ $issue }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($invalidAccounts) && count($invalidAccounts))
                <div class="alert alert-info">
                    <strong>Invalid Accounts:</strong>
                    <ul>
                        @foreach($invalidAccounts as $issue)
                        <li>
                            <strong>Row {{ $issue['row'] }}:</strong>
                            {{ $issue['account_no'] }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($invalidDates) && count($invalidDates))
                <div class="alert alert-info">
                    <strong>Invalid Dates:</strong>
                    <ul>
                        @foreach($invalidDates as $issue)
                        <li>
                            <strong>Row {{ $issue['row'] }}:</strong>
                            {{ $issue['value'] ?? '' }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($missingBorrowers) && count($missingBorrowers))
                <div class="alert alert-danger">
                    <strong>Missing Borrowers:</strong>
                    <ul>
                        @foreach($missingBorrowers as $issue)
                        <li>
                            <strong>Row {{ $issue['row'] }}:</strong>
                            {{ $issue['account_no'] ?? '' }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($missingGlMappings) && count($missingGlMappings))
                <div class="alert alert-danger">
                    <strong>Missing Savings GL Mappings:</strong>
                    <ul>
                        @foreach($missingGlMappings as $issue)
                        <li>
                            <strong>Row {{ $issue['row'] }}:</strong>
                            {{ $issue['product'] ?? '' }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($invalidLedgerBalances) && count($invalidLedgerBalances))
                <div class="alert alert-danger">
                    <strong>Invalid Ledger Balances (negative):</strong>
                    <ul>
                        @foreach($invalidLedgerBalances as $issue)
                        <li>
                            <strong>Row {{ $issue['row'] }}:</strong>
                            {{ $issue['value'] ?? '' }}
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($invalidRolloverOptions) && count($invalidRolloverOptions))
                <div class="alert alert-danger">
                    <strong>Invalid Roll Over Option(s):</strong>
                    <p class="mb-1">Allowed values are: <em>NO ROLLOVER, DROP INTEREST MONTHLY &bull; NO ROLLOVER, PAY INTEREST UPFRONT &bull; NO ROLLOVER, PAY INTEREST END OF CONTRACT &bull; ROLL OVER PRINCIPAL AND INTEREST &bull; ROLL OVER PRINCIPAL, DROP INTEREST MONTHLY &bull; ROLL OVER PRINCIPAL, PAY INTEREST UPFRONT &bull; ROLL OVER PRINCIPAL, PAY INTEREST END OF CONTRACT</em></p>
                    <ul>
                        @foreach($invalidRolloverOptions as $issue)
                        <li>
                            <strong>Row {{ $issue['row'] }}:</strong>
                            &ldquo;{{ $issue['value'] }}&rdquo;
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @if(isset($futureDates) && count($futureDates))
                <div class="alert alert-danger">
                    <strong>Future Start Date(s) — Start Date cannot be later than the financial date ({{ $futureDates[0]['financial_date'] ?? '' }}):</strong>
                    <ul>
                        @foreach($futureDates as $issue)
                        <li>
                            <strong>Row {{ $issue['row'] }}:</strong>
                            Start Date <strong>{{ $issue['start_date'] }}</strong> is after the financial date <strong>{{ $issue['financial_date'] }}</strong>.
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif




                @if(
                (!isset($missingRecords) || !count($missingRecords)) &&
                (!isset($invalidProducts) || !count($invalidProducts)) &&
                (!isset($otherIssues) || !count($otherIssues)) &&
                (!isset($duplicateBVNs) || !count($duplicateBVNs)) &&
                (!isset($duplicateAccounts) || !count($duplicateAccounts)) &&
                (!isset($invalidBVNs) || !count($invalidBVNs)) &&
                (!isset($ninNotFound) || !count($ninNotFound)) &&
                (!isset($missingInterest) || !count($missingInterest)) &&
                (!isset($invalidDates) || !count($invalidDates)) &&
                (!isset($invalidAccounts) || !count($invalidAccounts)) &&
                (!isset($missingBorrowers) || !count($missingBorrowers)) &&
                (!isset($missingGlMappings) || !count($missingGlMappings)) &&
                (!isset($invalidLedgerBalances) || !count($invalidLedgerBalances)) &&
                (!isset($invalidRolloverOptions) || !count($invalidRolloverOptions)) &&
                (!isset($futureDates) || !count($futureDates)) &&
                (!isset($balanceMismatch) || !count($balanceMismatch))
                )
                <div class="alert alert-success">
                    <strong>No validation errors found. Your file is ready for processing.</strong>
                </div>
                @endif
            </div>
            <div class="box-footer">
                <a href="{{ url()->previous() }}" class="btn btn-default">Back</a>
            </div>
        </div>
    </section>
</div>
@endsection
