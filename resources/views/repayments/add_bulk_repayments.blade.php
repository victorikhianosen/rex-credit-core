@extends('layouts.admin')

@section('page-title')
{{__('Home Branch')}}
@endsection


@push('page-script')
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
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Add Bulk Repayments</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <form action="/repayments/add_bulk_repayments.php" class="form-horizontal" method="post" enctype="multipart/form-data" name="form" id="form">
      <input type="hidden" name="bulk_upload" value="1">
      <div class="box box-info">
        <div class="box-body">
          <p>You can use this page to add bulk repayments. Please be careful that you select the right loan. You can enter as many rows as you like.</p>

          <p>To make this page fullscreen, <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">click here.</a></p>

          <div class="table-responsive">
            <table class="table table-bordered table-hover" role="table">
              <thead role="rowgroup">
                <tr class="bg-blue">
                  <th role="columnheader">Row</th>
                  <th role="columnheader">Loan</th>
                  <th role="columnheader">Amount</th>
                  <th role="columnheader">Method</th>
                  <th role="columnheader">Collection Date</th>
                  <th role="columnheader">Collection By <small><a href="/admin/view_collectors" target="_blank">Add/Edit</a></small></th>
                  <th role="columnheader">Description (optional)</th>
                  <th role="columnheader">Accounting: Cash/Bank</th>
                </tr>
              </thead>
              <tbody>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    1
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[1]" id="inputLoanId1">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                    <br><small><a href="#" id="SetDefaultLoan">Set Default</a></small>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[1]" class="form-control numeral" id="inputRepaymentAmount1" placeholder="Amount" value="" onKeyUp="updatesum()">
                    <small><a href="#" id="SetDefaultAmounts">Set Default</a></small>
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[1]" id="inputRepaymentMethodId1">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                    <small><a href="#" id="SetDefaultMethods">Set Default</a></small>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[1]" class="form-control select_date" id="inputRepaymentDate1" placeholder="dd/mm/yyyy" value="">
                    <small><a href="#" id="SetDefaultDates">Set Default</a></small>
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[1]" id="inputRepaymentCollectorId1">
                      <option value="77391">ope emma</option>
                    </select>
                    <small><a href="#" id="SetDefaultCollectors">Set Default</a></small>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[1]" class="form-control" id="inputDescription1" placeholder="Description" value="">
                    <small><a href="#" id="SetDefaultDescription">Set Default</a></small>
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[1]" id="inputDeaCashBankAccount1">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                    <small><a href="#" id="SetDefaultDeaCashBankAccount">Set Default</a></small>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    2
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[2]" id="inputLoanId2">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[2]" class="form-control numeral" id="inputRepaymentAmount2" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[2]" id="inputRepaymentMethodId2">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[2]" class="form-control select_date" id="inputRepaymentDate2" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[2]" id="inputRepaymentCollectorId2">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[2]" class="form-control" id="inputDescription2" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[2]" id="inputDeaCashBankAccount2">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    3
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[3]" id="inputLoanId3">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[3]" class="form-control numeral" id="inputRepaymentAmount3" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[3]" id="inputRepaymentMethodId3">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[3]" class="form-control select_date" id="inputRepaymentDate3" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[3]" id="inputRepaymentCollectorId3">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[3]" class="form-control" id="inputDescription3" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[3]" id="inputDeaCashBankAccount3">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    4
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[4]" id="inputLoanId4">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[4]" class="form-control numeral" id="inputRepaymentAmount4" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[4]" id="inputRepaymentMethodId4">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[4]" class="form-control select_date" id="inputRepaymentDate4" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[4]" id="inputRepaymentCollectorId4">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[4]" class="form-control" id="inputDescription4" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[4]" id="inputDeaCashBankAccount4">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    5
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[5]" id="inputLoanId5">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[5]" class="form-control numeral" id="inputRepaymentAmount5" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[5]" id="inputRepaymentMethodId5">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[5]" class="form-control select_date" id="inputRepaymentDate5" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[5]" id="inputRepaymentCollectorId5">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[5]" class="form-control" id="inputDescription5" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[5]" id="inputDeaCashBankAccount5">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    6
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[6]" id="inputLoanId6">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[6]" class="form-control numeral" id="inputRepaymentAmount6" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[6]" id="inputRepaymentMethodId6">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[6]" class="form-control select_date" id="inputRepaymentDate6" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[6]" id="inputRepaymentCollectorId6">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[6]" class="form-control" id="inputDescription6" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[6]" id="inputDeaCashBankAccount6">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    7
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[7]" id="inputLoanId7">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[7]" class="form-control numeral" id="inputRepaymentAmount7" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[7]" id="inputRepaymentMethodId7">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[7]" class="form-control select_date" id="inputRepaymentDate7" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[7]" id="inputRepaymentCollectorId7">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[7]" class="form-control" id="inputDescription7" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[7]" id="inputDeaCashBankAccount7">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    8
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[8]" id="inputLoanId8">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[8]" class="form-control numeral" id="inputRepaymentAmount8" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[8]" id="inputRepaymentMethodId8">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[8]" class="form-control select_date" id="inputRepaymentDate8" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[8]" id="inputRepaymentCollectorId8">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[8]" class="form-control" id="inputDescription8" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[8]" id="inputDeaCashBankAccount8">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    9
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[9]" id="inputLoanId9">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[9]" class="form-control numeral" id="inputRepaymentAmount9" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[9]" id="inputRepaymentMethodId9">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[9]" class="form-control select_date" id="inputRepaymentDate9" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[9]" id="inputRepaymentCollectorId9">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[9]" class="form-control" id="inputDescription9" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[9]" id="inputDeaCashBankAccount9">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    10
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[10]" id="inputLoanId10">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[10]" class="form-control numeral" id="inputRepaymentAmount10" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[10]" id="inputRepaymentMethodId10">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[10]" class="form-control select_date" id="inputRepaymentDate10" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[10]" id="inputRepaymentCollectorId10">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[10]" class="form-control" id="inputDescription10" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[10]" id="inputDeaCashBankAccount10">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    11
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[11]" id="inputLoanId11">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[11]" class="form-control numeral" id="inputRepaymentAmount11" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[11]" id="inputRepaymentMethodId11">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[11]" class="form-control select_date" id="inputRepaymentDate11" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[11]" id="inputRepaymentCollectorId11">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[11]" class="form-control" id="inputDescription11" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[11]" id="inputDeaCashBankAccount11">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    12
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[12]" id="inputLoanId12">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[12]" class="form-control numeral" id="inputRepaymentAmount12" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[12]" id="inputRepaymentMethodId12">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[12]" class="form-control select_date" id="inputRepaymentDate12" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[12]" id="inputRepaymentCollectorId12">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[12]" class="form-control" id="inputDescription12" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[12]" id="inputDeaCashBankAccount12">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    13
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[13]" id="inputLoanId13">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[13]" class="form-control numeral" id="inputRepaymentAmount13" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[13]" id="inputRepaymentMethodId13">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[13]" class="form-control select_date" id="inputRepaymentDate13" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[13]" id="inputRepaymentCollectorId13">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[13]" class="form-control" id="inputDescription13" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[13]" id="inputDeaCashBankAccount13">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    14
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[14]" id="inputLoanId14">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[14]" class="form-control numeral" id="inputRepaymentAmount14" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[14]" id="inputRepaymentMethodId14">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[14]" class="form-control select_date" id="inputRepaymentDate14" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[14]" id="inputRepaymentCollectorId14">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[14]" class="form-control" id="inputDescription14" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[14]" id="inputDeaCashBankAccount14">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    15
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[15]" id="inputLoanId15">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[15]" class="form-control numeral" id="inputRepaymentAmount15" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[15]" id="inputRepaymentMethodId15">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[15]" class="form-control select_date" id="inputRepaymentDate15" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[15]" id="inputRepaymentCollectorId15">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[15]" class="form-control" id="inputDescription15" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[15]" id="inputDeaCashBankAccount15">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    16
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[16]" id="inputLoanId16">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[16]" class="form-control numeral" id="inputRepaymentAmount16" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[16]" id="inputRepaymentMethodId16">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[16]" class="form-control select_date" id="inputRepaymentDate16" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[16]" id="inputRepaymentCollectorId16">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[16]" class="form-control" id="inputDescription16" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[16]" id="inputDeaCashBankAccount16">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    17
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[17]" id="inputLoanId17">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[17]" class="form-control numeral" id="inputRepaymentAmount17" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[17]" id="inputRepaymentMethodId17">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[17]" class="form-control select_date" id="inputRepaymentDate17" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[17]" id="inputRepaymentCollectorId17">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[17]" class="form-control" id="inputDescription17" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[17]" id="inputDeaCashBankAccount17">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    18
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[18]" id="inputLoanId18">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[18]" class="form-control numeral" id="inputRepaymentAmount18" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[18]" id="inputRepaymentMethodId18">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[18]" class="form-control select_date" id="inputRepaymentDate18" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[18]" id="inputRepaymentCollectorId18">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[18]" class="form-control" id="inputDescription18" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[18]" id="inputDeaCashBankAccount18">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    19
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[19]" id="inputLoanId19">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[19]" class="form-control numeral" id="inputRepaymentAmount19" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[19]" id="inputRepaymentMethodId19">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[19]" class="form-control select_date" id="inputRepaymentDate19" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[19]" id="inputRepaymentCollectorId19">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[19]" class="form-control" id="inputDescription19" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[19]" id="inputDeaCashBankAccount19">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    20
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[20]" id="inputLoanId20">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[20]" class="form-control numeral" id="inputRepaymentAmount20" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[20]" id="inputRepaymentMethodId20">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[20]" class="form-control select_date" id="inputRepaymentDate20" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[20]" id="inputRepaymentCollectorId20">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[20]" class="form-control" id="inputDescription20" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[20]" id="inputDeaCashBankAccount20">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    21
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[21]" id="inputLoanId21">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[21]" class="form-control numeral" id="inputRepaymentAmount21" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[21]" id="inputRepaymentMethodId21">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[21]" class="form-control select_date" id="inputRepaymentDate21" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[21]" id="inputRepaymentCollectorId21">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[21]" class="form-control" id="inputDescription21" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[21]" id="inputDeaCashBankAccount21">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    22
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[22]" id="inputLoanId22">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[22]" class="form-control numeral" id="inputRepaymentAmount22" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[22]" id="inputRepaymentMethodId22">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[22]" class="form-control select_date" id="inputRepaymentDate22" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[22]" id="inputRepaymentCollectorId22">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[22]" class="form-control" id="inputDescription22" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[22]" id="inputDeaCashBankAccount22">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    23
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[23]" id="inputLoanId23">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[23]" class="form-control numeral" id="inputRepaymentAmount23" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[23]" id="inputRepaymentMethodId23">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[23]" class="form-control select_date" id="inputRepaymentDate23" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[23]" id="inputRepaymentCollectorId23">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[23]" class="form-control" id="inputDescription23" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[23]" id="inputDeaCashBankAccount23">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    24
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[24]" id="inputLoanId24">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[24]" class="form-control numeral" id="inputRepaymentAmount24" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[24]" id="inputRepaymentMethodId24">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[24]" class="form-control select_date" id="inputRepaymentDate24" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[24]" id="inputRepaymentCollectorId24">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[24]" class="form-control" id="inputDescription24" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[24]" id="inputDeaCashBankAccount24">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    25
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[25]" id="inputLoanId25">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[25]" class="form-control numeral" id="inputRepaymentAmount25" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[25]" id="inputRepaymentMethodId25">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[25]" class="form-control select_date" id="inputRepaymentDate25" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[25]" id="inputRepaymentCollectorId25">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[25]" class="form-control" id="inputDescription25" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[25]" id="inputDeaCashBankAccount25">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    26
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[26]" id="inputLoanId26">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[26]" class="form-control numeral" id="inputRepaymentAmount26" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[26]" id="inputRepaymentMethodId26">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[26]" class="form-control select_date" id="inputRepaymentDate26" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[26]" id="inputRepaymentCollectorId26">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[26]" class="form-control" id="inputDescription26" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[26]" id="inputDeaCashBankAccount26">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    27
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[27]" id="inputLoanId27">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[27]" class="form-control numeral" id="inputRepaymentAmount27" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[27]" id="inputRepaymentMethodId27">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[27]" class="form-control select_date" id="inputRepaymentDate27" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[27]" id="inputRepaymentCollectorId27">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[27]" class="form-control" id="inputDescription27" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[27]" id="inputDeaCashBankAccount27">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    28
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[28]" id="inputLoanId28">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[28]" class="form-control numeral" id="inputRepaymentAmount28" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[28]" id="inputRepaymentMethodId28">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[28]" class="form-control select_date" id="inputRepaymentDate28" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[28]" id="inputRepaymentCollectorId28">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[28]" class="form-control" id="inputDescription28" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[28]" id="inputDeaCashBankAccount28">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    29
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[29]" id="inputLoanId29">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[29]" class="form-control numeral" id="inputRepaymentAmount29" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[29]" id="inputRepaymentMethodId29">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[29]" class="form-control select_date" id="inputRepaymentDate29" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[29]" id="inputRepaymentCollectorId29">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[29]" class="form-control" id="inputDescription29" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[29]" id="inputDeaCashBankAccount29">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
                <tr role="row">
                  <td class="text-center bg-gray" role="cell">
                    30
                  </td>
                  <td role="cell">
                    <select class="select2 form-control record_select" name="loanid_a[30]" id="inputLoanId30">
                      <option></option>
                      <option value="6212966">James Watson - Watson Sons (Loan #1000001, Due: 522000)</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_amount[30]" class="form-control numeral" id="inputRepaymentAmount30" placeholder="Amount" value="" onKeyUp="updatesum()">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_method_id[30]" id="inputRepaymentMethodId30">
                      <option value="234635">Cash</option>
                      <option value="234636">ATM</option>
                      <option value="234637">Cheque</option>
                      <option value="234638">Paypal</option>
                      <option value="234639">Online Transfer</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_collected_date[30]" class="form-control select_date" id="inputRepaymentDate30" placeholder="dd/mm/yyyy" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="repayment_collector_id[30]" id="inputRepaymentCollectorId30">
                      <option value="77391">ope emma</option>
                    </select>
                  </td>
                  <td role="cell">
                    <input type="text" name="repayment_description[30]" class="form-control" id="inputDescription30" placeholder="Description" value="">
                  </td>
                  <td role="cell">
                    <select class="form-control" name="dea_cash_bank_account[30]" id="inputDeaCashBankAccount30">
                      <option value="0">Cash</option>
                      <option value="29566">Operating Account</option>
                    </select>
                  </td>
                </tr>
              </tbody>
            </table>
            <div class="col-xs-6">
              <h4><b>Total:</b> <span id="RepaymentAmountTotal">0</span></h4>
            </div>
            <div class="col-xs-6">
              <button type="submit" class="btn btn-info pull-right" class="btn btn-info pull-right" data-loading-text="<i class='fa fa-spinner fa-spin '></i> Please Wait. This can take a few minutes.">Submit</button>
            </div>
          </div>
        </div>
    </form>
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
<script type="text/javascript">
  function updatesum() {
    var inputRepaymentAmountTotal = 0;

    for (var i = 1; i <= 30; i++) {
      var inputRepaymentAmount = document.getElementById("inputRepaymentAmount" + i).value;
      inputRepaymentAmount = inputRepaymentAmount.replace(/,/g, "");

      if (inputRepaymentAmount == "")
        inputRepaymentAmount = 0;

      inputRepaymentAmountTotal = parseFloat(inputRepaymentAmountTotal) + parseFloat(inputRepaymentAmount) * 100;
    }
    document.getElementById("RepaymentAmountTotal").innerHTML = numberWithCommas((inputRepaymentAmountTotal / 100).toFixed(2));
  }

  function numberWithCommas(x) {
    return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
  }
  $(function() {
    updatesum();
  })
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".select2").select2({
      placeholder: "Choose Loan or Search by Borrower Name"

        ,
      allowClear: true
    });

  });
