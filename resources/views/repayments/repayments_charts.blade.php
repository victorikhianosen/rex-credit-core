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
    <h1>Repayments Charts</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="row margin">
      <form action="/repayments/repayments_charts.php" class="form-horizontal" method="post" name="form" id="form">
        <div class="form-group">
          <div class="col-sm-offset-4 col-sm-4">
            <select data-placeholder="Select Branches" class="form-control branches_select" id="HomeBranchSelect" name="chart_select[]" multiple required>
              <option value="58823" selected>Branch #1</option>
            </select>
            <script>
              $(function() {
                //Initialize Select2 Elements
                $(".branches_select").select2({
                  placeholder: "Select a branch"


                });

              });
            </script>
          </div>
        </div>
        <div class="form-group">
          <div class="col-sm-offset-4 col-sm-4">
            <select class="form-control" id="HomeChartType" name="ChartPeriod">
              <option value="Daily">Daily</option>
              <option value="Weekly">Weekly</option>
              <option value="Monthly" selected>Monthly</option>
              <option value="Quarterly">Quarterly</option>
              <option value="Half-Yearly">Half-Yearly</option>
              <option value="Yearly">Yearly</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <div class="col-sm-offset-4 col-sm-4">
            <button type="submit" class="btn btn-info  btn-sm pull-right submit-button">Update this page</button>
          </div>
        </div>
      </form>
    </div>
    <div class="row">
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua">T</span>
          <div class="info-box-content">
            <span class="info-box-text">Today<br>Collections &#8358;</span>
            <span class="info-box-number">0**<a href="/repayments/view_repayments_branch?search_repayments=1&repayment_search_from_date=29%2F04%2F2024&repayment_search_to_date=29%2F04%2F2024" target="_blank"><small><i class="fa fa-fw fa-plus-circle"></i></small></a></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua">7</span>
          <div class="info-box-content">
            <span class="info-box-text">Last 7 Days<br>Collections &#8358;</span>
            <span class="info-box-number">83,000.00**<a href="/repayments/view_repayments_branch?search_repayments=1&repayment_search_from_date=22%2F04%2F2024&repayment_search_to_date=29%2F04%2F2024" target="_blank"><small><i class="fa fa-fw fa-plus-circle"></i></small></a></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua">30</span>
          <div class="info-box-content">
            <span class="info-box-text">Last 30 days<br>Collections &#8358;</span>
            <span class="info-box-number">83,000.00**<a href="/repayments/view_repayments_branch?search_repayments=1&repayment_search_from_date=30%2F03%2F2024&repayment_search_to_date=29%2F04%2F2024" target="_blank"><small><i class="fa fa-fw fa-plus-circle"></i></small></a></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua">A</span>
          <div class="info-box-content">
            <span class="info-box-text">All Time <br>Collections &#8358;</span>
            <span class="info-box-number">83,000.00**<a href="/repayments/view_repayments_branch?search_repayments=1" target="_blank"><small><i class="fa fa-fw fa-plus-circle"></i></small></a></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
    </div>
    <div class="row">
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua"><i class="fa fa-dollar"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Principal Total<br>Collections &#8358;</span>
            <span class="info-box-number">65,500.00<a href="/repayments/view_repayments_branch?search_repayments=1" target="_blank"><small><i class="fa fa-fw fa-plus-circle"></i></small></a></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua"><i class="fa fa-dollar"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Interest Total<br>Collections &#8358;</span>
            <span class="info-box-number">17,500.00<a href="/repayments/view_repayments_branch?search_repayments=1" target="_blank"><small><i class="fa fa-fw fa-plus-circle"></i></small></a></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua"><i class="fa fa-dollar"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Fees Total<br>Collections &#8358;</span>
            <span class="info-box-number">0**<a href="/repayments/view_repayments_branch?search_repayments=1" target="_blank"><small><i class="fa fa-fw fa-plus-circle"></i></small></a></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <span class="info-box-icon bg-aqua"><i class="fa fa-dollar"></i></span>
          <div class="info-box-content">
            <span class="info-box-text">Penalty Total<br>Collections &#8358;</span>
            <span class="info-box-number">0<a href="/repayments/view_repayments_branch?search_repayments=1" target="_blank"><small><i class="fa fa-fw fa-plus-circle"></i></small></a></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
    </div>
    <div class="panel panel-default">
      <div class="panel-body bg-gray">
        To view collections between a time period, visit <b>Repayments</b> (left menu) &#8594; <b><a href="/repayments/view_repayments_branch">View Repayments</a></b>. There click on <b>Advanced Search</b> (top of page), select the dates, and click Search button.<br>
        <b>**</b>Please note that the above figures includes deductable fees paid so the amounts in <b><a href="/repayments/view_repayments_branch">View Repayments</a></b> might not match with the above figures.
      </div>
    </div>
    <div class="row">
      <div class="col-md-6">
        <!-- AREA CHART -->
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #3C8DBC">Total Paid - Monthly</span></b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="totalPaidChart" style="height:250px"></canvas>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </div><!-- /.col (LEFT) -->
      <div class="col-md-6">
        <!-- AREA CHART -->
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Total Payments Projection - Monthly</span></b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="totalPaidProjectionChart" style="height:250px"></canvas>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </div><!-- /.col (LEFT) -->
    </div><!-- /.row -->

    <div class="row">
      <div class="col-md-6">
        <!-- AREA CHART -->
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #3C8DBC">Principal Paid - Monthly</span></b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="principalPaidChart" style="height:250px"></canvas>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </div><!-- /.col (LEFT) -->
      <div class="col-md-6">
        <!-- AREA CHART -->
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Principal Payments Projection - Monthly</span></b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="principalPaidProjectionChart" style="height:250px"></canvas>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </div><!-- /.col (LEFT) -->
    </div><!-- /.row -->

    <div class="row">
      <div class="col-md-6">
        <!-- AREA CHART -->
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #3C8DBC">Interest Paid - Monthly</span></b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="interestPaidChart" style="height:250px"></canvas>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </div><!-- /.col (LEFT) -->
      <div class="col-md-6">
        <!-- AREA CHART -->
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Interest Payments Projection - Monthly</span></b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="interestPaidProjectionChart" style="height:250px"></canvas>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </div><!-- /.col (LEFT) -->
    </div><!-- /.row -->

    <div class="row">
      <div class="col-md-6">
        <!-- AREA CHART -->
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #3C8DBC">Fees Paid - Monthly</span></b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="feesPaidChart" style="height:250px"></canvas>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </div><!-- /.col (LEFT) -->
      <div class="col-md-6">
        <!-- AREA CHART -->
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Fees Payments Projection - Monthly</span></b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="feesPaidProjectionChart" style="height:250px"></canvas>
              <small>**Fees Projection does not show Deductable fees</small>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </div><!-- /.col (LEFT) -->
    </div><!-- /.row -->


    <div class="row">
      <div class="col-md-6">
        <!-- AREA CHART -->
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #3C8DBC">Penalty Paid - Monthly</span></b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="penaltyPaidChart" style="height:250px"></canvas>
            </div>
          </div><!-- /.box-body -->
        </div><!-- /.box -->
      </div><!-- /.col (LEFT) -->

      <div class="col-md-6">
        <p>The Payments Projection charts above show the past due that has not been paid. Hence the first projection shown might contain high values.</p>
      </div>
    </div><!-- /.row -->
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
  const options = {
    responsive: true,
    plugins: {
      legend: {
        display: false
      },
      tooltip: {
        titleFont: {
          size: 14
        },
        bodyFont: {
          size: 15
        },
        mode: "index"
      }
    }
  };
  const totalPaidChart = new Chart(
    document.getElementById('totalPaidChart'), {
      type: "line",
      data: {
        labels: ["29Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "29Apr"],
        datasets: [{
          label: " Total Payments",
          fill: true,
          tension: 0.3,
          backgroundColor: "rgba(210, 214, 222, 1)",
          borderColor: "rgba(60,141,188,0.8)",
          pointBackgroundColor: "#3C8DBC",
          pointBorderColor: "#3C8DBC",
          pointBorderWidth: 3,
          data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 83000]
        }]
      },
      options: options
    }
  );
  const totalPaidProjectionChart = new Chart(
    document.getElementById('totalPaidProjectionChart'), {
      type: "line",
      data: {
        labels: ["29Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "29Apr"],
        datasets: [{
          label: " Total Payments Projection",
          fill: true,
          tension: 0.3,
          backgroundColor: "rgba(210, 214, 222, 1)",
          borderColor: "rgba(215,  40, 40, 0.9)",
          pointBackgroundColor: "#D72828",
          pointBorderColor: "#D72828",
          pointBorderWidth: 3,
          data: [0, 100833.33, 100833.33, 100833.33, 100833.33, 100833.33, 100833.35, 0, 0, 0, 0, 0, 0]
        }]
      },
      options: options
    }
  );
  const principalPaidChart = new Chart(
    document.getElementById('principalPaidChart'), {
      type: "line",
      data: {
        labels: ["29Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "29Apr"],
        datasets: [{
          label: " Principal Payments",
          fill: true,
          tension: 0.3,
          backgroundColor: "rgba(210, 214, 222, 1)",
          borderColor: "rgba(60,141,188,0.8)",
          pointBackgroundColor: "#3C8DBC",
          pointBorderColor: "#3C8DBC",
          pointBorderWidth: 3,
          data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 65500]
        }]
      },
      options: options
    }
  );
  const principalPaidProjectionChart = new Chart(
    document.getElementById('principalPaidProjectionChart'), {
      type: "line",
      data: {
        labels: ["29Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "29Apr"],
        datasets: [{
          label: " Principal Projection",
          fill: true,
          tension: 0.3,
          backgroundColor: "rgba(210, 214, 222, 1)",
          borderColor: "rgba(215,  40, 40, 0.9)",
          pointBackgroundColor: "#D72828",
          pointBorderColor: "#D72828",
          pointBorderWidth: 3,
          data: [0, 83333.33, 83333.33, 83333.33, 83333.33, 83333.33, 83333.35, 0, 0, 0, 0, 0, 0]
        }]
      },
      options: options
    }
  );
  const interestPaidChart = new Chart(
    document.getElementById('interestPaidChart'), {
      type: "line",
      data: {
        labels: ["29Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "29Apr"],
        datasets: [{
          label: " Interest Payments",
          fill: true,
          tension: 0.3,
          backgroundColor: "rgba(210, 214, 222, 1)",
          borderColor: "rgba(60,141,188,0.8)",
          pointBackgroundColor: "#3C8DBC",
          pointBorderColor: "#3C8DBC",
          pointBorderWidth: 3,
          data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 17500]
        }]
      },
      options: options
    }
  );
  const interestPaidProjectionChart = new Chart(
    document.getElementById('interestPaidProjectionChart'), {
      type: "line",
      data: {
        labels: ["29Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "29Apr"],
        datasets: [{
          label: " Interest Projection",
          fill: true,
          tension: 0.3,
          backgroundColor: "rgba(210, 214, 222, 1)",
          borderColor: "rgba(215,  40, 40, 0.9)",
          pointBackgroundColor: "#D72828",
          pointBorderColor: "#D72828",
          pointBorderWidth: 3,
          data: [0, 17500, 17500, 17500, 17500, 17500, 17500, 0, 0, 0, 0, 0, 0]
        }]
      },
      options: options
    }
  );
  const feesPaidChart = new Chart(
    document.getElementById('feesPaidChart'), {
      type: "line",
      data: {
        labels: ["29Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "29Apr"],
        datasets: [{
          label: " Fees Payments",
          fill: true,
          tension: 0.3,
          backgroundColor: "rgba(210, 214, 222, 1)",
          borderColor: "rgba(60,141,188,0.8)",
          pointBackgroundColor: "#3C8DBC",
          pointBorderColor: "#3C8DBC",
          pointBorderWidth: 3,
          data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
        }]
      },
      options: options
    }
  );
  const feesPaidProjectionChart = new Chart(
    document.getElementById('feesPaidProjectionChart'), {
      type: "line",
      data: {
        labels: ["29Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "29Apr"],
        datasets: [{
          label: " Fees Projection",
          fill: true,
          tension: 0.3,
          backgroundColor: "rgba(210, 214, 222, 1)",
          borderColor: "rgba(60,141,188,0.8)",
          pointBackgroundColor: "#3C8DBC",
          pointBorderColor: "#3C8DBC",
          pointBorderWidth: 3,
          data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
        }]
      },
      options: options
    }
  );
  const penaltyPaidChart = new Chart(
    document.getElementById('penaltyPaidChart'), {
      type: "line",
      data: {
        labels: ["29Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "29Apr"],
        datasets: [{
          label: " Penalty Payments",
          fill: true,
          tension: 0.3,
          backgroundColor: "rgba(210, 214, 222, 1)",
          borderColor: "rgba(60,141,188,0.8)",
          pointBackgroundColor: "#3C8DBC",
          pointBorderColor: "#3C8DBC",
          pointBorderWidth: 3,
          data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
        }]
      },
      options: options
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
<script type="text/javascript">
  $('#form').on('submit', function(e) {

    $('.submit-button').prop('disabled', true);
    $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
    return true;
  });
</script>
@endpush