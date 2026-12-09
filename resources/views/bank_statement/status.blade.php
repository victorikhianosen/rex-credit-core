@extends('layouts.admin')

@section('page-title')
    {{ __('Bank Statement Status') }}
@endsection

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')
        <section class="content-header">
            <h1>Bank Statement Request Status</h1>
        </section>

        <section class="content">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            {{-- Status Card --}}
            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title">Request ID: {{ $requestId }}</h3>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Status:</strong> <span id="statusBadge" class="label label-default">{{ $feedback['status'] ?? 'Checking...' }}</span></p>
                            <p><strong>Feedback:</strong> <span id="feedbackText">{{ $feedback['feedback'] ?? 'Loading...' }}</span></p>
                        </div>
                        <div class="col-md-6">
                            <button type="button" id="refreshBtn" class="btn btn-info btn-flat" onclick="checkFeedback()">
                                <i class="fa fa-refresh"></i> Refresh Status
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Confirm Card (visible when status is Ticket/TicketSent) --}}
            <div class="box box-warning" id="confirmCard" style="{{ in_array($feedback['status'] ?? '', ['Ticket', 'TicketSent']) ? '' : 'display:none;' }}">
                <div class="box-header with-border">
                    <h3 class="box-title">Confirm Statement</h3>
                </div>
                <div class="box-body">
                    <p>A ticket has been sent to the customer via SMS. Enter the ticket details below to confirm and retrieve the statement.</p>
                    <form action="{{ route('bank-statement.confirm') }}" method="post" class="form-horizontal">
                        @csrf
                        <input type="hidden" name="request_id" value="{{ $requestId }}">
                        @if ($loan_application_id)
                            <input type="hidden" name="loan_application_id" value="{{ $loan_application_id }}">
                        @endif
                        <div class="form-group">
                            <label class="col-sm-3 control-label">Ticket No:</label>
                            <div class="col-xs-9">
                                <input type="text" name="ticket_no" class="form-control"
                                    placeholder="e.g. 1137400-6" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-3 control-label">Password:</label>
                            <div class="col-xs-9">
                                <input type="text" name="password" class="form-control"
                                    placeholder="Password from SMS" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="col-sm-offset-3 col-xs-9">
                                <button type="submit" class="btn bg-olive btn-flat">Confirm & Retrieve Statement</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Download Card (visible when status is Sent/Success) --}}
            <div class="box box-success" id="downloadCard" style="{{ in_array($feedback['status'] ?? '', ['Sent', 'Success']) ? '' : 'display:none;' }}">
                <div class="box-header with-border">
                    <h3 class="box-title">Download Statement</h3>
                </div>
                <div class="box-body">
                    <p>The bank statement is ready. Enter the ticket number to download.</p>
                    <div class="form-horizontal">
                        <div class="form-group">
                            <label class="col-sm-3 control-label">Ticket No:</label>
                            <div class="col-xs-9">
                                <input type="text" id="downloadTicketNo" class="form-control"
                                    placeholder="e.g. 1137400-6">
                            </div>
                        </div>
                        <div class="form-group">
                            <div class="col-sm-offset-3 col-xs-9">
                                <a id="downloadPdf" href="#" class="btn bg-green btn-flat" onclick="doDownload('pdf')">
                                    <i class="fa fa-file-pdf-o"></i> Download PDF
                                </a>
                                <a id="downloadCsv" href="#" class="btn bg-blue btn-flat" onclick="doDownload('csv')">
                                    <i class="fa fa-file-excel-o"></i> Download CSV
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </section>
    </div>
@endsection

@push('script')
<script>
    function checkFeedback() {
        $('#refreshBtn').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Checking...');

        $.ajax({
            url: '{{ route("bank-statement.feedback", $requestId) }}',
            type: 'GET',
            success: function(data) {
                if (data.ok) {
                    $('#statusBadge').text(data.status);
                    $('#feedbackText').text(data.feedback);

                    // Update badge color
                    var labelClass = 'label-default';
                    if (['Ticket', 'TicketSent'].indexOf(data.status) !== -1) {
                        labelClass = 'label-warning';
                        $('#confirmCard').show();
                        $('#downloadCard').hide();
                    } else if (['Sent', 'Success'].indexOf(data.status) !== -1) {
                        labelClass = 'label-success';
                        $('#confirmCard').hide();
                        $('#downloadCard').show();
                    } else if (['Error', 'Fail', 'Failed', 'Invalid'].indexOf(data.status) !== -1) {
                        labelClass = 'label-danger';
                    } else if (data.status === 'Pending' || data.status === 'Confirm') {
                        labelClass = 'label-info';
                    }
                    $('#statusBadge').attr('class', 'label ' + labelClass);
                } else {
                    $('#feedbackText').text(data.message || 'Error checking status');
                }
            },
            error: function() {
                $('#feedbackText').text('Failed to check status. Please try again.');
            },
            complete: function() {
                $('#refreshBtn').prop('disabled', false).html('<i class="fa fa-refresh"></i> Refresh Status');
            }
        });
    }

    function doDownload(format) {
        var ticketNo = $('#downloadTicketNo').val();
        if (!ticketNo) {
            alert('Please enter the ticket number.');
            return;
        }
        var url = '/bank-statement/download/' + encodeURIComponent(ticketNo) + '/' + format;
        @if ($loan_application_id)
            url += '?loan_application_id={{ $loan_application_id }}';
        @endif
        window.location.href = url;
    }

    // Auto-check status on page load
    $(document).ready(function() {
        checkFeedback();
    });
</script>
@endpush
