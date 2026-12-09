@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link type="text/css" rel="stylesheet" href="/css/jquery.pwstabs.css">
<script src="/include/js/jquery.pwstabs.js"></script>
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
                <h1>View Manual Journal</h1>
            </section>

            <!-- Main content -->
            <section class="content">
                <div class="box box-success">

                    <form class="form-horizontal" method="get" enctype="multipart/form-data">
                        <input type="hidden" name="search_journals" value="1">
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-12">
                                    <input type="text" name="journal_narration" class="form-control" id="inputJournalNarration" placeholder="Journal Narration" value="">
                                </div>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <script>
                                        $(function() {
                                            $('#inputSearchFromDate,#inputSearchToDate').datepick({
                                                onSelect: customRange,
                                                showTrigger: '#calImg',
                                                dateFormat: 'dd/mm/yyyy'
                                            });

                                            function customRange(dates) {
                                                if (this.id == 'inputSearchFromDate') {
                                                    $('#inputSearchToDate').datepick('option', 'minDate', dates[0] || null);
                                                } else {
                                                    $('#inputSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
                                                }
                                            }
                                        });
                                    </script>
                                    <input type="text" name="search_box_from_date" class="form-control" id="inputSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="" onclick="setSens('inputSearchToDate', 'max');">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="search_box_to_date" class="form-control" id="inputSearchToDate" placeholder="To Date: dd/mm/yyyy" value="" onclick="setSens('inputSearchFromDate', 'min');">
                                </div>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="text" name="search_box_from_amount" class="form-control decimal-2-places" id="inputSearchFromAmount" placeholder="From Amount" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="text" name="search_box_to_amount" class="form-control decimal-2-places" id="inputSearchToAmount" placeholder="To Amount" value="">
                                </div>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-2">
                                    <span class="input-group-btn">
                                        <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                                    </span>
                                    <span class="input-group-btn">
                                        <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/accounting/dea/journal/manual_journal/view_manual_journal.php'">Reset!</button>
                                    </span>
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                    </form>
                </div><!-- /.box -->
                <div class="row">
                    <div class="col-xs-12">

                        <div class="btn-group-horizontal">
                            <a type="button" class="btn bg-olive margin-bottom" href="/accounting/dea/journal/manual_journal/add_manual_journal?tab=tab_posted">Add Journal</a>
                        </div>
                    </div>
                </div>
                <div class="box no-border">
                    <div class="loan_tabs">
                        <div data-pws-tab="tab_posted" data-pws-tab-name="Posted"></div>
                        <div data-pws-tab="tab_draft" data-pws-tab-name="Draft"></div>
                        <div data-pws-tab="tab_deleted" data-pws-tab-name="Deleted"></div>
                    </div>
                </div>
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
    <script>
        $(document).ready(function() {
            var spinner = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> <b>Loading. Please wait...</b>';
            var menuClass = '.loan_tabs';

            var loadTab = function(tabName) {

                if (tabName) {
                    var d = document.querySelector('div[data-pws-tab="' + tabName + '"]');
                    if (d) {
                        if (d.innerHTML === "") {
                            d.innerHTML = spinner;
                        }
                        if (d.innerHTML === spinner) {
                            // here are remote page request
                            var url = "tabs/" + tabName + "?";
                            $('div[data-pws-tab="' + tabName + '"]').load(url);
                        }
                    }
                }
            };

            $(menuClass)
                .pwstabs({
                    effect: 'none',
                    responsive: true,
                    mobile_text: 'click here',
                    theme: 'pws_theme_grey',
                    defaultTab: 1,

                    onBeforeChange: function(tabName) {
                        loadTab(tabName);
                    },

                    onAfterInit: function() {
                        loadTab($(this.defaultTab).attr('data-pws-tab'));
                    }
                });
        });
    </script>

 @endpush