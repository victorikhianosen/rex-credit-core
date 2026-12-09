@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection

@push('page-script')
@endpush


@section('content')

<style>
  .after-br {
    font-weight: bold;
    font-size: 2.14rem;
  }
</style>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  @include("partials.admin_search")
  <script type="text/template" data-template="searchResultLineHeaderTemplate">
    <a href="#" class="list-group-item">Found ${count} results</a>
                    </script>

  <script type="text/template" data-template="searchResultLineTemplate">
    <a href="${url}" class="list-group-item searchBarElement" onClick="searchOpenURL(event, '${url}'); return false;">
                            <i class="searchBarNewWindow fa fa-external-link" aria-hidden="true"></i>
                            <h4 class="list-group-item-heading">${title}</h4>
                            <p class="list-group-item-text">${description}</p>
                        </a>
                    </script>
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Home Branch</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="row">
      <div class="col-xs-6 text-left">
      </div>
      <div class="col-xs-6 text-right">
      </div>
    </div>

    @php 
    /*
    <div class="row">
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="small-box">
          <span class="small-box-footer">
            <i class="fa fa-user"></i> Borrowers
          </span>
          <div class="inner">
            <span class="info-box-number yellow" style="color: #000; text-align: left">
              <span><a href="/borrowers/view_borrowers_branch" target="_blank"> Total<br> {{ $totalBorrowers }} </a></span>
              <span><a href="/borrowers/view_borrowers_branch?search_borrowers=1&borrower_type[]=1" target="_blank"> Active<br> <span class="after-br"> {{ $activeBorrowers }} </span></a></span>
              <span><a href="/borrowers/view_borrowers_branch?search_borrowers=1&borrower_type[]=2" target="_blank"> Fully Paid <br> <span class="after-br"> {{ $fullyPaidBorrowers }}</span> </a></span>
            </span>
          </div>
        </div>
      </div>

      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="small-box">
          <a href="/reports/disbursement_report" target="_blank" class="small-box-footer">
            Principal Released <i class="fa fa-arrow-circle-right"></i>
          </a>
          <div class="inner">
            <span class="info-box-number purple" style="color: #000; text-align: left">
              <span>Total<br> <span class="after-br"> N{{ number_format($principalTotal, 2) }} </span> </span>
              <span>This Year<br> <span class="after-br"> N{{ number_format($principalYear, 2) }} </span> </span>
              <span>This Month <br> <span class="after-br"> N{{ number_format($principalMonth, 2) }} </span> </span>
            </span>
          </div>
        </div>
      </div>


      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="small-box">
          <a href="/repayments/view_repayments_branch" class="small-box-footer">
            Collections <i class="fa fa-arrow-circle-right"></i>
          </a>
          <div class="inner">
            <span class="info-box-number green" style="color: #000; text-align: left">
              <span>Total<br> <span class="after-br"> N{{ number_format($collectionsTotal, 2) }} </span> </span>
              <span>This Year<br> <span class="after-br"> N{{ number_format($collectionsYear, 2) }} </span></span>
              <span>This Month <br> <span class="after-br"> N{{ number_format($collectionsMonth, 2) }} </span> </span>
            </span>
          </div>
        </div>

      </div><!-- /.col -->

      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="small-box">
          <span class="small-box-footer">
            New Borrowers with First Loan
          </span>
          <div class="inner">
            <span class="info-box-number pink" style="color: #000; text-align: left">
              <span>This Year<br> <span class="after-br"> {{$newBorrowersYear}}</span> </span>
                <span>3 Months<br> <span class="after-br"> {{$newBorrowers3Months}} </span> </span>
                <span>This Month <br> <span class="after-br"> {{$newBorrowersMonth}} </span></span>
              </span>
          </div>
        </div>
      </div><!-- /.col -->
    </div>
    */
    @endphp

     <div class="row">
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="#" target="_blank"><span class="info-box-text">No of Loan Applications </span></a>
            <span class="info-box-number"> <span class="after-br"> {{ $LoanApplications }} </span></span>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="#" target="_blank"> <span class="info-box-text">No of Loans Disbursed </span></a>
            <span class="info-box-number"> <span class="after-br"> {{ $LoanDisbursed }} </span></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="#" target="_blank"><span class="info-box-text">Loan Amount Disbursed</span></a>
            <span class="info-box-number"> <span class="after-br"> N{{ number_format($TotalDisbursed, 2) }} </span></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="#" target="_blank"><span class="info-box-text">In Progress Vs Rejected Loans</span></a>
            <span class="info-box-number"> <span class="after-br"> {{ $ProgresApplication .' Vs ' . $ApprovedApplication  }} </span></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
    </div>


    

    @php 
    /*
    <div class="row">
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="#" target="_blank"><span class="info-box-text">Total Outstanding Open Loans </span></a>
            <span class="info-box-number"> <span class="after-br"> N{{ number_format($outstandingTotal, 2) }} </span></span>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="#" target="_blank"> <span class="info-box-text">Principal Outstanding Open Loans </span></a>
            <span class="info-box-number"> <span class="after-br"> N{{ number_format($principalOutstanding, 2) }} </span></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="#" target="_blank"><span class="info-box-text">Interest Outstanding Open Loans</span></a>
            <span class="info-box-number"> <span class="after-br"> N{{ number_format($interestOutstanding, 2) }} </span></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="#" target="_blank"><span class="info-box-text">Fees Outstanding Open Loans </span></a>
            <span class="info-box-number"> <span class="after-br"> N{{ number_format($feesOutstanding, 2) }} </span></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
    </div>
    */
    @endphp

    @php 
    /*
    <div class="row">
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="#" target="_blank"><span class="info-box-text">Penalty Outstanding Open Loans </span></a>
            <span class="info-box-number"> <span class="after-br"> N{{ number_format($penaltyOutstanding, 2) }} </span></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="/loans/view_loans_branch?search_loans=1&loan_status_id[]=8" target="_blank"><span class="info-box-text">Processing Loans </span></a>
            <span class="info-box-number"> <span class="after-br"> {{$processingLoansTotal}} </span></span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="/loans/view_loans_branch?search_loans=1&loan_status_id[]=1" target="_blank"><span class="info-box-text">Open Loans </span></a>
            <span class="info-box-number green">
              <span> Total<br> <span class="after-br"> {{$openLoansTotal}} </span> </span>
              <span> This Month <br> <span class="after-br"> {{$openLoansMonth}} </span> </span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="/loans/view_loans_branch?search_loans=1&loan_status_id[]=2" target="_blank"><span class="info-box-text">Fully Paid Loans </span></a>
            <span class="info-box-number green">
              <span>This Year<br> <span class="after-br"> {{$fullyPaidLoansYear}} </span> </span>
              <span>This Month <br> <span class="after-br"> {{$fullyPaidLoansMonth}} </span> </span>
            </span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
    </div>
    <div class="row">
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="/loans/view_loans_branch?search_loans=1&loan_status_id[]=4" target="_blank"><span class="info-box-text">Restructured Loans </span></a>
            <span class="info-box-number green">
              <span> This Year <br> <span class="after-br"> 0 </span></span>
              <span> This Month <br> <span class="after-br"> 0 </span> </span>
            </span>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="/loans/view_loans_branch?search_loans=1&loan_status_id[]=3" target="_blank"> <span class="info-box-text">Default Loans </span></a>
            <span class="info-box-number green">
              <span>This Year<br> <span class="after-br"> {{$defaultedLoansTotal}}</span> </span>
              
            </span>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="/loans/view_loans_branch?search_loans=1&loan_status_id[]=9" target="_blank"><span class="info-box-text">Denied Loans </span></a>
            <span class="info-box-number green">
              <span>This Year<br> <span class="after-br"> {{$deniedLoansTotal}} </span></span>
              <!-- <span>This Month <br> <span class="after-br"> 0 </span> </span> -->
            </span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
      <div class="col-md-3 col-sm-6 col-xs-12">
        <div class="info-box">
          <div class="info-box-content">
            <a href="/loans/view_loans_branch?search_loans=1&loan_status_id[]=17" target="_blank"> <span class="info-box-text">Not Taken Up Loans </span></a>
            <span class="info-box-number green">
              <span>This Year<br> <span class="after-br"> {{$notTakenLoansTotal}} </span> </span>
              <!-- <span>This Month <br> <span class="after-br"> 0 </span> </span> -->
            </span>
          </div><!-- /.info-box-content -->
        </div><!-- /.info-box -->
      </div><!-- /.col -->
    </div>
    */
    @endphp

    {{-- Open/Fully Paid Loans block removed to avoid unused metrics --}}






    
