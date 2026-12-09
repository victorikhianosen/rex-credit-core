@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
@endpush

@section('content')

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  @include('partials.search_bar')
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Staff Roles </h1>
  </section>

  <!-- Main content -->
  <section class="content"><small><a href=" /admin">Back to Admin</a></small>
    <div class="box box-info">
      <div class="box-body table-responsive">
        <div class="btn-group-horizontal">
          <a type="button" class="btn bg-olive margin-bottom" href="/admin/add_staff_role_account">Add Staff Role</a>
        </div>
        <table class="table table-bordered table-condensed table-hover table-responsive">
          <tr class="bg-gray">
            <th>Staff Role Name</th>
            <th>Permissions</th>
            <th>Action</th>
          </tr>
          @foreach ($roles as $role)
          <tr>
            <td>{{ $role->role_name }}</td>
            <td>
              <div class="btn-group-horizontal">
                <a type="button" class="btn bg-blue" href="{{ url('/admin/edit_staff_role_permissions_account', ['staff_role_id' => $role->id]) }}">Set Permissions</a>
              </div>
            </td>
            <td>
              <div class="btn-group-vertical">
                <a type="button" class="btn btn-xs btn-default btn-block" href="{{ url('/admin/add_staff_role_account', ['edit_staff_role' => 1, 'staff_role_id' => $role->id]) }}">Edit</a>
                @canDelete <a type="button" class="btn btn-xs btn-default btn-block confirm_action" href="?delete_staff_role_id=1&staff_role_id={{ $role->id }}" actionconfirm="Delete">Delete</a> @endcanDelete
              </div>
            </td>
          </tr>
          @endforeach
        </table>

      </div><!-- /.box-body -->
    </div><!-- /.box -->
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