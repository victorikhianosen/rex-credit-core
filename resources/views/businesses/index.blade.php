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
    <script src="/include/js/cleave.min.js"></script>
@endpush


<style type="text/css">
    #progress {
        width: 500px;
        border: 1px solid #aaa;
        height: 20px;
    }

    #progress .bar {
        background-color: #ccc;
        height: 20px;
    }

    /* Keep dropdowns visible above responsive table wrapper on Businesses list */
        
    .table-responsive {
        overflow-x: visible !important;
    }

    .table {
        overflow: overlay !important;
    }

    .dropdown-menu {
        left: -170px !important;
        overflow: clip !important;
    }

</style>
<link rel="stylesheet" type="text/css" href="/css/perfect-scrollbar.css">
<link rel="stylesheet" type="text/css" href="/css/search_new.css">


@section('content')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">

        @include('partials.search_bar')


        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>List of Businesses
                <!-- <small><a href="/support/solutions/articles/17000013632-view-loan-products" target="_blank">Help</a></small> -->
            </h1>
        </section>

        <!-- Main content -->
        <section class="content"><small><a href="/admin/index">Back to Admin</a></small>
            <div class="box box-info">
                <div class="box-body table-responsive">
                    <div class="btn-group-horizontal">
                        <a type="button" class="btn bg-olive margin-bottom" href="/business">Add New Business </a>
                    </div>

                    <form method="GET" action="{{ route('businesses.index') }}" class="form-inline mb-3">
                        <label class="sr-only" for="business-search">Search</label>
                        <input id="business-search" type="text" name="search" class="form-control"
                            placeholder="Search businesses" value="{{ $search ?? '' }}">
                        <button type="submit" class="btn btn-default">Search</button>
                        @if (!empty($search))
                            <a class="btn btn-link" href="{{ route('businesses.index') }}">Clear</a>
                        @endif
                    </form>

                    <form method="GET" action="{{ route('business.export') }}" class="form-inline mb-3">

                        <label>Start Date:</label>
                        <input type="date" name="start_date" class="form-control mx-2"
                            value="{{ request('start_date') }}">

                        <label>End Date:</label>
                        <input type="date" name="end_date" class="form-control mx-2" value="{{ request('end_date') }}">

                        <button type="submit" id="exportBusiness" class="btn btn-success">
                            Export Business Applications
                        </button>

                    </form>

                    <div class="clearfix" style="margin-bottom:10px;">
                        <span class="label bg-olive" style="font-size:13px;">
                            Total Businesses: {{ number_format($businesses->total()) }}
                        </span>
                        <small class="text-muted pull-right">
                            @if ($businesses->total() > 0)
                                Showing {{ $businesses->firstItem() }}–{{ $businesses->lastItem() }}
                                of {{ number_format($businesses->total()) }}
                                &middot; Page {{ $businesses->currentPage() }} of {{ $businesses->lastPage() }}
                            @else
                                No results
                            @endif
                        </small>
                    </div>

                    <div class="businesses-table-wrap">
                    <table id="view_loan_products" class="table table-bordered">
                        <thead>
                            <tr class="bg-gray">
                                <th>Company / Business Name</th>
                                <th>Full Name</th>
                                <th>BDO Name</th>
                                <th>Business Type</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($businesses as $business)
                                <tr>
                                    <td>{{ $business->business_name ?? 'N/A' }}</td>

                                    <td>


                                        {{ optional($business->borrower)->first_name }}
                                        {{ optional($business->borrower)->last_name }}

                                    </td>
                                    <td>
                                        {{ $business->staff_name ?? 'N/A' }}
                                    </td>
                                    <td>
                                        {{ $business->business_type ?? '—' }}
                                    </td>
                                    <td>
                                        {{ $business->status ?? '—' }} <br>
                                        {{ $business->created_at?->format('F d, Y h:i a') ?? '—' }}
                                    </td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-xs btn-default dropdown-toggle" type="button"
                                                id="businessMenu{{ $business->id }}" data-toggle="dropdown"
                                                aria-haspopup="true" aria-expanded="false">
                                                <i class="fa fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-right"
                                                aria-labelledby="businessMenu{{ $business->id }}">
                                                <li><a target="_blank"
                                                        href="/businesses/{{ base64_encode($business->id) }}">View</a></li>
                                                {{-- <li><a
                                                        href="{{ route('businesses.edit', base64_encode($business->id)) }}">Edit</a>
                                                </li> --}}
                                                <li><a
                                                        href="{{ route('businesses.savings', base64_encode($business->id)) }}">View
                                                        Savings Accounts</a></li>
                                                <li><a
                                                        href="{{ route('businesses.terminals', base64_encode($business->id)) }}">View
                                                        Terminals</a></li>
                                                <li><a
                                                        href="{{ route('businesses.reassign-savings', base64_encode($business->id)) }}">Re-Assign
                                                        Savings Account</a></li>
                                                <li><a
                                                        href="{{ route('businesses.transactions', base64_encode($business->id)) }}">View
                                                        Transactions</a></li>
                                                <li>
                                                    <form method="POST"
                                                        action="{{ route('businesses.send-password-reset-link', base64_encode($business->id)) }}"
                                                        style="margin:0; padding:0;"
                                                        onsubmit="return confirm('Send password reset link to this borrower email?');">
                                                        @csrf
                                                        <button type="submit"
                                                            style="background:none;border:0;padding:3px 20px;width:100%;text-align:left;">
                                                            Send Password Reset Link
                                                        </button>
                                                    </form>
                                                </li>
                                                <li role="separator" class="divider"></li>
                                                @canDelete <li><a class="confirm_action"
                                                        href="?business_action=delete&business_id={{ base64_encode($business->id) }}"
                                                        actionconfirm="Delete">Delete</a></li> @endcanDelete
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                    <div class="clearfix">
                        <small class="text-muted pull-left" style="margin-top:28px;">
                            Page {{ $businesses->currentPage() }} of {{ $businesses->lastPage() }}
                        </small>
                        <div class="pull-right">
                            {{ $businesses->onEachSide(2)->links('pagination::bootstrap-4') }}
                        </div>
                    </div>

                </div><!-- /.box-body -->
            </div><!-- /.box -->
            <script type="text/javascript" language="javascript">
                $(document).ready(function() {
                    var dataTable = $('#view_loan_products').DataTable({
                        "paging": false,
                        "fixedHeader": {
                            "header": false,
                            "footer": false
                        },
                        "lengthChange": true,
                        "searching": false,
                        "ordering": false,
                        "info": false,
                        "autoWidth": true,
                        "iDisplayLength": 100,

                        "order": [
                            [0, "desc"]
                        ],
                        "drawCallback": function(settings) {}
                    });
                });
            </script>
            <script>
                $("#pre_loader").hide();
            </script>

        </section>
    </div><!-- /.content-wrapper -->
    =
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


        $('#exportBusiness').on('click', function() {
            // $('#loader').show();

            // Hide loader automatically after 2 seconds
            // (because file download will interrupt JS execution)
            setTimeout(function() {
                $('#loader').hide();
            }, 2000);
        });
    </script>
@endpush
