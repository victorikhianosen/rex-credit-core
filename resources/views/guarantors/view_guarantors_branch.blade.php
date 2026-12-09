@extends('layouts.admin')

@section('page-title')
{{__('View Guarantors')}}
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
        <h1>Guarantors</h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <p>Here you can add guarantors for loans. These can be selected in the <b>Add Loan</b> page. You can also send sms or email to the guarantors.</p>
        <div class="btn-group-horizontal">
            <a type="button" class="btn bg-olive margin-bottom" href="/guarantors/add_guarantor">Add Guarantor</a>
        </div>
        <script>
            $(document).ready(function() {
                $(".slidingDiv").hide();
                $('.show_hide').click(function(e) {
                    $(".slidingDiv").slideToggle("fast");
                    var val = $(this).text() == "Click here to Hide" ? "Click here to Show" : "Click here to Hide";
                    $(this).hide().text(val).fadeIn("fast");
                    e.preventDefault();
                });

            });
        </script>
        <p><mark><b>Advanced Search: <a href="#" class="show_hide">Click here to Show</a></b></mark></p>
        <div class="slidingDiv" style="display: none;">
            <div class="box box-success">
                <form action="/guarantors/view_guarantors_branch" class="form-horizontal" method="get" enctype="multipart/form-data">
                    <input type="hidden" name="search_guarantors" value="1">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <select class="form-control guarantor_type_select" name="guarantor_type[]" id="inputStatusId" multiple="multiple" style="width: 100%;">
                                    <option value="Noloans">Guarantors with No loans</option>
                                    <option value="Notactive">Guarantors with No Open loans</option>
                                    <option value="8">Guarantors with Processing loans</option>
                                    <option value="1">Guarantors with Open loans</option>
                                    <option value="18">----Current</option>
                                    <option value="10">----Due Today</option>
                                    <option value="5">----Missed Repayment</option>
                                    <option value="16">----Arrears</option>
                                    <option value="6">----Past Maturity</option>
                                    <option value="2">Guarantors with Fully Paid loans</option>
                                    <option value="3">Guarantors with Defaulted loans</option>
                                    <option value="366968">----Credit Counseling</option>
                                    <option value="366969">----Collection Agency</option>
                                    <option value="366970">----Sequestrate</option>
                                    <option value="366971">----Debt Review</option>
                                    <option value="366972">----Fraud</option>
                                    <option value="366973">----Investigation</option>
                                    <option value="366974">----Legal</option>
                                    <option value="366975">----Write-Off</option>
                                    <option value="9">Guarantors with Denied loans</option>
                                    <option value="17">Guarantors with Not Taken Up loans</option>
                                </select>
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="loan_application_id" class="form-control" id="inputLoanApplicationId" placeholder="Loan#" value="">
                            </div>
                        </div>
                    </div>

                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="guarantor_name" class="form-control" id="inpuGuarantorName" placeholder="Guarantor Name or Business Name" value="">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="guarantor_unique_number" class="form-control" id="inputGuarantorUniquNumber" placeholder="Guarantor Unique Number" value="">
                            </div>
                        </div>
                    </div><!-- /.box-body -->

                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="guarantor_email" class="form-control" id="inputGuarantorEmail" placeholder="Guarantor Email" value="">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="guarantor_mobile" class="form-control" id="inputGuarantorMobile" placeholder="Guarantor Mobile" value="">
                            </div>
                        </div>
                    </div><!-- /.box-body -->

                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <input type="text" name="guarantor_city" class="form-control" id="inputGuarantorCity" placeholder="Guarantor City" value="">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="guarantor_province" class="form-control" id="inputGuarantorProvince" placeholder="Guarantor Province / State" value="">
                            </div>
                        </div>
                    </div><!-- /.box-body -->
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-6">
                                <select class="form-control collector_access_id_select" name="collector_access_id[]" id="inputStaffId" multiple="multiple" style="width: 100%;">
                                    <option value="75962">Adaji Benjamin Omale
                                    </option>
                                    <option value="76516">Adeniyi Olaonipekun
                                    </option>
                                    <option value="75817">Benjamin Omale
                                    </option>
                                    <option value="76030">Christian Nonso Odina
                                    </option>
                                    <option value="76515">Collections &amp; Recovery
                                    </option>
                                    <option value="78374">Kingsley Egbo / Uchenna
                                    </option>
                                    <option value="76518">Loan@work
                                    </option>
                                    <option value="75963">Martin Nwaso
                                    </option>
                                    <option value="78102">Olajide Omotayo
                                    </option>
                                    <option value="76517">Omolola Akogun
                                    </option>
                                    <option value="76566">REXCREDIT LIMITED
                                    </option>
                                    <option value="78950">Sales Team
                                    </option>
                                    <option value="76519">Staff
                                    </option>
                                    <option value="76520">Strategic
                                    </option>
                                    <option value="78017">Tommy Henry
                                    </option>
                                </select>
                            </div>
                            <div class="col-xs-6">
                                <select class="form-control working_status_name_select" name="working_status_name_search[]" id="inputWorkingStatus" multiple="multiple" style="width: 100%;">
                                    <option value="Employee">Employee
                                    </option>
                                    <option value="Government Employee">Government Employee
                                    </option>
                                    <option value="Private Sector Employee">Private Sector Employee
                                    </option>
                                    <option value="Owner">Owner
                                    </option>
                                    <option value="Student">Student
                                    </option>
                                    <option value="Overseas Worker">Overseas Worker
                                    </option>
                                    <option value="Pensioner">Pensioner
                                    </option>
                                    <option value="Unemployed">Unemployed
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="box-body">
                        <b>Guarantor Created between From and To System Generated Dates:</b>
                        <div class="row">
                            <div class="col-xs-6">
                                <script>
                                    $(function() {
                                        $('#inputGuarantorSearchFromDate,#inputGuarantorSearchToDate').datepick({
                                            onSelect: customRange,
                                            showTrigger: '#calImg',
                                            dateFormat: 'dd/mm/yyyy'
                                        });

                                        function customRange(dates) {
                                            if (this.id == 'inputGuarantorSearchFromDate') {
                                                $('#inputGuarantorSearchToDate').datepick('option', 'minDate', dates[0] || null);
                                            } else {
                                                $('#inputGuarantorSearchFromDate').datepick('option', 'maxDate', dates[0] || null);
                                            }
                                        }
                                    });
                                </script>
                                <input type="text" name="guarantor_create_from_date" class="form-control" id="inputGuarantorSearchFromDate" placeholder="Created From Date: dd/mm/yyyy" value="" onclick="setSens('inputGuarantorSearchToDate', 'max');">
                            </div>
                            <div class="col-xs-6">
                                <input type="text" name="guarantor_create_to_date" class="form-control" id="inputGuarantorSearchToDate" placeholder="Created To Date: dd/mm/yyyy" value="" onclick="setSens('inputGuarantorSearchFromDate', 'min');">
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
                                    <button type="button" class="btn bg-purple  btn-flat" onClick="parent.location='/guarantors/view_guarantors_branch'">Reset!</button>
                                </span>
                            </div>
                        </div>
                    </div><!-- /.box-body -->
                </form>
            </div><!-- /.box -->
        </div>
        <div class="row">
            <div class="col-xs-6">
                <div class="pull-left">
                    <div id="export_button">
                    </div>
                </div>
            </div>
            <div class="col-xs-6">
                <!-- <div class="pull-right">

                    <div class="btn-group-horizontal">
                        <a type="button" class="btn btn-default" href="/home/filter_table_columns?filter_type=guarantors">Show/Hide Columns</a>
                    </div>
                </div> -->
            </div>
        </div>
        <div class="box box-info">
            <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
                <div class="col-sm-12 table-responsive">
                    <table id="view-guarantors-branch" class="table table-condensed table-hover dataTable" style="width: 100%;">
                        <thead>
                            <tr style="background-color: #F9FAFB">
                                <th class="not-export-col">
                                    View
                                </th>
                                <th>
                                    Full Name
                                </th>
                                <th>
                                    Business
                                </th>
                                <th>
                                    Mobile
                                </th>
                                <th>
                                    Email
                                </th>
                                <th>
                                    Guarantor in Loans#
                                </th>
                                <th class="not-export-col">
                                    Action
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($guarantors as $guarantor) 
                        <tr>
                          <td>
                            <div class="btn-group-horizontal">
                                <a type="button" class="btn-xs bg-olive margin-right" href="/loans/view_loans_branch?guarantor_id={{$guarantor->id}}">
                                    Loans
                                </a>
                            </div>
                          </td>
                          <td>
                              {{$guarantor->title}} {{$guarantor->first_name}} {{$guarantor->last_name}}
                          </td>
                         
                          <td>
                            {{$guarantor->business_name ?? ''}}
                          </td>
                          <td>
                            {{$guarantor->mobile ?? ''}}
                          </td>
                            <td>
                                <a onClick="javascript:window.open('mailto:{{$guarantor->email}}', 'mail');event.preventDefault()" href="mailto:{{$guarantor->email}}">
                                    {{$guarantor->email}}
                                </a>
                            </td>
                            <td>
                                1
                            </td>
                            <td>
                                <a type="button" class="btn btn-default btn-xs" href="/guarantors/add_guarantor?guarantor_id={{$guarantor->id}}">
                                    <span class="fa fa-pencil" aria-hidden="true"></span>
                                </a>
                                @canDelete <a type="button" actionconfirm="delete guarantor" class="btn btn-default btn-xs confirm_action" href="/guarantors/delete_guarantor?guarantor_id={{$guarantor->id}}">
                                    <span class="fa fa-trash" aria-hidden="true"></span>
                                </a> @endcanDelete
                            </td>
                        </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <script type="text/javascript" language="javascript">
            $(document).ready(function() {

                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });
                $('#view-guarantors-branch').DataTable({
                    paging: true,
                    searching: true,
                    ordering: true,
                    info: true,
                    lengthChange: true,
                    pageLength: 10,
                    dom: 'Bfrtip', // Position buttons
                    buttons: [
                        'copy', 'excel', 'csv', 'pdf', 'print' // Define buttons
                    ]
                })
               
            });
        </script>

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
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".guarantor_type_select").select2({
            placeholder: "All Guarantors"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".collector_access_id_select").select2({
            placeholder: "All Loans Officers"

                ,
            allowClear: true
        });

    });
</script>
<script>
    $(function() {
        //Initialize Select2 Elements
        $(".working_status_name_select").select2({
            placeholder: "All Working Status"

                ,
            allowClear: true
        });

    });
</script>
@endpush