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
  <section class="content">
    <div class="box box-info">
      <form action="/admin/add_staff_role_account" class="form-horizontal" method="post" enctype="multipart/form-data">
        @csrf()
        <input type="hidden" name="back_url" value="">
        <input type="hidden" name="add_staff_role" value="1">
        
        @if(isset($role))
        <input type="hidden" name="edit_staff_role" value="1">
        <input type="hidden" name="role_id" value="{{isset($role) ? $role->id : ''}}">
        @endif


        <div class="box-body">
          <div class="form-group">

            <label for="inputStaffRoleName" class="col-sm-2 control-label">Staff Role Name</label>
            <div class="col-sm-10">
              <input type="text" name="staff_role_name" class="form-control" id="inputStaffRoleName" placeholder="Staff Role Name" value="{{isset($role) ? $role->role_name : ''}}" required>
            </div>

          </div>

        </div>
        <div class="box-footer">
          <button type="button" class="btn btn-default" onClick="parent.location=''">Back</button>
          <button type="submit" class="btn btn-info pull-right">Submit</button>
        </div><!-- /.box-footer -->
      </form>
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
@endpush