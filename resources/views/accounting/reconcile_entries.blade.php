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
            <h1>Reconcile Entries</h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="well well-sm">Here you can move the existing entries into other bank accounts.
                <a href="/accounting/dea/bank_accounts/view_bank_accounts" target="_blank">To add
                    a bank account, click here.</a></a></b>
            </div>
            <div class="row">
                <div class="col-xs-12">
                    <div class="box box-danger">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Loan Amounts Disbursed</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <canvas id="loan_principal_released" style="height:265px"></canvas>
                                </div>
                                <div class="col-xs-6">
                                    @foreach ($loans as $item)
                                        <p>&nbsp;&nbsp;&nbsp;&nbsp;<span
                                                style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #7AA4FF"></span>
                                            <b>{{ $item->coa ? $item->coa->name : '' }}</b> -
                                            {{ $item->total_records }} records
                                            - <a
                                                href="/accounting/dea/reconcile/reconcile_entries/entries_details/loans/{{ $item->coa ? $item->coa->id : '' }}">View
                                                and move entries</a>
                                        </p>
                                    @endforeach

                                </div>
                            </div>
                        </div><!-- /.box-body -->
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-xs-12">
                    <div class="box box-danger">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Loan Repayments</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <canvas id="loan_repayments" style="height:265px"></canvas>
                                </div>
                                <div class="col-xs-6">

                                    @foreach ($loan_repayments as $item)
                                        <p>&nbsp;&nbsp;&nbsp;&nbsp;<span
                                                style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #7AA4FF"></span>
                                            <b>{{ $item->coa ? $item->coa->name : '' }}</b> -
                                            {{ $item->total_records }} records
                                            - <a
                                                href="/accounting/dea/reconcile/reconcile_entries/entries_details/repayments/{{ $item->coa ? $item->coa->id : '' }}">View
                                                and move entries</a>
                                        </p>
                                    @endforeach
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-xs-12">
                    <div class="box box-danger">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Branch Equity</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <canvas id="branch_capital" style="height:265px"></canvas>
                                </div>
                                <div class="col-xs-6">

                                    @foreach ($branch_equities as $item)
                                        <p>&nbsp;&nbsp;&nbsp;&nbsp;<span
                                                style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #7AA4FF"></span>
                                            <b>{{ $item->coa ? $item->coa->name : '' }}</b> -
                                            {{ $item->total_records }} records
                                            - <a
                                                href="/accounting/dea/reconcile/reconcile_entries/entries_details/branch_equity/{{ $item->coa ? $item->coa->id : '' }}">View
                                                and move entries</a>
                                        </p>
                                    @endforeach


                                </div>
                            </div>
                        </div><!-- /.box-body -->
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-xs-12">
                    <div class="box box-danger">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Expenses</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <canvas id="expenses" style="height:265px"></canvas>
                                </div>
                                <div class="col-xs-6">

                                    @foreach ($expenses as $item)
                                        <p>&nbsp;&nbsp;&nbsp;&nbsp;<span
                                                style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #7AA4FF"></span>
                                            <b>{{ $item->coa ? $item->coa->name : '' }}</b> -
                                            {{ $item->total_records }} records
                                            - <a
                                                href="/accounting/dea/reconcile/reconcile_entries/entries_details/expenses/{{ $item->coa ? $item->coa->id : '' }}">View
                                                and move entries</a>
                                        </p>
                                    @endforeach
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-xs-12">
                    <div class="box box-danger">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Other Income</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <canvas id="other_income" style="height:265px"></canvas>
                                </div>
                                <div class="col-xs-6">
                                    @foreach ($incomes as $item)
                                        <p>&nbsp;&nbsp;&nbsp;&nbsp;<span
                                                style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #7AA4FF"></span>
                                            <b>{{ $item->coa ? $item->coa->name : '' }}</b> -
                                            {{ $item->total_records }} records
                                            - <a
                                                href="/accounting/dea/reconcile/reconcile_entries/entries_details/income/{{ $item->coa ? $item->coa->id : '' }}">View
                                                and move entries</a>
                                        </p>
                                    @endforeach
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-xs-12">
                    <div class="box box-danger">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Payroll</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <canvas id="payroll" style="height:265px"></canvas>
                                </div>
                                <div class="col-xs-6">

                                    @foreach ($payrolls as $item)
                                        <p>&nbsp;&nbsp;&nbsp;&nbsp;<span
                                                style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #7AA4FF"></span>
                                            <b>{{ $item->coa ? $item->coa->name : '' }}</b> -
                                            {{ $item->total_records }} records
                                            - <a
                                                href="/accounting/dea/reconcile/reconcile_entries/entries_details/payroll/{{ $item->coa ? $item->coa->id : '' }}">View
                                                and move entries</a>
                                        </p>
                                    @endforeach

                                </div>
                            </div>
                        </div><!-- /.box-body -->
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-xs-12">
                    <div class="box box-danger">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Savings Transactions</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <canvas id="savings_transaction" style="height:265px"></canvas>
                                </div>
                                <div class="col-xs-6">

                                    @foreach ($savings_transactions as $item)
                                        <p>&nbsp;&nbsp;&nbsp;&nbsp;<span
                                                style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #7AA4FF"></span>
                                            <b>{{ $item->coa ? $item->coa->name : '' }}</b> -
                                            {{ $item->total_records }} records
                                            - <a
                                                href="/accounting/dea/reconcile/reconcile_entries/entries_details/savings_transaction/{{ $item->coa ? $item->coa->id : '' }}">View
                                                and move entries</a>
                                        </p>
                                    @endforeach
                                </div>
                            </div>
                        </div><!-- /.box-body -->
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-xs-12">
                    <div class="box box-danger">
                        <div class="box-header with-border">
                            <h3 class="box-title"><b>Investor Account Transactions</b></h3>
                            <div class="box-tools pull-right">
                                <button class="btn btn-box-tool" data-widget="collapse"><i
                                        class="fa fa-minus"></i></button>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="col-xs-6">
                                    <canvas id="investor_account_transaction" style="height:265px"></canvas>
                                </div>
                                <div class="col-xs-6">

                                    @foreach ($savings_transactions as $item)
                                        <p>&nbsp;&nbsp;&nbsp;&nbsp;<span
                                                style="text-align: center; width: 10px; height: 10px; border-radius: 50%; display: inline-block; background-color: #7AA4FF"></span>
                                            <b>{{ $item->coa ? $item->coa->name : '' }}</b> -
                                            {{ $item->total_records }} records
                                            - <a
                                                href="/accounting/dea/reconcile/reconcile_entries/entries_details/investor_transactions/{{ $item->coa ? $item->coa->id : '' }}">View
                                                and move entries</a>
                                        </p>
                                    @endforeach
                                </div>
                            </div>
                        </div><!-- /.box-body -->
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
    <script src="/include/js/chart.min.js"></script>
    <script>
        const backgroundColors = [
            "#FF5733", // Vibrant Orange
            "#33FF57", // Bright Green
            "#3357FF", // Cool Blue
            "#FF33A6", // Hot Pink
            "#FFD700", // Gold
            "#8A2BE2", // Blue Violet
            "#20B2AA", // Light Sea Green
            "#FF4500", // Orange Red
            "#DA70D6", // Orchid
            "#40E0D0" // Turquoise
        ];



        async function fetchReconcileGraphs() {
            const response = await fetch(/accounting/dea/reconcile/reconcile_entries/graph);
            const data = await response.json();
            let branch_equities = data.branch_equities;
            let expenses = data.expenses;
            let payrolls = data.payrolls;


            const branch_capital = new Chart(
                document.getElementById('branch_capital'), {
                    type: "pie",
                    data: {
                        labels: branch_equities.map(item => item.bank ? item.bank.bank_account_name : 'Cash'),
                        datasets: [{
                            backgroundColor: backgroundColors,
                            data: branch_equities.map(item => item.total_records)
                        }]
                    },
                    options: {
                        aspectRatio: 2,
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: false
                            }
                        }
                    }
                }
            );

            const expense = new Chart(
                document.getElementById('expenses'), {
                    type: "pie",
                    data: {
                        labels: expenses.map(item => item.bank ? item.bank.bank_account_name : 'Cash'),
                        datasets: [{
                            backgroundColor: backgroundColors,
                            data: expenses.map(item => item.total_records)
                        }]
                    },
                    options: {
                        aspectRatio: 2,
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: false
                            }
                        }
                    }
                }
            );
            const payroll = new Chart(
                document.getElementById('payroll'), {
                    type: "pie",
                    data: {
                        labels: payrolls.map(item => item.bank ? item.bank.bank_account_name : 'Cash'),
                        datasets: [{
                            backgroundColor: backgroundColors,
                            data: payrolls.map(item => item.total_records)
                        }]
                    },
                    options: {
                        aspectRatio: 2,
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: false
                            }
                        }
                    }
                }
            );
            const savings_txn = new Chart(
                document.getElementById('savings_transaction'), {
                    type: "pie",
                    data: {
                        labels: savings_transactions.map(item => item.bank ? item.bank.bank_account_name : 'Cash'),
                        datasets: [{
                            backgroundColor: backgroundColors,
                            data: savings_transactions.map(item => item.total_records)
                        }]
                    },
                    options: {
                        aspectRatio: 2,
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: false
                            }
                        }
                    }
                }
            );
            const repayments = new Chart(
                document.getElementById('loan_repayments'), {
                    type: "pie",
                    data: {
                        labels: loan_repayments.map(item => item.bank ? item.bank.bank_account_name : 'Cash'),
                        datasets: [{
                            backgroundColor: backgroundColors,
                            data: loan_repayments.map(item => item.total_records)
                        }]
                    },
                    options: {
                        aspectRatio: 2,
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: false
                            }
                        }
                    }
                }
            );
            const loan_principal_released = new Chart(
                document.getElementById('loan_principal_released'), {
                    type: "pie",
                    data: {
                        labels: loans.map(item => item.bank ? item.bank.bank_account_name : 'Cash'),
                        datasets: [{
                            backgroundColor: backgroundColors,
                            data: loans.map(item => item.total_records)
                        }]
                    },
                    options: {
                        aspectRatio: 2,
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: false
                            }
                        }
                    }
                }
            );
            const other_income = new Chart(
                document.getElementById('other_income'), {
                    type: "pie",
                    data: {
                        labels: incomes.map(item => item.bank ? item.bank.bank_account_name : 'Cash'),
                        datasets: [{
                            backgroundColor: backgroundColors,
                            data: incomes.map(item => item.total_records)
                        }]
                    },
                    options: {
                        aspectRatio: 2,
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: false
                            }
                        }
                    }
                }
            );

        }

        fetchReconcileGraphs()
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
@endpush