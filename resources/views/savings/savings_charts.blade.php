@extends('layouts.admin')

@section('page-title')
    {{ __('Home Branch') }}
@endsection


@push('page-script')
    <link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
    <script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
    <script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
    <script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

    <script type="text/javascript"
        src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js">
    </script>
@endpush

@section('content')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        @include('partials.search_bar')
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>Savings Charts</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="row margin">
                <form action="/savings/savings_charts.php" class="form-horizontal" method="post" name="form"
                    id="chart_update">
                    <div class="form-group">
                        <div class="col-sm-offset-4 col-sm-4">
                            <select data-placeholder="Select Branches" class="form-control branches_select"
                                id="HomeBranchSelect" name="savings_chart_select[]" multiple required>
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
                            <button type="submit" class="btn btn-info  btn-sm pull-right submit-button">Update this
                                page</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="well text-center">Last updated on <b>29th Apr at 9:11:37PM</b>. To see the latest version, click
                <b>Update this page</b> button above &#8593;
            </div>
            <div class="row">
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-aqua"><i class="fa fa-dollar"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total<br>Savings Balance &#8358;</span>
                            <span class="info-box-number">{{ custom_format($total_savings_balance) }}</span>
                        </div><!-- /.info-box-content -->
                    </div><!-- /.info-box -->
                </div><!-- /.col -->
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-aqua"><i class="fa fa-user"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total<br>Savings Accounts</span>
                            <span class="info-box-number">{{ custom_format($total_savings_account) }}</span>
                        </div><!-- /.info-box-content -->
                    </div><!-- /.info-box -->
                </div><!-- /.col -->
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-aqua"><i class="fa fa-files-o"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Num of Clients with<br>Savings Accounts</span>
                            <span class="info-box-number">{{ custom_format($total_clients_with_savings) }}</span>
                        </div><!-- /.info-box-content -->
                    </div><!-- /.info-box -->
                </div><!-- /.col -->
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-green">D</span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total<br>Deposits &#8358;</span>
                            <span class="info-box-number">{{ custom_format($total_deposits) }}</span>
                        </div><!-- /.info-box-content -->
                    </div><!-- /.info-box -->
                </div><!-- /.col -->
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-green">TI</span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total<br>Transfer In &#8358;</span>
                            <span class="info-box-number">{{ custom_format($total_transfer_in) }}</span>
                        </div><!-- /.info-box-content -->
                    </div><!-- /.info-box -->
                </div><!-- /.col -->
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-green">Di</span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total<br>Dividends &#8358;</span>
                            <span class="info-box-number">{{ custom_format($total_dividends) }}</span>
                        </div><!-- /.info-box-content -->
                    </div><!-- /.info-box -->
                </div><!-- /.col -->
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-green">I</span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total<br>Interest &#8358;</span>
                            <span class="info-box-number">{{ custom_format($total_interest) }}</span>
                        </div><!-- /.info-box-content -->
                    </div><!-- /.info-box -->
                </div><!-- /.col -->
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-green">W</span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total<br>Withdrawals &#8358;</span>
                            <span class="info-box-number">{{ custom_format($total_withdrawals) }}</span>
                        </div><!-- /.info-box-content -->
                    </div><!-- /.info-box -->
                </div><!-- /.col -->
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-green">F</span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total<br>Fees &#8358;</span>
                            <span class="info-box-number">{{ custom_format($total_fees) }}</span>
                        </div><!-- /.info-box-content -->
                    </div><!-- /.info-box -->
                </div><!-- /.col -->
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-green">TO</span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total<br>Transfer Out &#8358;</span>
                            <span class="info-box-number">{{ custom_format($total_transfer_out) }}</span>
                        </div><!-- /.info-box-content -->
                    </div><!-- /.info-box -->
                </div><!-- /.col -->
                <div class="col-md-3 col-sm-6 col-xs-12">
                    <div class="info-box">
                        <span class="info-box-icon bg-green">TO</span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total<br>Commissions &#8358;</span>
                            <span class="info-box-number">{{ custom_format($total_commissions) }}</span>
                        </div><!-- /.info-box-content -->
                    </div><!-- /.info-box -->
                </div><!-- /.col -->
            </div><!-- /.row -->

            <div class="row margin">
                {{-- <form action="/savings/savings_charts.php" class="form-horizontal" method="get" name="form"
                    id="chart_update"> --}}
                <div class="form-group">
                    <label for="HomeChartType" class="col-sm-4 control-label">Generate Below Charts</label>
                    <div class="col-sm-4">
                        <select class="form-control" id="HomeChartType" name="SavingsChartPeriod">
                            <option value="Monthly" selected>Monthly</option>
                            <option value="Yearly">Yearly</option>
                            {{-- <option value="Daily">Daily</option>
                                <option value="Weekly">Weekly</option>
                                <option value="Quarterly">Quarterly</option>
                                <option value="Half-Yearly">Half-Yearly</option> --}}
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <button type="button" id="submitFilter" onclick="filterSavingsGraph()"
                            class="btn btn-info pull-left">Submit</button>

                        {{-- <script type="text/javascript">
                                $('#chart_update').on('submit', function(e) {

                                    // Deferred: layouts/admin.blade.php also listens for 'submit' on every
                                    // form (bound at DOMContentLoaded, so it runs *after* this handler) and
                                    // reads event.submitter.disabled to detect a duplicate resubmission. If we
                                    // disable the button synchronously here, that check sees it as already-
                                    // disabled and cancels the first click via preventDefault() before any
                                    // request is sent. Deferring lets the global handler's check run first.
                                    setTimeout(() => {
                                        $(this).find('button[type=submit]').prop('disabled', true);
                                        $('.btn').prop('disabled', true);
                                        $('.btn').button('loading');
                                    }, 0);
                                    return true;
                                });
                            </script> --}}
                    </div>
                </div>
                {{-- </form> --}}
            </div>
            <div class="row">
                <div class="col-md-12">
                    <!-- AREA CHART -->
                    <div class="box box-primary">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b><span style="color: #D72828">Client Deposits - <span
                                            id="graph_filter">Monthly</span></span></b>
                            </h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                                <button class="btn btn-box-tool" data-widget="remove"><i
                                        class="fa fa-times"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="chart">
                                <canvas id="savingsDepositsChart" style="height:250px"></canvas>
                            </div>
                        </div><!-- /.box-body -->
                    </div><!-- /.box -->
                </div><!-- /.col (LEFT) -->
            </div><!-- /.row -->

            <div class="row">
                <div class="col-md-12">
                    <!-- AREA CHART -->
                    <div class="box box-primary">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b><span style="color: #3C8DBC">Client Withdrawals - Monthly</span></b>
                            </h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                                <button class="btn btn-box-tool" data-widget="remove"><i
                                        class="fa fa-times"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="chart">
                                <canvas id="savingsWithdrawalsChart" style="height:250px"></canvas>
                            </div>
                        </div><!-- /.box-body -->
                    </div><!-- /.box -->
                </div><!-- /.col (LEFT) -->
            </div><!-- /.row -->

            <div class="row">

                <div class="col-md-6">
                    <!-- LINE CHART -->
                    <div class="box box-info">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Savings Interest - Monthly</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                                <button class="btn btn-box-tool" data-widget="remove"><i
                                        class="fa fa-times"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="chart">
                                <canvas id="savingsInterestChart" style="height:265px"></canvas>
                            </div>
                        </div><!-- /.box-body -->
                    </div><!-- /.box -->
                </div><!-- /.col (LEFT) -->

                <div class="col-md-6">
                    <!-- LINE CHART -->
                    <div class="box box-info">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Savings Dividends - Monthly</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                                <button class="btn btn-box-tool" data-widget="remove"><i
                                        class="fa fa-times"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="chart">
                                <canvas id="savingsDividendsChart" style="height:265px"></canvas>
                            </div>
                        </div><!-- /.box-body -->
                    </div><!-- /.box -->
                </div><!-- /.col (LEFT) -->

                <div class="col-md-6">
                    <!-- LINE CHART -->
                    <div class="box box-info">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Savings Transfer In - Monthly</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                                <button class="btn btn-box-tool" data-widget="remove"><i
                                        class="fa fa-times"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="chart">
                                <canvas id="savingsTransferInChart" style="height:265px"></canvas>
                            </div>
                        </div><!-- /.box-body -->
                    </div><!-- /.box -->
                </div><!-- /.col (LEFT) -->

                <div class="col-md-6">
                    <!-- LINE CHART -->
                    <div class="box box-info">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Savings Fees - Monthly</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                                <button class="btn btn-box-tool" data-widget="remove"><i
                                        class="fa fa-times"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="chart">
                                <canvas id="savingsFeesChart" style="height:265px"></canvas>
                            </div>
                        </div><!-- /.box-body -->
                    </div><!-- /.box -->
                </div><!-- /.col (LEFT) -->


                <div class="col-md-6">
                    <!-- LINE CHART -->
                    <div class="box box-info">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Savings Transfer Out - Monthly</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                                <button class="btn btn-box-tool" data-widget="remove"><i
                                        class="fa fa-times"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="chart">
                                <canvas id="savingsTransferOutChart" style="height:265px"></canvas>
                            </div>
                        </div><!-- /.box-body -->
                    </div><!-- /.box -->
                </div><!-- /.col (LEFT) -->

                <div class="col-md-6">
                    <!-- LINE CHART -->
                    <div class="box box-info">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Savings Commissions - Monthly</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                                <button class="btn btn-box-tool" data-widget="remove"><i
                                        class="fa fa-times"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="chart">
                                <canvas id="savingsDCommissionsChart" style="height:265px"></canvas>
                            </div>
                        </div><!-- /.box-body -->
                    </div><!-- /.box -->
                </div><!-- /.col (LEFT) -->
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
            maintainAspectRatio: false,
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

        var savingsDepositsChart
        var savingsWithdrawalsChart
        var savingsFeesChart
        var savingsInterestChart
        var savingsDividendsChart
        var savingsTransferInChart
        var savingsTransferOutChart
        var savingsDCommissionsChart

        async function fetchSavingsChat(type = 'Monthly') {
            const response = await fetch(`/savings/savings_chart/get_graph/${type}`);
            const data = await response.json();
            const deposits = data.depositData
            const withdrawals = data.withdrawalsData
            const fees = data.feesData
            const transfer_in = data.transferInData
            const transfer_out = data.transferOutData
            const interests = data.interestsData
            const dividends = data.dividendsData


            const commission = data.commissionData

            savingsDepositsChart = new Chart(
                document.getElementById('savingsDepositsChart'), {
                    type: "line",
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: "Savings Deposits",
                            fill: true,
                            tension: 0.3,
                            backgroundColor: "rgba(210, 214, 222, 1)",
                            borderColor: "rgba(215,  40, 40, 0.9)",
                            pointBackgroundColor: "#D72828",
                            pointBorderColor: "#D72828",
                            pointBorderWidth: 3,
                            data: deposits
                        }]
                    },
                    options: options
                }
            );

            savingsWithdrawalsChart = new Chart(
                document.getElementById('savingsWithdrawalsChart'), {
                    type: "line",
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: " Client Withdrawals",
                            fill: true,
                            tension: 0.3,
                            backgroundColor: "rgba(210, 214, 222, 1)",
                            borderColor: "rgba(60,141,188,0.8)",
                            pointBackgroundColor: "#3C8DBC",
                            pointBorderColor: "#3C8DBC",
                            pointBorderWidth: 3,
                            data: withdrawals
                        }]
                    },
                    options: options
                }
            );

            savingsFeesChart = new Chart(
                document.getElementById('savingsFeesChart'), {
                    type: "bar",
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: " Savings Fees",
                            responsive: true,
                            backgroundColor: "#3C8DBC",
                            data: fees
                        }]
                    },
                    options: {
                        scale: {
                            ticks: {
                                precision: 0
                            }
                        },
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                mode: "index",
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 15
                                }
                            }
                        }
                    }
                }
            );

            savingsInterestChart = new Chart(
                document.getElementById('savingsInterestChart'), {
                    type: "bar",
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: " Savings Interest",
                            responsive: true,
                            backgroundColor: "#D72828",
                            data: interests
                        }]
                    },
                    options: {
                        scale: {
                            ticks: {
                                precision: 0
                            }
                        },
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                mode: "index",
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 15
                                }
                            }
                        }
                    }
                }
            );

            savingsDividendsChart = new Chart(
                document.getElementById('savingsDividendsChart'), {
                    type: "bar",
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: " Savings Dividends",
                            responsive: true,
                            backgroundColor: "#D72828",
                            data: dividends
                        }]
                    },
                    options: {
                        scale: {
                            ticks: {
                                precision: 0
                            }
                        },
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                mode: "index",
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 15
                                }
                            }
                        }
                    }
                }
            );

            savingsTransferInChart = new Chart(
                document.getElementById('savingsTransferInChart'), {
                    type: "bar",
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: " Savings Transfer In",
                            responsive: true,
                            backgroundColor: "#D72828",
                            data: transfer_in
                        }]
                    },
                    options: {
                        scale: {
                            ticks: {
                                precision: 0
                            }
                        },
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                mode: "index",
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 15
                                }
                            }
                        }
                    }
                }
            );

            savingsTransferOutChart = new Chart(
                document.getElementById('savingsTransferOutChart'), {
                    type: "bar",
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: " Savings Transfer Out",
                            responsive: true,
                            backgroundColor: "#3C8DBC",
                            data: transfer_out
                        }]
                    },
                    options: {
                        scale: {
                            ticks: {
                                precision: 0
                            }
                        },
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                mode: "index",
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 15
                                }
                            }
                        }
                    }
                }
            );

            savingsDCommissionsChart = new Chart(
                document.getElementById('savingsDCommissionsChart'), {
                    type: "bar",
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: " Savings Commissions",
                            responsive: true,
                            backgroundColor: "#3C8DBC",
                            data: commission
                        }]
                    },
                    options: {
                        scale: {
                            ticks: {
                                precision: 0
                            }
                        },
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                mode: "index",
                                titleFont: {
                                    size: 14
                                },
                                bodyFont: {
                                    size: 15
                                }
                            }
                        }
                    }
                }
            );

            document.getElementById("submitFilter").innerText = 'Submit'
        }

        fetchSavingsChat()

        const filterSavingsGraph = () => {
            document.getElementById("submitFilter").innerText = 'Loading..'
            savingsDepositsChart.destroy()
            savingsWithdrawalsChart.destroy()
            savingsFeesChart.destroy()
            savingsInterestChart.destroy()
            savingsDividendsChart.destroy()
            savingsTransferInChart.destroy()
            savingsTransferOutChart.destroy()
            savingsDCommissionsChart.destroy()
            var type = document.getElementById('HomeChartType').value
            document.getElementById("graph_filter").innerText = type
            document.getElementById("graph_filter").innerText = type
            fetchSavingsChat(type)
        }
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
            // Deferred: layouts/admin.blade.php also listens for 'submit' on every
            // form (bound at DOMContentLoaded, so it runs *after* this handler) and
            // reads event.submitter.disabled to detect a duplicate resubmission. If we
            // disable the button synchronously here, that check sees it as already-
            // disabled and cancels the first click via preventDefault() before any
            // request is sent. Deferring lets the global handler's check run first.
            setTimeout(() => {
                $('.submit-button').prop('disabled', true);
                $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
            }, 0);
            return true;
        });
    </script>
@endpush
