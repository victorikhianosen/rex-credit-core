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
        <h1>Portfolio At Risk (PAR)</h1>
    </section>

    <!-- Main content -->
    
<section class="content">
    <p>Portfolio At Risk (PAR) is the percentage of the gross loan portfolio that is at risk. So, PAR <b>30</b> is the percentage of the gross loan portfolio for all open loans that is overdue by more than <b>30</b> days. It is calculated as follows: <b>Total Principal Balance of Open Loans Overdue by X Number of Days</b> <i>divided by</i> <b>Total Principal Outstanding of all Open Loans</b> at a specific point in time.</p>
    <p>Generally PAR 90 loans are considered as bad loans. You can use this to keep enough cash aside in case of future loan defaults. PAR values are often used in accounting to show the health of the total loan portfolio.</p>
    <form action="/reports/portfolio_at_risk" class="form-horizontal" method="GET" enctype="multipart/form-data">
        <input type="hidden" name="search_post" value="1">
        <div class="box box-success">
            <div class="box-body">
                <label for="inputDays" class="col-sm-2 control-label">To Date: </label>
                <div class="col-xs-4">
                    <input type="date" name="search_to_date" class="form-control date_select is-datepick" id="inputSearchToDate" placeholder="To Date: dd/mm/yyyy" value="{{request()->query('search_to_date')}}">
                </div>

            </div>
            <div class="box-body">
                <label for="inputDays" class="col-sm-2 control-label">PAR Days (optional): </label>
                <div class="col-xs-4">
                    <input type="text" name="par_days" class="form-control positive-integer" id="inputDays" placeholder="Enter number of days" value="">
                </div>
            </div>

            <div class="box-footer">
                <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                <button type="button" class="btn bg-purple  btn-flat pull-right" onclick="parent.location='/reports/portfolio_at_risk'">Reset!</button>
            </div>
        </div><!-- /.box -->
    </form>
    <div class="box-body">
        <h4 class="margin text-bold">Branch #1</h4>
        <div class="row">
            @foreach($data as $risk)
            <div class="col-md-4">
                <!-- Info Boxes Style 2 -->
                <div class="info-box bg-blue">
                    <span class="info-box-icon"><i class="ion ion-ios-pricetag-outline"></i></span>

                    <div class="info-box-content">
                        <span class="info-box-text">PAR {{$risk["risk"]}} (Overdue more than {{$risk["risk"]}} days)</span>
                        <span class="info-box-number">{{round($risk["percent"], 2)}}%</span>

                        <div class="progress">
                            <div class="progress-bar" style="width: 0%"></div>
                        </div>
                        <span class="progress-description">
                            ₦{{$risk["total"]}} principal at risk from {{$risk['no_of_loans']}} Loans<br>
                        </span>
                    </div>
                    <!-- /.info-box-content -->
                </div>
            </div>
            @endforeach
            
        </div>
        <div class="row">
            <div class="col-md-12">
                <p>To see the loans included in the above figures, visit <b>Reports</b>(left menu) → <a href="/reports/loan_arrears_aging_report" target="_blank">Loan Arrears Aging Report</a>. The total <b>principal at risk</b> above may not equal to the <b>Total Principal Outstanding</b> in the <b>Loan Arrears Aging Report</b> as we treat restructured loans differently in both reports.</p>
            </div>
        </div>
        <script>
            $("#pre_loader").hide();
        </script>
    </div>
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
<script type="text/javascript" src="/include/js/reports_show_hide_search_box.js"></script>
@endpush
