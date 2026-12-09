<tbody>
@php 
$principal = 0;
$totalDuePrincipal = 0;
$totalDueInterest = 0;
$totalPaymentsPrincipal = 0;
$totalPaymentsInterest = 0;
$totalPaymentsCount= 0;
$nextPaymentPrincipal = 0;
$nextPaymentInterest = 0;
$nextPaymentTotal = 0;



@endphp
    @foreach($data as $borrower)
    <tr>
        <td class="text-bold bg-gray text-left" colspan="9" data-search="James Watson - Watson Sons">
            {{$borrower->first_name}} {{$borrower->last_name}}
        </td>
        <td style="display:none"></td>
        <td style="display:none"></td>
        <td style="display:none"></td>
        <td style="display:none"></td>
        <td style="display:none"></td>
        <td style="display:none"></td>
        <td style="display:none"></td>
    </tr>
    @foreach($borrower->OpenLoans as $key => $loan)
    @php 
        $nextPayment = $loan->NextDue();
        $repayments = $loan->CompletedSchedules();
        $dueLoans = $loan->DueRepayments();
        $principal = $loan->loan_amount;
        $interest = $dueLoans->sum("interest_repayment");
        $totalDuePrincipal += $loan->loan_amount;
        $totalDueInterest += $interest;
    @endphp
    <tr>
        <td class="" style="text-align:right" data-search="">
        {{$key + 1}}
        </td>
        <td class="" style="text-align:right">
            {{ number_format($principal, 2) }}
            @php 
            $totalDuePrincipal = $dueLoans->sum("loan_amount") + $totalDuePrincipal;
            $totalDueInterest =  $totalDueInterest  + $dueLoans->sum("interest_repayment");
            @endphp
        </td>
        <td class="text-bold text-red text-right">
            Due Loans:
        </td>
        <td class="text-bold text-red text-right">
            {{ number_format($principal, 2) }}
        </td>
        <td class="text-bold text-red text-right">
            {{ number_format($interest, 2) }}
        </td>
        <td class="text-bold text-red text-right">
            0
        </td>
        <td class="text-bold text-red text-right">
            0
        </td>
        <td class="text-bold text-red text-right">
            {{ number_format($principal, 2) }}{{ $interest != 0 ? ' + ' . number_format($interest, 2) : '' }}
        </td>
    </tr>
    <tr>
        <td data-search="">
        </td>
        <td>
        </td>
        <td class="text-bold text-green" style="text-align:right">
            Payments({{$repayments->count()}}):
        </td>
        <td class="text-bold text-green" style="text-align:right">
            {{$repayments->sum("loan_amount")}}
        </td>
        <td class="text-bold text-green" style="text-align:right">
            {{$repayments->sum("interest_repayment")}}
        </td>
        <td class="text-bold text-green" style="text-align:right">
            0
        </td>
        <td class="text-bold text-green" style="text-align:right">
            0
        </td>
        <td class="text-bold text-green" style="text-align:right;">
        {{$repayments->sum("due_amout")}}
        @php 
        $totalPaymentsInterest = $totalPaymentsInterest + $repayments->sum("interest_repayment");
        $totalPaymentsPrincipal = $totalPaymentsPrincipal + $repayments->sum("loan_amount");
        $totalPaymentsCount += $repayments->count();
        @endphp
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
        @if($nextPayment)
            <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
                {{ number_format($principal - $repayments->sum("loan_amount"), 2) }}
            </td>
            <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
                {{$nextPayment->interest_repayment}}
            </td>
            <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
                0
            </td>
            <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
                0
            </td>
            <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
                {{ number_format(($principal - $repayments->sum("loan_amount")) + $nextPayment->interest_repayment, 2) }}
                @php
                    $nextPaymentPrincipal += $nextPayment->loan_amount;
                    $nextPaymentInterest += $nextPayment->interest_repayment;
                    $nextPaymentTotal += ($principal - $repayments->sum("loan_amount")) + $nextPayment->interest_repayment;
                @endphp
            </td>
        @else 
            <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">0</td>
            <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">0</td>
            <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">0</td>
            <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">0</td>
            <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">0</td>
        @endif
    </tr>
    @endforeach
    @endforeach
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
            @if(request()->query("start_date") == "" || request()->query("end_date") == "") 
            <b>0</b>
            @else 
            <b>{{$data->count()}}</b>
            @endif
        </td>
        <td style="text-align:right">
            <b>{{$principal}}</b>
        </td>
        <td class="text-red text-bold" style="text-align:right">
            Due Loans:
        </td>
        <td class="text-red text-bold" style="text-align:right">
            {{$totalDuePrincipal}}
        </td>
        <td class="text-red text-bold" style="text-align:right">
            {{$totalDueInterest}}
        </td>
        <td class="text-red text-bold" style="text-align:right">
            0
        </td>
        <td class="text-red text-bold" style="text-align:right">
            0
        </td>
        <td class="text-red text-bold" style="text-align:right;">
        {{$totalDuePrincipal + $totalDueInterest}}
        </td>
    </tr>
    <tr>
        <td>
        </td>
        <td>
        </td>
        <td class="text-green text-bold text-right">
            Payments({{$totalPaymentsCount}}):
        </td>
        <td class="text-green text-bold text-right">
            {{$totalPaymentsPrincipal}}
        </td>
        <td class="text-green text-bold text-right">
            {{$totalPaymentsInterest}}
        </td>
        <td class="text-green text-bold text-right">
            0
        </td>
        <td class="text-green text-bold text-right">
            0
        </td>
        <td class="text-green text-bold text-right">
            {{$totalPaymentsInterest + $totalPaymentsPrincipal}}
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
            {{$nextPaymentPrincipal}}
        </td>
        <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid;">
            {{$nextPaymentInterest}}
        </td>
        <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid;">
            0
        </td>
        <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid;">
            0
        </td>
        <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
            {{$nextPaymentTotal}}
        </td>
    </tr>
</tbody>