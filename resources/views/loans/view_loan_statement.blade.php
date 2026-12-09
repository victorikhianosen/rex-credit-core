@extends('layouts.admin')

@section('page-title')
{{__('View Loan Statement')}}
@endsection


@push('page-script')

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
     @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>View Loan Statement</h1>
    </section>
    <section class="content">
        <div class="box box-success">

            <form action="/downloads/download_loan_statement" class="form-horizontal" method="post" enctype="multipart/form-data">
                @csrf
                <div class="box-body">
                    <p class="text-center text-bold">All fields are optional. </p>
                    @if ($loans->count() > 1)
                    <div class="form-group">
                        <label for="inputLoanId" class="col-sm-3 control-label">Loan: </label>
                        <div class="col-xs-6">
                            <select required name="loan_id" class="form-control" id="inputLoanId">
                                @foreach ($loans as $loanOption)
                                <option value="{{ $loanOption->id }}">
                                    {{ $loanOption->loan_account_number ?: '#' . $loanOption->id }}
                                    - {{ number_format((float) $loanOption->loan_amount, 2) }}
                                    @if ($loanOption->loan_release_date) (released {{ \Carbon\Carbon::parse($loanOption->loan_release_date)->format('d M Y') }}) @endif
                                    @if ($loanOption->loan_status_name) - {{ $loanOption->loan_status_name }} @endif
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @else
                    <input type="hidden" name="loan_id" value="{{ $loans->first()->id }}">
                    @endif
                    <div class="form-group">

                        <label for="inputStatementFromDate" class="col-sm-3 control-label">From Date: </label>
                        <div class="col-xs-4">
                            <input required type="date" name="statement_from_date" class="form-control date_select is-datepick" id="inputStatementFromDate" value="">
                        </div>
                        <div class="col-sm-offset-3 col-xs-12">
                            <small>Leave this empty if you would like to generate the statement from the beginning of the loan schedule.</small>
                        </div>
                    </div>

                    <div class="form-group">

                        <label for="inputStatementToDate" class="col-sm-3 control-label">To Date: </label>
                        <div class="col-xs-4">
                            <input required type="date" name="statement_to_date" class="form-control date_select is-datepick" id="inputStatementToDate" placeholder="To Date: dd/mm/yyyy" value="">
                        </div>
                        <div class="col-sm-offset-3 col-xs-12">
                            <small>Leave this empty if you would like to generate the statement till the last date of the loan schedule.</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="col-sm-3 control-label">Order of transactions: </label>
                        <div class="col-xs-9">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="statement_order" id="inputOrderAsc" value="asc" checked="">
                                    Ascending Order &nbsp;&nbsp;
                                </label>
                                <label>
                                    <input type="radio" name="statement_order" id="inputOrderDesc" value="desc">
                                    Descending Order
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group d-none">
                        <label class="col-sm-3 control-label">Generate Statement:</label>
                        <div class="col-xs-9">
                            <div class="radio">
                                <label>
                                    <input type="radio" name="download_type" id="inputStatementPdf" value="pdf" checked="">
                                    Download in PDF &nbsp;&nbsp;
                                </label>
                                <label>
                                    <input type="radio" name="download_type" id="inputStatementExcel" value="excel">
                                    Download in Excel
                                </label>
                                &nbsp;&nbsp;&nbsp;
                            </div>
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    <span class="input-group-btn">
                        <button type="submit" class="btn bg-olive btn-flat pull-right">Generate Statement!</button>
                    </span>
                </div>
            </form>
        </div><button type="button" class="btn btn-default" onclick="self.close()">Close Window</button>
        <script>
            $("#pre_loader").hide();
        </script>

    </section>
    <!-- Main content -->

</div><!-- /.content-wrapper -->

@endsection

@push('script')

<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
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

@endpush