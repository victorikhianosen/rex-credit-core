@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
@endsection


@push('page-script')
    <link type="text/css" rel="stylesheet" href="/css/jquery.pwstabs.css">
    <script src="/include/js/jquery.pwstabs.js"></script>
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
    <div class="wrapper">
        <div class="content-wrapper" style="min-height: 1252px;">
            <div class="container-fluid searchBar">
                <form id="searchForm">
                    <div class="input-group" style="width: 100%;">
                        <div class="input-group-btn">
                            <button type="button" class="btn btn-default dropdown-toggle" name="category" id="category"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" value="Borrowers">
                                Borrowers <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a href="#" class="category">Borrowers</a></li>
                                <li><a href="#" class="category">Loans</a></li>
                                <li><a href="#" class="category">Savings</a></li>
                                <li><a href="#" class="category">Investors</a></li>
                            </ul>
                        </div>
                        <div class="input-group-btn">
                            <button type="button" class="btn btn-default dropdown-toggle" name="search_options"
                                id="search_options" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                                value="Branch #1">
                                Branch #1 <span class="caret"></span>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a href="#" class="search_options">Branch #1</a></li>
                                <li><a href="#" class="search_options">All Branches</a></li>
                            </ul>
                        </div>
                        <input type="text" class="form-control" name="search" id="search" placeholder="Search">
                        <div class="input-group-btn">
                            <button type="submit" class="btn btn-default" id="searchSubmit"><i class="fa fa-search"
                                    aria-hidden="true"></i></button>
                        </div>
                    </div>
                </form>
                <div class="searchBarResults py-0 ps" id="searchBarResults">
                    <div class="list-group" id="searchResults"></div>
                    <div class="ps__rail-x" style="left: 0px; bottom: 0px;">
                        <div class="ps__thumb-x" tabindex="0" style="left: 0px; width: 0px;"></div>
                    </div>
                    <div class="ps__rail-y" style="top: 0px; right: 0px;">
                        <div class="ps__thumb-y" tabindex="0" style="top: 0px; height: 0px;"></div>
                    </div>
                </div>
            </div>
            <script type="text/template" data-template="searchResultLineHeaderTemplate">
              <a href="#" class="list-group-item">Found ${count} results</a>
          </script>

            <script type="text/template" data-template="searchResultLineTemplate">
              <a href="${url}" class="list-group-item searchBarElement" onClick="searchOpenURL(event, '${url}'); return false;">
                  <i class="searchBarNewWindow fa fa-external-link" aria-hidden="true"></i>
                  <h4 class="list-group-item-heading">${title}</h4>
                  <p class="list-group-item-text">${description}</p>
              </a>
          </script>
            <!-- Content Header (Page header) -->
            <section class="content-header">
                <h1>Inter Bank Transfers</h1>
            </section>

            <!-- Main content -->
            <section class="content">
                <div class="box box-success">

                    <form class="form-horizontal" method="get" action="/accounting/dea/inter_bank_transfers/filter"
                        enctype="multipart/form-data">

                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <select class="form-control from_bank select2-hidden-accessible" name="from_bank[]"
                                        id="inputSearchFromCashBankAccount" multiple="" style="width: 100%;"
                                        data-select2-id="inputSearchFromCashBankAccount" tabindex="-1" aria-hidden="true">
                                        <option value="">Select Bank Account</option>

                                        @foreach ($banks as $bank)
                                            <option value="{{ $bank->id }}">{{ $bank->bank_account_name }}
                                            </option>
                                        @endforeach

                                    </select>
                                </div>
                                <div class="col-xs-6">
                                    <select class="form-control to_bank select2-hidden-accessible" name="to_bank[]"
                                        id="inputSearchToCashBankAccount" multiple="" style="width: 100%;"
                                        data-select2-id="inputSearchToCashBankAccount" tabindex="-1" aria-hidden="true">
                                        <option value="">Select Bank Account</option>

                                        @foreach ($banks as $bank)
                                            <option value="{{ $bank->id }}">{{ $bank->bank_account_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">

                                    <input type="date" name="from_date" class="form-control is-datepick"
                                        id="inputSearchFromDate" placeholder="From Date: dd/mm/yyyy" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="date" name="to_date" class="form-control is-datepick"
                                        id="inputSearchToDate" placeholder="To Date: dd/mm/yyyy" value="">
                                </div>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <input type="number" name="from_amount" class="form-control decimal-2-places"
                                        id="inputSearchFromAmount" placeholder="From Amount" value="">
                                </div>
                                <div class="col-xs-6">
                                    <input type="number" name="to_amount" class="form-control decimal-2-places"
                                        id="inputSearchToAmount" placeholder="To Amount" value="">
                                </div>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-2">
                                    <span class="input-group-btn">
                                        <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                                    </span>
                                    @if ($filterMode)
                                        <span class="input-group-btn">
                                            <button type="button" class="btn bg-purple  btn-flat"
                                                onclick="parent.location='/accounting/dea/inter_bank_transfers'">Reset!</button>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                    </form>
                </div><!-- /.box -->
                <div class="btn-group-horizontal">
                    <a type="button" class="btn bg-olive margin-right" href="/account/dea/add_inter_bank_transfers">Add
                        Inter Bank Transfer</a><a type="button" class="btn bg-gray margin-left"
                        href="/accounting/dea/inter_bank_transfers_csv">Upload
                        Inter Bank Transfer from CSV file</a>
                </div><br>
                <div class="row">
                    <div class="col-xs-6">
                        <div class="pull-left">
                            <div id="export_button">
                                <div class="dt-buttons btn-group"><button class="btn btn-default buttons-collection"
                                        tabindex="0" aria-controls="view-inter-bank-transfer" type="button"
                                        aria-haspopup="true" aria-expanded="false"><span>Export Data for this
                                            page</span></button> </div>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="box box-info">
                    <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                        <div class="col-sm-12 table-responsive">
                            <div id="view-inter-bank-transfer_wrapper"
                                class="dataTables_wrapper form-inline dt-bootstrap">
                                <div class="pull-left"></div>
                                <div id="view-inter-bank-transfer_processing"
                                    class="dataTables_processing panel panel-default" style="display: none;"><img
                                        src="/images/ajax-loader.gif"> Processing..</div>

                                <table class="table" style="width: 100%;">
                                    <thead>
                                        <tr style="background-color: #F9FAFB" role="row">
                                            <th class="not-export-col sorting_desc" rowspan="1" colspan="1">
                                                Action
                                            </th>
                                            <th rowspan="1" colspan="1">
                                                Branch
                                            </th>
                                            <th rowspan="1" colspan="1">
                                                From Bank Account
                                            </th>
                                            <th rowspan="1" colspan="1">
                                                To Bank Account
                                            </th>
                                            <th rowspan="1" colspan="1">
                                                Transfer Amount
                                            </th>
                                            <th rowspan="1" colspan="1">
                                                Transfer Date
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $total = 0;
                                        @endphp
                                        @foreach ($records as $record)
                                            @php
                                                $total += $record->transfer_amount;
                                            @endphp
                                            <tr>
                                                <td></td>
                                                <td>{{ $record->branch->branch_name }}</td>
                                                <td>{{ $record->from_bank->bank_account_name }}</td>
                                                <td>{{ $record->to_bank->bank_account_name }}</td>
                                                <td>{{ $record->transfer_amount }}</td>
                                                <td>{{ $record->transfer_date }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    @if (count($records) > 0)
                                        <tfoot class="bg-gray">
                                            <tr>
                                                <th rowspan="1" colspan="1"></th>
                                                <th rowspan="1" colspan="1"></th>
                                                <th rowspan="1" colspan="1"></th>
                                                <th rowspan="1" colspan="1"></th>
                                                <th rowspan="1" colspan="1">
                                                    {{ $total }}</th>
                                                <th rowspan="1" colspan="1"></th>
                                            </tr>
                                        </tfoot>
                                    @endif
                                </table>

                                @if (count($records) < 1)
                                    <div class="bg-gray"
                                        style="height: 100px; align-items: center; justify-content: center; display: flex">
                                        <p class="text-center">No entries found</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>


            </section>
        </div>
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
        $("#remove").click(function(e) {
            e.preventDefault();
            $(
                ".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places"
            ).removeNumeric();
        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".from_bank").select2({
                placeholder: "From Bank Account",

                allowClear: true,
            });
        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".to_bank").select2({
                placeholder: "To Bank Account",

                allowClear: true,
            });
        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".branches_select").select2({
                placeholder: "Branches",

                allowClear: true,
            });
        });
    </script>
@endpush
