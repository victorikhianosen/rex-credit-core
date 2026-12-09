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

         @include('partials.search_bar')
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>Transfer Cash</h1>
        </section>

        <!-- Main content -->
        <section class="content">

            <div class="box box-info">
                <div class="box-body">
                    <form action="/savings/cash_source/transfer_cash_post" class="form-horizontal" method="post"
                        enctype="multipart/form-data" name="form" id="add_form">
                        @csrf
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Required Fields: </div>
                        </div>
                        <div class="form-group"><label form="" class="col-sm-3 control-label">From Payment</label>
                            <div class="col-sm-9"><select class="form-control cash_source_from_id_select"
                                    name="cash_source_from_id" id="inputFromSourceId" required>
                                    @foreach ($cash_sources as $cs)
                                        <option value="{{ $cs->id }}">{{ $cs->name }}</option>
                                    @endforeach
                                </select></div>
                        </div>
                        <div class="form-group"><label form="" class="col-sm-3 control-label">To Payment</label>
                            <div class="col-sm-9"><select class="form-control cash_source_to_id_select"
                                    name="cash_source_to_id" id="ScstCashToId" required>
                                    @foreach ($cash_sources as $cs)
                                        <option value="{{ $cs->id }}">{{ $cs->name }}</option>
                                    @endforeach
                                </select></div>
                        </div>
                        <div class="form-group">
                            <div class="col-sm-12">
                                <div class="well">Enter the date, time, and amount transferred in Notes(paper
                                    currency) and/or Coins.</div>
                            </div>
                        </div>
                        <div class="form-group"><label form="inputTransactionDate"
                                class="col-sm-3 control-label">Transaction Date</label>
                            <div class="col-sm-9"><input type="date" class="form-control date_select_"
                                    name="transaction_date" id="inputTransactionDate" value="" required>
                            </div>
                        </div>
                        <div class="form-group"><label form="inputTransactionTime"
                                class="col-sm-3 control-label">Transaction Time</label>
                            <div class="col-sm-9">
                                <div class="bootstrap-timepicker"><input type="time" class="form-control timepicker_"
                                        name="transaction_time" id="inputTransactionTime" value=""
                                        required></div>
                            </div>
                        </div>
                        <div class="form-group"><label form="inputCashNotes" class="col-sm-3 control-label">Amount
                                Transferred in Notes</label>
                            <div class="col-sm-9"><input type="number" class="form-control decimal-2-places"
                                    name="transferred_notes" id="inputCashNotes"
                                    placeholder="Enter the amount of Notes" value=""></div>
                        </div>
                        <div class="form-group"><label form="inputCashCoins" class="col-sm-3 control-label">Amount
                                Transferred in Coins</label>
                            <div class="col-sm-9"><input type="number" class="form-control decimal-2-places"
                                    name="transferred_coins" id="inputCashCoins"
                                    placeholder="Enter the amount of Coins" value=""></div>
                        </div>
                        <div class="form-group"><label form="inputDescription" class="col-sm-3 control-label">Description
                                (optional)</label>
                            <div class="col-sm-9">
                                <textarea class="form-control" name="description" id="inputDescription" rows="5"></textarea>
                            </div>
                        </div>
                        <div class="box-footer">
                            <button type="button" class="btn btn-default"
                                onClick="parent.location='/savings/cash_source/view_cash_sources'">Back</button>
                            <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                        </div><!-- /.box-footer -->
                    </form>
                </div>
            </div>
            <script>
                $("#pre_loader").hide();
            </script>

        </section>

    </div>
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
    <script src="/plugins/timepicker/bootstrap-timepicker.min.js"></script>
    <script>
        $(function() {
            $('#add_form').on('submit', function(e) {

                $('.submit-button').prop('disabled', true);
                $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
                return true;
            });
            $('.date_select').datepick({

                defaultDate: '26/08/2024',
                showTrigger: '#calImg',
                yearRange: 'c-20:c+20',
                showTrigger: '#calImg',

                dateFormat: 'dd/mm/yyyy',
                minDate: '01/01/1980'
            });
            $(function() {
                $('.timepicker').timepicker({
                    showInputs: false
                })
            })

            $(".cash_source_from_id_select").select2({
                placeholder: "Select a value"


            });


            $(".cash_source_to_id_select").select2({
                placeholder: "Select a value"


            });

        })
    </script>
@endpush
