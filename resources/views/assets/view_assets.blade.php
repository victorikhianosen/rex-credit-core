@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
@endsection


@push('page-script')
    <link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
    <script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
    <script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
    <script src="/include/js/cleave.min.js"></script>
@endpush

@section('content')


    <!-- Content Wrapper. Contains page content -->
    <!-- Content Wrapper. Contains page content -->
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
                            value="Sandbox">
                            Sandbox <span class="caret"></span>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a href="#" class="search_options">Sandbox</a></li>
                            <li><a href="#" class="search_options">All Branches where you have access</a></li>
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
        <section class="content-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h1>View Asset Management</h1>
            <div>
                <a href="{{ route('fixed-assets.export') }}" class="btn btn-success btn-flat" style="margin-right: 5px;">
                    <i class="fa fa-file-excel-o"></i> Export to Excel
                </a>
                <a href="{{ route('fixed-assets.create') }}" class="btn btn-primary btn-flat">
                    <i class="fa fa-plus"></i> Add Fixed Asset
                </a>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">Filter Asset Management</h3>
                </div>
                <form action="/asset_management/view_asset_management_branch" class="form-horizontal" method="post"
                    enctype="multipart/form-data">
                    <input type="hidden" name="search_post" value="1">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-12">
                                <select class="form-control asset_management_type_id_select"
                                    name="asset_management_type_id[]" id="inputAssetManagementTypeId" multiple="multiple"
                                    style="width: 100%;">
                                    <option value="633763">Bank Balance</option>
                                    <option value="633773">Brand</option>
                                    <option value="633766">Building</option>
                                    <option value="633762">Cash</option>
                                    <option value="633775">Copyright</option>
                                    <option value="633770">Equipments</option>
                                    <option value="633767">Furniture</option>
                                    <option value="633771">Goodwill</option>
                                    <option value="633765">Land</option>
                                    <option value="633769">Machinery</option>
                                    <option value="633772">Patents</option>
                                    <option value="633768">Plant</option>
                                    <option value="633764">Receivables</option>
                                    <option value="633774">Trademark</option>
                                </select>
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
                                <input type="text" name="search_purchase_from_date" class="form-control"
                                    id="inputSearchFromDate" placeholder="From Opening/Purchase Date: dd/mm/yyyy"
                                    value="" onclick="setSens('inputSearchPurchaseToDate', 'max');">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="search_purchase_to_date" class="form-control"
                                    id="inputSearchToDate" placeholder="To Opening/Purchase Date: dd/mm/yyyy"
                                    value="" onclick="setSens('inputSearchPurchaseFromDate', 'min');">
                            </div>

                        </div>
                    </div><!-- /.box-body -->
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
                                <input type="text" name="search_sold_from_date" class="form-control"
                                    id="inputSearchFromDate" placeholder="From Sold Date: dd/mm/yyyy" value=""
                                    onclick="setSens('inputSearchToSoldDate', 'max');">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="search_sold_to_date" class="form-control"
                                    id="inputSearchToDate" placeholder="To Sold Date: dd/mm/yyyy" value=""
                                    onclick="setSens('inputSearchFromSoldDate', 'min');">
                            </div>

                        </div>
                    </div><!-- /.box-body -->
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6"><b>Bank Accounts (Purchase):</b><br>
                                <select class="form-control bank_account_select"
                                    name="search_purchase_dea_cash_bank_account[]"
                                    id="inputSearchPurchaseDeaCashBankAccount" multiple="multiple" style="width: 100%;">
                                    <option value="">Select Bank Account</option>
                                    <option value="3">Cash</option>
                                </select>
                            </div>
                            <div class="col-xs-6"><b>Bank Accounts (Sold):</b><br>
                                <select class="form-control bank_account_select"
                                    name="search_sold_dea_cash_bank_account[]" id="inputSearchSoldDeaCashBankAccount"
                                    multiple="multiple" style="width: 100%;">
                                    <option value="">Select Bank Account</option>
                                    <option value="3">Cash</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                        <button type="button" class="btn bg-purple btn-flat pull-right"
                            onClick="parent.location='/asset_management/view_asset_management_branch'">Reset!</button>
                        </span>
                    </div>
                </form>
            </div><!-- /.box -->
            <div class="row">
                <div class="col-xs-6">
                    <div class="pull-left">
                        <div id="export_button">
                        </div>
                    </div>
                </div>
                <div class="col-xs-6">
                    <div class="pull-right">

                        <div class="btn-group-horizontal">
                            <a type="button" class="btn btn-default margin-right"
                                href="/datatable_download/download_data?step=1&filter_type=asset_management_branch">Export
                                Data for all pages</a><a type="button" class="btn btn-default"
                                href="/home/filter_table_columns?filter_type=asset_management">Show/Hide Columns</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="box box-default" style="margin-bottom:10px;">
                <div class="box-body" style="padding:10px 15px;">
                    <form method="GET" action="{{ route('fixed-assets.index') }}" style="display:flex;gap:8px;align-items:center;">
                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Search by name..."
                               value="{{ request('search') }}"
                               style="max-width:320px;">
                        <button type="submit" class="btn btn-primary btn-flat">
                            <i class="fa fa-search"></i> Search
                        </button>
                        @if(request('search'))
                        <a href="{{ route('fixed-assets.index') }}" class="btn btn-default btn-flat">Clear</a>
                        @endif
                    </form>
                </div>
            </div>

            <div class="box box-info">
                <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                    <div class="col-sm-12 table-responsive">
                        <table id="view-asset-management" class="table table-condensed table-hover dataTable"
                            style="width: 100%;">
                            <thead>
                                <tr style="background-color: #F9FAFB">
                                    <th class="not-export-col">
                                        Action
                                    </th>
                                    <th>
                                        Name
                                    </th>
                                    <th>
                                        Type
                                    </th>
                                    <th>
                                        Purchase Or Opening Value
                                    </th>
                                    <th>
                                        Opening/Purchase Price
                                    </th>
                                    <th>
                                        Purchase/Opening Date
                                    </th>

                                    <th>
                                        Monthly Depreciation
                                    </th>
                                    <th>
                                        Accumulated Depreciation
                                    </th>
                                    <th>
                                        Net Book Value
                                    </th>
                                    <th>
                                        Sold
                                    </th>
                                    <th>
                                        Sold Date
                                    </th>
                                    <th>
                                        Sold Price
                                    </th>
                                    <th>
                                        Bank Account (Sold)
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($assets)
                                    @foreach ($assets as $asset)
                                        <tr>
                                            <td>
                                                <!-- Edit Button -->
                                                <a type="button" class="btn btn-default btn-xs"
                                                    href="/fixed-assets/{{ $asset->id }}">
                                                    View Details <span class="fa fa-edit" aria-hidden="true"></span>
                                                </a>

                                                <a type="button" class="btn btn-default btn-xs"
                                                    href="{{ route('fixed-assets.edit', $asset->id) }}">
                                                    Edit <span class="fa fa-edit" aria-hidden="true"></span>
                                                </a>

                                                <!-- Delete Button (Form with DELETE request) -->
                                                @canDelete <form action="{{ route('fixed-assets.destroy', $asset->id) }}"
                                                    method="POST" style="display:inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-xs"
                                                        onclick="return confirm('Are you sure you want to delete this asset?');">
                                                        Delete <span class="fa fa-trash" aria-hidden="true"></span>
                                                    </button>
                                                </form> @endcanDelete
                                            </td>

                                            <td>{{ $asset->name }}</td>
                                            <td>{{ $asset->asset_type }}</td>
                                            <td>{{ $asset->is_purchased_or_opening_value == 0 ? 'Purchase' : 'Opening' }}
                                            </td>
                                            <td>{{ number_format((float)$asset->book_value, 2) }}</td>
                                            <td>{{ $asset->date }}</td>
                                            @php
                                                $bookVal = floatval($asset->book_value);
                                                $scrapVal = floatval($asset->scrap_value ?? 0);
                                                $lifespan = intval($asset->lifespan ?? 0);
                                                $frequency = strtolower($asset->depreciation_frequency ?? '');
                                                $monthlyDep = 0;
                                                if ($lifespan > 0) {
                                                    $periodDep = ($bookVal - $scrapVal) / $lifespan;
                                                    $monthlyDep = ($frequency === 'monthly') ? $periodDep : $periodDep / 12;
                                                } elseif (floatval($asset->depreciate_rate ?? 0) > 0) {
                                                    $periodAmount = $bookVal * (floatval($asset->depreciate_rate) / 100);
                                                    $monthlyDep = ($frequency === 'monthly') ? $periodAmount : $periodAmount / 12;
                                                }
                                            @endphp
                                            <td>{{ $monthlyDep > 0 ? number_format($monthlyDep, 2) : '-' }}</td>
                                            <td>{{ number_format(floatval($asset->accumulated_depreciation ?? 0), 2) }}</td>
                                            <td>{{ number_format(floatval($asset->net_book_value ?? 0), 2) }}</td>
                                            <td>{{ $asset->asset_sold == 1 ? 'Asset Sold' : 'Not Sold' }}</td>
                                            <td>{{ $asset->asset_sold == 1 ? $asset->sold_date : '-' }}</td>
                                            <td>{{ $asset->asset_sold == 1 ? number_format(floatval($asset->sold_value), 2) : '-' }}</td>
                                            <td>{{ $asset->asset_sold == 1 ? $asset->destination_sold_bank_account_id : '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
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
                                    <th style="text-align:right"></th>
                                    <th style="text-align:right"></th>
                                    <th style="text-align:right"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>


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
        $(function() {
            //Initialize Select2 Elements
            $(".asset_management_type_id_select").select2({
                placeholder: "All Types"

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
