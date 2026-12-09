@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection

@push('page-script')
<script type="text/javascript" src="include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />
<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
@endpush

@section('content')
<div class="content-wrapper">
   @include('partials.search_bar')
   <section class="content-header">
     <h1>Monthly Report</h1>
   </section>

   <section class="content">
     <div class="box box-success">
       <div class="box-header with-border">
         <h3 class="box-title">6 months ending</h3>
       </div>
       <form action="/reports/monthly_report" class="form-horizontal" method="get" enctype="multipart/form-data">
         <input type="hidden" name="search" value="1">
         <div class="box-body">
           <div class="row">
             <div class="col-xs-5">
               <input type="date" name="end_date" class="form-control date_select" placeholder="dd/mm/yyyy" value="">
             </div>
             <div class="col-xs-1">
               <span class="input-group-btn">
                 <button type="submit" class="btn bg-olive btn-flat">Search!</button>
               </span>
               <span class="input-group-btn">
                 <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/reports/monthly_report'">Reset!</button>
               </span>
             </div>
           </div>
         </div>
       </form>
     </div>
     
     <div class="row">
       <div class="col-xs-12">
         <div id="export_button"></div>
       </div>
     </div>
     
     <div class="box box-info">
       <div class="box-body table-responsive no-padding">
         <div class="col-sm-12">
           <table id="reports_table" class="table table-bordered table-condensed  table-hover">
             <thead>
               <tr style="background-color: #F2F8FF">
                 <th></th>
                 @foreach($all as $data)
                 <th style="text-align:right"><b>{{$data["start_date"]}}-{{$data["end_date"]}}</b></th>
                 @endforeach
               </tr>
             </thead>
             @if(count($all) > 0)
             <tbody>
               @foreach (['principal_balance', 'principal_received', 'interest_received', 'fee_received', 'penalty_received', 'total_received', 'new_loans', 'number_of_repayments', 'pending_due'] as $metric)
                 <tr>
                   <td><b>{{ ucwords(str_replace('_', ' ', $metric)) }}</b></td>
                   @foreach($all as $data)
                   <td style="text-align:right">{{ number_format($data[$metric], 2) }}</td>
                   @endforeach
                 </tr>
               @endforeach
             </tbody>
             @endif
           </table>
         </div>
       </div>
     </div>
   </section>
</div>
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
<script>
  $(function() {
    $('.date_select').datepick({

      defaultDate: new Date(),
      showTrigger: '#calImg',
      yearRange: 'c-20:c+20',
      showTrigger: '#calImg',

      dateFormat: 'dd/mm/yyyy',
      minDate: '01/01/1980'
    });
  });
</script>
@endpush