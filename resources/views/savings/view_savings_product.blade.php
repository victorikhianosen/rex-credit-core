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
            <h1>Savings Products
                <!-- <small><a href="http://support.loandisk.com/support/solutions/articles/17000013613-view-savings-products" target="_blank">Help</a></small> -->
            </h1>
        </section>

        <!-- Main content -->
        <section class="content"><small><a href=" /admin/index">Back to Admin</a></small>
            <div class="box box-info">
                <!-- Main content -->
                <div class="box-body table-responsive">
                    <div class="btn-group-horizontal">
                        <a type="button" class="btn bg-olive margin-bottom" href="/savings/add_savings_product">Add Savings
                            Product</a>
                    </div>

                    <table id="view-branch-savings-transactions" class="table table-condensed table-hover dataTable"
                        style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">

                                <th>
                                    Product Name
                                </th>
                                <th>
                                    Type
                                </th>
                                <th class="">
                                    Interest Per Annum
                                </th>
                                <th>
                                    COT Rate
                                </th>

                                <th>
                                    Minimum Withdrawal Balance
                                </th>
                                <th class="">
                                    Allow Overdrawn
                                </th>
                                <th class="">
                                    Interest Rate Minimum Balance
                                </th>
                                <th class="not-export-col ">
                                    Branches
                                </th>
                                <th class="not-export-col">
                                    Action
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (count($records) < 1)
                                <tr>
                                    <td colspan="12" style="text-align:center;">
                                        <div class="bg-gray"
                                            style="height: 100px; align-items: center; justify-content: center; display: flex">
                                            <p class="text-center">No entries found</p>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                            @foreach ($records as $savings_prod)
                                <tr>

                                    <td>
                                        @if(in_array($savings_prod->account_type, ['savings', 'current', 'corporate']))
                                            <a href="/savings/search_savings?savings_product_id[]={{ $savings_prod->id }}">
                                                {{ $savings_prod->product_name }}
                                            </a>
                                        @else
                                            {{ $savings_prod->product_name }}
                                        @endif
                                    </td>
                                    <td>
                                        {{ ucwords(str_replace('_', ' ', $savings_prod->account_type)) }}
                                    </td>
                                    <td class="">
                                        @php
                                            $prodTiers = in_array($savings_prod->account_type, ['fixed_deposit', 'target_savings'])
                                                ? \App\Services\ProductRateResolver::productTiers($savings_prod)
                                                : [];
                                            $fmtRate = fn ($r) => rtrim(rtrim(number_format((float) $r, 2), '0'), '.') . '%';
                                        @endphp
                                        @if ($savings_prod->account_type == 'fixed_deposit')
                                            {{-- FD prices from tiers only; the flat rate is not used. --}}
                                            @foreach ($prodTiers ?: \App\Services\ProductRateResolver::FALLBACK_FD_TIERS as $t)
                                                {{ $t['min_days'] }}+ days: {{ $fmtRate($t['rate']) }}<br>
                                            @endforeach
                                            @unless ($prodTiers)
                                                <small class="text-muted">(default rates — no tiers set)</small>
                                            @endunless
                                        @else
                                            {{ $savings_prod->interest_rate_per_annum }}
                                            @if ($prodTiers)
                                                <br><small class="text-muted">default; tiers:
                                                    @foreach ($prodTiers as $t)
                                                        {{ $t['min_days'] }}+ days {{ $fmtRate($t['rate']) }}{{ $loop->last ? '' : ',' }}
                                                    @endforeach
                                                </small>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        {{ $savings_prod->cot_rate ?? '—' }}
                                    </td>

                                    <td>
                                        {{ $savings_prod->minimum_balance_for_withdrawal }}
                                    </td>
                                    <td class="">
                                        {{ $savings_prod->allow_savings_overdrawn == 1 ? 'Yes' : 'No' }}
                                    </td>
                                    <td class="">
                                        {{ $savings_prod->minimum_balance_for_interest_rate }}
                                    </td>
                                    <td class="">
                                        {{ implode(', ', $savings_prod->branches()->pluck('branch_name')->toArray()) }}
                                    </td>
                                    <td style="white-space:nowrap;">
                                        @php
                                            $pParam = in_array($savings_prod->account_type, ['fixed_deposit', 'placement', 'target_savings'])
                                                ? '?p=' . $savings_prod->account_type
                                                : '';
                                        @endphp
                                        <a href="/savings/add_savings_product/{{ $savings_prod->id }}{{ $pParam }}">Edit</a>
                                        &nbsp;|&nbsp;
                                        <a href="/savings/product/{{ $savings_prod->id }}/fees">Fees</a>
                                        @canDelete &nbsp;|&nbsp;
                                        <a href="/savings/delete_savings_product/{{ $savings_prod->id }}"
                                           onclick="return confirm('Delete this savings product? This cannot be undone if accounts are linked.');"
                                           class="text-red">Delete</a> @endcanDelete
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray">
                            <tr>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                                <th style="text-align:right"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <script type="text/javascript" language="javascript">
                $(document).ready(function() {
                    var dataTable = $('#view_savings_products').DataTable({
                        "paging": false,
                        "fixedHeader": {
                            "header": false,
                            "footer": false
                        },
                        "lengthChange": true,
                        "searching": true,
                        "ordering": false,
                        "info": false,
                        "autoWidth": true,
                        "iDisplayLength": 100,

                        "order": [
                            [0, "desc"]
                        ],
                        "drawCallback": function(settings) {
                            $("#view_savings_products").wrap("<div class='table-responsive'></div>");
                        }
                    });
                });
            </script>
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
    <script src="/plugins/timepicker/bootstrap-timepicker.min.js"></script>
    <script>
        $(function() {
            $('.timepicker').timepicker({
                showInputs: false
            })
        })
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".savings_product_id_select").select2({
                placeholder: "All Savings Products"

                    ,
                allowClear: true
            });

        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".trans_type_id_select").select2({
                placeholder: "All Transaction Types"

                    ,
                allowClear: true
            });

        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".trans_staff_id_select").select2({
                placeholder: "All Staff"

                    ,
                allowClear: true
            });

        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".trans_loan_officer_select").select2({
                placeholder: "All Loan Officers"

                    ,
                allowClear: true
            });

        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".savings_status_id_select").select2({
                placeholder: "All Savings Status"

                    ,
                allowClear: true
            });

        });
    </script>
    <script>
        $(function() {
            //Initialize Select2 Elements
            $(".bank_account_select").select2({
                placeholder: "All Bank Accounts"

                    ,
                allowClear: true
            });

        });
    </script>
@endpush
