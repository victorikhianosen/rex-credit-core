@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')

<link href="/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/file-uploader/file-uploader.min.js"></script>
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
<script src="/include/js/cleave.min.js"></script>

@endpush

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">

    @include('partials.search_bar')

    <section class="content-header">
        <h1>Add Repayment
            <!-- <small><a href="/support/solutions/articles/17000014731--add-repayment" target="_blank">Help</a></small> -->
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="box box-info">
            <div class="box-body table-responsive no-padding">
                <table class="table table-bordered table-condensed table-hover">
                    <thead>
                        <tr style="background-color: #F9FAFB">
                            <th>Loan#</th>
                            <th>Released</th>
                            <th>Maturity</th>
                            <th class="text-right">Principal</th>
                            <th class="text-right">Interest Rate</th>
                            <th class="text-right">Interest</th>
                            <th class="text-right">Fees
                            <th class="text-right">Penalty</th>
                            <th class="text-right">Due</th>
                            <th class="text-right">Paid</th>
                            <th class="text-right">Balance</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <td><a href="/loans/view_loan_details?loan_id={{$loan->id}}" target="_blank">{{$loan->application_id}}</a></td>
                        <td>{{$loan->loan_release_date}}</td>
                        <td>{{$loan->maturity_date}}
                        </td>
                        <td class="text-right">{{number_format($loan->loan_amount,2)}}</td>

                        @php
                        $suf = $loan->interest_type == "percentage" ? '%' : '';
                        $pre = $loan->interest_type == "percentage" ? '' : 'N';

                        $due = $loan->DueRepayments()->sum("due_amount");
                        $paid = $loan->repayments->sum("total_amount_paid");
                        $totalDue = $loan->schedules->sum("due_amount");

                        @endphp
                        <td class="text-right">
                            {{$pre}}{{$loan->loan_interest_rate}}{{$suf}} / {{$loan->repayment_cycle}}
                            <br>
                            <!-- <a href="/admin/repricing/view_loan_repricing?loan_id={{request()->query('loan_id')}}">Adjust in middle</a> -->
                        </td>

                        <td class="text-right">{{$loan->interest_amount}}</td>
                        <td class="text-right">{{number_format($loan->fees_amount,2)}}</td>
                        <td class="text-right">{{number_format($loan->penalty_amount,2)}}</td>
                        <td class="text-right">{{number_format($due, 2)}}
                            <!-- <br><small><a href="/loans/override_loan_total_due?loan_id={{request()->query('loan_id')}}">Override</a></small> -->
                        </td>
                        <td class="text-right">{{number_format($paid, 2)}}</td>
                        <td class="text-right">{{number_format($totalDue - $paid, 2)}}
                            <!-- <br><small><a href="/loans/make_loan_fully_paid?loan_id={{request()->query('loan_id')}}">Make it zero</a></small> -->
                        </td>
                        <td><span class="label label-primary">Current</span></td>
                    </tbody>
                </table>
            </div>
        </div>
        @if($repayment == null)
        <div class="well well-sm">
            <b><i class="fa fa-fw fa-arrow-down"></i> Auto fill form with:</b>
            <a href="#" id="pending_due_until_today"><i class="fa fa-fw fa-plus"></i>Pending due until Today</a>
            <a href="#" id="installment_due_until_today"><i class="fa fa-fw fa-plus"></i>Last Installment</a>
            <a href="#" id="total_balance"><i class="fa fa-fw fa-plus"></i>Total Balance</a>
            <a href="#" id="last_amount"><i class="fa fa-fw fa-plus"></i>Last Amount Entered</a>
        </div>
        @endif

        <div class="box box-success">
            <div class="box-body">
                <form class="form-horizontal" method="post" enctype="multipart/form-data" id="form">
                    <input type="hidden" name="back_url" value="?tab=tab_repayments">
                    <input type="hidden" name="add_repayment" value="{{$repayment ? 0 : 1}}">
                    <input type="hidden" name="loan_id" value="{{$loan->id}}">
                    <input type="hidden" name="repayment_id" value="{{$repayment ? $repayment->id : ''}}">
                    <input type="hidden" name="collector" value="">
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Required Fields:</div>
                    </div>
                    <div class="form-group">
                        <label for="inputRepaymentAmount" class="col-sm-3 control-label">Repayment Amount</label>
                        <div class="col-sm-5">
                            <input type="text" name="repayment_amount" class="form-control numeral" id="inputRepaymentAmount" placeholder="Number or decimal only" value="{{$repayment ? $repayment->total_amount_paid : ''}}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputRepaymentMethodId" class="col-sm-3 control-label">Repayment Method</label>
                        <div class="col-sm-5">
                            <select class="form-control" name="repayment_method_id" id="inputRepaymentMethodId">
                                @foreach(repaymentMethods() as $method)
                                <option @if($repayment and $repayment->repayment_method == $method->id) Selected @endif value="{{$method->id}}">{{$method->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <!-- <div class="col-sm-3">
                            <div class="pull-left" style="margin-top:5px">
                                <a href="/admin/view_loan_repayment_methods" target="_blank">Add/Edit Repayment Methods</a>
                            </div>
                        </div> -->
                    </div>
                    @csrf
                    <div class="form-group">
                        <label for="inputRepaymentCollectedDate" class="col-sm-3 control-label">Collection Date</label>
                        <div class="col-sm-5">
                            <input type="date" name="repayment_collected_date" value="{{$repayment ? $repayment->collection_date  : ''}}" class="form-control " id="" placeholder="dd/mm/yyyy" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="inputRepaymentCollectorId" class="col-sm-3 control-label">Collected By</label>
                        <div class="col-sm-5">
                            <select class="form-control" name="repayment_collector_id" id="inputRepaymentCollectorId">
                                @foreach($allstaff as $staff)
                                <option @if($repayment and $repayment->collected_by == $staff->id) Selected @endif value="{{$staff->id}}">{{$staff->first_name}} {{$staff->last_name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-sm-2">
                            <div class="pull-left" style="margin-top:5px">
                                <a href="/staff/view_staff_account" target="_blank">Add/Edit Collectors</a>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Advance Settings: <a href="#" class="show_hide_advance_settings">Show</a></div>
                    </div>


                    <div class="slidingDivAdvanceSettings" style="display: none;">
                        <i>You can either select <b>Option 1</b> or <b>Option 2</b>. Both can not be selected at same time.</i>

                        <h5 class="text-red text-bold"><u>Option 1:</u> Recalculate Schedule:</h5>

                        <div class="well">
                            If you check the below box, the system will <u>recalculate</u> the interest <u>from the above selected Collection Date</u>. For example, if you enter a payment of $100 on 10th March but the due amount is $90, the system will deduct the extra payment($10) from the balance principal amount and then recalculate the schedule and interest from 10th March. If the principal balance is 0, the loan will be set to fully paid.
                        </div>

                        <div class="form-group">
                            <div class="checkbox col-sm-offset-3 col-sm-9">
                                <label>
                                    <input type="checkbox" name="repayment_adjust_remaining_schedule" id="inputAdjustRemainingSchedule" value="1">
                                    <b>Recalculate remaining schedule with balance principal amount</b>
                                    <div class="radio">
                                        <label>
                                            <input type="radio" id="inputAdjustRemainingScheduleProRataNone" name="repayment_adjust_remaining_schedule_pro_rata" value="0"> Do not adjust interest on pro-rata basis
                                        </label>
                                    </div>
                                    <div class="radio">
                                        <label>
                                            <input type="radio" id="inputAdjustRemainingScheduleProRata" name="repayment_adjust_remaining_schedule_pro_rata" value="1"> Adjust interest on a pro-rata basis until the Collection Date selected above and keep excess interest
                                        </label>
                                    </div>
                                    <div class="radio">
                                        <label>
                                            <input type="radio" id="inputAdjustRemainingScheduleProRataDnk" name="repayment_adjust_remaining_schedule_pro_rata" value="2"> Adjust interest on a pro-rata basis until the Collection Date selected above and remove excess interest
                                        </label>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <h5 class="text-red text-bold"><u>Option 2:</u> Manual Composition:</h5>
                        <div class="well">
                            When you add a repayment, the system automatically calculates the principal, interest, fees and penalty amount of the total repayment amount based on your repayment order settings. These settings can be changed by visiting <b><a href="/admin/index" target="_blank">Admin</a></b>(top menu) &gt;&gt; <b>Loans</b> &gt;&gt; <b><a href="/admin/view_loan_products" target="_blank">Loan Products</a></b> &gt;&gt; <b><a href="/admin/add_loan_product?edit_loan_product=1&loan_product_id=240872" target="_blank">Edit</a></b>. There you need to check <b>Show and Enable Parameters</b>. In <b>Repayment Order</b> section, you can specify how the repayment should be allocated.
                            <br><br>
                            However, you may want to manually change the repayment order. For example, the borrower might want to pay you the pending principal due only. You can do this below. Please note that the <b>Total Amount</b> below must equal <b>Repayment Amount</b> above.
                        </div>

                        <div class="form-group">
                            <div class="checkbox col-sm-offset-3 col-sm-9">
                                <label>
                                    <input type="checkbox" name="repayment_manual_composition" id="inputManualCompositionCheck" value="1" onChange="checkManualComposition();">
                                    <b>Allocate repayment amount manually based on the below values:</b>
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputRepaymentAmount" class="col-sm-3 control-label">Principal Amount</label>
                            <div class="col-sm-5">
                                <input type="text" name="principal_repayment_amount" class="form-control numeral" id="inputPrincipalRepaymentAmount" placeholder="Number or decimal only" value="" disabled onKeyUp="updatesum()">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputRepaymentAmount" class="col-sm-3 control-label">Interest Amount</label>
                            <div class="col-sm-5">
                                <input type="text" name="interest_repayment_amount" class="form-control numeral" id="inputInterestRepaymentAmount" placeholder="Number or decimal only" value="" disabled onKeyUp="updatesum()">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputRepaymentAmount" class="col-sm-3 control-label">Fees Amount</label>
                            <div class="col-sm-5">
                                <input type="text" name="fees_repayment_amount" class="form-control numeral" id="inputFeesRepaymentAmount" placeholder="Number or decimal only" value="" disabled onKeyUp="updatesum()">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputRepaymentAmount" class="col-sm-3 control-label">Penalty Amount</label>
                            <div class="col-sm-5">
                                <input type="text" name="penalty_repayment_amount" class="form-control numeral" id="inputPenaltyRepaymentAmount" placeholder="Number or decimal only" value="" disabled onKeyUp="updatesum()">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="inputRepaymentAmount" class="col-sm-3 control-label">Total Amount</label>
                            <div class="col-sm-5">
                                <div id="RepaymentAmountTotal" style="margin-top:7px">0</div>
                                <b>Total Amount</b> must equal <b>Repayment Amount</b> field above
                            </div>
                        </div>
                    </div>
                    <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Optional Field: Description</div>
                    </div>
                    <div class="form-group">
                        <label for="inputRepaymentDescription" class="col-sm-3 control-label">Description / Comments<br>(optional)</label>

                        <div class="col-sm-9">
                            <textarea name="repayment_description" class="form-control" id="inputRepaymentDescription" rows="4">{{null!==$repayment ? $repayment->description:''}}</textarea>
                        </div>
                    </div>

                    <!-- <div class="panel panel-default">
                        <div class="panel-body bg-gray text-bold">Accounting:</div>
                    </div>
                    <p class="text-blue margin text-bold">Select your financial account for journal entry:</p>
                    <div class="form-group">
                        <label for="inputDeaCashBankAccount" class="col-sm-3 control-label">Cash/Bank</label>
                        <div class="col-sm-5">
                            <select class="form-control" name="dea_cash_bank_account" id="inputDeaCashBankAccount">
                                <option value="0">Cash</option>
                                <option value="29566">Operating Account</option>
                            </select>
                            <small>To bulk reconcile past entries with bank accounts, please visit Accounting(left menu) &#8594; <a href="/accounting/dea/reconcile/reconcile_entries">Reconcile Entries</a></small>
                        </div>
                        <div class="col-sm-4">
                             <div class="pull-left" style="margin-top:5px">
                                <a href="/accounting/dea/bank_accounts/view_bank_accounts" target="_blank">Add/Edit Bank Accounts</a>
                            </div> 
                        </div>
                    </div> -->

                    
                    <!-- <p style="text-align:center; font-weight:bold;"><small><a href="/admin/view_custom_fields" target="_blank">Click here to add custom fields on this page</a></small></p> -->
                    <div class="box-footer">
                        <button type="button" class="btn btn-default" onClick="parent.location='?tab=tab_repayments'">Back</button>
                        <button type="submit" class="btn btn-info pull-right submit-button">Submit</button>
                    </div><!-- /.box-footer -->
                </form>
            </div>
        </div>
        @if(isset($schedule) && $schedule)
        <form method="POST" action="{{ route('repayments.paystack.link', $loan->id) }}">
            @csrf
            <input type="hidden" name="amount" value="{{ $schedule->due_amount }}">
            <input type="hidden" name="email" value="{{ $loan->borrower->email ?? 'contacts@rexmfbank.com' }}">
            <button type="submit" class="btn btn-success">
                Pay with Paystack
            </button>
        </form>
        @endif
        <script>
            $("#pre_loader").hide();
        </script>

    </section>
</div><!-- /.content-wrapper -->
@endsection

@push('script')
<script src="/plugins/select2/select2.full.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<script>
    $('.delete_file').unbind().click(function(e) {
        e.preventDefault();
        var id_val = $(this).attr('id');
        $.confirm({
            title: 'Please Confirm',
            content: 'Do you want to delete?',
            type: 'green',
            buttons: {
                confirm: function() {
                    var split_id = id_val.split("_");
                    var file_id = split_id[1];
                    $('#list_' + file_id).html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
                    var delete_file = 1;
                    $.ajax({
                        url: '/uploads/index.php',
                        type: 'POST',
                        data: {
                            'file_id': file_id,
                            'delete_file': delete_file
                        },
                        success: function(response) {
                            if (response == 1) {
                                $('#list_' + file_id).css('font-weight', 'bold');
                                $('#list_' + file_id).text('File Deleted');
                                return true;
                            }
                        }
                    });
                },
                cancel: function() {
                    return true;
                }
            }
        });
    });
    $('.delete_file_form_error').unbind().click(function(e) {
        e.preventDefault();
        var id_val = $(this).attr('id');
        $.confirm({
            title: 'Please Confirm',
            content: 'Do you want to delete?',
            type: 'green',
            buttons: {
                confirm: function() {
                    $('#divdeletefileerror_' + id_val).html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
                    $.ajax({
                        url: '/delete_file_form_error.php',
                        type: 'POST',
                        data: {
                            'file_id': id_val
                        },
                        success: function(response) {
                            if (response == 1) {
                                $('#divdeletefileerror_' + id_val).css('font-weight', 'bold');
                                $('#divdeletefileerror_' + id_val).text('File Deleted!');
                                return true;
                            }
                        }
                    });
                },
                cancel: function() {
                    return true;
                }
            }
        });
    });

    function makeid(filename) {
        var unique_id_str = '';
        jQuery.ajax({
            url: '/generate_unique_id.php',
            type: 'post',
            data: {
                filename: filename
            },
            success: function(data) {
                data = JSON.parse(data);
                if (data !== null) {
                    unique_id_str = data.unique_filename;
                }
            },
            async: false
        });
        return unique_id_str;
    }

    function storetemp(filename) {
        $.post('/save_temp_files.php', {
                filename: filename
            })
            .done(function(data) {});
    }
</script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
<script>
    $('.numeral').toArray().forEach(function(field) {
        new Cleave(field, {
            numeral: true,
            numeralDecimalMark: '.',
            delimiter: ','
        })
    });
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
<script>
    $(document).ready(function() {
        $(".slidingDivAdvanceSettings").hide();
        $('.show_hide_advance_settings').click(function(e) {
            $(".slidingDivAdvanceSettings").slideToggle("fast");
            var val = $(this).text() == "Hide" ? "Show" : "Hide";
            $(this).hide().text(val).fadeIn("fast");
            e.preventDefault();
        });
    });
</script>
<script type="text/javascript">
    $('#form').on('submit', function(e) {

        $('.submit-button').prop('disabled', true);
        $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
        return true;
    });
</script>
<script>
    $(function() {
        $('.date_select').datepick({

            defaultDate: '22/04/2024',
            showTrigger: '#calImg',
            yearRange: 'c-20:c+20',
            showTrigger: '#calImg',

            dateFormat: 'dd/mm/yyyy',
            minDate: '01/01/1980'
        });
    });
</script>
<script type="text/javascript" src="/include/js/add_repayment_v5.js"></script>
@endpush