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
@endpush

@section('content')


<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
   @include('partials.search_bar')
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Add Manual Journal</h1>
  </section>

  <!-- Main content -->
  <section class="content">
    <style>
      .header {
        background: #f8f8f8;
        height: 55px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        padding: 14px;
      }

      .header button {
        width: 45px;
        height: 36px;
        color: #eff2f3;
      }

      .header button {
        color: #506a73;
      }

      .main-body {
        background: #e8f1ff;
        height: auto;
      }

      .sub-body {
        background: #e8f1ff;
        padding: 10px;
      }

      .sub-body.section1 {
        justify-content: space-between;
        display: flex;
      }

      .sub-body.section3 {
        display: flex;
        float: right;
      }

      .sub-body.section3 select {
        width: 150px;
        height: 25px;
        margin-left: 10px;
      }

      .sub-body.section4 {
        width: 100%;
        float: left;
      }

      .sub-body.section5 {
        background: #d7e7ff;
        justify-content: space-between;
        display: flex;
      }

      .desc_date {
        display: flex;
      }

      .desc {
        margin-right: 30px;
      }

      .reverse {
        text-align: end;
      }

      .totalsum {
        justify-content: space-between;
        display: flex;
      }

      td select {
        width: 100%;
        height: 30px;
        margin: 0;
        padding: 2px 8px;
      }

      th:last-child {
        text-align: right;
      }

      td:last-child {
        text-align: right;
      }

      td:last-child .button {
        width: 30px;
        height: 30px;
        text-align: center;
        padding: 0px;
        margin-bottom: 0px;
        margin-right: 5px;
        background-color: #FFF;
      }

      .table>tbody {
        background: #fff;
      }

      .table>tbody>tr>td {
        max-width: 80px;
        padding: 8px;
        line-height: 1.42857143;
        vertical-align: inherit;
        border: 1px solid #ddd;
      }

      td:last-child .button .fa {
        line-height: 30px;
        width: 30px;
      }

      .table-editable {
        position: relative;
      }

      .table-editable.glyphicon {
        font-size: 20px;
      }

      .table-remove {
        color: #700;
        cursor: pointer;
      }

      .table-remove:hover {
        color: #f00;
      }

      .table-up,
      .table-down {
        color: #007;
        cursor: pointer;
      }

      .table-up:hover,
      .table-down:hover {
        color: #00f;
      }

      .table-add {
        color: #070;
        cursor: pointer;
        position: absolute;
        top: 8px;
        right: 0;
      }

      .table-add:hover {
        color: #0b0;
      }

      .totalsum table>tbody>tr>td {
        width: 200rem;
        padding: 8px;
        border-bottom: 1px solid;
        text-align: right;
      }

      .totalsum table {
        width: 100%;

      }

      .account select>option:disabled {
        font-size: 18px;
      }

      .border-none {
        color: #f50d0d;
        display: none;
      }

      .border-none td {
        border-bottom: none !important;
      }

      .debitamount,
      .creditamount {
        text-align: right;
      }

      select option:disabled {
        color: #000;
        font-weight: bold;
        background-color: #fff;
      }
    </style>
    <div class="box box-info">
      <div class="box-body">
        <div class="main-body">
          <form action="" method="post" id="form1" name="form1">
            <input type="hidden" name="back_url" value="/accounting/dea/journal/manual_journal/view_manual_journal">
            <input type="hidden" name="add_journal" value="1">
            <div class="sub-body section1">
              <div class="desc_date">
                <div class="desc">
                  <label for="message_area">Narration</label>
                  <p>
                    <textarea id="message_area" maxlength="100" rows="2" cols="40" name="journal_narration" required></textarea><br>
                    <input type="checkbox" id="vehicle1" name="journal_default_narration">
                    <label for="vehicle1"> Default narration to journal line description?</label><br>
                  </p>
                </div>
              </div>
              <div class="reverse">
                <label>Journal Date</label>
                <p>
                  <input class="date_select" style="text-align: right;" type="text" name="journal_date" value="" required>
                </p>
              </div>
            </div>
           
            <div class="sub-body section4">
              <div id="table" class="table-editable">
                <input id="tabledata" name="tabledata" value="" hidden>
                <table class="table">
                  <thead>
                    <tr>
                      <th></th>
                      <th>Description</th>
                      <th>Account</th>
                      <th>Tax rate</th>
                      <th style="text-align: right;">Debit Amount</th>
                      <th style="text-align: right;">Credit Amount</th>
                      <th></th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td style="width: 60px; text-align: center;">
                        <span class="table-up fa fa-arrow-up"></span>
                        <span class="table-down fa fa-arrow-down"></span>
                      </td>
                      <td contenteditable="true" class="description"></td>
                      <td class="account"><select name="account[]" id="select_coa">
                          <option value=""></option>
                          <option disabled value>Assets</option>
                          <option value="3">1010 - Cash</option>
                          <option value="20">1110 - Lender Investments</option>
                          <option value="21">1210 - Gross Loans - Principal</option>
                          <option value="23">1310 - Receivable - Interest on Loans</option>
                          <option value="26">1610 - Non-current Asset</option>
                          <option value="40">1320 - Receivable - Fee and Commission on Loans</option>
                          <option value="41">1330 - Receivable - Penalty on Loans</option>
                          <option value="50">1340 - Receivable - Revenue on Borrower Saving Deposits</option>
                          <option value="52">1350 - Receivable - Revenue on Investor Deposits</option>
                          <option value="53">1510 - Current Assets</option>
                          <option value="56">1360 - Receivable - Non-operating Revenue</option>
                          <option value="29566">1011 - Operating Account</option>
                          <option disabled value>Liabilities</option>
                          <option value="22">2610 - Accumulated Loan Impairment</option>
                          <option value="27">2710 - Accumulated Depreciation and Amortization</option>
                          <option value="30">2020 - Payable - On Investor Deposits</option>
                          <option value="31">2010 - Payable - On Borrower Saving Deposits</option>
                          <option value="32">2110 - Current Liabilities</option>
                          <option value="34">2410 - Investor Deposits</option>
                          <option value="35">2310 - Borrower Saving Deposits</option>
                          <option value="54">2030 - Payable - On Merchant Borrowings</option>
                          <option value="58">2040 - Payable - Payroll Expenses</option>
                          <option value="59">2050 - Payable - Non-operating Expenses</option>
                          <option value="81">2060 - Payable - Miscellaneous Expenses</option>
                          <option value="18083">2810 - Income Tax Liability</option>
                          <option disabled value>Equity</option>
                          <option value="36">3010 - Branch Equity</option>
                          <option value="38">3110 - Retained Earnings (previous years)</option>
                          <option disabled value>Expenses</option>
                          <option value="2">5410 - Expenses on Investor Deposits</option>
                          <option value="7">5310 - Expenses on Borrower Saving Deposits</option>
                          <option value="9">5110 - Provision for Impairment - Loan Principal</option>
                          <option value="11">5130 - Depreciation and Amortization Expenses</option>
                          <option value="12">5230 - Exchange Rate Losses (Gains)</option>
                          <option value="13">5210 - Payroll Expenses</option>
                          <option value="17">5610 - Non-operating Expenses</option>
                          <option value="46">5120 - Default - Loan Principal</option>
                          <option value="61">5510 - Expense on Merchant Borrowings</option>
                          <option value="72">5111 - Provision for Impairment - Interest on Loans</option>
                          <option value="73">5112 - Provision for Impairment - Fees and Commission on Loans</option>
                          <option value="74">5113 - Provision for Impairment - Penalty on Loans</option>
                          <option value="78">5121 - Default - Interest on Loans</option>
                          <option value="79">5122 - Default - Fees and Commission on Loans</option>
                          <option value="80">5123 - Default - Penalty on Loans</option>
                          <option value="86">5150 - Loss (or Gain) on Asset Disposal</option>
                          <option value="97">5140 - Restructured - Loan Principal</option>
                          <option value="98">5141 - Restructured - Interest on Loans</option>
                          <option value="99">5142 - Restructured - Fees and Commission on Loans</option>
                          <option value="100">5143 - Restructured - Penalty on Loans</option>
                          <option value="18082">5710 - Income Tax Expense</option>
                          <option disabled value>Revenue</option>
                          <option value="1">4010 - Interest on Loans</option>
                          <option value="4">4020 - Fee and Commission on Loans</option>
                          <option value="5">4030 - Penalties on Loans</option>
                          <option value="16">4510 - Non-operating Revenue</option>
                          <option value="18">4610 - Subsidy</option>
                          <option value="48">4210 - Revenue from Borrower Saving Deposits</option>
                          <option value="51">4310 - Revenue from Investor Deposits</option>
                        </select></td>
                      <td contenteditable="true"></td>
                      <td contenteditable="true" class="debitamount"></td>
                      <td contenteditable="true" class="creditamount"></td>
                      <td style="width: 40px; text-align: center;">
                        <span class="table-remove fa fa-remove"></span>
                      </td>
                    </tr>
                    <tr>
                      <td style="width: 60px; text-align: center;">
                        <span class="table-up fa fa-arrow-up"></span>
                        <span class="table-down fa fa-arrow-down"></span>
                      </td>
                      <td contenteditable="true" class="description"></td>
                      <td class="account"><select name="account[]" id="select_coa">
                          <option value=""></option>
                          <option disabled value>Assets</option>
                          <option value="3">1010 - Cash</option>
                          <option value="20">1110 - Lender Investments</option>
                          <option value="21">1210 - Gross Loans - Principal</option>
                          <option value="23">1310 - Receivable - Interest on Loans</option>
                          <option value="26">1610 - Non-current Asset</option>
                          <option value="40">1320 - Receivable - Fee and Commission on Loans</option>
                          <option value="41">1330 - Receivable - Penalty on Loans</option>
                          <option value="50">1340 - Receivable - Revenue on Borrower Saving Deposits</option>
                          <option value="52">1350 - Receivable - Revenue on Investor Deposits</option>
                          <option value="53">1510 - Current Assets</option>
                          <option value="56">1360 - Receivable - Non-operating Revenue</option>
                          <option value="29566">1011 - Operating Account</option>
                          <option disabled value>Liabilities</option>
                          <option value="22">2610 - Accumulated Loan Impairment</option>
                          <option value="27">2710 - Accumulated Depreciation and Amortization</option>
                          <option value="30">2020 - Payable - On Investor Deposits</option>
                          <option value="31">2010 - Payable - On Borrower Saving Deposits</option>
                          <option value="32">2110 - Current Liabilities</option>
                          <option value="34">2410 - Investor Deposits</option>
                          <option value="35">2310 - Borrower Saving Deposits</option>
                          <option value="54">2030 - Payable - On Merchant Borrowings</option>
                          <option value="58">2040 - Payable - Payroll Expenses</option>
                          <option value="59">2050 - Payable - Non-operating Expenses</option>
                          <option value="81">2060 - Payable - Miscellaneous Expenses</option>
                          <option value="18083">2810 - Income Tax Liability</option>
                          <option disabled value>Equity</option>
                          <option value="36">3010 - Branch Equity</option>
                          <option value="38">3110 - Retained Earnings (previous years)</option>
                          <option disabled value>Expenses</option>
                          <option value="2">5410 - Expenses on Investor Deposits</option>
                          <option value="7">5310 - Expenses on Borrower Saving Deposits</option>
                          <option value="9">5110 - Provision for Impairment - Loan Principal</option>
                          <option value="11">5130 - Depreciation and Amortization Expenses</option>
                          <option value="12">5230 - Exchange Rate Losses (Gains)</option>
                          <option value="13">5210 - Payroll Expenses</option>
                          <option value="17">5610 - Non-operating Expenses</option>
                          <option value="46">5120 - Default - Loan Principal</option>
                          <option value="61">5510 - Expense on Merchant Borrowings</option>
                          <option value="72">5111 - Provision for Impairment - Interest on Loans</option>
                          <option value="73">5112 - Provision for Impairment - Fees and Commission on Loans</option>
                          <option value="74">5113 - Provision for Impairment - Penalty on Loans</option>
                          <option value="78">5121 - Default - Interest on Loans</option>
                          <option value="79">5122 - Default - Fees and Commission on Loans</option>
                          <option value="80">5123 - Default - Penalty on Loans</option>
                          <option value="86">5150 - Loss (or Gain) on Asset Disposal</option>
                          <option value="97">5140 - Restructured - Loan Principal</option>
                          <option value="98">5141 - Restructured - Interest on Loans</option>
                          <option value="99">5142 - Restructured - Fees and Commission on Loans</option>
                          <option value="100">5143 - Restructured - Penalty on Loans</option>
                          <option value="18082">5710 - Income Tax Expense</option>
                          <option disabled value>Revenue</option>
                          <option value="1">4010 - Interest on Loans</option>
                          <option value="4">4020 - Fee and Commission on Loans</option>
                          <option value="5">4030 - Penalties on Loans</option>
                          <option value="16">4510 - Non-operating Revenue</option>
                          <option value="18">4610 - Subsidy</option>
                          <option value="48">4210 - Revenue from Borrower Saving Deposits</option>
                          <option value="51">4310 - Revenue from Investor Deposits</option>
                        </select></td>
                      <td contenteditable="true"></td>
                      <td contenteditable="true" class="debitamount"></td>
                      <td contenteditable="true" class="creditamount"></td>
                      <td style="width: 40px; text-align: center;">
                        <span class="table-remove fa fa-remove"></span>
                      </td>
                    </tr>
                    <tr>
                      <td style="width: 60px; text-align: center;">
                        <span class="table-up fa fa-arrow-up"></span>
                        <span class="table-down fa fa-arrow-down"></span>
                      </td>
                      <td contenteditable="true" class="description"></td>
                      <td class="account"><select name="account[]" id="select_coa">
                          <option value=""></option>
                          <option disabled value>Assets</option>
                          <option value="3">1010 - Cash</option>
                          <option value="20">1110 - Lender Investments</option>
                          <option value="21">1210 - Gross Loans - Principal</option>
                          <option value="23">1310 - Receivable - Interest on Loans</option>
                          <option value="26">1610 - Non-current Asset</option>
                          <option value="40">1320 - Receivable - Fee and Commission on Loans</option>
                          <option value="41">1330 - Receivable - Penalty on Loans</option>
                          <option value="50">1340 - Receivable - Revenue on Borrower Saving Deposits</option>
                          <option value="52">1350 - Receivable - Revenue on Investor Deposits</option>
                          <option value="53">1510 - Current Assets</option>
                          <option value="56">1360 - Receivable - Non-operating Revenue</option>
                          <option value="29566">1011 - Operating Account</option>
                          <option disabled value>Liabilities</option>
                          <option value="22">2610 - Accumulated Loan Impairment</option>
                          <option value="27">2710 - Accumulated Depreciation and Amortization</option>
                          <option value="30">2020 - Payable - On Investor Deposits</option>
                          <option value="31">2010 - Payable - On Borrower Saving Deposits</option>
                          <option value="32">2110 - Current Liabilities</option>
                          <option value="34">2410 - Investor Deposits</option>
                          <option value="35">2310 - Borrower Saving Deposits</option>
                          <option value="54">2030 - Payable - On Merchant Borrowings</option>
                          <option value="58">2040 - Payable - Payroll Expenses</option>
                          <option value="59">2050 - Payable - Non-operating Expenses</option>
                          <option value="81">2060 - Payable - Miscellaneous Expenses</option>
                          <option value="18083">2810 - Income Tax Liability</option>
                          <option disabled value>Equity</option>
                          <option value="36">3010 - Branch Equity</option>
                          <option value="38">3110 - Retained Earnings (previous years)</option>
                          <option disabled value>Expenses</option>
                          <option value="2">5410 - Expenses on Investor Deposits</option>
                          <option value="7">5310 - Expenses on Borrower Saving Deposits</option>
                          <option value="9">5110 - Provision for Impairment - Loan Principal</option>
                          <option value="11">5130 - Depreciation and Amortization Expenses</option>
                          <option value="12">5230 - Exchange Rate Losses (Gains)</option>
                          <option value="13">5210 - Payroll Expenses</option>
                          <option value="17">5610 - Non-operating Expenses</option>
                          <option value="46">5120 - Default - Loan Principal</option>
                          <option value="61">5510 - Expense on Merchant Borrowings</option>
                          <option value="72">5111 - Provision for Impairment - Interest on Loans</option>
                          <option value="73">5112 - Provision for Impairment - Fees and Commission on Loans</option>
                          <option value="74">5113 - Provision for Impairment - Penalty on Loans</option>
                          <option value="78">5121 - Default - Interest on Loans</option>
                          <option value="79">5122 - Default - Fees and Commission on Loans</option>
                          <option value="80">5123 - Default - Penalty on Loans</option>
                          <option value="86">5150 - Loss (or Gain) on Asset Disposal</option>
                          <option value="97">5140 - Restructured - Loan Principal</option>
                          <option value="98">5141 - Restructured - Interest on Loans</option>
                          <option value="99">5142 - Restructured - Fees and Commission on Loans</option>
                          <option value="100">5143 - Restructured - Penalty on Loans</option>
                          <option value="18082">5710 - Income Tax Expense</option>
                          <option disabled value>Revenue</option>
                          <option value="1">4010 - Interest on Loans</option>
                          <option value="4">4020 - Fee and Commission on Loans</option>
                          <option value="5">4030 - Penalties on Loans</option>
                          <option value="16">4510 - Non-operating Revenue</option>
                          <option value="18">4610 - Subsidy</option>
                          <option value="48">4210 - Revenue from Borrower Saving Deposits</option>
                          <option value="51">4310 - Revenue from Investor Deposits</option>
                        </select></td>
                      <td contenteditable="true"></td>
                      <td contenteditable="true" class="debitamount"></td>
                      <td contenteditable="true" class="creditamount"></td>
                      <td style="width: 40px; text-align: center;">
                        <span class="table-remove fa fa-remove"></span>
                      </td>
                    </tr>
                    <tr>
                      <td style="width: 60px; text-align: center;">
                        <span class="table-up fa fa-arrow-up"></span>
                        <span class="table-down fa fa-arrow-down"></span>
                      </td>
                      <td contenteditable="true" class="description"></td>
                      <td class="account"><select name="account[]" id="select_coa">
                          <option value=""></option>
                          <option disabled value>Assets</option>
                          <option value="3">1010 - Cash</option>
                          <option value="20">1110 - Lender Investments</option>
                          <option value="21">1210 - Gross Loans - Principal</option>
                          <option value="23">1310 - Receivable - Interest on Loans</option>
                          <option value="26">1610 - Non-current Asset</option>
                          <option value="40">1320 - Receivable - Fee and Commission on Loans</option>
                          <option value="41">1330 - Receivable - Penalty on Loans</option>
                          <option value="50">1340 - Receivable - Revenue on Borrower Saving Deposits</option>
                          <option value="52">1350 - Receivable - Revenue on Investor Deposits</option>
                          <option value="53">1510 - Current Assets</option>
                          <option value="56">1360 - Receivable - Non-operating Revenue</option>
                          <option value="29566">1011 - Operating Account</option>
                          <option disabled value>Liabilities</option>
                          <option value="22">2610 - Accumulated Loan Impairment</option>
                          <option value="27">2710 - Accumulated Depreciation and Amortization</option>
                          <option value="30">2020 - Payable - On Investor Deposits</option>
                          <option value="31">2010 - Payable - On Borrower Saving Deposits</option>
                          <option value="32">2110 - Current Liabilities</option>
                          <option value="34">2410 - Investor Deposits</option>
                          <option value="35">2310 - Borrower Saving Deposits</option>
                          <option value="54">2030 - Payable - On Merchant Borrowings</option>
                          <option value="58">2040 - Payable - Payroll Expenses</option>
                          <option value="59">2050 - Payable - Non-operating Expenses</option>
                          <option value="81">2060 - Payable - Miscellaneous Expenses</option>
                          <option value="18083">2810 - Income Tax Liability</option>
                          <option disabled value>Equity</option>
                          <option value="36">3010 - Branch Equity</option>
                          <option value="38">3110 - Retained Earnings (previous years)</option>
                          <option disabled value>Expenses</option>
                          <option value="2">5410 - Expenses on Investor Deposits</option>
                          <option value="7">5310 - Expenses on Borrower Saving Deposits</option>
                          <option value="9">5110 - Provision for Impairment - Loan Principal</option>
                          <option value="11">5130 - Depreciation and Amortization Expenses</option>
                          <option value="12">5230 - Exchange Rate Losses (Gains)</option>
                          <option value="13">5210 - Payroll Expenses</option>
                          <option value="17">5610 - Non-operating Expenses</option>
                          <option value="46">5120 - Default - Loan Principal</option>
                          <option value="61">5510 - Expense on Merchant Borrowings</option>
                          <option value="72">5111 - Provision for Impairment - Interest on Loans</option>
                          <option value="73">5112 - Provision for Impairment - Fees and Commission on Loans</option>
                          <option value="74">5113 - Provision for Impairment - Penalty on Loans</option>
                          <option value="78">5121 - Default - Interest on Loans</option>
                          <option value="79">5122 - Default - Fees and Commission on Loans</option>
                          <option value="80">5123 - Default - Penalty on Loans</option>
                          <option value="86">5150 - Loss (or Gain) on Asset Disposal</option>
                          <option value="97">5140 - Restructured - Loan Principal</option>
                          <option value="98">5141 - Restructured - Interest on Loans</option>
                          <option value="99">5142 - Restructured - Fees and Commission on Loans</option>
                          <option value="100">5143 - Restructured - Penalty on Loans</option>
                          <option value="18082">5710 - Income Tax Expense</option>
                          <option disabled value>Revenue</option>
                          <option value="1">4010 - Interest on Loans</option>
                          <option value="4">4020 - Fee and Commission on Loans</option>
                          <option value="5">4030 - Penalties on Loans</option>
                          <option value="16">4510 - Non-operating Revenue</option>
                          <option value="18">4610 - Subsidy</option>
                          <option value="48">4210 - Revenue from Borrower Saving Deposits</option>
                          <option value="51">4310 - Revenue from Investor Deposits</option>
                        </select></td>
                      <td contenteditable="true"></td>
                      <td contenteditable="true" class="debitamount"></td>
                      <td contenteditable="true" class="creditamount"></td>
                      <td style="width: 40px; text-align: center;">
                        <span class="table-remove fa fa-remove"></span>
                      </td>
                    </tr>
                    <tr>
                      <td style="width: 60px; text-align: center;">
                        <span class="table-up fa fa-arrow-up"></span>
                        <span class="table-down fa fa-arrow-down"></span>
                      </td>
                      <td contenteditable="true" class="description"></td>
                      <td class="account"><select name="account[]" id="select_coa">
                          <option value=""></option>
                          <option disabled value>Assets</option>
                          <option value="3">1010 - Cash</option>
                          <option value="20">1110 - Lender Investments</option>
                          <option value="21">1210 - Gross Loans - Principal</option>
                          <option value="23">1310 - Receivable - Interest on Loans</option>
                          <option value="26">1610 - Non-current Asset</option>
                          <option value="40">1320 - Receivable - Fee and Commission on Loans</option>
                          <option value="41">1330 - Receivable - Penalty on Loans</option>
                          <option value="50">1340 - Receivable - Revenue on Borrower Saving Deposits</option>
                          <option value="52">1350 - Receivable - Revenue on Investor Deposits</option>
                          <option value="53">1510 - Current Assets</option>
                          <option value="56">1360 - Receivable - Non-operating Revenue</option>
                          <option value="29566">1011 - Operating Account</option>
                          <option disabled value>Liabilities</option>
                          <option value="22">2610 - Accumulated Loan Impairment</option>
                          <option value="27">2710 - Accumulated Depreciation and Amortization</option>
                          <option value="30">2020 - Payable - On Investor Deposits</option>
                          <option value="31">2010 - Payable - On Borrower Saving Deposits</option>
                          <option value="32">2110 - Current Liabilities</option>
                          <option value="34">2410 - Investor Deposits</option>
                          <option value="35">2310 - Borrower Saving Deposits</option>
                          <option value="54">2030 - Payable - On Merchant Borrowings</option>
                          <option value="58">2040 - Payable - Payroll Expenses</option>
                          <option value="59">2050 - Payable - Non-operating Expenses</option>
                          <option value="81">2060 - Payable - Miscellaneous Expenses</option>
                          <option value="18083">2810 - Income Tax Liability</option>
                          <option disabled value>Equity</option>
                          <option value="36">3010 - Branch Equity</option>
                          <option value="38">3110 - Retained Earnings (previous years)</option>
                          <option disabled value>Expenses</option>
                          <option value="2">5410 - Expenses on Investor Deposits</option>
                          <option value="7">5310 - Expenses on Borrower Saving Deposits</option>
                          <option value="9">5110 - Provision for Impairment - Loan Principal</option>
                          <option value="11">5130 - Depreciation and Amortization Expenses</option>
                          <option value="12">5230 - Exchange Rate Losses (Gains)</option>
                          <option value="13">5210 - Payroll Expenses</option>
                          <option value="17">5610 - Non-operating Expenses</option>
                          <option value="46">5120 - Default - Loan Principal</option>
                          <option value="61">5510 - Expense on Merchant Borrowings</option>
                          <option value="72">5111 - Provision for Impairment - Interest on Loans</option>
                          <option value="73">5112 - Provision for Impairment - Fees and Commission on Loans</option>
                          <option value="74">5113 - Provision for Impairment - Penalty on Loans</option>
                          <option value="78">5121 - Default - Interest on Loans</option>
                          <option value="79">5122 - Default - Fees and Commission on Loans</option>
                          <option value="80">5123 - Default - Penalty on Loans</option>
                          <option value="86">5150 - Loss (or Gain) on Asset Disposal</option>
                          <option value="97">5140 - Restructured - Loan Principal</option>
                          <option value="98">5141 - Restructured - Interest on Loans</option>
                          <option value="99">5142 - Restructured - Fees and Commission on Loans</option>
                          <option value="100">5143 - Restructured - Penalty on Loans</option>
                          <option value="18082">5710 - Income Tax Expense</option>
                          <option disabled value>Revenue</option>
                          <option value="1">4010 - Interest on Loans</option>
                          <option value="4">4020 - Fee and Commission on Loans</option>
                          <option value="5">4030 - Penalties on Loans</option>
                          <option value="16">4510 - Non-operating Revenue</option>
                          <option value="18">4610 - Subsidy</option>
                          <option value="48">4210 - Revenue from Borrower Saving Deposits</option>
                          <option value="51">4310 - Revenue from Investor Deposits</option>
                        </select></td>
                      <td contenteditable="true"></td>
                      <td contenteditable="true" class="debitamount"></td>
                      <td contenteditable="true" class="creditamount"></td>
                      <td style="width: 40px; text-align: center;">
                        <span class="table-remove fa fa-remove"></span>
                      </td>
                    </tr>
                    <!-- This is our clonable table line -->
                    <tr class="hide">
                      <td style="width: 60px; text-align: center;">
                        <span class="table-up fa fa-arrow-up"></span>
                        <span class="table-down fa fa-arrow-down"></span>
                      </td>
                      <td contenteditable="true" class="description"></td>
                      <td class="account"><select name="account[]" id="select_coa">
                          <option value=""></option>
                          <option disabled value>Assets</option>
                          <option value="3">1010 - Cash</option>
                          <option value="20">1110 - Lender Investments</option>
                          <option value="21">1210 - Gross Loans - Principal</option>
                          <option value="23">1310 - Receivable - Interest on Loans</option>
                          <option value="26">1610 - Non-current Asset</option>
                          <option value="40">1320 - Receivable - Fee and Commission on Loans</option>
                          <option value="41">1330 - Receivable - Penalty on Loans</option>
                          <option value="50">1340 - Receivable - Revenue on Borrower Saving Deposits</option>
                          <option value="52">1350 - Receivable - Revenue on Investor Deposits</option>
                          <option value="53">1510 - Current Assets</option>
                          <option value="56">1360 - Receivable - Non-operating Revenue</option>
                          <option value="29566">1011 - Operating Account</option>
                          <option disabled value>Liabilities</option>
                          <option value="22">2610 - Accumulated Loan Impairment</option>
                          <option value="27">2710 - Accumulated Depreciation and Amortization</option>
                          <option value="30">2020 - Payable - On Investor Deposits</option>
                          <option value="31">2010 - Payable - On Borrower Saving Deposits</option>
                          <option value="32">2110 - Current Liabilities</option>
                          <option value="34">2410 - Investor Deposits</option>
                          <option value="35">2310 - Borrower Saving Deposits</option>
                          <option value="54">2030 - Payable - On Merchant Borrowings</option>
                          <option value="58">2040 - Payable - Payroll Expenses</option>
                          <option value="59">2050 - Payable - Non-operating Expenses</option>
                          <option value="81">2060 - Payable - Miscellaneous Expenses</option>
                          <option value="18083">2810 - Income Tax Liability</option>
                          <option disabled value>Equity</option>
                          <option value="36">3010 - Branch Equity</option>
                          <option value="38">3110 - Retained Earnings (previous years)</option>
                          <option disabled value>Expenses</option>
                          <option value="2">5410 - Expenses on Investor Deposits</option>
                          <option value="7">5310 - Expenses on Borrower Saving Deposits</option>
                          <option value="9">5110 - Provision for Impairment - Loan Principal</option>
                          <option value="11">5130 - Depreciation and Amortization Expenses</option>
                          <option value="12">5230 - Exchange Rate Losses (Gains)</option>
                          <option value="13">5210 - Payroll Expenses</option>
                          <option value="17">5610 - Non-operating Expenses</option>
                          <option value="46">5120 - Default - Loan Principal</option>
                          <option value="61">5510 - Expense on Merchant Borrowings</option>
                          <option value="72">5111 - Provision for Impairment - Interest on Loans</option>
                          <option value="73">5112 - Provision for Impairment - Fees and Commission on Loans</option>
                          <option value="74">5113 - Provision for Impairment - Penalty on Loans</option>
                          <option value="78">5121 - Default - Interest on Loans</option>
                          <option value="79">5122 - Default - Fees and Commission on Loans</option>
                          <option value="80">5123 - Default - Penalty on Loans</option>
                          <option value="86">5150 - Loss (or Gain) on Asset Disposal</option>
                          <option value="97">5140 - Restructured - Loan Principal</option>
                          <option value="98">5141 - Restructured - Interest on Loans</option>
                          <option value="99">5142 - Restructured - Fees and Commission on Loans</option>
                          <option value="100">5143 - Restructured - Penalty on Loans</option>
                          <option value="18082">5710 - Income Tax Expense</option>
                          <option disabled value>Revenue</option>
                          <option value="1">4010 - Interest on Loans</option>
                          <option value="4">4020 - Fee and Commission on Loans</option>
                          <option value="5">4030 - Penalties on Loans</option>
                          <option value="16">4510 - Non-operating Revenue</option>
                          <option value="18">4610 - Subsidy</option>
                          <option value="48">4210 - Revenue from Borrower Saving Deposits</option>
                          <option value="51">4310 - Revenue from Investor Deposits</option>
                        </select></td>
                      <td contenteditable="true"></td>
                      <td contenteditable="true" class="debitamount"></td>
                      <td contenteditable="true" class="creditamount"></td>
                      <td style="width: 40px; text-align: center;">
                        <span class="table-remove fa fa-remove"></span>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div class="totalsum">
                <div style="width: 30%;">
                  <button type="button" id="table-add" class="btn btn-default">Add a new line</button>
                </div>
                <div style="width: 74%; margin-right: 40px;">
                  <table>
                    <tr>
                      <td>Subtotal</td>
                      <td id="debitsubtotal">0.00</td>
                      <td id="creditsubtotal">0.00</td>
                    </tr>
                    <tr style="border-bottom: 2px solid;">
                      <td>TOTAL</td>
                      <td id="debittotal">0.00</td>
                      <td id="credittotal">0.00</td>
                    </tr>
                    <tr class="border-none">
                      <td></td>
                      <td>Total is out by:</td>
                      <td id="outby">0.00</td>
                    </tr>
                  </table>
                </div>
              </div>
            </div>
            <div class="sub-body section5">
              <div style="width: 50%;">
                <input type="checkbox" id="vehicle4" value="1" name="journal_save_as_draft">
                <label for="vehicle4"> Save as draft?</label><br>
              </div>
              <div>
                <button type="submit" form="form1" name="submit" value="Submit" class="btn btn-success">Post</button>
                <button type="button" id="cancel" class="btn btn-info" onClick="parent.location='/accounting/dea/journal/manual_journal/view_manual_journal'">Cancel</button>
              </div>
            </div>
          </form>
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
<script src="/include/js/confirm_dialog1.js"></script>
<!-- <script src="/include/js/analytics_live.js"></script> -->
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
<script type="text/javascript" src="/include/js/manual_journal.js"></script>
<script type="text/javascript">
  $('#form').on('submit', function(e) {

    $('.submit-button').prop('disabled', true);
    $('.submit-button').html('<i class="fa fa-spinner fa-spin"></i> Please wait..');
    return true;
  });
</script>
<script>
  $(function() {
    //Initialize Select2 Elements
    $(".account_select").select2({
      placeholder: "Select a value"


    });

  });
</script>
<script>
  $(function() {
    $('.date_select').datepick({

      defaultDate: new Date(),
      showTrigger: '#calImg',
      yearRange: 'c-20:c+20',
      showTrigger: '#calImg',

      dateFormat: 'dd/mm/yyyy',
      minDate: '01/01/1980'
    });
  });
</script>
@endpush