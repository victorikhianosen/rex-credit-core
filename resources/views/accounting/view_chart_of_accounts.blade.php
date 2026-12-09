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
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    @include('partials.search_bar')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Chart of Accounts</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-success">

            <form class="form-horizontal" method="get" action="/accounting/dea/search_chart_of_account"
                enctype="multipart/form-data">
                <input type="hidden" name="search_coa" value="1">
                <div class="box-body">
                    <div class="row">
                        <div class="col-xs-6">
                            <input type="text" name="coa_code" class="form-control" id="inputCoaCode"
                                placeholder="Code" value="">
                        </div>
                        <div class="col-xs-6">
                            <input type="text" name="coa_name" class="form-control" id="inputCoaName"
                                placeholder="Name" value="">
                        </div>
                    </div>
                </div><!-- /.box-body -->
                <div class="box-body">
                    <div class="row">
                        <div class="col-xs-6">
                            <select class="form-control coa_type_select" name="coa_type[]" id="inputCoaType"
                                multiple="multiple" style="width: 100%;">
                                @foreach ($groups as $group)
                                <optgroup label="{{ $group->name }}">
                                    @foreach ($group->account_types as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                    @endforeach
                                </optgroup>
                                @endforeach

                            </select>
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
                                    onClick="parent.location='/accounting/dea/chart_of_account/view_chart_of_accounts'">Reset!</button>
                            </span>
                            @endif
                        </div>
                    </div>
                </div><!-- /.box-body -->
            </form>
        </div><!-- /.box -->
        <div class="row">
            <div class="col-xs-12">

                <div class="btn-group-horizontal">
                    <a type="button" class="btn bg-blue margin-bottom  margin-right"
                        href="/accounting/dea/add_bank_account">Add
                        Bank Account</a><a type="button" class="btn bg-red margin-bottom margin-right"
                        href="/accounting/dea/chart_of_account/add_chart_of_account/add_tax">Add Tax</a><a
                        type="button" class="btn bg-gray margin-bottom"
                        href="/accounting/dea/chart_of_account/add_chart_of_account">Add
                        Chart of Account</a>
                    <!-- <a
                        type="button" class="btn bg-gray margin-bottom"
                        href="/admin/gl-mapping">GL Mapping</a> -->
                </div>
            </div>
        </div>
        <div class="box no-border">
            <div class="loan_tabs">
                <div data-pws-tab="tab_all_accounts" data-pws-tab-name="All Accounts"></div>
                <div data-pws-tab="tab_assets" data-pws-tab-name="Assets"></div>
                <div data-pws-tab="tab_liabilities" data-pws-tab-name="Liabilities"></div>
                <div data-pws-tab="tab_equity" data-pws-tab-name="Equity"></div>
                <div data-pws-tab="tab_expenses" data-pws-tab-name="Expenses"></div>
                <div data-pws-tab="tab_revenue" data-pws-tab-name="Revenue"></div>
            </div>
        </div>

        <div class="bg-white p-3">
            <ul class="nav nav-tabs">
                <li class="nav-item">
                    <a class="nav-link active" id="all_nav" data-tab="all" onclick="activateTab('all_account_nav')"
                        aria-current="page" href="#">All Account</a>
                </li>
                @foreach ($groups as $group)
                <li class="nav-item">
                    <a class="nav-link" id="{{ str_replace(' ', '', $group->name . '_nav') }}"
                        data-tab="{{ str_replace(' ', '', $group->name) }}"
                        href="#">{{ str_replace(' ', '', $group->name) }}</a>
                </li>
                @endforeach


            </ul>

            <table class="table mt-3">
                <thead>
                    <tr>
                        <th scope="col">Code</th>
                        <th scope="col">Name</th>
                        <th scope="col">Type</th>
                        <th scope="col">Group</th>
                        <th scope="col">Cash Flow Type</th>
                        <th scope="col">Bring Forward</th>
                        <th scope="col">Ledger</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody class="group_table" id="all_account_nav_table">
                    @foreach ($coas as $coa)
                    <tr>
                        <td>{{ $coa->code }}</td>
                        <td> <a
                                href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?id={{ Crypt::encryptString($coa->id) }}">{{ $coa->name }}</a>
                        </td>
                        <td>{{ $coa->account_type->name ?? 'N/A' }}</td>
                        <td>{{ $coa->account_group->name ?? 'N/A' }}</td>
                        <td>{{ $coa->c_flow_type->name ?? 'N/A' }}</td>
                        <td>{{ $coa->bring_forward ?? 'N/A' }}</td>
                        <td><a
                                href="/accounting/dea/ledger/account_ledger/view_ledger_for_account?id={{ Crypt::encryptString($coa->id) }}">View</a>
                        </td>
                        <td>
                            @if($coa->status=='locked')
                            <a href="#">Locked</a>
                            @elseif($coa->status=='bank')
                            <a href="/accounting/bank_accounts/view_bank_accounts">View All Bank Accounts</a>
                            @elseif($coa->status=='editable')
                            <a href="/accounting/dea/chart_of_account/edit_chart_of_accounts/{{Crypt::encryptString($coa->id)}}">Edit</a> |
                            @canDelete <a onclick="return confirm('Are you sure? Action cannot be reversed!')" href="/accounting/dea/chart_of_account/delete_chart_of_accounts/{{Crypt::encryptString($coa->id)}}">Delete</a> @endcanDelete
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>

            </table>
            <div class="px-15">

            </div>
            @if (count($coas) < 1)
                <div class="bg-gray"
                style="height: 100px; align-items: center; justify-content: center; display: flex">
                <p class="text-center">No entries found</p>
        </div>
        @endif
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
        // Remove 'active' class from all nav links
        $(".nav-link").removeClass("active");

        // Add 'active' class to the clicked tab
        $("#" + id + "_nav").addClass("active");

        // Hide all rows initially
        $(".group_table tr").hide();

        // Show rows that match the selected tab
        if (id === "all") {
            // Show all rows if "All" tab is selected
            $(".group_table tr").show();
        } else {
            // Show rows where the group matches the tab id
            $(".group_table tr").filter(function() {
                return $(this).find("td").eq(3).text().trim().toLowerCase() === id.toLowerCase();
            }).show();
        }
    }

    $(document).ready(function() {
        // Initialize the "All" tab as active on page load
        activateTab("all");

        // Add click event listeners for each tab
        $(".nav-link").click(function(e) {
            e.preventDefault();
            const id = $(this).attr("data-tab");
            activateTab(id);
        });
    });
</script>

@endpush