</script>
<script type="text/javascript">
  $("#SetDefaultLoan").click(function() {
    var inputLoanId1val = $("#inputLoanId1 option:selected").val();
    var inputLoanId1text = $("#inputLoanId1 option:selected").text();

    if ((inputLoanId1val != "") && (inputLoanId1text != "")) {
      for (var i = 2; i <= 30; i++) {
        $("#inputLoanId" + i).html('').select2({
          data: [{
              id: inputLoanId1val,
              text: inputLoanId1text
            },
            {
              id: '',
              text: 'Ignore'
            }
          ]
        });
      }
    }
    return false;
  });
</script>
<script>
  $(function() {
    $('.select_date').datepick({

      defaultDate: '29/04/2024',
      showTrigger: '#calImg',
      yearRange: 'c-20:c+20',
      showTrigger: '#calImg',

      dateFormat: 'dd/mm/yyyy',
      minDate: '01/01/1980'
    });
  });
</script>
<script type="text/javascript">
  $("#SetDefaultAmounts").click(function() {
    var inputRepaymentAmount1 = $("#inputRepaymentAmount1").val();
    for (var i = 2; i <= 30; i++) {
      $("#inputRepaymentAmount" + i).val(inputRepaymentAmount1);
    }
    updatesum();
    return false;
  });
