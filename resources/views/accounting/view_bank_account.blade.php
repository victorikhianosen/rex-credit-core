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


        <!-- Content Wrapper. Contains page content -->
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
                <h1>Bank Accounts</h1>
            </section>

            <!-- Main content -->
            <section class="content"><small><a href=" /admin/index">Back to Admin</a></small>
                <div class="well well-am">You can create bank accounts below and then select these bank accounts in
                    categories like Add Loan, Add Repayment, Add Expenses, Add Other Income, Add Savings Transaction, Add
                    Asset Management, Add Payroll, and Add Investor Transaction.<br><br>Then you can visit <b>Accounting</b>
                    (left menu) and view the balances of your bank accounts.</div>
                <div class="box box-info">
                    <div class="box-body table-responsive">
                        <div class="btn-group-horizontal">
                            <a type="button" class="btn bg-olive margin-bottom" href="/accounting/dea/add_bank_account">Add
                                Bank Account</a>
                        </div>
                        <table id="view_collectors" class="table table-bordered">
                            <thead>
                                <tr class="bg-gray">
                                    <th>Name</th>
                                    <th>Branch Access</th>
                                    <th>Ledger</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Cash</td>
                                    <td>Applies to all branches.<br><br><a
                                            href="/accounting/dea/bank_accounts/disable_cash_for_branches">If
                                            you would like to disable/enable the Cash option for certain branches, click
                                            here</a>
                                    </td>
                                    <td>
                                        <a
                                            href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id=3">View</a>
                                    </td>
                                    <td>
                                        Active
                                    </td>
                                    <td>Locked
                                    </td>
                                </tr>

                                @foreach ($banks as $bank)
                                    <tr>
                                        <td>{{ $bank->bank_account_name }}</td>
                                        <td>
                                            @php
                                                $branches = $bank->getBranchesAttribute();
                                            @endphp
                                            @foreach ($branches as $key => $branch)
                                                {{ $key == count($branches) - 1 ? $branch->branch_name : $branch->branch_name . ',' }}
                                            @endforeach
                                        </td>
                                        <td>
                                            <a
                                                href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?coa_id=31896">View</a>
                                        </td>
                                        <td>{{ $bank->status }}</td>
                                        <td>
                                            <div class="btn-group-vertical">

                                                <a type="button" class="btn btn-xs btn-default btn-block "
                                                    href="/accounting/dea/add_bank_account/{{ $bank->id }}">Edit</a>
                                                @canDelete <a type="button" class="btn btn-xs btn-default btn-block  confirm_action"
                                                    href="/accounting/dea/bank_accounts/view_bank_accounts?bank_account_action=delete&amp;coa_id=31896"
                                                    actionconfirm="Delete">Delete</a> @endcanDelete
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div><!-- /.box-body -->
                </div><!-- /.box -->
                <script>
                    $("#pre_loader").hide();
                </script>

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
        $("#remove").click(
            function(e) {
                e.preventDefault();
                $(".numeric,.positive,.positive-integer,.decimal-2-places,.decimal-4-places").removeNumeric();
            }
        );
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".coa_type_select").select2({
                placeholder: "All Types",
                allowClear: true
            });

        });
    </script>
    <script>
        function activateTab(id) {
            $(".nav-link").removeClass("active")
            $(".group_table").addClass("d-none")
            $(`#${id}_nav`).addClass("active")
            $(`#${id}_table`).removeClass("d-none")
            return
        }
    </script>
@endpush
