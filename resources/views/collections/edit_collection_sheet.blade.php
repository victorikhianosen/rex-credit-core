<!-- Main content -->

@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
<link href="/s3_uploader/file-uploader/file-uploader-gallery.min.css" rel="stylesheet">
<script src="/s3_uploader/file-uploader/file-uploader.min.js"></script>
<link rel="stylesheet" type="text/css" href="/css/jquery.datepick_v2.css">
<script type="text/javascript" src="/include/js/jquery.plugin.js"></script>
<script type="text/javascript" src="/include/js/jquery.datepick.min.js"></script>
<script type="text/javascript" src="/include/js/jquery.numeric.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.css" />

<script type="text/javascript" src="https://cdn.datatables.net/v/bs/jszip-2.5.0/dt-1.10.21/b-1.6.3/b-flash-1.6.3/b-html5-1.6.3/b-print-1.6.3/fh-3.1.7/r-2.2.5/sc-2.0.2/datatables.min.js"></script>
<script src="/include/js/cleave.min.js"></script>
@endpush

@section('content')

<div class="content-wrapper">

    @include('partials.search_bar')

    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Edit Loan Schedules<small>
                <!-- <a href="/solution/articles/17000013919-add-loan-and-edit-loan" target="_blank">Help</a> -->
            </small>
        </h1>
    </section>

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
                            <th class="text-right">Fees</th>
                            <th class="text-right">Penalty</th>
                            <th class="text-right">Due</th>
                            <th class="text-right">Paid</th>
                            <th class="text-right">Balance</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><a href="/loans/view_loan_details?loan_id={{$loan->id}}" target="_blank">{{$loan->application_id}}</a></td>
                            <td>{{renderDate($loan->loan_release_date)}}</td>
                            <td>{{renderDate($loan->LastSchedule() ? $loan->LastSchedule()->repayment_date : '' )}}
                                <!-- <br><small><a href="/loans/override_loan_maturity_date?loan_id={{request()->query('loan_id')}}">Override</a></small> -->
                            </td>
                            <td class="text-right">{{number_format($loan->loan_amount,2,'.')}}</td>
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

                            <td class="text-right">{{number_format($loan->schedules->sum("interest_repayment"),2)}}</td>
                            <td class="text-right">{{number_format($loan->fees_amount,2)}}</td>
                            <td class="text-right">{{number_format($loan->penalty_amount,2)}}</td>
                            <td class="text-right">{{number_format($due, 2)}}
                                <!-- <br><small><a href="/loans/override_loan_total_due?loan_id={{request()->query('loan_id')}}">Override</a></small> -->
                            </td>
                            <td class="text-right">{{number_format($paid, 2)}}</td>
                            <td class="text-right">{{number_format($totalDue - $paid, 2)}}
                                <!-- <br><small><a href="/loans/make_loan_fully_paid?loan_id={{request()->query('loan_id')}}">Make it zero</a></small> -->
                            </td>
                            <td>
                                <span class="label label-primary">{{$loan->loanStatus->name ?? 'N/A'}}</span>
                                <span class="label label-primary">{{$loan->description}}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>







        <div class="box box-warning">
            <form action="/collection_sheets/edit_collection_sheet/{{base64_encode($loan->id)}}" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
                @csrf
                <input type="hidden" name="edit_collection_sheet" value="1">
                <input type="hidden" name="loan_id" value="{{$loan->id}}">
                <input type="hidden" name="back_url" value="/loans/view_loan_details?loan_id={{$loan->id}}">
                <input type="hidden" name="collection_id_too_many" value="">
                <div class="box-body table-responsive no-padding">
                    <p class="margin">To make this page fullscreen, <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">click here.</a></p>
                    <ol class="padding">
                        <li>To <b>delete a row</b>, please leave the <b>Due Date</b> field empty</li>
                        <li>Description is optional</li>
                        <li>If you have set automated loan penalties and you see <b>System Generated Penalty</b> rows below, you can delete them by visiting <b><a href="/loans/add_loan?edit_loan=1&loan_id={{$loan->id}}">Edit Loan</a></b>. Please check the <b>Overriding System Generated Penalties</b> field and put 0 in <b>Manual Penalty Amount</b></li>
                        <li>If you are <b>changing the maturity date</b> of the loan, make sure that you also override the maturity date in the loan terms. To do this, visit <b><a href="/loans/add_loan?edit_loan=1&loan_id={{$loan->id}}">Edit Loan</a></b> and click <b>Advance Settings: Show</b>. Then select the new maturity date in <b>Override Maturity Date</b> field.</li>
                    </ol>
                    <div class="well margin">
                        <i class="fa fa-fw fa-lightbulb-o"></i><b>Tip</b>: If you are looking to extend all schedule dates, extend maturity, or remove interest/penalty between certain dates, you can <a href="/admin/bulk_update_loans_schedules?loan_id_select={{$loan->id}}">click here</a> to quickly update this loan schedule and save time.<br /><br />
                        <i class="fa fa-fw fa-lightbulb-o"></i><b>Tip</b>: If you are looking to bulk update many loans at once with the above, visit <b>Admin</b>(top menu) &#8594; <b>Loans</b> &#8594; <a href="/admin/bulk_update_loans_schedules" target="_blank">Bulk Update Loans Schedules</a>.
                    </div>
                    {{-- Restructure mode buttons --}}
                    <div class="well margin">
                        <div class="row">
                            <div class="col-sm-12">
                                <label><b>Restructure Schedule</b></label><br>
                                <button type="button" class="btn btn-default" onclick="openRestructureModal('monthly', 'Monthly')">
                                    <i class="fa fa-calendar"></i> Monthly
                                </button>
                                <button type="button" class="btn btn-default" style="margin-left:6px;" onclick="openRestructureModal('quarterly', 'Quarterly')">
                                    <i class="fa fa-calendar-o"></i> Quarterly
                                </button>
                                <button type="button" class="btn btn-default" style="margin-left:6px;" onclick="openRestructureModal('lump_sum', 'Lump Sum')">
                                    <i class="fa fa-compress"></i> Lump Sum
                                </button>
                                <span class="text-muted" style="margin-left:12px;">Restructures all schedule rows. Completed schedule amounts are also recalculated but status is preserved.</span>
                            </div>
                        </div>
                    </div>

                    <div class="well margin">
                        <div class="row">
                            <div class="col-sm-5">
                                <label for="mergeTargetSchedule"><b>Merge selected schedules into</b></label>
                                <select name="merge_target_schedule_id" id="mergeTargetSchedule" class="form-control">
                                    <option value="">Select target schedule</option>
                                    @foreach($loan->schedules as $schedule)
                                    @if(strtolower($schedule->status) !== 'completed')
                                    <option value="{{$schedule->id}}">
                                        #{{$loop->iteration}} - {{renderDate($schedule->repayment_date)}} (Principal {{number_format($schedule->loan_amount, 2)}}, Interest {{number_format($schedule->interest_repayment, 2)}})
                                    </option>
                                    @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-7" style="padding-top: 25px;">
                                <button
                                    type="submit"
                                    formaction="{{ route('collection_sheets.merge', ['loanId' => base64_encode($loan->id)]) }}"
                                    formmethod="post"
                                    class="btn btn-warning"
                                    id="mergeSchedulesButton"
                                >
                                    Collapse Selected Schedules
                                </button>
                                <span class="text-muted" style="margin-left: 10px;">Tick schedule rows below, choose target row, then collapse.</span>
                            </div>
                        </div>
                    </div>
                    <table class="table table-bordered table-condensed  table-hover">
                        <thead>
                            <tr class="bg-gray">
                                <th>#</th>
                                <th class="text-center">Collapse</th>
                                <th class="text-center">DueDate</th>
                                <th class="text-center">Principal Amount</th>
                                <th class="text-center"></th>
                                <th class="text-center">Interest Amount</th>
                                <th></th>
                                <th colspan="{{$loanfees->count() + 1}}" class="text-center">Fees Amount</th>
                                <th></th>
                                <th class="text-center">Penalty Amount</th>
                                <th></th>
                                <th class="text-center">Due Amount</th>
                                <th class="text-center">Principal Balance</th>
                                <th class="text-center">Description</th>
                            </tr>
                            @if($loanfees->count() > 0)
                            <tr>
                                <th colspan="6"></th>
                                @foreach($loanfees as $fee)
                                <th class="text-center bg-gray">{{ $fee->name }}</th>

                                @if(!$loop->last)
                                <th>+</th>
                                @endif
                                @endforeach
                                <th colspan="6"></th>
                            </tr>

                            @else
                            <tr>
                                <th colspan="6"></th>
                                <th class="text-center bg-gray">Fees Amount</th>
                                <th colspan="2"></th>
                                <th class="text-center bg-gray">Penalty Amount</th>
                                <th colspan="2"></th>
                            </tr>
                            @endif
                        </thead>
                        <tbody>
                            <script>
                                $(function() {
                                    $('#inputEditCollectionDate0').datepick({

                                        defaultDate: '{{renderDate($loan->loan_release_date)}}',
                                        showTrigger: '#calImg',
                                        yearRange: 'c-20:c+20',
                                        showTrigger: '#calImg',

                                        dateFormat: 'dd/mm/yyyy',
                                        minDate: '01/01/1980'
                                    });
                                });
                            </script>
                            @foreach($loan->schedules as $schedule)
                            <tr>
                                <td>
                                    {{$loop->iteration}}
                                    <input type="hidden" name="collection_idArray[{{$loop->index}}]" class="form-control" id="inputCollectionId" value="{{$schedule->id}}">
                                    <input type="hidden" name="collection_original_schedule_rowArray[{{$loop->index}}]" class="form-control" id="inputCollectionOriginalRow" value="{{$schedule->original_schedule_row}}">
                                </td>
                                <td class="text-center">
                                    @if(strtolower($schedule->status) !== 'completed')
                                    <input type="checkbox" name="merge_schedule_ids[]" value="{{$schedule->id}}" class="merge-source-schedule" data-schedule-id="{{$schedule->id}}">
                                    @endif
                                </td>
                                <td>
                                    <input type="text"  name="collection_due_dateArray[{{$loop->index}}]" class="form-control" id="inputEditCollectionDate{{$loop->index}}" placeholder="dd/mm/yyyy" value="{{renderDate($schedule->repayment_date)}}">
                                </td>
                                <td>
                                    <input type="text"  name="collection_principal_amountArray[{{$loop->index}}]" class="form-control decimal-2-places schedule-principal-input" data-schedule-id="{{$schedule->id}}" data-locked="{{strtolower($schedule->status)=='completed' ? 1 : 0}}" id="inputPrincipalAmount{{$loop->index}}" placeholder="Principal Amount" value="{{number_format($schedule->loan_amount, 2)}}" onKeyUp="updatesum()">
                                </td>
                                <td>+</td>
                                <td>
                                    <input type="text"  name="collection_interest_amountArray[{{$loop->index}}]" class="form-control decimal-2-places schedule-interest-input" data-schedule-id="{{$schedule->id}}" data-locked="{{strtolower($schedule->status)=='completed' ? 1 : 0}}" id="inputInterestAmount{{$loop->index}}" placeholder="Interest Amount" value="{{number_format($schedule->interest_repayment, 2)}}" onKeyUp="updatesum()">
                                </td>
                                <td>+</td>
                                @if($loanfees->count() > 0)
                                @foreach($loanfees as $fee)
                                <td>
                                    <input type="text"  name="collection_fees_{{$fee->id}}_amountArray[{{$loop->index}}]" class="form-control decimal-2-places" id="inputFeesAmount{{$fee->id}}{{$loop->index}}" placeholder="{{$fee->name}} Amount" value="{{number_format($schedule->{'fees_' . $fee->id . '_amount'}, 2)}}" onKeyUp="updatesum()">
                                    <!-- <small><a href="#" id="SetDefaultFeesAmount{{$fee->id}}">Set Default</a></small> -->
                                </td>

                                @if(!$loop->last)
                                <td>+</td>
                                @endif
                                @endforeach
                                @else
                                <td>
                                    <input type="text" name="collection_fees_11288_amountArray[{{$loop->index}}]" class="form-control decimal-2-places" id="inputFeesAmount{{$loop->index}}" placeholder="Fees Amount" value="{{number_format($schedule->fees_11288_amount, 2)}}" onKeyUp="updatesum()">
                                    <!-- <small><a href="#" id="SetDefaultFeesAmount11288">Set Default</a></small> -->
                                </td>
                                <td>+</td>
                                @endif

                                <td>
                                    <input type="text" name="collection_penalty_amountArray[{{$loop->index}}]" class="form-control decimal-2-places" id="inputPenaltyAmount{{$loop->index}}" placeholder="Penalty Amount" value="{{number_format($schedule->penalty_amount, 2)}}" onKeyUp="updatesum()">
                                    <!-- <small><a href="#" id="SetDefaultPenalty">Set Default</a></small> -->
                                </td>
                                <td>=</td>
                                <td>
                                    <input type="text" name="collection_due_amountArray[{{$loop->index}}]" class="form-control" id="inputDueAmount{{$loop->index}}" placeholder="Due Amount" value="{{number_format($schedule->due_amount, 2)}}" readonly>
                                </td>
                                <td>
                                    <input type="text" name="collection_principal_balance_amountArray[{{$loop->index}}]" class="form-control" id="inputPrincipalBalanceAmount{{$loop->index}}" placeholder="" value="{{number_format($schedule->principal_balance, 2)}}" readonly>
                                </td>
                                <td>
                                    <input type="text" name="collection_due_descriptionArray[{{$loop->index}}]" class="form-control" id="inputDescription{{$loop->index}}" placeholder="Description" value="{{$schedule->status}}">
                                    <small><a href="#" id="SetDefaultDescription">Set Default</a></small>
                                </td>
                            </tr>
                            @endforeach
                            <script>
                                $(function() {
                                    $('#inputEditCollectionDate0').datepick({

                                        defaultDate: '{{renderDate($loan->loan_release_date)}}',
                                        showTrigger: '#calImg',
                                        yearRange: 'c-20:c+20',
                                        showTrigger: '#calImg',

                                        dateFormat: 'dd/mm/yyyy',
                                        minDate: '01/01/1980'
                                    });
                                });
                            </script>

                            <tr>
                                <td colspan="3" class="text-right"><b>Total</b></td>
                                <td>
                                    <input type="text" name="collection_principal_amount_total" class="form-control decimal-2-places" id="inputPrincipalAmountTotal" placeholder="Principal Amount Total" value="{{number_format($loan->schedules->sum('loan_amount'), 2)}}" readonly>
                                </td>
                                <td>+</td>
                                <td>
                                    <input type="text" name="collection_interest_amount_total" class="form-control decimal-2-places" id="inputInterestAmountTotal" placeholder="Interest Amount Total" value="{{number_format($loan->schedules->sum('interest_repayment'), 2)}}" readonly>
                                </td>
                                <td>+</td>

                                @if($loanfees->count() > 0)
                                @foreach($loanfees as $fee)
                                <td>
                                    <input type="text" name="collection_fees_11288_amount_total" class="form-control decimal-2-places" id="inputFeesAmountTotal{{ $fee->id }}" placeholder="Fees Amount Total 11288" value="{{number_format($loan->schedules->sum('fees_amount'), 2)}}" readonly>
                                </td>
                                @if(!$loop->last)
                                <td>+</td>
                                @endif
                                @endforeach
                                @endif


                                <td>
                                    <input type="text" name="collection_penalty_amount_total" class="form-control decimal-2-places" id="inputPenaltyAmountTotal" placeholder="Penalty Amount Total" value="{{number_format($loan->schedules->sum('penalty_amount'), 2)}}" readonly>
                                </td>
                                <td>=</td>
                                <td>
                                    <input type="text" name="collection_due_amount_total" class="form-control decimal-2-places" id="inputTotalDueAmountTotal" placeholder="Due Amount Total" value="{{number_format($loan->schedules->sum('due_amount'), 2)}}" readonly>
                                </td>
                                <td></td>
                                <td></td>

                                <td>
                                    <input type="text" name="collection_due_description_total" class="form-control" id="inputDescriptionTotal" placeholder="Description Total" value="">
                                    <small><a href="#" id="SetDefaultDescription">Set Default</a></small>
                                </td>
                            </tr>

                            <tr>
                                <td colspan="16" class="text-center">
                                    <button type="submit" class="btn btn-primary">Save Changes</button>
                                    <a href="/loans/view_loan_details?loan_id={{$loan->id}}" class="btn btn-default">Cancel</a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="form-group">
                        <div class="col-sm-12">
                            <div class="alert alert-warning">
                                <strong>Note:</strong> If you want to add a new row, please click on the "Add New Row" button below. If you want to delete a row, please leave the "Due Date" field empty for that row.
                            </div>
                        </div>
                    </div>






                    <div class="row margin">
                        <button type="submit" name="submit" value="add_row" class="btn btn-default  pull-right margin" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait">Add Row</button>

                        <div class="col-sm-1 pull-right">
                            <select name="addrows" id="AddRows" class="form-control margin">
                                <option value="1">1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                                <option value="4">4</option>
                                <option value="5">5</option>
                                <option value="6">6</option>
                                <option value="7">7</option>
                                <option value="8">8</option>
                                <option value="9">9</option>
                                <option value="10">10</option>
                                <option value="11">11</option>
                                <option value="12">12</option>
                                <option value="13">13</option>
                                <option value="14">14</option>
                                <option value="15">15</option>
                                <option value="16">16</option>
                                <option value="17">17</option>
                                <option value="18">18</option>
                                <option value="19">19</option>
                                <option value="20">20</option>
                                <option value="21">21</option>
                                <option value="22">22</option>
                                <option value="23">23</option>
                                <option value="24">24</option>
                                <option value="25">25</option>
                                <option value="26">26</option>
                                <option value="27">27</option>
                                <option value="28">28</option>
                                <option value="29">29</option>
                                <option value="30">30</option>
                                <option value="31">31</option>
                                <option value="32">32</option>
                                <option value="33">33</option>
                                <option value="34">34</option>
                                <option value="35">35</option>
                                <option value="36">36</option>
                                <option value="37">37</option>
                                <option value="38">38</option>
                                <option value="39">39</option>
                                <option value="40">40</option>
                                <option value="41">41</option>
                                <option value="42">42</option>
                                <option value="43">43</option>
                                <option value="44">44</option>
                                <option value="45">45</option>
                                <option value="46">46</option>
                                <option value="47">47</option>
                                <option value="48">48</option>
                                <option value="49">49</option>
                                <option value="50">50</option>
                                <option value="51">51</option>
                                <option value="52">52</option>
                                <option value="53">53</option>
                                <option value="54">54</option>
                                <option value="55">55</option>
                                <option value="56">56</option>
                                <option value="57">57</option>
                                <option value="58">58</option>
                                <option value="59">59</option>
                                <option value="60">60</option>
                                <option value="61">61</option>
                                <option value="62">62</option>
                                <option value="63">63</option>
                                <option value="64">64</option>
                                <option value="65">65</option>
                                <option value="66">66</option>
                                <option value="67">67</option>
                                <option value="68">68</option>
                                <option value="69">69</option>
                                <option value="70">70</option>
                                <option value="71">71</option>
                                <option value="72">72</option>
                                <option value="73">73</option>
                                <option value="74">74</option>
                                <option value="75">75</option>
                                <option value="76">76</option>
                                <option value="77">77</option>
                                <option value="78">78</option>
                                <option value="79">79</option>
                                <option value="80">80</option>
                                <option value="81">81</option>
                                <option value="82">82</option>
                                <option value="83">83</option>
                                <option value="84">84</option>
                                <option value="85">85</option>
                                <option value="86">86</option>
                                <option value="87">87</option>
                                <option value="88">88</option>
                                <option value="89">89</option>
                                <option value="90">90</option>
                                <option value="91">91</option>
                                <option value="92">92</option>
                                <option value="93">93</option>
                                <option value="94">94</option>
                                <option value="95">95</option>
                                <option value="96">96</option>
                                <option value="97">97</option>
                                <option value="98">98</option>
                                <option value="99">99</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                    </div>
                    <div class="row margin">
                        <button type="button" class="btn btn-default pull-left margin" onClick="parent.location='/loans/view_loan_details?loan_id={{$loan->id}}&amp;tab=tab_schedule'">Back</button>
                        <button type="submit" name="submit" value="submit" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait">Submit</button>
                    </div>

                </div>
                <!-- /.box-body -->
            </form>
        </div>

        {{-- Bulk Schedule Adjustment via CSV --}}
        <div class="box box-default">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-upload"></i> Bulk Schedule Adjustment (CSV)</h3>
            </div>
            <div class="box-body">

                @if(session('bulk_adjust_errors'))
                <div class="alert alert-danger">
                    <strong>CSV errors — fix and re-upload:</strong>
                    <ul class="margin-top-5">
                        @foreach(session('bulk_adjust_errors') as $rowLabel => $messages)
                            @if(is_array($messages))
                                @foreach($messages as $msg)
                                <li><b>{{ $rowLabel }}:</b> {{ $msg }}</li>
                                @endforeach
                            @else
                            <li><b>{{ $rowLabel }}:</b> {{ $messages }}</li>
                            @endif
                        @endforeach
                    </ul>
                </div>
                @endif

                <p class="text-muted" style="margin-bottom:10px;">
                    Upload a CSV to zero selected installments and add their amounts to a destination installment.
                    <a href="{{ route('collection_sheets.adjustment_template') }}"><i class="fa fa-download"></i> Download template</a>
                </p>
                <div class="well" style="padding:10px; background:#f9f9f9;">
                    <b>Columns:</b>
                    <ul class="margin-top-5" style="margin-bottom:0;">
                        <li><code>loan_account_no</code> — loan account number</li>
                        <li><code>starting_installment</code> — 1-based position of first installment to zero</li>
                        <li><code>no_of_installment</code> — how many consecutive installments to zero</li>
                        <li><code>destination_installment</code> — position to add totals to, or <code>last</code></li>
                    </ul>
                </div>

                <form method="POST"
                      action="{{ route('collection_sheets.bulk_adjust', ['loanId' => base64_encode($loan->id)]) }}"
                      enctype="multipart/form-data">
                    @csrf
                    <div class="row">
                        <div class="col-sm-5">
                            <div class="form-group @error('csv_file') has-error @enderror">
                                <input type="file" name="csv_file" accept=".csv,.txt" class="form-control" style="padding:4px;">
                                @error('csv_file')
                                <span class="help-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-sm-3" style="padding-top:2px;">
                            <button type="submit" class="btn btn-warning">
                                <i class="fa fa-upload"></i> Upload &amp; Apply
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Restructure modal must be outside the edit form — nested forms are ignored by browsers --}}
        <div class="modal fade" id="restructureModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title" id="restructureModalTitle">Restructure Schedule</h4>
                    </div>
                    <div class="modal-body">
                        <p id="restructureModalBody"></p>
                    </div>
                    <div class="modal-footer">
                        <form method="POST" action="{{ route('collection_sheets.restructure', ['loanId' => base64_encode($loan->id)]) }}">
                            @csrf
                            <input type="hidden" name="mode" id="restructureMode" value="">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Confirm</button>
                        </form>
                    </div>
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
<script src="/dist/js/app_v4.min.js"></script>
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->

