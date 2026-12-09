<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Loan Statement Sheet</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        table,
        th,
        td {
            border: 1px solid black;
        }

        th,
        td {
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
        }

        h1 {
            text-align: center;
        }
    </style>
</head>

<body>
    <h1>{{ ucwords(optional(\App\Models\Company::find(auth()->user()?->company_id))->company_name ?? '') }}</h1>
    <h1 style="background: #ccc;">LOAN STATEMENT - {{$loan->application_id}}</h1>
    @php
    $paid = $loan->repayments->sum("total_amount_paid");
    $totalDue = $loan->schedules->sum("due_amount");
    $suf = $loan->interest_type == "percentage" ? '%' : '';
    $pre = $loan->interest_type == "percentage" ? '' : 'N';
    @endphp
    <table style="border: 0;">
        <tr>
            <td style="border: 0;">
                <h3>{{authCompany()->company_name}}</h3>
                <br>
            </td>
            <td style="border: 0; text-align : right">
                <div><strong>Date</strong> {{$loan->loan_release_date}}</div>
                <p>{{$loan->borrower->first_name}} {{$loan->borrower->last_name}}</p>
            </td>
        </tr>
    </table>

    <h3 style="text-align: center;">LOAN TERMS</h3>

    <table>
        <tr>
            <td>
                <div>
                    <strong>
                        Loan #
                    </strong>
                    <span style="float: right;">
                        {{$loan->application_id}}
                    </span>
                </div>
            </td>
            <td>
                <strong>
                    Interest Amount
                </strong>
                <span style="float: right;">

                    {{number_format($loan->schedules->sum("interest_repayment"), 2)}}
                </span>
            </td>
        </tr>
        <tr>
            <td>
                <strong>
                    Release Date
                </strong>
                <span style="float: right;">
                    {{$loan->loan_release_date}}
                </span>
            </td>
            <td>
                <strong>
                    Non Deductable Fees
                </strong>
                <span style="float: right;">
                    0
                </span>
            </td>
        </tr>
        <tr>
            <td>
                <strong>
                    Maturity Date

                </strong>
                <span style="float: right;">

                    {{$loan->maturity_date}}
                </span>
            </td>
            <td>
                <strong>
                    Penalty Amount
                </strong>
                <span style="float: right;">

                    0
                </span>
            </td>
        </tr>
        <tr>
            <td>
                <strong>
                    Repayment Cycle

                </strong>
                <span style="float: right;">

                    {{$loan->repayment_cycle}}
                </span>
            </td>
            <td>
                <strong>
                    Total Due Amount
                </strong>
                <span style="float: right;">

                    {{number_format($totalDue - $paid, 2)}}
                </span>
            </td>
        </tr>
        <tr>
            <td>
                <strong>
                    Principal Amount

                </strong>
                <span style="float: right;">

                    {{$loan->loan_amount}}
                </span>
            </td>
            <td>
                <strong>
                    Paid Amount
                </strong>
                <span style="float: right;">

                    {{$paid}}
                </span>
            </td>
        </tr>
        <tr>
            <td>
                <strong>
                    Interest Rate
                </strong>
                <span style="float: right;">

                    {{$pre}}{{$loan->loan_interest_rate}}{{$suf}}/{{$loan->repayment_cycle}}
                </span>
            </td>
            <td>
                <strong>
                    Balance Amount
                </strong>
                <span style="float: right;">

                    {{number_format($totalDue, 2)}}
                </span>
            </td>
        </tr>
    </table>

    <h3 style="text-align: center;">Repayments</h3>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Amount Paid</th>
                <th>Collected By</th>
                <th>Method</th>
                <th>Description</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data as $repayment)
            <tr>
                @php
                $staff = getStaffByID($repayment->collected_by);
                @endphp
                <td>{{$repayment->collection_date}}</td>
                <td>{{$repayment->total_amount_paid}}</td>
                <td>{{$staff ? $staff->first_name . ' '. $staff->last_name : ''}}</td>
                <td>{{getPaymentMethodByID($repayment->repayment_method)->name}}</td>
                <td>{{$repayment->description}}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

</body>

</html>
