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
    <div class="container-fluid searchBar">
      <form id="searchForm">
        <div class="input-group" style="width: 100%;">
          <div class="input-group-btn">
            <button type="button" class="btn btn-default dropdown-toggle" name="category" id="category" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" value="Borrowers">
              {{request()->query("report_type") ? request()->query("report_type") : "Borrowers"}} <span class="caret"></span>
            </button>
            <ul class="dropdown-menu">
              <li><a href="#" class="category">Borrowers</a></li>
              <li><a href="#" class="category">Loans</a></li>
              <li><a href="#" class="category">Savings</a></li>
              <li><a href="#" class="category">Investors</a></li>
            </ul>
          </div>
          <div class="input-group-btn">
            <button type="button" class="btn btn-default dropdown-toggle" name="search_options" id="search_options" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" value="Branch #1">
              Branch #1 <span class="caret"></span>
            </button>
            <ul class="dropdown-menu">
              <li><a href="#" class="search_options">Branch #1</a></li>
              <li><a href="#" class="search_options">All Branches</a></li>
            </ul>
          </div>
          <input type="text" class="form-control" name="search" id="search" placeholder="Search">
          <div class="input-group-btn">
            <button type="submit" class="btn btn-default" id="searchSubmit"><i class="fa fa-search" aria-hidden="true"></i></button>
          </div>
        </div>
      </form>
      <div class="searchBarResults py-0" id="searchBarResults">
        <div class="list-group" id="searchResults"></div>
      </div>
    </div>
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
      <h1>{{ucwords(str_replace("_", " ", request()->query("report_type")))}} Report</h1>
    </section>

    <!-- Main content -->
    <section class="content">
      <div id="search_template" style="display:none">
        <form action="/reports/balance_due_report" class="form-horizontal" method="get" enctype="multipart/form-data">
          <input type="hidden" name="search" value="1">
          <div class="box box-success">
            <div class="box-header with-border">
              <h3 class="box-title">Select Report</h3>
            </div>
            <div class="row">
              <div class="col-xs-11 margin">
                <select class="form-control" name="report_type" id="inputReportType">
                  <option @if(request()->query("report_type") == "" || request()->query("report_type") == "borrowers") Selected @endif value="borrowers" selected>Borrowers Report</option>
                  <option @if(request()->query("report_type") == "loans") Selected @endif value="loans">Loans Report</option>
                  <option @if(request()->query("report_type") == "loan_products") Selected @endif value="loan_products">Loan Products Report</option>
                  <option @if(request()->query("report_type") == "loan_officers") Selected @endif value="loan_officers">Loan Officer Report</option>
                </select>
              </div>
              <div class="col-xs-12 margin">
                <div class="checkbox">
                  <label>
                    <input type="checkbox" name="show_rows[]" id="inputShowDueLoans" value="due_loans" checked> <b>Show Due Loans row</b> &nbsp;&nbsp;&nbsp;&nbsp;
                  </label>
                  <label>
                    <input type="checkbox" name="show_rows[]" id="inputShowPayments" value="payments" checked> <b>Show Payments row</b> &nbsp;&nbsp;&nbsp;&nbsp;
                  </label>
                  <label>
                    <input type="checkbox" name="show_rows[]" id="inputShowPayments" value="net_due" checked> <b>Show Net Due row</b>
                  </label>
                </div>
              </div>
            </div>
          </div>
          <div class="box box-success">
            <div class="box-header with-border">
              <h3 class="box-title">Date Range</h3>
            </div>
            <div class="box-body">
              <div class="row">
                <script>
                  $(function() {
                    $('#startPicker,#endPicker').datepick({
                      onSelect: customRange,
                      showTrigger: '#calImg',
                      dateFormat: 'dd/mm/yyyy'
                    });

                    function customRange(dates) {
                      if (this.id == 'startPicker') {
                        $('#endPicker').datepick('option', 'minDate', dates[0] || null);
                      } else {
                        $('#startPicker').datepick('option', 'maxDate', dates[0] || null);
                      }
                    }
                  });
                </script>
                <div class="col-xs-5">
                  <input type="date" name="start_date" class="form-control" placeholder="From Date" value="{{ request()->query('start_date')}}">
                </div>
                <div class="col-xs-1  text-center" style="padding-top: 5px;">
                  to
                </div>
                <div class="col-xs-5">
                  <input type="date" name="end_date" class="form-control" placeholder="To Date" value="{{ request()->query('end_date')}}">
                </div>
              </div>
              <div class="row search_str">
                <br>
                <div class="col-xs-11">
                  <input type="text" name="search_str" class="form-control" id="inputSearchStr" placeholder="Borrower Name or Business Name or Group Name" value="{{ request()->query('search_str') }}">
                </div>
              </div>
            </div>
            <div class="box-body">
              <div class="row">
                <div class="col-xs-2">
                  <span class="input-group-btn">
                    <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                  </span>
                  <span class="input-group-btn">
                    <button type="button" class="btn bg-purple  btn-flat pull-right" onClick="parent.location='/reports/balance_due_report'">Reset!</button>
                  </span>
                </div>
              </div>
            </div><!-- /.box-body -->
          </div><!-- /.box -->
        </form>
      </div>
      <div class="btn-group-horizontal">
      </div>
      <div class="box">
        <div class="box-body">
          <div class="row">
            <div class="col-xs-6">
              <div id="export_button"></div>
            </div>
            <div class="col-xs-6 text-right">
              @if (request()->query("start_date")!=='')
              <h4 class="text-bold">From {{request()->query("start_date")}} - {{request()->query("end_date")}} <small>(change dates above)</small></h4>
              @endif

            </div>
          </div>
          <div class="box">
            <div class="box-body">
              <table id="reports_table" class="table table-bordered table-condensed table-hover">
                <thead>
                  <tr style="background-color: #F0FF4D">
                    <th class="text-right">
                      <small>Num Loans Released</small>
                    </th>
                    <th class="text-right">
                      <small>Principal Released</small>
                    </th>
                    <th class="text-right">
                      <small></small>
                    </th>
                    <th class="text-right">
                      <small>Principal</small>
                    </th>
                    <th class="text-right">
                      <small>Interest</small>
                    </th>
                    <th class="text-right">
                      <small>Fees</small>
                    </th>
                    <th class="text-right">
                      <small>Penalty</small>
                    </th>
                    <th class="text-right">
                      <small>Total</small>
                    </th>
                  </tr>
                </thead>
                @if($report_type == "borrowers")
                @include("reports.parts.borrowers")
                @elseif($report_type == "loan_products")
                @include("reports.parts.loan_products")
                @elseif($report_type == "loans")
                @include("reports.parts.loans")
                @elseif($report_type == "loan_officers")
                @include("reports.parts.loan_officers")
                @else
                <tbody>
                  <tr>
                    <td class="text-bold bg-gray text-left" colspan="9" data-search="James Watson - Watson Sons">
                      James Watson - Watson Sons
                    </td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                  </tr>
                  <tr>
                    <td class="" style="text-align:right" data-search="">
                      1
                    </td>
                    <td class="" style="text-align:right">
                      500,000.00
                    </td>
                    <td class="text-bold text-red text-right">
                      Due Loans:
                    </td>
                    <td class="text-bold text-red text-right">
                      0
                    </td>
                    <td class="text-bold text-red text-right">
                      0
                    </td>
                    <td class="text-bold text-red text-right">
                      0
                    </td>
                    <td class="text-bold text-red text-right">
                      0
                    </td>
                    <td class="text-bold text-red text-right">
                      0
                    </td>
                  </tr>
                  <tr>
                    <td data-search="">
                    </td>
                    <td>
                    </td>
                    <td class="text-bold text-green" style="text-align:right">
                      Payments(1):
                    </td>
                    <td class="text-bold text-green" style="text-align:right">
                      65,500.00
                    </td>
                    <td class="text-bold text-green" style="text-align:right">
                      17,500.00
                    </td>
                    <td class="text-bold text-green" style="text-align:right">
                      0
                    </td>
                    <td class="text-bold text-green" style="text-align:right">
                      0
                    </td>
                    <td class="text-bold text-green" style="text-align:right;">
                      83,000.00
                    </td>
                  </tr>
                  <tr>
                    <td style="text-align:right; border-bottom: 1px #000000 solid;" data-search="">
                    </td>
                    <td style="text-align:right; border-bottom: 1px #000000 solid;">
                    </td>
                    <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid; width:9%">
                      Net Due:
                    </td>
                    <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
                      -65,500.00
                    </td>
                    <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
                      -17,500.00
                    </td>
                    <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
                      0
                    </td>
                    <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
                      0
                    </td>
                    <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
                      -83,000.00
                    </td>
                  </tr>
                  <tr>
                    <td class="text-bold bg-navy disabled color-palette" colspan="9">
                      Total
                    </td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                    <td style="display:none"></td>
                  </tr>
                  <tr>
                    <td style="text-align:right">
                      <b>1</b>
                    </td>
                    <td style="text-align:right">
                      <b>500,000.00</b>
                    </td>
                    <td class="text-red text-bold" style="text-align:right">
                      Due Loans:
                    </td>
                    <td class="text-red text-bold" style="text-align:right">
                      0
                    </td>
                    <td class="text-red text-bold" style="text-align:right">
                      0
                    </td>
                    <td class="text-red text-bold" style="text-align:right">
                      0
                    </td>
                    <td class="text-red text-bold" style="text-align:right">
                      0
                    </td>
                    <td class="text-red text-bold" style="text-align:right;">
                      0
                    </td>
                  </tr>
                  <tr>
                    <td>
                    </td>
                    <td>
                    </td>
                    <td class="text-green text-bold text-right">
                      Payments(1):
                    </td>
                    <td class="text-green text-bold text-right">
                      65,500.00
                    </td>
                    <td class="text-green text-bold text-right">
                      17,500.00
                    </td>
                    <td class="text-green text-bold text-right">
                      0
                    </td>
                    <td class="text-green text-bold text-right">
                      0
                    </td>
                    <td class="text-green text-bold text-right">
                      83,000.00

                    </td>
                  </tr>
                  <tr>
                    <td style="text-align:right; border-bottom: 1px solid #000">
                    </td>
                    <td style="text-align:right; border-bottom: 1px solid #000">
                    </td>
                    <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid;">
                      Net Due:
                    </td>
                    <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid;">
                      -65,500.00
                    </td>
                    <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid;">
                      -17,500.00
                    </td>
                    <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid;">
                      0
                    </td>
                    <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid;">
                      0
                    </td>
                    <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
                      -83,000.00
                    </td>
                  </tr>
                </tbody>
                @endif
              </table>
              <br>** <b>Principal At Risk</b> is the <b>Principal Released</b> amount after deducting <b>Principal Payments</b> for the date range selected above
            </div>
          </div>
        </div>
      </div>
      <script type="text/javascript" language="javascript">
        $(document).ready(function() {
          var dataTable = $('#reports_table').DataTable({
            "paging": false,
            "fixedHeader": {
              "header": false,
              "footer": false
            },
            "lengthChange": true,
            "searching": false,
            "ordering": false,
            "info": false,
            "autoWidth": true,


            "order": [
              [0, "asc"]
            ],
            "drawCallback": function(settings) {
              $("#reports_table").wrap("<div class='table-responsive'></div>");
            }
          });
          var buttons = new $.fn.dataTable.Buttons(dataTable, {
            "buttons": [{
              extend: 'collection',
              text: 'Export Data for this page',
              buttons: [
                'copyHtml5',
                'excelHtml5',
                'csvHtml5',
                'print'
              ]
            }]
          }).container().appendTo($('#export_button'));

        });
      </script>
      <script>
        $("#pre_loader").hide();
        $("#search_template").show();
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
  <script type="text/javascript" src="/include/js/reports_show_hide_search_box.js"></script>
  @endpush