<script type="text/javascript">
    function parseAmount(value) {
        const parsed = parseFloat((value || '0').toString().replace(/,/g, ''));
        return Number.isFinite(parsed) ? parsed : 0;
    }

    function setAmount($input, value) {
        $input.val((value || 0).toFixed(2));
    }

    function initializeMergeBaseValues() {
        $('.schedule-principal-input').each(function() {
            $(this).data('base', parseAmount($(this).val()));
        });
        $('.schedule-interest-input').each(function() {
            $(this).data('base', parseAmount($(this).val()));
        });
    }

    function getSelectedSourceIds() {
        return $('.merge-source-schedule:checked').map(function() {
            return ($(this).data('schedule-id') || '').toString();
        }).get();
    }

    function applyMergePreview() {
        const targetId = ($('#mergeTargetSchedule').val() || '').toString();
        const selectedSourceIds = getSelectedSourceIds();

        let sourcePrincipalTotal = 0;
        let sourceInterestTotal = 0;

        $('.schedule-principal-input').each(function() {
            const scheduleId = ($(this).data('schedule-id') || '').toString();
            if (selectedSourceIds.includes(scheduleId)) {
                sourcePrincipalTotal += parseAmount($(this).data('base'));
            }
        });

        $('.schedule-interest-input').each(function() {
            const scheduleId = ($(this).data('schedule-id') || '').toString();
            if (selectedSourceIds.includes(scheduleId)) {
                sourceInterestTotal += parseAmount($(this).data('base'));
            }
        });

        $('.schedule-principal-input').each(function() {
            const $input = $(this);
            const scheduleId = ($input.data('schedule-id') || '').toString();
            const base = parseAmount($input.data('base'));
            const isLocked = Number($input.data('locked')) === 1;
            const isTarget = targetId !== '' && scheduleId === targetId;
            const isSource = selectedSourceIds.includes(scheduleId);

            let nextValue = base;
            let readonly = isLocked;

            if (isSource) {
                nextValue = 0;
                readonly = true;
            } else if (isTarget) {
                nextValue = base + sourcePrincipalTotal;
                readonly = true;
            }

            setAmount($input, nextValue);
            // $input.prop('readonly', readonly);
        });

        $('.schedule-interest-input').each(function() {
            const $input = $(this);
            const scheduleId = ($input.data('schedule-id') || '').toString();
            const base = parseAmount($input.data('base'));
            const isLocked = Number($input.data('locked')) === 1;
            const isTarget = targetId !== '' && scheduleId === targetId;
            const isSource = selectedSourceIds.includes(scheduleId);

            let nextValue = base;
            let readonly = isLocked;

            if (isSource) {
                nextValue = 0;
                readonly = true;
            } else if (isTarget) {
                nextValue = base + sourceInterestTotal;
                readonly = true;
            }

            setAmount($input, nextValue);
            // $input.prop('readonly', readonly);
        });

        updatesum();
    }

    function syncMergeSourceCheckboxes() {
        const targetId = ($('#mergeTargetSchedule').val() || '').toString();
        $('.merge-source-schedule').each(function() {
            const sourceId = ($(this).data('schedule-id') || '').toString();
            const shouldDisable = targetId !== '' && sourceId === targetId;
            if (shouldDisable) {
                $(this).prop('checked', false);
            }
            $(this).prop('disabled', shouldDisable);
        });
    }

    $('#mergeTargetSchedule').on('change', function() {
        syncMergeSourceCheckboxes();
        applyMergePreview();
    });

    $('.merge-source-schedule').on('change', function() {
        applyMergePreview();
    });

    $('.schedule-principal-input, .schedule-interest-input').on('keyup change', function() {
        const $input = $(this);
        const scheduleId = ($input.data('schedule-id') || '').toString();
        const targetId = ($('#mergeTargetSchedule').val() || '').toString();
        const isSelectedSource = getSelectedSourceIds().includes(scheduleId);
        const isTarget = targetId !== '' && scheduleId === targetId;
        const isLocked = Number($input.data('locked')) === 1;

        if (!isSelectedSource && !isTarget && !isLocked) {
            $input.data('base', parseAmount($input.val()));
        }
    });

    initializeMergeBaseValues();
    syncMergeSourceCheckboxes();
    applyMergePreview();

    const restructureLabels = {
        monthly:   'Monthly',
        quarterly: 'Quarterly',
        lump_sum:  'Lump Sum',
    };
    const restructureDescriptions = {
        monthly:   'Redistribute total principal and interest evenly across all schedule rows.',
        quarterly: 'Group schedules into triplets: months 1 and 2 pay principal only; month 3 collects the combined principal and interest of months 1 and 2.',
        lump_sum:  'Collapse all schedule amounts into the last row. All other rows will be zeroed out.',
    };

    function openRestructureModal(mode, label) {
        document.getElementById('restructureMode').value = mode;
        document.getElementById('restructureModalTitle').textContent = label + ' Restructure';
        document.getElementById('restructureModalBody').textContent =
            restructureDescriptions[mode] + ' This will update all schedule rows. Proceed?';
        $('#restructureModal').modal('show');
    }

    $('#mergeSchedulesButton').on('click', function(e) {
        const targetId = ($('#mergeTargetSchedule').val() || '').toString();
        const selected = $('.merge-source-schedule:checked').map(function() {
            return ($(this).val() || '').toString();
        }).get();

        if (!selected.length) {
            e.preventDefault();
            alert('Please select at least one schedule to collapse.');
            return;
        }

        if (!targetId) {
            e.preventDefault();
            alert('Please select a target schedule to merge into.');
            return;
        }

        if (selected.includes(targetId)) {
            e.preventDefault();
            alert('Target schedule cannot be part of selected schedules.');
        }
    });

    function updatesum() {
        let inputPrincipalAmountTotal = 0;
        let inputInterestAmountTotal = 0;
        let inputPenaltyAmountTotal = 0;
        let inputTotalDueAmountTotal = 0;

        let inputFeesTotals = {}; // key = fee_id, value = total

        const rowCount = @json($loan->schedules->count());

        const loanFees = @json($loanfees);

        for (let i = 0; i < rowCount; i++) {
            let principal = parseFloat(document.getElementById("inputPrincipalAmount" + i).value.replace(/,/g, '')) || 0;
            let interest = parseFloat(document.getElementById("inputInterestAmount" + i).value.replace(/,/g, '')) || 0;
            let penalty = parseFloat(document.getElementById("inputPenaltyAmount" + i).value.replace(/,/g, '')) || 0;

            let totalDue = principal + interest + penalty;

            // Loop through each fee and add to totalDue
            loanFees.forEach(fee => {
                const feeInputId = "inputFeesAmount" + fee.id + i;
                const feeValue = parseFloat(document.getElementById(feeInputId)?.value.replace(/,/g, '')) || 0;

                totalDue += feeValue;

                // Track fee totals
                if (!inputFeesTotals[fee.id]) {
                    inputFeesTotals[fee.id] = 0;
                }
                inputFeesTotals[fee.id] += feeValue;
            });

            // Update calculated due for the row
            document.getElementById("inputDueAmount" + i).value = totalDue.toFixed(2);

            // Update row-wise totals
            inputPrincipalAmountTotal += principal;
            inputInterestAmountTotal += interest;
            inputPenaltyAmountTotal += penalty;
            inputTotalDueAmountTotal += totalDue;
        }

        // Update overall totals
        document.getElementById("inputPrincipalAmountTotal").value = inputPrincipalAmountTotal.toFixed(2);
        document.getElementById("inputInterestAmountTotal").value = inputInterestAmountTotal.toFixed(2);
        document.getElementById("inputPenaltyAmountTotal").value = inputPenaltyAmountTotal.toFixed(2);
        document.getElementById("inputTotalDueAmountTotal").value = inputTotalDueAmountTotal.toFixed(2);

        // Update fees totals
        loanFees.forEach(fee => {
            const totalField = document.getElementById("inputFeesAmountTotal" + fee.id);
            if (totalField) {
                totalField.value = (inputFeesTotals[fee.id] || 0).toFixed(2);
            }
        });

        // Calculate principal balance row by row
        let cumulativePrincipal = 0;
        for (let i = 0; i < rowCount; i++) {
            let principal = parseFloat(document.getElementById("inputPrincipalAmount" + i).value.replace(/,/g, '')) || 0;
            cumulativePrincipal += principal;
            let balance = inputPrincipalAmountTotal - cumulativePrincipal;
            document.getElementById("inputPrincipalBalanceAmount" + i).value = balance.toFixed(2);
        }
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
    $("#SetDefaultDescription").click(function() {
        var inputDescription0 = $("#inputDescription0").val();
        for (var i = 1; i <= 7; i++) {
            $("#inputDescription" + i).val(inputDescription0);
        }
        return false;
    });
    $("#SetDefaultInterest").click(function() {
        var inputInterestAmount0 = $("#inputInterestAmount0").val();
        for (var i = 1; i <= 7; i++) {
            $("#inputInterestAmount" + i).val(inputInterestAmount0);
        }
        return false;
    });
    $("#SetDefaultPenalty").click(function() {
        var inputPenaltyAmount0 = $("#inputPenaltyAmount0").val();
        for (var i = 1; i <= 7; i++) {
            $("#inputPenaltyAmount" + i).val(inputPenaltyAmount0);
        }
        return false;
    });

    $("#SetDefaultFeesAmount11288").click(function() {
        var inputFeesAmount112880 = $("#inputFeesAmount112880").val();
        for (var i = 1; i <= 7; i++) {
            $("#inputFeesAmount11288" + i).val(inputFeesAmount112880);
        }
        return false;
    });



    $("#SetDefaultFeesAmount11289").click(function() {
        var inputFeesAmount112890 = $("#inputFeesAmount112890").val();
        for (var i = 1; i <= 7; i++) {
            $("#inputFeesAmount11289" + i).val(inputFeesAmount112890);
        }
        return false;
    });
</script>
@endpush
