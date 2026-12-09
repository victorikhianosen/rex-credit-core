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
</style>
<link rel="stylesheet" type="text/css" href="/css/perfect-scrollbar.css">
<link rel="stylesheet" type="text/css" href="/css/search_new.css">


@section('content')

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">

  @include('partials.search_bar')


  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Loan Products
      <!-- <small><a href="/support/solutions/articles/17000013632-view-loan-products" target="_blank">Help</a></small> -->
    </h1>
  </section>

  <!-- Main content -->
  <section class="content"><small><a href="/admin/index">Back to Admin</a></small>
    <div class="box box-info">
      <div class="box-body table-responsive">
        <div class="btn-group-horizontal">
          <a type="button" class="btn bg-olive margin-bottom" href="/add_loan_products">Add Loan Product</a>
        </div>

        <table id="view_loan_products" class="table table-bordered">
          <thead>
            <tr class="bg-gray">
              <th>Name</th>
              <th>Branch Access</th>
              <th>Penalty Settings</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach($loanProducts as $loanProduct)
            <tr>
              <td>{{ $loanProduct->loan_product_name }}</td>
              
              <td>
                @if($loanProduct->branch_id == 'all')
                All Branches
                @else
                {{ $loanProduct->branch->branch_name ?? 'N/A' }}
                @endif
              </td>
              <td>
                <a href="/admin/edit_loan_penalty_settings?loan_product_id={{ $loanProduct->id }}">Set Penalty</a>
              </td>
              <td>
                @if($loanProduct->loan_status == '1')
                Active
                @else
                Inactive
                @endif
              </td>
              <td>
                <div class="btn-group-vertical">
                  <a type="button" class="btn btn-xs btn-default btn-block" href="/add_loan_products?loan_product_id={{ $loanProduct->id }}">Edit</a>
                  @canDelete <a type="button" class="btn btn-xs btn-default btn-block confirm_action" href="?loan_product_action=delete&loan_product_id={{ $loanProduct->id }}" actionconfirm="Delete">Delete</a> @endcanDelete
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
        var dataTable = $('#view_loan_products').DataTable({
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
            $("#view_loan_products").wrap("<div class='table-responsive'></div>");
          }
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
</script>
@endpush