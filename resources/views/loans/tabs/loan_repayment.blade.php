<div class="tab_content">
    <div class="btn-group-horizontal">
        <a type="button" class="btn bg-gray margin" href="/repayments/add_repayment/{{request()->query('loan_id')}}">Add Repayment</a>
    </div>
    <div class="box box-info">
        <div class="row" style="margin-right:0.2%;margin-left:0.2%;margin-top: 1%;">
            <div class="col-sm-12 table-responsive">
                <table id="view-repayments-loan-details-6709641" class="table table-condensed table-hover dataTable" style="width: 100%;" role="grid" aria-describedby="view-repayments-loan-details-6709641_info">
                    <thead>
                        <tr style="background-color: #F9FAFB" role="row">
                            <th class="sorting_desc" tabindex="0" aria-controls="view-repayments-loan-details-6709641" rowspan="1" colspan="1" aria-sort="descending" aria-label="
                                    Collection Date
                                : activate to sort column ascending" style="width: 144px;">
                                Collection Date
                            </th>
                            <th class="sorting" tabindex="0" aria-controls="view-repayments-loan-details-6709641" rowspan="1" colspan="1" aria-label="
                                    Collected By
                                : activate to sort column ascending" style="width: 119px;">
                                Description
                            </th>
                            <th class="sorting" tabindex="0" aria-controls="view-repayments-loan-details-6709641" rowspan="1" colspan="1" aria-label="
                                    Method
                                : activate to sort column ascending" style="width: 77px;">
                                Status
                            </th>
                            <th class="text-right sorting" tabindex="0" aria-controls="view-repayments-loan-details-6709641" rowspan="1" colspan="1" aria-label="
                                    Amount
                                : activate to sort column ascending" style="width: 83px;">
                                Amount
                            </th>
                            <th class="not-export-col sorting_disabled" rowspan="1" colspan="1" aria-label="
                                    Action
                                " style="width: 99px;">
                                Action
                            </th>
                            <th class="not-export-col text-right sorting_disabled" rowspan="1" colspan="1" aria-label="
                                    Receipt
                                " style="width: 85px;">
                                Receipt
                            </th>
                        </tr>
                    </thead>
                    <tfoot class="bg-gray">
                        <tr>
                            <th style="text-align:right" rowspan="1" colspan="1"></th>
                            <th style="text-align:right" rowspan="1" colspan="1"></th>
                            <th style="text-align:right" rowspan="1" colspan="1"></th>
                            <th style="text-align:right" class="text-right" rowspan="1" colspan="1">{{number_format($total, 2)}}</th>
                            <th style="text-align:right" rowspan="1" colspan="1"></th>
                            <th style="text-align:right" class="text-right" rowspan="1" colspan="1"></th>
                        </tr>
                    </tfoot>
                    <tbody>
                        @foreach($repayments as $repayment)
                        @php
                        $staff = getStaffByID($repayment->collected_by);
                        $name = "";
                        if($staff) {
                        $name = $staff->first_name . ' '. $staff->last_name;
                        }else{
                        $name = $repayment->collected_by;
                        }
                        $paymentMethod = getPaymentMethodByID($repayment->repayment_method);
                        if($paymentMethod){
                        $paymentMethod = $paymentMethod->name;
                        }else {
                        $paymentMethod = $repayment->repayment_method;
                        }

                        @endphp
                        <tr role="row" class="odd">
                            <td class="sorting_1">{{$repayment->collection_date}}</td>
                            <td>Collected by {{$name}} for {{$repayment->description}}</td>
                            <td>{{ucwords($repayment->status)}}</td>
                            <td class=" text-right">{{$repayment->total_amount_paid}}</td>
                            <td>
                                <div class="btn-group-horizontal">
                                    <a type="button" class="btn bg-white btn-xs text-bold" href="/repayments/add_repayment/{{request()->query('loan_id')}}?edit_repayment=1&repayment_id={{$repayment->id}}&tab=tab_repayments">Edit</a>
                                    @canDelete <a type="button" class="btn bg-white btn-xs text-bold confirm_action" href="/loans/view_loan_details?delete_repayment=delete&amp;repayment_id=46959702&amp;loan_id=6709641&amp;tab=tab_repayments" actionconfirm="Delete">Delete @endcanDelete</a>
                                </div>
                            </td>
                            <td class=" text-right"><a type="button" class="btn btn-default btn-xs" href="/repayments/view_repayment_receipt?repayment_id=46959702" target="_blank">
                                    <span class="fa fa-print" aria-hidden="true"></span>
                                </a><a type="button" class="btn btn-default btn-xs" href="/repayments/generate_repayment_receipt?repayment_id=46959702" target="_blank">
                                    <span class="fa fa-file-pdf-o" aria-hidden="true"></span>
                                </a><a type="button" class="btn btn-default btn-xs" href="/send_messages/send_email_to_borrower?borrower_id=5601082&amp;send_receipt=1&amp;repayment_id=46959702" target="_blank">
                                    <span class="fa fa-envelope" aria-hidden="true"></span>
                                </a></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>


<script>
    $('#view-repayments-loan-details-6709641').DataTable({
        paging: true,
        searching: true,
        ordering: true,
        info: true,
        lengthChange: true,
        pageLength: 10,
        dom: 'Bfrtip', // Position buttons
        buttons: [
            'copy', 'excel', 'csv', 'pdf', 'print' // Define buttons
        ]
    })
</script>