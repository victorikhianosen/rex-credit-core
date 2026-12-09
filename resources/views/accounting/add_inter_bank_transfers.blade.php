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
    <div class="content-wrapper">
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
                            @foreach ($branches as $branch)
                                <li><a href="#" class="search_options">{{ $branch->branch_name }}</a></li>
                            @endforeach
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
            <div class="searchBarResults py-0" id="searchBarResults">
                <div class="list-group" id="searchResults"></div>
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
            <h1>Add Inter Bank Transfer</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-info">
                <div class="box-body">
                    <div class="well">
                        You can use this page to transfer funds between bank accounts. The system will do an
                        automated journal entry of Debit and Credit in the below selected bank accounts.
                    </div>
                    <form action="/accounting/dea/add_inter_bank_transfer/post" class="form-horizontal" method="post"
                        enctype="multipart/form-data" name="form" id="form">
                        @csrf
                        <input type="hidden" name="back_url" value="">
                        <div class="form-group">
                            <label for="inputInterBankTransferBranchId" class="col-sm-4 control-label">Select the
                                Branch in which the Transfer will be shown</label>
                            <div class="col-sm-8">
                                <select class="form-control" name="branch_id" id="inputInterBankTransferBranchId">
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}"> {{ $branch->branch_name }} (&#8358;)</option>
                                    @endforeach
                                </select>
                                You will only see the branches above to which you have access to.
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputInterBankTransferFromBankAccount" class="col-sm-4 control-label">From
                                Bank Account</label>
                            <div class="col-sm-8">
                                <select class="form-control" name="from_bank" id="inputInterBankTransferFromBankAccount">
                                    @foreach ($banks as $bank)
                                        <option value="{{ $bank->id }}">{{ $bank->bank_account_name }}</option>
                                    @endforeach

                                </select>

                            </div>
                        </div>
                        <div class="form-group">
                            <label for="inputInterBankTransferToBankAccount" class="col-sm-4 control-label">To Bank
                                Account</label>
                            <div class="col-sm-8">
                                <select class="form-control" name="to_bank" id="inputInterBankTransferToBankAccount">
                                    @foreach ($banks as $bank)
                                        <option value="{{ $bank->id }}">{{ $bank->bank_account_name }}</option>
                                    @endforeach
                                </select>

                            </div>
                        </div>
                        <div class="form-group">
                            <label for="" class="col-sm-4 control-label">Transfer
                                Date</label>
                            <div class="col-sm-8">
                                <input type="date" name="transfer_date" class="form-control"
                                    id="" placeholder="dd/mm/yyyy" value="" required>
                            </div>
                        </div>
                        <div class="form-group">

                            <label for="inputInterBankTransferAmount" class="col-sm-4 control-label">Transfer
                                Amount</label>
                            <div class="col-sm-8">
                                <input type="number" name="transfer_amount" class="form-control numeral"
                                    id="inputInterBankTransferAmount" placeholder="Number or decimal only" value=""
                                    required>
                            </div>

                        </div>

                        <div class="form-group">

                            <label for="inputIbDescription" class="col-sm-4 control-label">Description
                                (optional)</label>
                            <div class="col-sm-8">
                                <textarea name="description" class="form-control" id="inputIbDescription" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="box-footer">
                            <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
                            <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                        </div><!-- /.box-footer -->
                    </form>
                </div>
            </div>
    </div>
@endsection


@push('script')
    <script src="/plugins/select2/select2.full.min.js"></script>
    <script src="/include/js/confirm_dialog1.js"></script>
    <!-- <script src="/include/js/analytics_live.js"></script> -->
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
            $('#inputInterBankTransferDate').datepick({

                defaultDate: '05/08/2024',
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