<!-- 

    <div class="row margin">
      <form action="/home/home_branch" class="form-horizontal" method="get" name="form" id="charts_period">
        <input type="hidden" name="refresh_charts" value="1">
        <div class="form-group">
          <label for="HomeChartType" class="col-sm-4 control-label">Generate Below Charts</label>
          <div class="col-sm-4">
            <select class="form-control" id="HomeChartType" name="HomeBranchChartsPeriod">
              <option value="Daily">Daily</option>
              <option value="Weekly">Weekly</option>
              <option value="Monthly" selected>Monthly</option>
              <option value="Quarterly">Quarterly</option>
              <option value="Half-Yearly">Half-Yearly</option>
              <option value="Yearly">Yearly</option>
            </select>
          </div>
          <div class="col-sm-4">
            <button type="submit" class="btn btn-info pull-left submit-button">Submit</button>
          </div>
        </div>
      </form>
    </div> -->


    <div class="row">
      <div class="col-md-12">

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Loans Released</span> - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanReleasedChart" style="height:250px"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Loan Collections chart hidden as requested -->

    <div class="row">
      <div class="col-md-12">

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #3C8DBC">Loan Collections</span> vs <span style="color: #D72828">Due Loans</span> - Open Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanGrossDueChart" style="height:250px"></canvas>
              <small>Due Loans is based on loan schedule. If you have not included fees or penalty in loan schedule, it won't be accurate.</small>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-12">

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #3C8DBC">Loan Collections</span> vs <span style="color: #D72828">Due Loans</span> (Cumulative) - Open Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanDueChart" style="height:250px"></canvas>
              <small>Due Loans is based on loan schedule. If you have not included fees or penalty in loan schedule, it won't be accurate.</small>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-12">

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #3C8DBC">Loan Collections</span> vs <span style="color: #D72828">Loans Released</span> - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanCollectionsReleasedChart" style="height:250px"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- <div class="row">
      <div class="col-md-12">

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Loan Disbursement</span> - Volume & Count (Monthly)</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanDisbursementVolumeCountChart" style="height:250px"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div> -->


    <!-- <div class="row">
      <div class="col-md-12">

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Total Outstanding Open Loans</span> - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanOutstandingBalanceChart" style="height:250px"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div> -->

    <div class="row">
      <div class="col-md-6">

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Total Principal Outstanding Open Loans</span> - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanPrincipalOutstandingBalanceChart" style="height:250px"></canvas>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6">

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Total Interest Outstanding Open Loans</span> - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanInterestOutstandingBalanceChart" style="height:250px"></canvas>

            </div>
          </div>
        </div>
      </div>
    </div>


  @php 
  /*
    <div class="row">
      <div class="col-md-6">

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Total Fees Outstanding Open Loans</span> - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanFeesPrincipalDueChart" style="height:250px"></canvas>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6">

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Total Penalty Outstanding Open Loans</span> - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanPenaltyInterestDueChart" style="height:250px"></canvas>

            </div>
          </div>
        </div>
      </div>
    </div>
    
  */
  @endphp
    



    <!--     
    <div class="row">
      <div class="col-md-12">
        
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #D72828">Due Principal Balance</span> - Open Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanPrincipalBalanceChart" style="height:250px"></canvas>
            </div>
          </div>
      </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6">
        
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Principal - <span style="color: #d80a0a">Due</span> vs <span style="color: #3C8DBC">Collections</span> - Open Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanGrossPrincipalDueChart" style="height:250px"></canvas>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Interest - <span style="color: #d80a0a">Due</span> vs <span style="color: #3C8DBC">Collections</span> - Open Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanGrossInterestDueChart" style="height:250px"></canvas>

            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6">
        
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Fees - <span style="color: #d80a0a">Due</span> vs <span style="color: #3C8DBC">Collections</span> - Open Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanGrossFeesDueChart" style="height:250px"></canvas>
              <small>Due Fees is based on loan schedule. If fees is not included in loan schedule, it won't be accurate.</small>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Penalty - <span style="color: #d80a0a">Due</span> vs <span style="color: #3C8DBC">Collections</span> - Open Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanGrossPenaltyDueChart" style="height:250px"></canvas>
              <small>Due Penalty is based on loan schedule. If penalty is not included in loan schedule, it won't be accurate.</small>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6">
        
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Principal - <span style="color: #d80a0a">Due (Cumulative)</span> vs <span style="color: #3C8DBC">Collections</span> - Open Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanPrincipalDueChart" style="height:250px"></canvas>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Interest - <span style="color: #d80a0a">Due (Cumulative)</span> vs <span style="color: #3C8DBC">Collections</span> - Open Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanInterestDueChart" style="height:250px"></canvas>

            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6">
        
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Fees - <span style="color: #d80a0a">Due (Cumulative)</span> vs <span style="color: #3C8DBC">Collections</span> - Open Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanFeesDueChart" style="height:250px"></canvas>
              <small>Due Fees is based on loan schedule. If fees is not included in loan schedule, it won't be accurate.</small>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Penalty - <span style="color: #d80a0a">Due (Cumulative)</span> vs <span style="color: #3C8DBC">Collections</span> - Open Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanPenaltyDueChart" style="height:250px"></canvas>
              <small>Due Penalty is based on loan schedule. If penalty is not included in loan schedule, it won't be accurate.</small>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-12">
        
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b><span style="color: #3C8DBC">Number of Open Loans(Cumulative)</span> - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="loanOpenChart" style="height:250px"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6">
        
        <div class="box box-info">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Number of Loans Released - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="numLoansReleasedChart" style="height:265px"></canvas>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        
        <div class="box box-info">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Number of Repayments Collected - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="numRepaymentsCollectedChart" style="height:265px"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="row">

      <div class="col-md-6">
        
        <div class="box box-info">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Number of Fully Paid Loans - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="numLoansFullyPaidCollectedChart" style="height:265px"></canvas>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        
        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Borrowers with First Loan (New Clients) - Monthly</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="borrowerWithFirstLoanChart" style="height:250px"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="row">

      <div class="col-md-6">
        
        <div class="box box-info">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Open Loans Status - To Date</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <canvas id="openLoansStatusChart" style="height:265px"></canvas>
            <div class="row">
              <div class="col-md-12">
                <small>
                  <ul class="chart-legend clearfix list-inline">
                    <li><i class="fa fa-circle-o" style="color: #00DB1A"></i> Loans on Schedule (1 Loans)</li>
                    <li><i class="fa fa-circle-o" style="color: #7AA4FF"></i> Loans Due Today (0 Loans)</li>
                    <li><i class="fa fa-circle-o" style="color: #D4DB00"></i> Missed Repayments (0 Loans)</li>
                    <li><i class="fa fa-circle-o" style="color: #C390D4"></i> Loans in Arrears (0 Loans)</li>
                    <li><i class="fa fa-circle-o" style="color: #DB0000"></i> Past Maturity (0 Loans)</li>
                  </ul>
                </small>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        
        <div class="box box-danger">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Gender Chart % (All Time)</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <canvas id="genderChart" style="height:265px"></canvas>
            <div class="row">
              <div class="col-md-12">
                <small>
                  <ul class="chart-legend clearfix list-inline">
                    <li><i class="fa fa-circle-o" style="color: #00B4F0"></i> Male (100 Loans)</li>
                    <li><i class="fa fa-circle-o" style="color: #FF17E4"></i> Female (0 Loans)</li>
                    <li><i class="fa fa-circle-o" style="color: #D4DB00"></i> Nonbinary (0 Loans)</li>
                    <li><i class="fa fa-circle-o" style="color: #C390D4"></i> Other (0 Loans)</li>
                    <li><i class="fa fa-circle-o" style="color: #DB0000"></i> Decline to state (0 Loans)</li>
                  </ul>
                </small>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-md-6">
        
        <div class="small-box bg-yellow">
          <div class="inner">
            <h4 class="text-bold">Rate of Recovery (Open, Fully Paid, Default Loans)</h4>

            <p>Percentage of the due amount that is paid for <u>all loans</u> until today</p>
            <h3>0%</h3>
          </div>
          <div class="icon">
            <i class="ion ion-stats-bars"></i>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="small-box bg-green">
          <div class="inner">
            <h4 class="text-bold">Rate of Recovery (Open Loans)</h4>

            <p>Percentage of the due amount that is paid for <u>open loans</u> until today</p>
            <h3>0%</h3>
          </div>
          <div class="icon">
            <i class="ion ion-stats-bars"></i>
          </div>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-md-6">
        <div class="box box-danger">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Rate of Return % (All Time)</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <p>Percentage of the <b>Total Interest, Fees, and Penalty collected</b> until today out of the <b>Total Principal due</b> until today</p>
            <div class="progress-group">
              <span class="progress-text">All Loans</span>
              <span class="progress-number"><b>0</b>/100%</span>

              <div class="progress sm">
                <div class="progress-bar progress-bar-aqua" style="width: 0%"></div>
              </div>
            </div>
            
            <div class="progress-group">
              <span class="progress-text">Open Loans</span>
              <span class="progress-number"><b>0</b>/100%</span>

              <div class="progress sm">
                <div class="progress-bar progress-bar-yellow" style="width: 0%"></div>
              </div>
            </div>
            
            <div class="progress-group">
              <span class="progress-text">Fully Paid Loans</span>
              <span class="progress-number"><b>0</b>/100%</span>

              <div class="progress sm">
                <div class="progress-bar progress-bar-green" style="width: 0%"></div>
              </div>
            </div>
            
            <div class="progress-group">
              <span class="progress-text">Default Loans</span>
              <span class="progress-number"><b>0</b>/100%</span>

              <div class="progress sm">
                <div class="progress-bar progress-bar-red" style="width: 0%"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        
        <div class="small-box bg-aqua">
          <div class="inner">
            <h4 class="text-bold">Average Loan Tenure (All Time)</h4>
            <p>Average number of days for loans to be fully paid</p>
            <h3>N/A</h3>
          </div>
          <div class="icon">
            <i class="ion ion-stats-bars"></i>
          </div>
        </div>
        
        <div class="small-box bg-aqua">
          <div class="inner">
            <h4 class="text-bold">Average Loan Disbursement Size (All Time)</h4>
            <h3>500,000.00</h3>
          </div>
          <div class="icon">
            <i class="ion ion-stats-bars"></i>
          </div>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-md-12">
        
        <div class="box box-info">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Borrowers Age Group - No. of <span style="color: #3C8DBC">Open</span>, <span style="color: #00a65a">Fully Paid</span> and <span style="color: #d80a0a">Default</span> Loans</b></h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="numBorrowerAgeGroupCountLoansChart" style="height:265px"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="row">
      <div class="col-md-12">
        
        <div class="box box-info">
          <div class="box-header with-border">
            <h3 class="box-title"><b>Borrowers Age Group - Rate of Recovery (<span style="color: #3C8DBC">Open Loans %</span>, <span style="color: #b7bd00">Open/Fully Paid/Default Loans %</span>)
              </b>

            </h3>
            <div class="box-tools pull-right">
              <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
              <button class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
            </div>
          </div>
          <div class="box-body">
            <div class="chart">
              <canvas id="numBorrowerAgeGroupOpenLoansRecoveryRateChart" style="height:265px"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>
    <small><b>**</b>Total Collections includes deductable fees paid so the amount might not match with total amount in <b><a href="/repayments/view_repayments_branch">View Repayments</a></b>.</small> -->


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

  fetch('/charts/getLoanData') // Adjust this URL to match your route
    .then(response => response.json())
    .then(data => {
      const labels = data.labels || [];
      const loanReleasedChart = new Chart(
        document.getElementById('loanReleasedChart'), {
          type: "line",
          data: {
            labels: labels,
            datasets: [{
              label: "Loans Released",
              fill: true,
              tension: 0.3,
              backgroundColor: "rgba(210, 214, 222, 1)",
              borderColor: "rgba(215, 40, 40, 0.9)",
              pointBackgroundColor: "#D72828",
              pointBorderColor: "#D72828",
              pointBorderWidth: 3,
              data: data.loanReleased // Use the fetched data here
            }]
          },
          options: options
        }
      );

      const loanDueChart = new Chart(
        document.getElementById('loanDueChart'), {
          type: "line",
          data: {
            labels: labels,
            datasets: [{
                label: "Loans Collected",
                fill: false,
                tension: 0.3,
                backgroundColor: "rgba(210, 214, 222, 1)",
                borderColor: "rgba(60,141,188,0.8)",
                pointBackgroundColor: "#3C8DBC",
                pointBorderColor: "#3C8DBC",
                pointBorderWidth: 3,
                data: data.loanCollected // Use the fetched data here
              },
              {
                label: "Due Loans",
                fill: false,
                tension: 0.3,
                backgroundColor: "rgba(210, 214, 222, 1)",
                borderColor: "rgba(215, 40, 40, 0.9)",
                pointBackgroundColor: "#D72828",
                pointBorderColor: "#D72828",
                pointBorderWidth: 3,
                data: data.loanDue // Use the fetched data here
              }
            ]
          },
          options: options
        }
      );

      const loanGrossDueChart = new Chart(
        document.getElementById('loanGrossDueChart'), {
          type: "line",
          data: {
            labels: labels,
            datasets: [{
                label: "Loans Collected",
                fill: false,
                tension: 0.3,
                backgroundColor: "rgba(210, 214, 222, 1)",
                borderColor: "rgba(60,141,188,0.8)",
                pointBackgroundColor: "#3C8DBC",
                pointBorderColor: "#3C8DBC",
                pointBorderWidth: 3,
                data: data.loanCollected // Use the fetched data here
              },
              {
                label: "Due Loans",
                fill: false,
                tension: 0.3,
                backgroundColor: "rgba(210, 214, 222, 1)",
                borderColor: "rgba(215, 40, 40, 0.9)",
                pointBackgroundColor: "#D72828",
                pointBorderColor: "#D72828",
                pointBorderWidth: 3,
                data: data.loanDue // Use the fetched data here
              }
            ]
          },
          options: options
        }
      );

      const loanCollectionsReleasedChart = new Chart(
        document.getElementById('loanCollectionsReleasedChart'), {
          type: "bar",
          data: {
            labels: labels,
            datasets: [{
                label: "Loans Collected",
                backgroundColor: "rgba(60,141,188,0.8)",
                data: data.loanCollections // Use the fetched data here
              },
              {
                label: "Loans Released",
                backgroundColor: "rgba(215,  40, 40, 0.9)",
                data: data.loanReleased // Use the fetched data here
              }
            ]
          },
          options: {
            responsive: true,
            plugins: {
              legend: {
                display: true
              }
            }
          }
        }
      );

      const loanPrincipalOutstandingBalanceChart = new Chart(
        document.getElementById('loanPrincipalOutstandingBalanceChart'), {
          type: "line",
          data: {
            labels: labels,
            datasets: [{
              label: "Principal Outstanding",
              fill: true,
              tension: 0.3,
              backgroundColor: "rgba(210, 214, 222, 1)",
              borderColor: "rgba(215, 40, 40, 0.9)",
              pointBackgroundColor: "#D72828",
              pointBorderColor: "#D72828",
              pointBorderWidth: 3,
              data: data.loanPrincipalOutstanding // Use the fetched data here
            }]
          },
          options: options
        }
      );

      const loanInterestOutstandingBalanceChart = new Chart(
        document.getElementById('loanInterestOutstandingBalanceChart'), {
          type: "line",
          data: {
            labels: labels,
            datasets: [{
              label: "Interest Outstanding",
              fill: true,
              tension: 0.3,
              backgroundColor: "rgba(210, 214, 222, 1)",
              borderColor: "rgba(215, 40, 40, 0.9)",
              pointBackgroundColor: "#D72828",
              pointBorderColor: "#D72828",
              pointBorderWidth: 3,
              data: data.loanInterestOutstanding // Use the fetched data here
            }]
          },
          options: options
        }
      );

      const loanFeesPrincipalDueChart = new Chart(
        document.getElementById('loanFeesPrincipalDueChart'), {
          type: "line",
          data: {
            labels: labels,
            datasets: [{
              label: "Fees Outstanding",
              fill: true,
              tension: 0.3,
              backgroundColor: "rgba(210, 214, 222, 1)",
              borderColor: "rgba(215, 40, 40, 0.9)",
              pointBackgroundColor: "#D72828",
              pointBorderColor: "#D72828",
              pointBorderWidth: 3,
              data: data.loanFeesOutstanding // Use the fetched data here
            }]
          },
          options: options
        }
      );

      const loanPenaltyInterestDueChart = new Chart(
        document.getElementById('loanPenaltyInterestDueChart'), {
          type: "line",
          data: {
            labels: labels,
            datasets: [{
              label: "Penalty Outstanding",
              fill: true,
              tension: 0.3,
              backgroundColor: "rgba(210, 214, 222, 1)",
              borderColor: "rgba(215, 40, 40, 0.9)",
              pointBackgroundColor: "#D72828",
              pointBorderColor: "#D72828",
              pointBorderWidth: 3,
              data: data.loanPenaltyOutstanding // Use the fetched data here
            }]
          },
          options: options
        }
      );

      const loanOutstandingBalanceChart = new Chart(
        document.getElementById('loanOutstandingBalanceChart'), {
          type: "line",
          data: {
            labels: labels,
            datasets: [{
              label: "Total Outstanding",
              fill: true,
              tension: 0.3,
              backgroundColor: "rgba(210, 214, 222, 1)",
              borderColor: "rgba(215, 40, 40, 0.9)",
              pointBackgroundColor: "#D72828",
              pointBorderColor: "#D72828",
              pointBorderWidth: 3,
              data: data.loanTotalOutstanding // Use the fetched data here
            }]
          },
          options: options
        }
      );

      const loanDisbursementVolumeCountChart = new Chart(
        document.getElementById('loanDisbursementVolumeCountChart'), {
          type: "bar",
          data: {
            labels: labels,
            datasets: [{
                label: "Disbursement Volume",
                backgroundColor: "rgba(215, 40, 40, 0.8)",
                data: data.loanReleased
              },
              {
                label: "Disbursement Count",
                backgroundColor: "rgba(60,141,188,0.8)",
                data: data.loanReleasedCount,
                yAxisID: "y1"
              }
            ]
          },
          options: {
            responsive: true,
            scales: {
              y: {
                beginAtZero: true,
                title: {
                  display: true,
                  text: "Amount"
                }
              },
              y1: {
                beginAtZero: true,
                position: "right",
                grid: {
                  drawOnChartArea: false
                },
                title: {
                  display: true,
                  text: "Count"
                }
              }
            },
            plugins: {
              legend: {
                display: true
              }
            }
          }
        }
      );
    })
    .catch(error => console.error('Error fetching loan data:', error));





  // const loanPrincipalBalanceChart = new Chart(
  //   document.getElementById('loanPrincipalBalanceChart'), {
  //     type: "line",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //         label: " Principal Balance",
  //         fill: true,
  //         tension: 0.3,
  //         backgroundColor: "rgba(210, 214, 222, 1)",
  //         borderColor: "rgba(215,  40, 40, 0.9)",
  //         pointBackgroundColor: "#D72828",
  //         pointBorderColor: "#D72828",
  //         pointBorderWidth: 3,
  //         data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //       }]
  //     },
  //     options: options
  //   }
  // );

  // const loanGrossPrincipalDueChart = new Chart(
  //   document.getElementById('loanGrossPrincipalDueChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //           label: " Due",
  //           responsive: true,
  //           backgroundColor: "rgba(215,  40, 40, 0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //         {
  //           label: " Collections",
  //           responsive: true,
  //           backgroundColor: "rgba(60,141,188,0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         }
  //       ]
  //     },
  //     options: {
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const loanGrossInterestDueChart = new Chart(
  //   document.getElementById('loanGrossInterestDueChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //           label: " Due",
  //           responsive: true,
  //           backgroundColor: "rgba(215,  40, 40, 0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //         {
  //           label: " Collections",
  //           responsive: true,
  //           backgroundColor: "rgba(60,141,188,0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         }
  //       ]
  //     },
  //     options: {
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );
  // const loanGrossFeesDueChart = new Chart(
  //   document.getElementById('loanGrossFeesDueChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //           label: " Due",
  //           responsive: true,
  //           backgroundColor: "rgba(215,  40, 40, 0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //         {
  //           label: " Collections",
  //           responsive: true,
  //           backgroundColor: "rgba(60,141,188,0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         }
  //       ]
  //     },
  //     options: {
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const loanGrossPenaltyDueChart = new Chart(
  //   document.getElementById('loanGrossPenaltyDueChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //           label: " Due",
  //           responsive: true,
  //           backgroundColor: "rgba(215,  40, 40, 0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //         {
  //           label: " Collections",
  //           responsive: true,
  //           backgroundColor: "rgba(60,141,188,0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         }
  //       ]
  //     },
  //     options: {
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const loanPrincipalDueChart = new Chart(
  //   document.getElementById('loanPrincipalDueChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //           label: " Due",
  //           responsive: true,
  //           backgroundColor: "rgba(215,  40, 40, 0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //         {
  //           label: " Collections",
  //           responsive: true,
  //           backgroundColor: "rgba(60,141,188,0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         }
  //       ]
  //     },
  //     options: {
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const loanInterestDueChart = new Chart(
  //   document.getElementById('loanInterestDueChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //           label: " Due",
  //           responsive: true,
  //           backgroundColor: "rgba(215,  40, 40, 0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //         {
  //           label: " Collections",
  //           responsive: true,
  //           backgroundColor: "rgba(60,141,188,0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         }
  //       ]
  //     },
  //     options: {
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const loanFeesDueChart = new Chart(
  //   document.getElementById('loanFeesDueChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //           label: " Due",
  //           responsive: true,
  //           backgroundColor: "rgba(215,  40, 40, 0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //         {
  //           label: " Collections",
  //           responsive: true,
  //           backgroundColor: "rgba(60,141,188,0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         }
  //       ]
  //     },
  //     options: {
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const loanPenaltyDueChart = new Chart(
  //   document.getElementById('loanPenaltyDueChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //           label: " Due",
  //           responsive: true,
  //           backgroundColor: "rgba(215,  40, 40, 0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //         {
  //           label: " Collections",
  //           responsive: true,
  //           backgroundColor: "rgba(60,141,188,0.9)",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         }
  //       ]
  //     },
  //     options: {
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const loanOpenChart = new Chart(
  //   document.getElementById('loanOpenChart'), {
  //     type: "line",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //         label: " Number of Open Loans",
  //         fill: true,
  //         tension: 0.3,
  //         backgroundColor: "rgba(210, 214, 222, 1)",
  //         borderColor: "rgba(60,141,188,0.8)",
  //         pointBackgroundColor: "#3C8DBC",
  //         pointBorderColor: "#3C8DBC",
  //         pointBorderWidth: 3,
  //         data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1]
  //       }]
  //     },
  //     options: options
  //   }
  // );

  // const numLoansReleasedChart = new Chart(
  //   document.getElementById('numLoansReleasedChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //           label: " Original Loans Released",
  //           responsive: true,
  //           backgroundColor: "#D72828",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1]
  //         },
  //         {
  //           label: " Restructured Loans Released",
  //           responsive: true,
  //           backgroundColor: "#D4DB00",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         }
  //       ]
  //     },
  //     options: {
  //       scale: {
  //         ticks: {
  //           precision: 0
  //         }
  //       },
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const numRepaymentsCollectedChart = new Chart(
  //   document.getElementById('numRepaymentsCollectedChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //         label: " Number of Repayments Collected",
  //         responsive: true,
  //         backgroundColor: "#3C8DBC",
  //         data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //       }]
  //     },
  //     options: {
  //       scale: {
  //         ticks: {
  //           precision: 0
  //         }
  //       },
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const numLoansFullyPaidCollectedChart = new Chart(
  //   document.getElementById('numLoansFullyPaidCollectedChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //         label: " Number of Fully Paid Loans",
  //         responsive: true,
  //         backgroundColor: "#00a65a",
  //         data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //       }]
  //     },
  //     options: {
  //       scale: {
  //         ticks: {
  //           precision: 0
  //         }
  //       },
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const borrowerWithFirstLoanChart = new Chart(
  //   document.getElementById('borrowerWithFirstLoanChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "Jan", "Feb", "Mar", "30Apr"],
  //       datasets: [{
  //         label: " Borrowers with First Loan",
  //         responsive: true,
  //         backgroundColor: "#D72828",
  //         data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1]
  //       }]
  //     },
  //     options: {
  //       scale: {
  //         ticks: {
  //           precision: 0
  //         }
  //       },
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const numBorrowerAgeGroupCountLoansChart = new Chart(
  //   document.getElementById('numBorrowerAgeGroupCountLoansChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["18-25 age", "26-30 age", "31-35 age", "36-40 age", "41-45 age", "46-50 age", "51-55 age", "56-60 age", "61-70 age", "71+ age"],
  //       datasets: [{
  //           label: " Open Loans",
  //           responsive: true,
  //           backgroundColor: "#3C8DBC",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //         {
  //           label: " Fully Paid",
  //           responsive: true,
  //           backgroundColor: "#00a65a",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //         {
  //           label: " Default",
  //           responsive: true,
  //           backgroundColor: "#d80a0a",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         }
  //       ]
  //     },
  //     options: {
  //       scale: {
  //         ticks: {
  //           precision: 0
  //         }
  //       },
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const numBorrowerAgeGroupOpenLoansRecoveryRateChart = new Chart(
  //   document.getElementById('numBorrowerAgeGroupOpenLoansRecoveryRateChart'), {
  //     type: "bar",
  //     data: {
  //       labels: ["18-25 age", "26-30 age", "31-35 age", "36-40 age", "41-45 age", "46-50 age", "51-55 age", "56-60 age", "61-70 age", "71+ age"],
  //       datasets: [{
  //           label: " Branch #1 - Open Loans%",
  //           responsive: true,
  //           backgroundColor: "#3C8DBC",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //         {
  //           label: " Branch #1 - Open/Fully Paid/Default%",
  //           responsive: true,
  //           backgroundColor: "#b7bd00",
  //           data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
  //         },
  //       ]
  //     },
  //     options: {
  //       scale: {
  //         ticks: {
  //           precision: 0
  //         }
  //       },
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         tooltip: {
  //           mode: "index",
  //           titleFont: {
  //             size: 14
  //           },
  //           bodyFont: {
  //             size: 15
  //           }
  //         }
  //       }
  //     }
  //   }
  // );

  // const openLoansStatusChart = new Chart(
  //   document.getElementById('openLoansStatusChart'), {
  //     type: "pie",
  //     data: {
  //       labels: ["Loans on Schedule", "Loans Due Today", "Loans with Missed Repayment", "Loans in Arrears", "Loans Past Maturity"],
  //       datasets: [{
  //         backgroundColor: ["#00DB1A", "#7AA4FF", "#D4DB00", "#C390D4", "#DB0000"],
  //         data: [1, 0, 0, 0, 0]
  //       }]
  //     },
  //     options: {
  //       aspectRatio: 2,
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         title: {
  //           display: false
  //         }
  //       }
  //     }
  //   }
  // );

  // const genderChart = new Chart(
  //   document.getElementById('genderChart'), {
  //     type: "doughnut",
  //     data: {
  //       labels: ["Male %", "Female %", "Nonbinary %", "Other %", "Decline to state %"],
  //       datasets: [{
  //         backgroundColor: ["#00B4F0", "#FF17E4", "#D4DB00", "#C390D4", "#DB0000"],
  //         data: [100, 0, 0, 0, 0]
  //       }]
  //     },
  //     options: {
  //       aspectRatio: 2,
  //       responsive: true,
  //       plugins: {
  //         legend: {
  //           display: false
  //         },
  //         title: {
  //           display: false
  //         }
  //       }
  //     }
  //   }
  // );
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
