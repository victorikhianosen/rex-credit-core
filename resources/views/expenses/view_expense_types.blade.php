@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
<script src="/include/js/cleave.min.js"></script>
@endpush

@section('content')


<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  @include('partials.search_bar')
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Expense Types
      <!-- <small><a href="/support/solutions/articles/17000016003-add-expense" target="_blank">Help</a></small> -->
    </h1>
  </section>

  <section class="content"><small><a href=" /admin/index">Back to Admin</a></small>
    <div class="box box-info">
      <div class="box-body table-responsive">
        <div class="btn-group-horizontal">
          <a type="button" class="btn bg-olive margin-bottom" href="/admin/add_expense_type">Add Expense Type</a>
        </div>
        <table id="view_expense_types" class="table table-bordered">
          <thead>
            <tr class="bg-gray">
              <th>Name</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            @if($expenses->isNotEmpty())
            @foreach ($expenses as $e)
            <tr>
              <td>{{$e->name}}</td>
              <td>
                <div class="btn-group-vertical">
                  <a type="button" class="btn btn-xs btn-default btn-block " href="/admin/add_expense_type/{{Crypt::encrypt($e->id)}}">Edit</a>
                  @canDelete <a type="button" onclick="return confirm('Are you sure?')" class="btn btn-xs btn-default btn-block" href="/admin/delete_expense_type/{{Crypt::encrypt($e->id)}}" actionconfirm="Delete">Delete</a> @endcanDelete
                </div>
              </td>
            </tr>
            @endforeach
            @else
            <tr>
              <td rowspan="2">No Expense Types found</td>
             
            </tr>
            @endif

          </tbody>
        </table>
      </div><!-- /.box-body -->
    </div><!-- /.box -->
    <script type="text/javascript" language="javascript">
      $(document).ready(function() {
        var dataTable = $('#view_expense_types').DataTable({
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
            $("#view_expense_types").wrap("<div class='table-responsive'></div>");
          }
        });
      });
    </script>
    <script>
      $("#pre_loader").hide();
    </script>

    </sec< /div><!-- /.content-wrapper -->
</div><!-- ./wrapper -->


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