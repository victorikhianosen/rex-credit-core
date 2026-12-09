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
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        @include('partials.search_bar')
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>View Savings Accounts</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-success">

                <form action="/savings/download_savings_statement" target="_blank" class="form-horizontal" method="post"
                    enctype="multipart/form-data">
                    @csrf()
                    <input type="hidden" name="search_savings_statement" value="1">
                    <input type="hidden" name="savings_id" value="{{ $savings_id }}">
                    <div class="box-body">
                        <p>All fields are optional. </p>
                    </div>

                    <div class="box-body">
                        <div class="form-group">

                            <label for="inputSavingsTransSearchFromDate" class="col-sm-3 control-label">Transactions Date
                                Range: </label>
                            <div class="col-xs-4">
                                <script>
                                    $(function() {
                                        $('#inputSavingsTransSearchFromDate,#inputSavingsTransSearchToDate').datepick({
                                            onSelect: customRange,
                                            showTrigger: '#calImg',
                                            dateFormat: 'dd/mm/yyyy'
                                        });

                                        function customRange(dates) {
                                            if (this.id == 'inputSavingsTransSearchFromDate') {
                                                $('#inputSavingsTransSearchToDate').datepick('option', 'minDate', dates[0] || null);
                                            } else {
                                                $('#inputSavingsTransSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
                                            }
                                        }
                                    });
                                </script>
                                <input type="text" name="trans_search_from_date" class="form-control"
                                    id="inputSavingsTransSearchFromDate" placeholder="From Date: dd/mm/yyyy" value=""
                                    onclick="setSens('inputSavingsTransSearchToDate', 'max');">
                            </div>
                            <div class="col-xs-5">
                                <input type="text" name="trans_search_to_date" class="form-control"
                                    id="inputSavingsTransSearchToDate" placeholder="To Date: dd/mm/yyyy" value=""
                                    onclick="setSens('inputSavingsTransSearchFromDate', 'min');">
                            </div>
                            <div class="col-sm-offset-3 col-xs-12">
                                <small>If you don't select any dates above, the system will generate all transactions for
                                    the savings account.</small>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputTransTypeId" class="col-sm-3 control-label">Transaction Type: </label>
                            <div class="col-xs-9">
                                <select class="form-control" name="trans_type_id" id="inputTransTypeId">
                                    <option value="0">All Transaction Types</option>
                                    <option value="1">Deposit</option>
                                    <option value="2">Withdrawal</option>
                                    <option value="8">Bank Fees</option>
                                    <option value="9">Interest</option>
                                    <option value="10">Dividend</option>
                                    <option value="11">System Generated Interest</option>
                                    <option value="12">System Generated Fee</option>
                                    <option value="13">Transfer In</option>
                                    <option value="14">Transfer Out</option>
                                    <option value="15">Commission</option>
                                    <option value="17">System Generated Withdrawal Fee</option>
                                </select>
                                <small></small>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputTransStaffId" class="col-sm-3 control-label">Staff who entered the
                                transactions: </label>
                            <div class="col-xs-9">
                                <select class="form-control" name="trans_staff_id" id="inputTransStaffId">
                                    <option value="0">All Staff</option>
                                    <option value="67226">Tommy Henry</option>
                                </select>
                                <small>Only staff who have entered transactions for this savings account are shown.<br>
                                    If you are searching for System Generated Interest/Fees, select All Staff.</small>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputSavingsOrderAsc" class="col-sm-3 control-label">Order of transactions: </label>
                            <div class="col-xs-9">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="savings_order" id="inputSavingsOrderAsc" value="asc"
                                            checked>
                                        Ascending Order &nbsp;&nbsp;
                                    </label>
                                    <label>
                                        <input type="radio" name="savings_order" id="inputSavingsOrderDesc"
                                            value="desc">
                                        Descending Order
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputcommentsDescription" class="col-sm-3 control-label">Generate Statement:</label>
                            <div class="col-xs-9">
                                <div class="radio">
                                    <label>
                                        <input type="radio" name="download_type" id="inputSavingsStatementPdf"
                                            value="pdf" checked>
                                        Download in PDF &nbsp;&nbsp;
                                    </label>
                                    <label>
                                        <input type="radio" name="download_type" id="inputSavingsStatementCsv"
                                            value="csv">
                                        Download in CSV &nbsp;&nbsp;
                                    </label>

                                    <label>
                                        <input type="radio" name="download_type" id="inputSavingsStatementPrint"
                                            value="print">
                                        Print Statement
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        <span class="input-group-btn">
                            <button type="button" class="btn bg-purple btn-flat pull-left"
                                onClick="parent.location='/savings/generate_savings_statement?savings_id={{ $savings_id }}'">Reset!</button>
                            <button type="submit" class="btn bg-olive btn-flat pull-right">Generate Statement!</button>
                            <a href="{{ route('bank-statement.request', $savings_id) }}"
                                class="btn bg-navy btn-flat pull-right" style="margin-right: 10px;">
                                Request Bank Statement
                            </a>
                        </span>
                    </div>
                </form>
            </div><button type="button" class="btn btn-default" onclick="self.close()">Close Window</button>
            <script>
                $("#pre_loader").hide();
            </script>

        </section>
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
