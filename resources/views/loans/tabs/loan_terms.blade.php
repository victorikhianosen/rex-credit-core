<div class="tab_content">
    <div class="row">
        <div class="col-sm-2">

            <div class="input-group-btn">
                <button type="button" class="btn btn-info dropdown-toggle margin" data-toggle="dropdown">Loan Statement
                    <span class="fa fa-caret-down"></span>
                </button>
                <ul class="dropdown-menu" role="menu">
                    <li><a href="/loans/statement?loan_id={{request()->query('loan_id')}}" target="_blank">Download Statement</a></li>
                    <li><a href="/loans/?borrower_id=5601082&amp;loan_id=6709641&amp;type=email" target="_blank">Email Statement to Borrower</a></li>
                    <!-- <li><a href="/admin/format_borrower_reports" target="_blank">Format Report</a></li> -->
                    <!-- <li><a href="/admin/rename_borrower_reports" target="_blank">Rename Report Headings</a></li> -->
                </ul>
            </div>
        </div>
        <div class="col-sm-1">
            <!-- <a type="button" class="btn bg-blue dropdown-toggle margin" data-toggle="modal" data-target="#loanApplicationModal">Loan Applications/Agreements</a> -->
        </div>
        <div class="col-sm-3">

            <div class="input-group-btn">
                <!-- <button type="button" class="btn bg-gray dropdown-toggle margin" data-toggle="dropdown">Restructure Loan on
                    <span class="fa fa-caret-down"></span>
                </button> -->
                <ul class="dropdown-menu" role="menu">


                    <li><a href="/loans/add_loan?borrower_id=5601082&amp;restructure_loan_id=6709641&amp;tab=tab_terms&amp;restructure_type=3" target="_blank">Oustanding Principal only</a></li>

                    <li><a href="/loans/add_loan?borrower_id=5601082&amp;restructure_loan_id=6709641&amp;tab=tab_terms&amp;restructure_type=1" target="_blank">Oustanding (Principal + Interest)</a></li>

                    <li><a href="/loans/add_loan?borrower_id=5601082&amp;restructure_loan_id=6709641&amp;tab=tab_terms&amp;restructure_type=2" target="_blank">Oustanding (Principal + Interest + Fees)</a></li>

                    <li><a href="/loans/add_loan?borrower_id=5601082&amp;restructure_loan_id=6709641&amp;tab=tab_terms" target="_blank">Oustanding Total Amount</a></li>
                </ul>
            </div>
        </div>
        <div class="col-sm-5">

            <div class="btn-group-horizontal">
                <a type="button" class="btn bg-gray margin" href="/loans/add_loan?edit_loan=1&amp;loan_id={{$loan->id}}&amp;tab=tab_terms">Edit Loan</a>
                <a type="button" class="btn bg-gray margin" href="/loans/add_loan?copy_loan=1&loan_id={{$loan->id}}&tab=tab_terms">Copy Loan</a>
                @canDelete <a type="button" class="btn bg-gray margin confirm_action" href="/loans/delete_loan/{{$loan->id}}" actionconfirm="Delete Loan">Delete Loan</a> @endcanDelete
            </div>
        </div>
    </div>

    <div class="box-body no-padding">
        <table class="table table-condensed">
            <tbody>
                <tr>
                    <td><b>Loan Status</b></td>
                    <td>{{$loan->loan_status == 1 ? "active" : "inactive"}}</td>
                </tr>
                <tr>

                    <td width="200"><b>Loan Application ID</b></td>
                    <td>{{$loan->application_id}}</td>

                </tr>
                <tr>
                    <td><b>Loan Product</b></td>
                    <td>
                        <a>{{null!==$loan->LoanProduct ? $loan->LoanProduct->name:''}}</a>
                    </td>
                </tr>
                <tr>
                    <td><b>Loan Reminders</b></td>
                    <td>None<br></a>
                    </td>
                </tr>
                <tr>
                    <td colspan="2"> </td>
                </tr>
                <tr>
                    <td colspan="2" class="bg-navy disabled color-palette">
                        Loan Terms
                    </td>
                </tr>
                <tr>
                    @php
                    $disbursedby = getPaymentMethodByID($loan->disbursed_by);
                    @endphp
                    <td><b>Disbursed By</b></td>
                    <td>{{$disbursedby ? $disbursedby->name : ""}}</td>
                </tr>
                <tr>

                    <td><b>Principal Amount</b></td>
                    <td>₦{{$loan->loan_amount}}</td>

                </tr>
                <tr>

                    <td><b>Loan Release Date</b></td>
                    <td>{{$loan->loan_release_date}}</td>

                </tr>
                <tr>
                    <td><b>Loan Interest Method</b></td>
                    <td> {{str_replace("_", " ", $loan->interest_method) }}
                    </td>
                </tr>
                <tr>
                    <td><b>Loan Interest</b></td>
                    <td>{{$loan->loan_interest_rate}}{{$loan->interest_type == "percentage" ? '%' : 0 }}/{{$loan->repayment_cycle}}</td>
                </tr>
                <tr>
                    <td><b>Loan Duration</b></td>
                    <td>{{$loan->loan_duration}} {{$loan->loan_duration_period}}
                    </td>
                </tr>
                <tr>
                    <td><b>Repayment Cycle</b></td>
                    <td>{{$loan->repayment_cycle}}
                    </td>
                </tr>

                <tr>
                    <td><b>Number of Repayments</b></td>
                    <td>{{$loan->number_of_repayments}}
                    </td>
                </tr>
                <tr>
                    <td><b>Decimal Places</b></td>
                    <td>Round Off to 2 Decimal Places
                    </td>
                </tr>

                <tr>
                    <td colspan="2" class="bg-navy disabled color-palette">
                        Description
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        None
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="bg-navy disabled color-palette">
                        Accounting
                    </td>
                </tr>
                <tr>
                    <td>
                        <b>Source of Principal Amount</b>
                    </td>
                    <td>
                        Cash
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="bg-navy disabled color-palette">
                        Loan Status History
                    </td>
                </tr>
                @foreach($loan->LoanStatusHistory as $loanhistory)
                <tr>
                    <td><b>{{$loanhistory->history}}:</b></td>
                    <td>{{ \Carbon\Carbon::createFromDate($loan->created_at)->format("d/m/Y g:i a") }}</td>
                </tr>
                @endforeach

                <tr>
                    <td></td>
                    <td>

                        <!-- <a type="button" class="btn bg-gray" href="/loans/update_loan_status_history?loan_id=6709641&amp;tab=tab_terms">Update Loan Status Dates and Times</a> -->

                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <i>Loan added on {{\Carbon\Carbon::createFromDate($loan->created_at)->format("d/m/Y g:i a")}} </i>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <i>Loan last edited on {{\Carbon\Carbon::createFromDate($loan->updated_at)->format("d/m/Y g:i a")}} </i>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<script>
    $(document).ready(function() {
        initialise_confirm_action();
    });
</script>