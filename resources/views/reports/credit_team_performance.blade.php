@extends('layouts.admin')

@section('page-title')
    {{ __('Credit Team Performance') }}
@endsection

@push('page-script')
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />
    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
    <style>
        .credit-performance-icons .info-box-icon {
            width: 48px;
            height: 48px;
            line-height: 48px;
            font-size: 18px;
        }

        .credit-performance-icons .info-box-content {
            margin-left: 48px;
        }
    </style>
@endpush

@section('content')
    <div class="content-wrapper">
        @include('partials.search_bar')
        <section class="content-header">
            <h1>Credit Team Performance</h1>
        </section>

        <section class="content">
            <div class="box box-success">
                <div class="box-header with-border">
                    <h3 class="box-title">Performance for {{ $reportDate }}</h3>
                </div>
                <form action="/reports/credit-team-performance" class="form-horizontal" method="get">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-xs-5">
                                <input type="date" name="date" class="form-control" value="{{ $reportDate }}">
                            </div>
                            <div class="col-xs-2">
                                <span class="input-group-btn">
                                    <button type="submit" class="btn bg-olive btn-flat">Search!</button>
                                </span>
                                <span class="input-group-btn">
                                    <button type="button" class="btn bg-purple btn-flat"
                                        onClick="parent.location='/reports/credit-team-performance'">Reset!</button>
                                </span>
                            </div>
                        </div>
                        @if (count($managerNames) || count($managerEmails))
                            <div class="row" style="margin-top: 10px;">
                                <div class="col-xs-12 text-muted">
                                    Credit manager:
                                    {{ implode(', ', array_filter(array_merge($managerNames, $managerEmails))) }}
                                </div>
                            </div>
                        @endif
                    </div>
                </form>
            </div>

            <div class="row credit-performance-icons">
                <div class="col-md-4 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-aqua"><i class="fa fa-send"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Sent to Credit Manager</span>
                            <span class="info-box-number">{{ number_format($sentToManager) }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-yellow"><i class="fa fa-refresh"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Sent Back for Update</span>
                            <span class="info-box-number">{{ number_format($sentToManagerUpdate) }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-red"><i class="fa fa-times"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Sent and Rejected</span>
                            <span class="info-box-number">{{ number_format($sentToManagerRejected) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title">Credit Department Staff</h3>
                </div>
                <div class="box-body table-responsive ">
                    <table id="credit_performance_table" class="table table-bordered table-condensed table-hover">
                        <thead>
                            <tr style="background-color: #F2F8FF">
                                <th>Staff Name</th>
                                <th>Email</th>
                                <th style="text-align:right">Loan Applications In Charge</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($staffRows as $row)
                                <tr>
                                    <td>{{ $row['name'] }}</td>
                                    <td>{{ $row['email'] }}</td>
                                    <td style="text-align:right">{{ number_format($row['count']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3">No credit department staff found for this branch.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <script type="text/javascript">
                $(document).ready(function() {
                    $('#credit_performance_table').DataTable({
                        "paging": false,
                        "lengthChange": false,
                        "searching": false,
                        "ordering": true,
                        "info": false,
                        "autoWidth": true,
                        "order": [
                            [2, "desc"]
                        ],
                        "drawCallback": function() {
                            $("#credit_performance_table").wrap("<div class='table-responsive'></div>");
                        }
                    });
                });
            </script>
        </section>
    </div>
@endsection
