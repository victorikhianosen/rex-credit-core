@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
@endsection


@push('page-script')
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />
    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
@endpush

@section('content')

    <div class="content-wrapper">
        @include('partials.search_bar')
        <section class="content-header">
            <h1>Asset Management Types</h1>
        </section>

        <section class="content"><small><a href="/admin/index">Back to Admin</a></small>
            <div class="box box-info">
                <div class="box-body table-responsive">
                    <div class="btn-group-horizontal">
                        <a type="button" class="btn bg-olive margin-bottom" href="/admin/add_asset_management_type">Add
                            Asset Type</a>
                    </div>
                    <table id="view_asset_management_types" class="table table-bordered">
                        <thead>
                            <tr class="bg-gray">
                                <th>Name</th>
                                <th>Category</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($types->isNotEmpty())
                                @foreach ($types as $type)
                                    <tr>
                                        <td>{{ $type->name }}</td>
                                        <td>{{ $type->category }}</td>
                                        <td>
                                            <div class="btn-group-vertical">
                                                <a type="button" class="btn btn-xs btn-default btn-block"
                                                    href="/admin/add_asset_management_type/{{ Crypt::encrypt($type->id) }}">Edit</a>
                                                @canDelete <a type="button" onclick="return confirm('Are you sure?')"
                                                    class="btn btn-xs btn-danger btn-block"
                                                    href="/admin/delete_asset_management_type/{{ Crypt::encrypt($type->id) }}">Delete</a> @endcanDelete
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="3">No Asset Management Types found</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
            <script type="text/javascript">
                $(document).ready(function() {
                    $('#view_asset_management_types').DataTable({
                        "paging": false,
                        "lengthChange": true,
                        "searching": true,
                        "ordering": false,
                        "info": false,
                        "autoWidth": true,
                        "iDisplayLength": 100,
                        "order": [
                            [0, "asc"]
                        ],
                        "drawCallback": function(settings) {
                            $("#view_asset_management_types").wrap("<div class='table-responsive'></div>");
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
@endpush
