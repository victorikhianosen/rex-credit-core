<div class="tab_content">
    <p>Here you can see the pending due amounts for all-time, until today, and pro-rata basis.</p>
    <div class="box box-success">
        <div class="box-body table-responsive no-padding">
            <form action="/loans/view_loan_details?loan_id=6709641&amp;tab=tab_pending_dues" method="post" enctype="multipart/form-data" id="form">
                <table class="table table-bordered table-condensed table-hover">
                    <tbody>
                        <tr style="background-color: #F2F8FF">
                            <th width="200">
                                <b>Based on Loan Terms:</b>
                            </th>
                            <th style="text-align:right;">
                                <b>Principal</b>
                            </th>
                            <th style="text-align:right;">
                                <b>Interest</b>
                            </th>
                            <th style="text-align:right;">
                                <b>Fees</b>
                            </th>
                            <th style="text-align:right;">
                                <b>Penalty</b>
                            </th>
                            <th style="text-align:right;">
                                <b>Total</b>
                            </th>
                        </tr>
                        <tr>
                            <td class="text-bold bg-red">
                                Total Due
                            </td>
                            <td style="text-align:right">
                                {{number_format($totalPrincipal, 2)}}
                            </td>
                            <td style="text-align:right">
                                {{number_format($totalInterest, 2)}}
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right; font-weight:bold">
                                {{$totalInterest + $totalPrincipal}}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-bold bg-green">
                                Total Paid
                            </td>
                            <td style="text-align:right">
                                {{number_format($totalPaid, 2)}}
                            </td>
                            <td style="text-align:right">
                                {{number_format($totalPaidInterest, 2)}}
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right; font-weight:bold">
                                {{number_format($totalPaid + $totalPaidInterest, 2)}}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-bold bg-gray">
                                Balance
                            </td>
                            <td style="text-align:right">
                                {{number_format($totalPrincipal + $totalPaid, 2)}}
                            </td>
                            <td style="text-align:right">
                                {{number_format($totalInterest + $totalPaidInterest, 2)}}
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right; font-weight:bold">
                                {{number_format($totalPrincipal + $totalPaid + $totalInterest + $totalPaidInterest, 2)}}
                            </td>
                        </tr>
                        <tr>
                            <td colspan="6"><br><br><b>Based on Loan Schedule:</b></td>
                        </tr>
                        <tr>
                            <td class="text-bold bg-red">
                                Due till {{\Carbon\Carbon::createFromDate($scheduleToday->repayment_date)->format("d/m/Y")}}
                            </td>
                            <td style="text-align:right">
                                {{number_format($totalPrincipal, 2)}}
                            </td>
                            <td style="text-align:right">
                                {{number_format($totalduetodayInterest, 2)}}
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right; font-weight:bold">
                                {{number_format($totalPrincipal + $totalduetodayInterest, 2)}}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-bold bg-green">
                                Paid till {{\Carbon\Carbon::createFromDate($scheduleToday->repayment_date)->format("d/m/Y")}}
                            </td>
                            <td style="text-align:right">
                                {{number_format($totalpaidtoday, 2)}}
                            </td>
                            <td style="text-align:right">
                                {{number_format($totalpaidtodayInterest, 2)}}
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right; font-weight:bold">
                                {{number_format($totalpaidtoday + $totalpaidtodayInterest , 2)}}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-bold bg-gray">
                                Balance till {{\Carbon\Carbon::createFromDate($scheduleToday->repayment_date)->format("d/m/Y")}}
                            </td>
                            @php
                            $balanceUntil = $totalduetoday - $totalPaid;
                            @endphp
                            <td style="text-align:right">
                                {{number_format($balanceUntil, 2)}}
                            </td>
                            <td style="text-align:right">
                                {{number_format($totalDueInterest - $totalPaidInterest, 2)}}
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right">
                                0
                            </td>
                            <td style="text-align:right; font-weight:bold">
                                {{number_format($balanceUntil + ($totalDueInterest - $totalPaidInterest), 2)}}
                            </td>
                        </tr>

                        <tr>
                            <td colspan="6" class="text-center">

                                <div class="btn-group-horizontal">
                                    <a type="button" class="btn bg-gray" href="/loans/early_settlement?loan_id=6709641&amp;tab=tab_schedule">Early Settlement</a>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </form>
        </div>
    </div>
</div>