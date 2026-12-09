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
$totalLoans = 0;



@endphp
    @foreach($data as $loanProduct)
    <tr>
        <td class="text-bold bg-gray text-left" colspan="9" data-search="James Watson - Watson Sons">
            {{$loanProduct->loan_product_name}}
        </td>
        <td style="display:none"></td>
        <td style="display:none"></td>
        <td style="display:none"></td>
        <td style="display:none"></td>
        <td style="display:none"></td>
        <td style="display:none"></td>
        <td style="display:none"></td>
    </tr>
    @foreach($loanProduct->OpenLoans as $key => $loan)
    @php 
    $totalLoans = $totalLoans + 1;
    $nextPayment = $loan->NextDue();
    $repayments = $loan->CompletedSchedules();
    $dueLoans = $loan->DueRepayments();
    $principal = $principal + $loan->loan_amount;
    @endphp
    <tr>
        <td class="" style="text-align:right" data-search="">
        {{$key + 1}}
        </td>
        <td class="" style="text-align:right">
            {{number_format(convertFloat($loan->loan_amount), 2)}}
        </td>
        <td class="text-bold text-red text-right">
            Due Loans:
        </td>
        <td class="text-bold text-red text-right">
            {{$dueLoans->sum("loan_amount")}}
            @php 
            $totalDuePrincipal = $dueLoans->sum("loan_amount") + $totalDuePrincipal;
            $totalDueInterest =  $totalDueInterest  + $dueLoans->sum("interest_repayment");
            @endphp
        </td>
        <td class="text-bold text-red text-right">
        {{$dueLoans->sum("interest_repayment")}}

        </td>
        <td class="text-bold text-red text-right">
            0
        </td>
        <td class="text-bold text-red text-right">
            0
        </td>
        <td class="text-bold text-red text-right">
        {{$dueLoans->sum("interest_repayment") + $dueLoans->sum("loan_amount")}}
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
        -{{$nextPayment->loan_amount}}
        </td>
        <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
        -{{$nextPayment->interest_repayment}}
        </td>
        <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
            0
        </td>
        <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
            0
        </td>
        <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
            -{{$nextPayment->due_amount}}
            @php
            
            $nextPaymentPrincipal = $nextPaymentPrincipal + $nextPayment->loan_amount;
            $nextPaymentInterest = $nextPaymentInterest + $nextPayment->interest_repayment;
            $nextPaymentTotal = $nextPaymentTotal + $nextPayment->due_amount;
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
            <b>{{$totalLoans}}</b>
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
            -{{$nextPaymentPrincipal}}
        </td>
        <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid;">
            -{{$nextPaymentInterest}}
        </td>
        <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid;">
            0
        </td>
        <td class="text-bold" style="text-align:right; border-bottom: 1px #000000 solid;">
            0
        </td>
        <td class="text-bold" style="text-align:right; font-weight:bold; border-bottom: 1px #000000 solid;">
            -{{$nextPaymentTotal}}
        </td>
    </tr>
</tbody>