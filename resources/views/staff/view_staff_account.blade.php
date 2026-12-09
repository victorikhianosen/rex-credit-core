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
        @include('partials.admin_search')

        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>Staff<small><a href="/support/solutions/articles/17000013151-view-staff" target="_blank">Help</a></small></h1>
        </section>

        <!-- Main content -->
        <section class="content"><small><a href="/admin/index">Back to Admin</a></small>
            <div class="box box-info">
                <div class="box-body table-responsive">
                    <div class="btn-group-horizontal">
                        <a type="button" class="btn bg-olive margin-bottom" href="/staff/add_staff_account">Add Staff</a>
                        <button type="button" class="btn btn-default margin-bottom" style="margin-left:8px" data-toggle="modal" data-target="#importStaffModal">
                            <i class="fa fa-upload"></i> Import Staff (CSV)
                        </button>
                        <a href="/staff/import_staff_template" class="btn btn-link margin-bottom" style="margin-left:4px" title="Download CSV template">
                            <i class="fa fa-download"></i> Download Template
                        </a>
                    </div>

                    @if(session('success'))
                        @php $msg = session('success'); $parts = explode(' | Skipped: ', $msg, 2); @endphp
                        <div class="alert alert-success alert-dismissible">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            {{ $parts[0] }}
                            @if(session('new_password'))
                                <div class="margin-top-5">
                                    New password: <code style="font-size:1.1em;user-select:all;">{{ session('new_password') }}</code>
                                    (copy it now — it will not be shown again)
                                </div>
                            @endif
                            @if(isset($parts[1]))
                                <ul class="margin-top-5">
                                    @foreach(explode('; ', $parts[1]) as $line)
                                        <li class="text-warning">{{ $line }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif

                    <!-- Import Staff Modal -->
                    <div class="modal fade" id="importStaffModal" tabindex="-1" role="dialog">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <form action="/staff/import_staff" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                        <h4 class="modal-title">Import Staff from CSV</h4>
                                    </div>
                                    <div class="modal-body">
                                        <p class="text-muted">
                                            CSV columns: <code>first_name, last_name, email, role, gender, mobile, country</code><br>
                                            <strong>role</strong> must match an existing role name exactly (case-insensitive).<br>
                                            Staff are assigned to your current branch.
                                            No emails will be sent.
                                        </p>
                                        <div class="form-group">
                                            <label>Select CSV File</label>
                                            <input type="file" name="csv_file" accept=".csv,.txt" required class="form-control">
                                        </div>
                                        @if($errors->has('csv_file'))
                                            <div class="text-danger">{{ $errors->first('csv_file') }}</div>
                                        @endif
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Import</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <p>Search found <b>{{ $allstaff->count() }} results</b></p>
                    <table id="view_staff" class="table table-bordered table-hover">
                        <thead>
                            <tr class="bg-gray">
                                <th>Name</th>
                                <th>Contact Info</th>
                                <th style="width:150px">Role</th>
                                <th>Branch Access</th>
                                <th>Two-Factor Authentication</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($allstaff as $staff)
                                <tr>
                                    <td><b>{{ $staff->getNameAttribute() }}</b></td>
                                    <td>
                                        <b>Email: </b>{{ $staff->email }}

                                    </td>
                                    @if ($staff->user_id == auth()->user()->id)
                                        <td>{{ null !== $staff && null !== $staff->role ? $staff->role->role_name : '' }}</td>
                                    @else
                                        <td>{{ null !== $staff && null !== $staff->role ? $staff->role->role_name : '' }}<br>
                                        </td>
                                    @endif
                                    <td>{{ $staff->branch?->branch_name }}
                                    <td>
                                        @if ($staff && $staff->user && $staff->user->two_factors_auth)
                                            <div class="text-success"><b>Done</b></div>
                                        @else
                                            <div class="text-red"><b>Not Setup</b></div>
                                        @endif
                                    </td>
                                    <td><mark>{{ $staff->user->status ?? 'N/A' }}</mark>
                                    </td>
                                    <td>
                                        <div class="btn-group-vertical">

                                            <a type="button" class="btn btn-xs btn-default btn-block  confirm_action"
                                                href="/staff/reset_password/{{ $staff->id }}"
                                                actionconfirm="Reset Password">Reset Password</a>
                                            <a type="button" class="btn btn-xs btn-default btn-block "
                                                href="/staff/edit_staff_account/{{ $staff->id }}">Edit</a>
                                            <a type="button" class="btn btn-xs btn-danger btn-block confirm_action"
                                                href="/staff/delete_staff/{{ $staff->id }}"
                                                actionconfirm="Delete Staff">Delete Staff</a>
                                            @if($staff->user && $staff->user->totp_confirmed_at)
                                            <form method="POST" action="{{ route('staff.reset_2fa', ['staffUserId' => $staff->user_id]) }}" style="display:inline;width:100%;">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-warning btn-block confirm_action" actionconfirm="Reset 2FA for this staff member?">Reset 2FA</button>
                                            </form>
                                            @endif
                                            <!-- <a type="button" class="btn btn-xs btn-default btn-block  confirm_action" href="?resend_activation_email=1&staff_id={{ $staff->id }}" actionconfirm="Resend Activation Email">Resend Activation Email</a> -->
                                        </div>
                                    </td>

                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div><!-- /.box-body -->
            </div><!-- /.box -->
            <script type="text/javascript" language="javascript">
                $(document).ready(function() {
                    var dataTable = $('#view_staff').DataTable({
                        "paging": true, // <-- ENABLE pagination
                        "fixedHeader": {
                            "header": false,
                            "footer": false
                        },
                        "lengthChange": true,
                        "searching": true,
                        "ordering": false,
                        "info": true, // optional: shows "Showing X to Y of Z entries"
                        "autoWidth": true,
                        "pageLength": 10, // change from iDisplayLength (deprecated)

                        "order": [
                            [0, "desc"]
                        ],
                        "drawCallback": function(settings) {
                            $("#view_staff").wrap("<div class='table-responsive'></div>");
                        }
                    });
                });
            </script>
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
@endpush
