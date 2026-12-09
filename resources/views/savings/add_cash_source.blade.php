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
            <h1>Add Cash Safe</h1>
        </section>

        <!-- Main content -->
        <section class="content">

            <div class="box box-info">
                <div class="box-body">
                    <form action="/savings/cash_source/add_cash_source_post" class="form-horizontal" method="post"
                        enctype="multipart/form-data" name="form" id="add_form">
                        @csrf
                        <div class="panel panel-default">
                            <div class="panel-body bg-gray text-bold">Required Fields: </div>
                        </div>
                        <div class="form-group">
                            <div class="col-sm-12">
                                <div class="well">
                                    Below, enter the name of the cash source. This might be a Safe or a Vault
                                    located in the branch:
                                </div>
                            </div>
                        </div>
                        <div class="form-group"><label form="inputCashSafeName" class="col-sm-3 control-label">Name</label>
                            <div class="col-sm-9"><input type="text" class="form-control" name="name"
                                    id="inputCashSafeName" placeholder="Name" value="" required></div>
                        </div>
                        <div class="form-group">
                            <div class="col-sm-12">
                                <br>
                                <div class="well">
                                    Generally, in Safes where cash is stored, it is important to distinguish money
                                    from notes and coins. Notes are paper currency while coins are metal currency
                                    often round. Enter the opening balance of the Safe below:
                                </div>
                            </div>
                        </div>
                        <div class="form-group"><label form="inputOpeningBalanceNotes"
                                class="col-sm-3 control-label">Opening Balance in Notes</label>
                            <div class="col-sm-9"><input type="number" class="form-control decimal-2-places"
                                    name="opening_balance_notes" id="inputOpeningBalanceNotes" value="">
                            </div>
                        </div>
                        <div class="form-group"><label form="inputOpeningBalanceCoins"
                                class="col-sm-3 control-label">Opening Balance in Coins</label>
                            <div class="col-sm-9"><input type="number" class="form-control decimal-2-places"
                                    name="opening_balance_coins" id="inputOpeningBalanceCoins" value="">
                            </div>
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
                        </div>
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
    <script>
        $(function() {
            $('#add_form').on('submit', function(e) {

                $('.submit-button').prop('disabled', true);
                $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
                return true;
            });
        })
    </script>
@endpush
