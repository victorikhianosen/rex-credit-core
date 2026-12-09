@extends('layouts.admin')

@section('page-title')
{{ __('Home Branch') }}
@endsection


@push('page-script')
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css"
    href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript"
    src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
</script>
@endpush

@section('content')
<div class="content-wrapper">


    <!-- Main content -->
    <section class="content">
        <a href="https://x.loandisk.com/accounting/settings/opening_balances_select_branch.php">Back</a>
        <div class="box box-info">

            <div class="box-header with-border bg-info">
                <h3 class="box-title text-black"><b>Set Opening Date</b></h3>
            </div>
            <div class="box-body">
                <input type="hidden" name="edit_settings" value="1">
                <div class="form-group  col-sm-12">
                    <label for="inputCashAccrual" class="col-sm-6 control-label">Opening Date</label>
                    <div class="col-sm-6">
                        <input
                            type="text"
                            name="opening_date"
                            class="form-control date_select"
                            id="inputBranchCapitalDate"
                            placeholder="dd/mm/yyyy"
                            value="{{ \Carbon\Carbon::parse($branch->branch_open_date)->format('d/m/Y') }}"
                            required>
                        You should not post any transaction before this date to avoid accounting errors
                    </div>
                </div>

                <!-- Add a section for upload bulk opening balances -->
                <div class="form-group col-sm-12">
                    <label for="inputBulkUpload" class="col-sm-6 control-label">Bulk Upload Opening Balances (CSV)</label>
                    <div class="col-sm-6">
                        <form action="/admin/upload_opening_balances" method="post" enctype="multipart/form-data">
                            @csrf
                            <div class="col-sm-6">
                                <input type="file" name="opening_balances_file" class="form-control" accept=".csv">
                            </div>
                            <div class="col-sm-6 mt-2">
                                <button type="submit" class="btn btn-primary">Upload CSV</button>
                            </div>
                            <div class="col-sm-12">
                                <small>Upload a CSV file with columns: Code, Name, Debit, Credit <a href="/sample_trial_balance.csv">Download Sample</a></small>
                            </div>
                        </form>
                    </div>
                </div>


                <div class="col col-sm-12">
                    <input type="hidden" name="branch_id" value="{{$branch->id}}">
                    <div class="box-header with-border bg-info">
                        <h3 class="box-title text-black"><b>Set Opening Balances:</b></h3>
                    </div>
                </div>

                <div class="mb-3 text-center">
                    <strong>Total Debit:</strong> ₦{{ number_format($totalDebit, 2) }} &nbsp;
                    <strong>Total Credit:</strong> ₦{{ number_format($totalCredit, 2) }} &nbsp;
                    <strong>Status:</strong>
                    @if($isBalanced)
                    <span class="badge bg-success">Balanced</span>
                    @else
                    <span class="badge bg-danger">Not Balanced</span>
                    @endif
                </div>

                <div class="form-group  col-sm-12">
                    <form action="/admin/opening_balances" class="form-horizontal" method="post" enctype="multipart/form-data" id="form">
                        @csrf

                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr class="bg-gray">
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th class="text-bold bg-gray">Debit</th>
                                    <th class="text-bold bg-gray">Credit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($chartOfAccounts as $index => $coa)
                                <tr>
                                    <td>
                                        {{ $coa->code }}
                                        <input type="hidden" name="coa_id_balances[{{ $index }}]" value="{{ $coa->id }}">
                                    </td>
                                    <td><b>{{ $coa->name }}</b></td>
                                    <td>
                                        <input type="text" name="opening_balance_debit[{{ $index }}]"
                                            class="form-control numeral"
                                            placeholder="Debit Amount"
                                            value="{{ number_format($coa->debit_balance ?? 0, 2) }}">
                                    </td>
                                    <td>
                                        <input type="text" name="opening_balance_credit[{{ $index }}]"
                                            class="form-control numeral"
                                            placeholder="Credit Amount"
                                            value="{{ number_format($coa->credit_balance ?? 0, 2) }}">
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="mt-3 text-center">
                            <strong>Total Debit:</strong> ₦{{ number_format($totalDebit, 2) }} &nbsp;
                            <strong>Total Credit:</strong> ₦{{ number_format($totalCredit, 2) }} &nbsp;
                            <strong>Status:</strong>
                            @if($isBalanced)
                            <span class="badge bg-success">Balanced</span>
                            @else
                            <span class="badge bg-danger">Not Balanced</span>
                            @endif
                        </div>


                        <div class="form-group text-center mt-4">

                            <label class="col-sm-12 control-label"></label>
                            <div class="col-sm-12">
                                <button type="submit" class="btn btn-primary submit-button">Save Opening Balances</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
    </section>


</div>
@endsection


@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
<script src="https://cdn.jsdelivr.net/npm/cleave.js@1.6.0/dist/cleave.min.js"></script>
<script>
    $('.numeral').toArray().forEach(function(field) {
        new Cleave(field, {
            numeral: true,
            numeralDecimalMark: '.',
            delimiter: ','
        })
    });
</script>
<!-- REQUIRED JS SCRIPTS -->
<script type="text/javascript">
    $(".numeric").numeric();
    $(".positive").numeric({
        negative: false
    });
    $(".positive-integer").numeric({
        decimal: false,
        negative: false
    });
    $(".negative-integer").numeric({
        decimal: false,
        negative: true
    });
    $(".decimal-2-places").numeric({
        decimalPlaces: 2
    });
    $(".decimal-4-places").numeric({
        decimalPlaces: 4
    });
    $("#remove").click(
        function(e) {
            e.preventDefault();
            $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").removeNumeric();
        }
    );
</script>
<script>
    $(function() {
        $('#inputBranchCapitalDate').datepick({

            defaultDate: '06/08/2025',
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',

            dateFormat: 'dd/mm/yyyy',
            minDate: '01/01/1980'
        });
    });
</script>
<script type="text/javascript">
    $('#form').on('submit', function(e) {

        $('.submit-button').prop('disabled', true);
        $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
        return true;
    });

    
</script>
@endpush