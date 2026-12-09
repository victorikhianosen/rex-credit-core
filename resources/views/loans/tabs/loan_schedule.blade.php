<div class="tab_content">
    <div class="row">
        <div class="col-sm-3">

            <style>
                .bg-alert {
                    background: #ffe5e1;
                }
            </style>
            <div class="input-group-btn">
                <!-- <button type="button" class="btn btn-info dropdown-toggle margin" data-toggle="dropdown" aria-expanded="false">Original Loan Schedule
                    <span class="fa fa-caret-down"></span>
                </button> -->
                <ul class="dropdown-menu" role="menu">

                    <li><a href="/loans/downloads/download_original_loan_schedule?loan_id=6709641&amp;type=print" target="_blank">Print Schedule</a></li>

                    <li><a href="/loans/downloads/download_original_loan_schedule?loan_id=6709641&amp;type=pdf" target="_blank">Download in PDF</a></li>

                    <li><a href="/loans/downloads/download_original_loan_schedule?loan_id=6709641&amp;type=excel" target="_blank">Download in Excel</a></li>

                    <li><a href="/loans/downloads/download_original_loan_schedule?loan_id=6709641&amp;type=csv" target="_blank">Download in CSV</a></li>

                    <li><a href="/send_messages/send_email_to_borrower?borrower_id=5601082&amp;send_original_schedule=1&amp;loan_id=6709641" target="_blank">Email Schedule to Borrower</a></li>

                    <li><a href="/admin/format_borrower_reports" target="_blank">Format Report</a></li>

                    <li><a href="/admin/rename_borrower_reports" target="_blank">Rename Report Headings</a></li>
                </ul>
            </div>
        </div>
        <div class="col-sm-6">

            <div class="btn-group-horizontal">
                <a type="button" class="btn bg-gray margin" href="/collection_sheets/edit_collection_sheet/{{base64_encode($loan->id)}}">Edit Schedule</a>
                <!--   
                <a type="button" class="btn bg-gray margin" href="/loans/early_settlement?loan_id=6709641&amp;tab=tab_schedule">Early Settlement</a><a type="button" class="btn bg-gray margin" href="/loans/add_loan?parent_loan_id=6709641&amp;multiple_disbursement=1&amp;tab=tab_schedule">Add Disbursement</a> -->
            </div>
        </div>
        <div class="col-xs-3">
            <div class="btn-group d-none" style="display : none">

                <div class="input-group-btn">
                    <button type="button" class="btn btn-info dropdown-toggle margin" data-toggle="dropdown">Adjusted Loan Schedule
                        <span class="fa fa-caret-down"></span>
                    </button>
                    <ul class="dropdown-menu" role="menu">


                        <li><a href="/loans/downloads/download_adjusted_loan_schedule?loan_id=6709641&amp;type=print" target="_blank">Print Schedule</a></li>

                        <li><a href="/loans/downloads/download_adjusted_loan_schedule?loan_id=6709641&amp;type=pdf" target="_blank">Download in PDF</a></li>

                        <li><a href="/loans/downloads/download_adjusted_loan_schedule?loan_id=6709641&amp;type=excel" target="_blank">Download in Excel</a></li>

                        <li><a href="/loans/downloads/download_adjusted_loan_schedule?loan_id=6709641&amp;type=csv" target="_blank">Download in CSV</a></li>

                        <li><a href="/send_messages/send_email_to_borrower?borrower_id=5601082&amp;send_adjusted_schedule=1&amp;loan_id=6709641" target="_blank">Email Schedule to Borrower</a></li>

                        <li><a href="/admin/format_borrower_reports" target="_blank">Format Report</a></li>

                        <li><a href="/admin/rename_borrower_reports" target="_blank">Rename Report Headings</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="box box-success">
        <div class="box-body table-responsive no-padding">
            <table id="daily_collections" class="table table-bordered table-condensed table-hover">
                <thead>
                    <tr style="background-color: #F2F8FF">
                        <th style="width: 10px"><b>#</b></th>
                        <th><b>Date</b></th>
                        <th><b>Description</b></th>
                        <th class="text-right"><b>Principal</b></th>
                        <th class="text-right"><b>Interest</b></th>
                        <th class="text-right"><b>Fees</b></th>
                        <th class="text-right"><b>Penalty</b></th>
                        <th class="text-right"><b>Due</b></th>
                        <th class="text-right"><b>Paid</b></th>
                        <!-- <th class="text-right"><b>Pending Due</b></th> -->
                        <th class="text-right"><b>Total Outstanding</b></th>
                        <th class="text-right"><b>Principal Due</b></th>
                        <th class="text-right"><b>Principal Balance</b></th>
                    </tr>
                </thead>
                <tbody>
                    @php
                    $totalDue = $tdue = $principalDue = $tpaid = 0;
                    $totalPrincipal = 0;
                    $totalInterest = 0;
                    $previousDue = 0;
                    $previousDuePrincipal = 0;
                    $previousPendingDue = 0;
                    @endphp

                    @foreach($schedules as $key => $schedule)
                    @php
                    $totalPaid = $schedule->paid_interest + $schedule->paid_principal;
                    $tpaid += $totalPaid;
                    $scheduleDueAmount = convertFloat($schedule->due_amount);
                    $overpayment = $totalPaid > $scheduleDueAmount ? $totalPaid - $scheduleDueAmount : 0;
                    $totalCurrentDue = $totalPaid > $scheduleDueAmount ? 0 : ($scheduleDueAmount - $totalPaid);

                    // Calculate pending due and ensure it is not negative
                    $pendingDue = $previousPendingDue + $totalCurrentDue;

                    $totalDue = $pendingDue;
                    $principalDue = $previousDuePrincipal + $schedule->loan_amount;
                    $tdue = $schedule->loan_amount + $schedule->interest_repayment - $totalPaid;
                    @endphp
                    <tr class="{{ $schedule->status == 'completed' ? 'success' : '' }}">
                        <td>{{ $key + 1 }} </td>
                        <td>{{ $schedule->repayment_date }}</td>
                        <td>Repayment</td>
                        <td class="text-right">{{ number_format($schedule->loan_amount, 2) }}</td>
                        <td class="text-right">{{ number_format($schedule->interest_repayment, 2) }}</td>
                        <td class="text-right">0</td>
                        <td class="text-right">0</td>
                        <td class="text-right">{{ number_format(($tdue) , 2) }}</td>
                        <td class="text-right">{{ number_format($totalPaid, 2) }}</td>
                        <!-- <td class="text-right">{{ number_format($pendingDue < 0 ? 0 : $pendingDue, 2) }}</td> -->
                        <td class="text-right">{{ number_format(($tdue), 2) }}</td>
                        <td class="text-right"><strong>{{ number_format($principalDue, 2) }}</strong></td>
                        <td class="text-bold text-right">{{ number_format($schedule->principal_balance, 2) }}</td>

                        @php
                        // Adjust previous values for the next iteration
                        $previousDue = $tdue;
                        $previousDuePrincipal = $principalDue;
                        $previousPendingDue = $pendingDue - $overpayment;
                        $totalInterest += convertFloat($schedule->interest_repayment);
                        $totalPrincipal += convertFloat($schedule->loan_amount);
                        @endphp
                    </tr>

                   
                    @endforeach

                    <tr>
                        <td></td>
                        <td></td>
                        <td><b>Totals</b></td>
                        <td class="text-right">{{ number_format($totalPrincipal, 2) }}</td>
                        <td class="text-right">{{ number_format($totalInterest, 2) }}</td>
                        <td class="text-right">0</td>
                        <td class="text-right">0</td>
                        <td class="text-right"><b></b></td>
                        <td class="text-right"><b>{{number_format($tpaid,2)}}</b></td>
                        <!-- <td class="text-right text-bold"><b>{{ number_format($totalDue, 2) }}</b></td> -->
                        <td class="text-right"><b>{{number_format($tdue,2)}}</b></td>
                        <td class="text-right"><b>{{ number_format($schedules->sum("loan_amount"), 2) }}</b></td>
                        <td class="text-right"></td>
                    </tr>
                </tbody>
            </table>




        </div>
    </div>
    <small>
        <p><b>Principal Balance</b>: The above Principal Balance column is calculated as follows: Any collection date that is less than or equal to today's date, total principal is reduced by the principal payments only. Any collection date after today's date, the total principal is reduced by the total principal due until the collection date.</p>
        <p><b>Branch Holidays</b>: If you don't want schedule to be generated on holidays or Fridays/Saturdays/Sundays, visit <b><a href="/admin/add_branch_holidays?branch_id=61340&amp;edit_record=1" target="_blank">Branch Holidays</a></b>.</p>
    </small>
    <script>
        $(document).ready(function() {
            initialise_plus_minus();
        });
    </script>

    <script>
        $(document).ready(function() {
            initialise_confirm_action();
        });
    </script>
</div>