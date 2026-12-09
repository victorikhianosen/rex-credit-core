@extends('layouts.admin')

@section('page-title')
{{__('Change Plan')}}
@endsection


@push('page-script')

<link rel="stylesheet" href="/css/style_new5.css">
<link rel="stylesheet" href="/plugins/fullcalendar/fullcalendar.min.css">
<link rel="stylesheet" href="/plugins/fullcalendar/fullcalendar.print.css" media="print">
<script src="/plugins/jQuery/jQuery-2.1.4.min.js"></script>
<script src="/dist/js/jquery-confirm.min.js"></script>
<link rel="stylesheet" type="text/css" href="/dist/css/jquery-confirm.min.css">
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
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


@endpush



@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">

  @include('partials.search_bar')

  <section class="content">
    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title">Plan Details:</h3>
      </div><!-- /.box-header -->
      <div class="box-body"><a type="button" class="btn btn-xs btn-default" href="billing/plan-details">Back to Billing</a><br><br>
        <div class="container">
          <div class="row">
            @if($plans)
            @foreach ($plans as $k=>$p)

            <div class="col-xs-12 col-md-2">
              <div class="panel-price panel-success">
                <div class="panel-heading">
                  <h3 class="panel-title">
                    {{$p->plan_name}}
                  </h3>
                </div>
                <div class="price-body-price">
                  <div class="the-price">
                    <h1>N{{$p->plan_amount}}<br><span class="subscript text-gray">{{$p->duration}}</span></h1>
                  </div>
                  <table class="table bg-gray-light">
                    <tr>
                      <td style="border-top: 1px solid #C2C7D0; background-color: #CCC;"><i class="fa fa-user"></i>
                        <br><b>{{$p->max_users}} User
                      </td>
                    </tr>
                    <tr>
                      <td>
                        <i class="fa fa-balance-scale"></i> {{$p->max_loans}} Loans
                        <br>
                        <i class="fa fa-bank"></i> {{$p->max_savings}} Savings
                      </td>
                    </tr>
                  </table>
                </div>
              </div>
            </div>

            @if($k==1)
            <div class="col-xs-12 col-md-2"></div>
            @endif

            @endforeach

            @endif

          </div>
          <br>
          <br>


          <div class="row">
            <div class="col-xs-12 col-md-4">
              <div class="alert bg-gray text-bold" role="alert">
                <p>All plans have the same features:</p>
                <br>
                <ul class="list-unstyled feature-list">
                  <li><i class="fa fa-check"></i> Unlimited Branches</li>
                  <li><i class="fa fa-check"></i> Unlimited Borrowers/Clients</li>
                  <li><i class="fa fa-check"></i> Send Email</li>
                  <li><i class="fa fa-check"></i> Send SMS</li>
                  <li><i class="fa fa-check"></i> Automated SMS/Email to Clients</li>
                  <li><i class="fa fa-check"></i> Collection Sheets</li>
                  <li><i class="fa fa-check"></i> Payroll Management</li>
                  <li><i class="fa fa-check"></i> Charts and Reports</li>
                  <li><i class="fa fa-check"></i> Double Entry Accounting System</li>
                  <li><i class="fa fa-check"></i> Calendar</li>
                  <li><i class="fa fa-check"></i> Loan Products</li>
                  <li><i class="fa fa-check"></i> Loan Fees</li>
                  <li><i class="fa fa-check"></i> Investors</li>
                  <li><i class="fa fa-check"></i> Generate Loan Agreements and Offer Letters</li>
                  <li><i class="fa fa-check"></i> Automatic Backups</li>
                  <li><i class="fa fa-check"></i> 24/7 support</li>
                  <li><i class="fa fa-check"></i> No setup fee</li>
                </ul>
              </div>
            </div>
            <!-- <div class="col-xs-12 col-md-4">
                <div class="alert bg-gray text-bold" role="alert">
                  <p>Payment Methods:</p>
                  <br>

                  <img src="/images/visa.png" alt="Visa">
                  <img src="/images/mastercard.png" alt="Mastercard">
                  <img src="/images/american-express.png" alt="American Express">
                  <img src="/images/paypal2.png" alt="Paypal"><br><br>
                </div>
              </div> -->

          </div>
          <div class="row">
            <div class="col-sm-8">
              <hr>
            </div>
          </div>
          <div class="row">
            <div class="col-xs-12">
              <form action="/billing/billing" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
                @csrf
                <input type="hidden" name="step" value="2">

                <div class="text-green text-bold">Select Plan:</div>
                <div class="form-group">
                  <label for="inputBillingPlan" class="col-sm-3 control-label">Plan</label>
                  <div class="col-sm-6">
                    <select class="form-control" name="billing_plan_id" id="inputBillingPlan" required>
                      <option value="">Choose Plan</option>

                      @foreach ($plans as $plan)
                      <option value="{{ $plan->id }}">
                        {{ $plan->plan_name }} ({{ $plan->currency }}{{ $plan->plan_amount }}/month) -
                        @foreach (json_decode($plan->features) as $feature)
                        {{ $feature }}
                        @endforeach
                      </option>
                      @endforeach
                    </select>
                  </div>
                </div>

                <div class="text-green text-bold">Add Ons:</div>
                <div class="form-group">
                  <label for="inputAPIBilling" class="col-sm-3 control-label">API Add On</label>
                  <div class="col-sm-9">
                    <div class="checkbox">
                      <label>
                        <input type="checkbox" name="api_billing" id="inputAPIBillingPaid" value="1">
                        <b>+ N100,000/month</b> for 10,000 API calls per hour
                      </label>
                    </div>
                  </div>
                </div>
                <div class="form-group">
                  <label for="inputBackupBillingPaid" class="col-sm-3 control-label">Daily Backups</label>
                  <div class="col-sm-9">
                    <div class="checkbox">
                      <label>
                        <input type="checkbox" name="backup_billing" id="inputBackupBillingPaid" value="1">
                        <b>+ N50,000/month</b> to download daily backups
                        <div class="tooltip_new">
                          <i class="fa fa-fw fa-question-circle"></i>
                          <span class="tooltiptext">
                            You can download daily backups at <br><b>Admin</b> (top menu) &#8594; <b>Backups</b> &#8594;
                            <a href="/admin/backups/download_backups" target="_blank">Download Backups</a>
                          </span>
                        </div>
                      </label>
                    </div>
                  </div>
                </div>
                <div class="form-group">
                  <div class="col-sm-8">
                    <button type="submit" class="btn btn-success pull-right submit-button">Subscribe</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
          <div class="row">
            <div class="col-sm-8">
              <hr>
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