</script>
<script type="text/javascript">
  $("#SetDefaultMethods").click(function() {
    var inputRepaymentMethodId1 = $("#inputRepaymentMethodId1 option:selected").index() + 1;
    for (var i = 2; i <= 30; i++) {
      $("#inputRepaymentMethodId" + i + " :nth-child(" + inputRepaymentMethodId1 + ")").prop("selected", true);
    }
    return false;
  });
</script>
<script type="text/javascript">
  $("#SetDefaultDates").click(function() {
    var inputRepaymentDate1 = $("#inputRepaymentDate1").val();
    for (var i = 2; i <= 30; i++) {
      $("#inputRepaymentDate" + i).val(inputRepaymentDate1);
    }
    return false;
  });
</script>
<script type="text/javascript">
  $("#SetDefaultCollectors").click(function() {
    var inputRepaymentCollectorId1 = $("#inputRepaymentCollectorId1 option:selected").index() + 1;
    for (var i = 2; i <= 30; i++) {
      $("#inputRepaymentCollectorId" + i + " :nth-child(" + inputRepaymentCollectorId1 + ")").prop("selected", true);
    }
    return false;
  });
</script>
<script type="text/javascript">
  $("#SetDefaultDescription").click(function() {
    var inputDescription1 = $("#inputDescription1").val();
    for (var i = 2; i <= 30; i++) {
      $("#inputDescription" + i).val(inputDescription1);
    }
    return false;
  });
</script>
<script type="text/javascript">
  $("#SetDefaultDeaCashBankAccount").click(function() {
    var inputDeaCashBankAccount1 = $("#inputDeaCashBankAccount1 option:selected").index() + 1;
    for (var i = 2; i <= 30; i++) {
      $("#inputDeaCashBankAccount" + i + " :nth-child(" + inputDeaCashBankAccount1 + ")").prop("selected", true);
    }
    return false;
  });
</script>
<script type="text/javascript">
  $('#form').on('submit', function(e) {

    // Deferred: layouts/admin.blade.php also listens for 'submit' on every
    // form (bound at DOMContentLoaded, so it runs *after* this handler) and
    // reads event.submitter.disabled to detect a duplicate resubmission. If we
    // disable the button synchronously here, that check sees it as already-
    // disabled and cancels the first click via preventDefault() before any
    // request is sent. Deferring lets the global handler's check run first.
    setTimeout(() => {
        $(this).find('button[type=submit]').prop('disabled', true);
        $('.btn').prop('disabled', true);
        $('.btn').button('loading');
    }, 0);
    return true;
  });
</script>
@endpush