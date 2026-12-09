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
    <h1>Approve Loans</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="well well-sm">To add/edit loan statuses, please visit <a href="/admin/index" target="_blank">Admin</a>(top menu) &#8594; <b> Loans</b> &#8594; <a href="/admin/loan_status/manage_loan_status" target="_blank">Manage Loan Status and Approvals</a>. There you can also give permission to staff members on which loan status they can approve. <b><a href="https://vimeo.com/394923166" target="_blank">Click here to watch a video on how it works</a></b>.</div>
    <div class="row">
      <div class="col-xs-12">
        <div class="box box-danger">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Processing</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">No loans found
              </div>
              <div class="col-xs-6">

                <p><span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #00DB1A"></span> <b>Processing</b> - 0 loans (not including child loans) - No Loans</p>
              </div>
            </div>
          </div><!-- /.box-body -->
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-xs-12">
        <div class="box box-danger">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Open</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">
                <canvas id="status_1_chart" style="height:265px"></canvas>
              </div>
              <div class="col-xs-6">

                <p><b>Open</b></p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #7AA4FF"></span> <b>Current</b> - 1 loans - <a href="/loans/approve_loans_branch?loan_status_unique_id=18&child_loan_status=1">Change</a></p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #D4DB00"></span> <b>Due Today</b> - 0 loans - No Loans</p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #C390D4"></span> <b>Missed Repayment</b> - 0 loans - No Loans</p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #DB0000"></span> <b>Arrears</b> - 0 loans - No Loans</p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #800080"></span> <b>Past Maturity</b> - 0 loans - No Loans</p>
              </div>
            </div>
          </div><!-- /.box-body -->
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-xs-12">
        <div class="box box-danger">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Defaulted</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">No loans found
              </div>
              <div class="col-xs-6">

                <p><span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #00DB1A"></span> <b>Defaulted</b> - 0 loans (not including child loans) - No Loans</p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #7AA4FF"></span> <b>Credit Counseling</b> - 0 loans - No Loans</p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #D4DB00"></span> <b>Collection Agency</b> - 0 loans - No Loans</p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #C390D4"></span> <b>Sequestrate</b> - 0 loans - No Loans</p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #DB0000"></span> <b>Debt Review</b> - 0 loans - No Loans</p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #800080"></span> <b>Fraud</b> - 0 loans - No Loans</p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #000000"></span> <b>Investigation</b> - 0 loans - No Loans</p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #FF0000"></span> <b>Legal</b> - 0 loans - No Loans</p>
                <p>&nbsp;&nbsp;&nbsp;&nbsp;<span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #800000"></span> <b>Write-Off</b> - 0 loans - No Loans</p>
              </div>
            </div>
          </div><!-- /.box-body -->
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-xs-12">
        <div class="box box-danger">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Denied</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">No loans found
              </div>
              <div class="col-xs-6">

                <p><span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #00DB1A"></span> <b>Denied</b> - 0 loans (not including child loans) - No Loans</p>
              </div>
            </div>
          </div><!-- /.box-body -->
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-xs-12">
        <div class="box box-danger">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Not Taken Up</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="row">
              <div class="col-xs-6">No loans found
              </div>
              <div class="col-xs-6">

                <p><span style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #00DB1A"></span> <b>Not Taken Up</b> - 0 loans (not including child loans) - No Loans</p>
              </div>
            </div>
          </div><!-- /.box-body -->
        </div>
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
<script src="/include/js/chart.min.js"></script>
<script>
  const status_1_chart = new Chart(
    document.getElementById('status_1_chart'), {
      type: "pie",
      data: {
        labels: ["Current"],
        datasets: [{
          backgroundColor: ["#7AA4FF"],
          data: [1]
        }]
      },
      options: {
        aspectRatio: 2,
        responsive: true,
        plugins: {
          legend: {
            display: false
          },
          title: {
            display: false
          }
        }
      }
    }
  );
</script>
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
