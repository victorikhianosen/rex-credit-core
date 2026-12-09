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

  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Billing</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title">Plan Details:</h3>

        @if($canRenew)
        <a style="float:right;" class="btn btn-primary" href="/billing/renewPlan">Renew Existing Plan</a>
        @endif
      </div><!-- /.box-header -->

      <div class="box-body">
        @if($currentPlan)
        <div class="box-body">
          <div class="row">
            <div class="col-sm-offset-3 col-sm-5 text-center">
              <b>Existing Plan</b><br>
              <i>{{ $currentPlan->plan->plan_name ?? 'No Plan Selected' }}</i><br>
              Expiry Date: {{date('F d, Y', strtotime($currentPlan->expiry_date))}}
              <br>
              {{ $currentPlan->plan->max_users ?? 'N/A' }} Max Users<br>
              {{ $currentPlan->plan->max_loans ?? 'N/A' }} Max Loans<br>
              {{ $currentPlan->plan->max_savings ?? 'N/A' }} Max Savings Accounts<br>
              <b>
                <a type="button" class="btn btn-sm btn-default text-bold" href="{{ route('billing.change-form') }}">
                  Change Plan
                </a>

                @if($canRenew)
                <a class="btn btn-sm btn-default text-bold" href="/billing/renewPlan">Renew Plan</a>
                @endif
              </b>
            </div>
          </div>

          <!-- Billing Term Section -->
          <br>
          <div class="row">
            <div class="col-sm-offset-3 col-sm-5 text-center">
              <b>Billing Term</b><br>
              <form action="/billing/update-term" class="form-horizontal" method="post">
                @csrf
                <div class="row">
                  <div class="col-sm-offset-3 col-sm-5 text-center">
                    <select class="form-control" name="billing_term_months">
                      @for ($i = 1; $i <= 12; $i++)
                        <option value="{{ $i }}" @if($currentPlan->billing_term == $i) selected @endif>
                        {{ $i }} month{{ $i > 1 ? 's' : '' }}
                        </option>
                        @endfor
                    </select>
                  </div>
                  <div class="col-sm-3">
                    <button type="submit" class="btn btn-xs btn-info" style="margin-top: 5px">Change Term</button>
                  </div>
                </div>
              </form>
            </div>
          </div>

          <!-- Payment Method Section -->
          <br>
          @if($paidInvoices->isNotEmpty())
          <div class="row">
            <div class="col-sm-offset-3 col-sm-5 text-center">
              <b>Payment Method</b><br>
              {{ ucwords($currentPlan->payment_method ?? 'N/A') }} - Monthly Subscription<br>
              XXXX-XXXX-XXXX-{{ $currentPlan->card_last4 ?? 'N/A' }}<br>
              Expiry: {{ $currentPlan->card_expiry_month ?? 'N/A' }}, {{ $currentPlan->card_expiry_year ?? 'N/A' }}<br>

              <br>
              <div class="btn-group-vertical">
                <a type="button" onclick="return confirm('You will be required to make a payment of N50 to verify your new Card!')" class="btn btn-xs btn-default btn-block" href="/billing/update-card">Add New Card</a>
              </div>
            </div>
          </div>
          @endif

        </div>
        @endif

        <!-- Paid Invoices Section -->
        <div class="box-header with-border">
          <h3 class="box-title text-green">Paid Invoices:
          </h3>

        </div>
        <div class="box-body table-responsive">
          <table class="table table-bordered">
            <tr class="bg-gray">
              <th>Invoice #</th>
              <th>Invoice Period</th>
              <th>Description</th>
              <th>Add Ons</th>
              <th>Paid Date</th>
              <th>Paid Amount</th>
              <th>Invoice/Receipt</th>
              <th>Status</th>
            </tr>
            @if($paidInvoices->isNotEmpty())
            @forelse ($paidInvoices as $k=> $invoice)
            <tr>
              <td>{{ $k+1 }}</td>
              <td>{{ date('F d, Y',strtotime(now())) }} to {{date('F d, Y',strtotime
                ($invoice->expiry_date)) }}</td>
              <td>{{ $currentPlan->plan->plan_name ?? 'N/A' }} - {{ $currentPlan->plan->max_users ?? 'N/A' }} Max Users</td>
              <td>
                @if($invoice->plan->features)
                @php
                $features = json_decode($invoice->plan->features, true);
                @endphp
                <ul>
                  @foreach($features as $key=>$feature)
                  <li>{{ ucwords($key . ' : ' . $feature) }}</li>
                  @endforeach
                </ul>
                @else
                N/A
                @endif
              </td>
              <td>{{ date('F d, Y', strtotime($invoice->created_at ))}}</td>
              <td>{{ $invoice->paid_principal }}</td>
              <td><a href="{{'/invoice/download/'.$invoice->id}}" target="_blank">Download</a></td>
              <td class="text-green text-bold">Payment Received</td>
            </tr>
            @empty
            <tr>
              <td colspan="8" class="text-center">No Paid Invoices Available</td>
            </tr>
            @endforelse
            @endif
          </table>
        </div>
      </div>
    </div>
  </section>

</div><!-- /.content-wrapper -->


@endsection

@push('script')
<script src="https://x.loandisk.com/plugins/select2/select2.full.min.js"></script>
<script src="https://x.loandisk.com/bootstrap/js/bootstrap.min.js"></script>
<script src="https://x.loandisk.com/dist/js/app.min.js"></script>

<script src="https://x.loandisk.com/include/js/confirm_dialog1.js"></script>
<script src="https://x.loandisk.com/include/js/analytics_live.js"></script>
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