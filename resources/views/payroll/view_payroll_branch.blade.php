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
    <h1>View Payroll</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="box box-success">
      <div class="box-body table-responsive no-padding">
        <table class="table table-bordered table-condensed table-hover">
          <tr style="background-color: #F2F8FF">
            <th>
              <b>Staff</b>
            </th>
            <th>
              <b>Last Pay Date</b>
            </th>
            <th>
              <b>Last Gross Amount&#8358;</b>
            </th>
            <th>
              <b>Last Total Deductions&#8358;</b>
            </th>
            <th>
              <b>Last Paid Amount&#8358;</b>
            </th>
            <th>
              <b>Last Payslip</b>
            </th>
            <th>
              View/Modify
            </th>
          </tr>
          <tr>
            <td>
              <b>ope emma</b>
            </td>
            <td>

            </td>
            <td>
              <br>
            </td>
            <td>
              <br>
            </td>
            <td>
              <br>
            </td>
            <td width="120">
            </td>
            <td width="120">
              <div class="btn-group-horizontal">
                <a type="button" class="btn-xs bg-navy" href="/payroll/view_staff_payroll?payroll_staff_id[]=staff_66320">View All Payroll</a>
              </div>
            </td>
          </tr>

        </table>
      </div>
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