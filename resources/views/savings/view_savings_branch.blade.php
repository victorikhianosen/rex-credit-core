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
        <script>
            $(document).ready(function() {
                $(".slidingDiv").hide();
                $('.show_hide').click(function(e) {
                    $(".slidingDiv").slideToggle("fast");
                    var val = $(this).text() == "Click here to Hide" ? "Click here to Show" :
                        "Click here to Hide";
                    $(this).hide().text(val).fadeIn("fast");
                    e.preventDefault();
                });

            });
        </script>
        <p><mark><b>Advanced Search: <a href="#" class="show_hide">Click here to Show</a></b></mark></p>
        <div class="slidingDiv" style="display: none;">

            <div class="box box-success">

                <form class="form-horizontal" method="get" action="/savings/search_savings"
                    enctype="multipart/form-data">
                    <input type="hidden" name="search_savings" value="1">
                    <div class="box-body">
                        <p>All fields are optional. You can type or select as many fields as you like.</p>
                    </div><!-- /.box-body -->

                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="savings_borrower_name" class="form-control"
                                    id="inputSavingsBorrowerName" placeholder="Borrower Name or Business Name"
                                    value="">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="savings_account_number" class="form-control"
                                    id="inputSavingsAccountNumber" placeholder="Savings Account #" value="">
                            </div>
                        </div>
                    </div><!-- /.box-body -->

                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <select class="form-control savings_product_id_select" name="savings_product_id[]"
                                    id="inputProductId" multiple="multiple" style="width: 100%;">
                                    @foreach ($products as $product)
                                    <option value="{{ $product->id }}"
                                        {{ in_array($product->id, $selectedProductIds ?? []) ? 'selected' : '' }}>
                                        {{ $product->product_name }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-xs-6">
                                <select class="form-control savings_status_id_select" name="savings_status"
                                    id="inputSavingsStatusId2" style="width: 100%;">
                                    <option value=""></option>
                                    <option value="Active">Active</option>
                                    <option value="Zero Balance">Zero Balance</option>
                                    <option value="Overdrawn">Overdrawn</option>
                                    <option value="Closed">Closed</option>
                                </select>
                            </div>
                        </div>
                    </div><!-- /.box-body -->
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-12">
                                <span class="input-group-btn">
                                    <button type="button" class="btn bg-purple btn-flat pull-right"
                                        onClick="parent.location='/savings/view_savings_branch'">Reset!</button>
                                    <button type="submit" class="btn bg-olive btn-flat pull-right">Search!</button>
                                </span>
                            </div>
                        </div>
                    </div><!-- /.box-body -->
                </form>
            </div><!-- /.box -->
        </div>
        <div class="row">
            <div class="col-xs-6">
                <div class="pull-left">
                    <div id="export_button">
                    </div>
                </div>
            </div>
            {{-- <div class="col-xs-6">
                    <div class="pull-right">

                        <div class="btn-group-horizontal">
                            <a type="button" class="btn btn-default margin-right"
                                href="/datatable_download/download_data?step=1&filter_type=savings_accounts_branch">Export
                                Data for all pages</a><a type="button" class="btn btn-default"
                                href="/home/filter_table_columns?filter_type=view_savings_accounts_branch">Show/Hide
                                Columns</a>
                        </div>
                    </div>
                </div> --}}
        </div>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-savings-accounts-branch" class="table table-condensed table-hover dataTable"
                        style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                <th class="not-export-col">

                                </th>
                                <th>
                                    Name
                                </th>
                                <th>
                                    Account#
                                </th>
                                <th>
                                    Product
                                </th>
                                <th>
                                    Ledger Balance
                                </th>
                                <th>
                                    Available Balance
                                </th>
                                <th>
                                    Status
                                </th>
                                <th class="not-export-col">

                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($records as $saving)
                            <tr>
                                <td>
                                    <a type="button" class="btn btn-default btn-xs" href="/savings/view_savings_account?savings_id={{$saving->id}}">
                                        View <span class="fa fa-arrow" aria-hidden="true"></span>
                                    </a>
                                </td>
                                <td>
                                    {{ $saving->display_name }}
                                </td>

                                <td>{{ $saving->nuban }}</td>
                                <td>
                    @if($saving->savings_product)
                        <a href="/savings/search_savings?savings_product_id[]={{ $saving->savings_product->id }}">
                            {{ $saving->savings_product->product_name }}
                        </a>
                    @endif
                </td>
                                <td>{{ custom_format($saving->ledger_balance) }}</td>
                                <td>{{ custom_format($saving->available_balance) }}
                                </td>
                                <td>{{ $saving->status ?? 'Active' }}</td>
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
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="px-15">
                {{ $records->links() }}
            </div>
            <div class="text-muted text-center">
                Showing {{ $records->firstItem() }} to {{ $records->lastItem() }} of {{ $records->total() }} records
            </div>
        </div>


        @if (count($records) < 1)
            <div class="bg-gray" style="height: 100px; align-items: center; justify-content: center; display: flex">
            <p class="text-center">No entries found</p>
</div>
@endif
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
        $(".savings_status_id_select").select2({
            placeholder: "All Savings Status"

                ,
            allowClear: true
        });

    });
</script>
@endpush
