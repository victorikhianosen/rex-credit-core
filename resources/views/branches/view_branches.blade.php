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
@php
$activeBranch = activeBranch();
@endphp
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
@include("partials.admin_search")

    <div class="container-fluid searchBar">
        <section class="content"><small><a href=" /home/home_branch">Back to Admin</a></small>
            <div class="box box-info">
                <div class="box-body table-responsive">
                    <div class="btn-group-horizontal">
                        <a type="button" class="btn bg-olive margin-bottom" href="/admin/add_branch">Add Branch</a>
                    </div>
                    <div id="view_branches_wrapper" class="dataTables_wrapper form-inline dt-bootstrap no-footer">
                        <div class="row">
                            <div class="col-sm-6">Change Branch</div>
                            <div class="col-sm-6">
                                <!-- <div id="view_branches_filter" class="dataTables_filter"><label>Search:<input type="search" class="form-control input-sm" placeholder="" aria-controls="view_branches"></label></div> -->
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="table-responsive">
                                    <table id="view_branches" class="table table-bordered table-condensed table-hover dataTable no-footer" role="grid">
                                        <thead>
                                            <tr class="bg-gray" role="row">
                                                <th class="sorting_disabled" rowspan="1" colspan="1" style="width: 94px;">Name</th>
                                                <th class="sorting_disabled" rowspan="1" colspan="1" style="width: 86px;">Phone</th>
                                                <th class="sorting_disabled" rowspan="1" colspan="1" style="width: 219px;">Loan Conditions</th>
                                                <th class="sorting_disabled" rowspan="1" colspan="1" style="width: 266px;">Branch Capital(₦)</th>
                                                <th class="sorting_disabled" rowspan="1" colspan="1" style="width: 102px;">Created</th>
                                                <th class="sorting_disabled" rowspan="1" colspan="1" style="width: 109px;">Status</th>
                                                <th class="sorting_disabled" rowspan="1" colspan="1" style="width: 65px;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($branches as $bran)
                                            <tr role="row" class="odd">
                                                <td><b>{{$bran->branch_name}}</b><br>
                                                </td>
                                                <td><br></td>
                                                <td>
                                                    Min Loan Amount: {{renderNumber($bran->min_loan_amount)}}<br>
                                                    Max Loan Amount: {{renderNumber($bran->max_loan_amount)}}<br>
                                                    Min Interest Rate: {{renderNumber($bran->max_interest_amount)}}<br>
                                                    Max Interest Rate: {{renderNumber($bran->max_interest_amount)}}<br>

                                                </td>
                                                <td><b>Total Branch Capital:</b> 0<br><br>
                                                    <div class="btn-group-horizontal">
                                                        <a type="button" class="btn bg-blue" href="/accounting/dea/branch_equity?search_branch_capital=1&amp;branches_select[]=61340">Manage Branch Capital</a>
                                                    </div>
                                                </td>
                                                <td>{{\Carbon\Carbon::createFromDate($bran->created_at)->format("Y/m/d")}}</td>
                                                <td>{{$bran->status == "active" ? "Operational" : $bran->status}}</td>
                                                <td>
                                                    <div class="btn-group-vertical">

                                                        <a type="button" class="btn btn-xs btn-default btn-block " href="/admin/add_branch/{{$bran->id}}">Edit</a>
                                                        @canDelete <a type="button" class="btn btn-xs btn-default btn-block  confirm_action" href="/admin/view_branches?branch_id={{$bran->id}}" actionconfirm="Delete">Delete</a> @endcanDelete

                                                        <a type="button" onclick="return confirm('Are you sure?')" class="btn btn-xs btn-default btn-block " href="/admin/branch_status/{{$bran->id}}/close">Close Business</a>


                                                        <button id="runEodButton" onclick="return confirm('Are you sure?')" class="btn btn-primary">Run EOD</button>
                                                        <br>
                                                        <button id="runEomButton" onclick="return confirm('Are you sure?')" class="btn btn-primary">Run EOM</button>

                                                        <script>
                                                            $(document).ready(function () {
                                                                $("#runEodButton").click(function () {
                                                                   
                                                                        $.ajax({
                                                                            url: "/cron/process-interest",
                                                                            type: "GET",
                                                                            headers: {
                                                                                'X-CSRF-TOKEN': "{{ csrf_token() }}"
                                                                            },
                                                                            success: function (response) {
                                                                                alert(response.message);
                                                                            },
                                                                            error: function () {
                                                                                alert("Error running EOD. Please try again.");
                                                                            }
                                                                        });
                                                                    
                                                                });

                                                                 $("#runEomButton").click(function () {
                                                                   
                                                                        $.ajax({
                                                                            url: "/cron/post-interest",
                                                                            type: "GET",
                                                                            headers: {
                                                                                'X-CSRF-TOKEN': "{{ csrf_token() }}"
                                                                            },
                                                                            success: function (response) {
                                                                                alert(response.message);
                                                                            },
                                                                            error: function () {
                                                                                alert("Error running EOM. Please try again.");
                                                                            }
                                                                        });
                                                                    
                                                                });
                                                            });
                                                        </script>



                                                    </div>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-5"></div>
                            <div class="col-sm-7"></div>
                        </div>
                    </div>
                </div><!-- /.box-body -->
            </div><!-- /.box -->
            <script type="text/javascript" language="javascript">
                $(document).ready(function() {
                    var dataTable = $('#view_branches').DataTable({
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
                            $("#view_branches").wrap("<div class='table-responsive'></div>");
                        }
                    });
                });
            </script>
            <script>
                $("#pre_loader").hide();
            </script>

        </section>
    </div>
    @endsection

    @push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->

@endpush