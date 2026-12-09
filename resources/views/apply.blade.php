<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>RexBank Loan Application Form</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

  <style>
    body {
      font-family: Arial, sans-serif;
      background-color: #f5f5f5;
      margin: 0;
      padding: 0;
    }

    header {
      background-color: #003366;
      color: #fff;
      padding: 10px 20px;
      text-align: center;
    }

    main {
      max-width: 900px;
      margin: 0px auto;
      background: #fff;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    form {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }

    label {
      font-weight: bold;
      padding-top: 20px;
    }

    input,
    select,
    textarea {
      width: 100%;
      padding: 5px 10px;
      border: 1px solid #ccc;
      border-radius: 4px;
      display: block;
      background: white;
      min-height: 36px;
    }


    /* input[type="file"] {
      border: none;
    } */

    fieldset {
      min-width: 0;
      padding-bottom: 50px;
    }

    button {
      padding: 10px 20px;
      background-color: #003366;
      color: #fff;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    }

    button:hover {
      background-color: #0055cc;
    }

    legend {
      color: white;
      background: #003366;
      border-radius: 6px;
      padding: 4px 10px;
    }

    .flex,
    .flex50 {
      display: flex;
      justify-content: space-between;
    }

    .flex input {
      width: 32%;
    }

    .flex50 input {
      width: 49%;
    }

    div#agreement {
      height: 220px;
      overflow-y: scroll;
      border: 1px solid #ccc;
      border-radius: 6px;
      padding: 20px;
    }

    .h1,
    h1 {
      font-size: 2rem;
    }

    @media only screen and (max-width: 768px) {
      body {
        background-color: lightgray;
      }

      .flex,
      .flex50 {
        display: block;
      }

      .flex input {
        width: 100%;
        margin: 10px 0px;
      }

      .flex50 input {
        width: 100%;
        margin: 10px 0px;
      }
    }
  </style>
</head>

<body>
  <header>
    <h1>RexBank Loan Application Form</h1>
  </header>
  <main>
    <div><a href="/borrowers/view_applications">Back to Admin</a> </div>
    <br>

    <form action="{{ isset($application) ? url('/loan-applications/' . $application->id) : url('/loan-applications') }}"
      method="POST" enctype="multipart/form-data">
      @csrf

      <!-- Flash Messages -->
      @if (session('success'))
      <div style="color: green; border: 1px solid green; padding: 10px; margin-bottom: 20px;">
        {{ session('success') }}
      </div>
      @endif

      @if (session('error'))
      <div style="color: red; border: 1px solid red; padding: 10px; margin-bottom: 20px;">
        {{ session('error') }}
      </div>
      @endif



      <fieldset>
        <legend>Personal Data</legend>
        <label for="first_name">Customer Name *</label>
        <div class="flex">
          <input type="text" id="first_name" name="first_name" placeholder="First Name"
            value="{{ old('first_name', $application->first_name ?? '') }}" required>
          <input type="text" id="middle_name" name="middle_name"
            value="{{ old('middle_name', $application->middle_name ?? '') }}" placeholder="Middle Name">
          <input type="text" id="last_name" name="last_name"
            value="{{ old('last_name', $application->last_name ?? '') }}" placeholder="Last Name" required>
        </div>

        <label for="dob">Date of Birth *</label>
        <input type="date" id="dob" name="dob"
          value="{{ old('dob', $application->dob ?? '') }}" required>

        <label for="phone">Phone *</label>
        <div class="flex50">
          <input type="tel" id="phone_number" name="phone"
            value="{{ old('phone', $application->phone ?? '') }}" placeholder="Active phone for IPPIS registration" required>
          <input type="tel" id="other_phone" name="other_phone"
            value="{{ old('other_phone', $application->other_phone ?? '') }}" placeholder="Alternative phone for IPPIS registration">
        </div>

        <label for="bvn">Means of Identification</label>
        <div class="flex50">
          <input type="text" id="bvn" name="bvn"
            value="{{ old('bvn', $application->bvn ?? '') }}" placeholder="Bank Verification Number (BVN) *" required>
          <input type="text" id="nin" name="nin"
            value="{{ old('nin', $application->nin ?? '') }}" placeholder="National Identification Number (NIN) *" required>
        </div>

        <label for="email">Email</label>
        <input type="email" id="email" name="email"
          value="{{ old('email', $application->email ?? '') }}">

        <label for="address">Home Address *</label>
        <textarea id="address" name="address" placeholder="Street Address" required>{{ old('address', $application->address ?? '') }}</textarea>

        <label for="state">State of Origin</label>
        <input type="text" id="state" name="state"
          value="{{ old('state', $application->state ?? '') }}" required>

        <label for="gender">Gender</label>
        <select id="gender" name="gender" required>
          <option value="male" {{ old('gender', $application->gender ?? '') == 'male' ? 'selected' : '' }}>Male</option>
          <option value="female" {{ old('gender', $application->gender ?? '') == 'female' ? 'selected' : '' }}>Female</option>
        </select>
      </fieldset>



      <fieldset>
        <legend>Next of Kin Details</legend>
        <label for="next_of_kin_name">Next of Kin Full Name</label>
        <input type="text" id="next_of_kin_name" name="next_of_kin_name"
          value="{{ old('next_of_kin_name', $application->next_of_kin_name ?? '') }}" required>

        <label for="next_of_kin_phone">Next of Kin Phone Number</label>
        <input type="text" id="next_of_kin_phone" name="next_of_kin_phone"
          value="{{ old('next_of_kin_phone', $application->next_of_kin_phone ?? '') }}" required>
        @error('next_of_kin_phone') <span style="color: red; font-size: 0.85em;">{{ $message }}</span> @enderror

        <label for="next_of_kin_relationship">Next of Kin Relationship*</label>
        <select id="next_of_kin_relationship" name="next_of_kin_relationship" required>
          @php
          $relationships = ['father', 'mother', 'spouse', 'brother', 'sister', 'son', 'daughter', 'uncle', 'aunt', 'cousin', 'friend', 'guardian'];
          @endphp
          @foreach ($relationships as $relation)
          <option value="{{ $relation }}" {{ old('next_of_kin_relationship', $application->next_of_kin_relationship ?? '') == $relation ? 'selected' : '' }}>
            {{ ucfirst($relation) }}
          </option>
          @endforeach
        </select>
      </fieldset>


      <fieldset>
        <legend>Employment Details</legend>
        <label for="employment_type">Employment Type *</label>
        <select id="employment-type" name="employment_type" required>
          @php
          $employment_types = [
          'FCTA' => 'Federal Capital Territory Administration',
          'Police' => 'Nigerian Police / Military',
          'Paramilitary' => 'Paramilitary',
          'MDAs' => 'Regular MDAs',
          'Private' => 'Private'
          ];
          @endphp
          @foreach ($employment_types as $key => $value)
          <option value="{{ $key }}" {{ old('employment_type', $application->employment_type ?? '') == $key ? 'selected' : '' }}>
            {{ $value }}
          </option>
          @endforeach
        </select>

        <label for="employer">Employer *</label>
        <!-- <input type="text" id="employer" name="employer"  placeholder="Ministries, Departments and Agencies" required> -->
        <select class="form-control employer" name="employer" id="employer" style="width: 100%;" value="{{ old('employer', $application->employer ?? '') }}" required>
          <option value="Nigeria Police Force">Nigeria Police Force</option>
          <option value="Nigeria Customs Service">Nigeria Customs Service</option>
          <option value="Nigeria Security and Civil Defence Corps">Nigeria Security and Civil Defence Corps</option>
          <option value="Nigeria Correctional Service">Nigeria Correctional Service</option>
          <option value="Federal Road Safety Corps">Federal Road Safety Corps</option>
          <option value="Universities">Universities</option>
          <option value="Federal Fire Service">Federal Fire Service</option>
          <option value="Ministries, Departments and Parastatals (MDAs)">Ministries, Departments and Parastatals (MDAs)</option>
          <option value="Federal Capital Territory Administration (FCTA)">Federal Capital Territory Administration (FCTA)</option>
          <option value="Xpress Loan">Xpress Loan</option>
          <option value="SME Loan">SME Loan</option>
          <option value="Staff Loan">Staff Loan</option>
        </select>

        <label for="employer">Command *</label>
        <input type="text" id="Command" name="command" value="{{ old('command', $application->command ?? '') }}" placeholder="" required>

        <label for="ippis">IPPIS Number *</label>
        <input type="text" id="ippis" name="ippis" value="{{ old('ippis', $application->ippis ?? '') }}" required>

        <label for="employment_date">Date of Employment *</label>
        <input type="date" id="employment_date" name="employment_date" value="{{ old('employment_date', $application->employment_date ?? '') }}" required>

        <label for="grade_level">Grade Level *</label>
        <input type="text" id="grade_level" name="grade_level" value="{{ old('grade_level', $application->grade_level ?? '') }}" required>

        <label for="net_pay">Last Month Net Pay (NGN) *</label>
        <input type="text" class="numeral" id="net_pay" name="net_pay" value="{{ old('net_pay', $application->net_pay ?? '') }}" required>
      </fieldset>

      <fieldset>
        <legend>Customer Salary Account</legend>
        <label for="bank_name">Bank Name</label>
        <input type="text" id="bank_name" name="bank_name" value="{{ old('bank_name', $application->bank_name ?? '') }}" required>

        <label for="account_number">Bank Account Number</label>
        <input type="text" id="account_number" name="account_number" value="{{ old('account_number', $application->account_number ?? '') }}" required>

        <label for="account_name">Account Name</label>
        <input type="text" id="account_name" name="account_name" value="{{ old('account_name', $application->account_name ?? '') }}" required>
      </fieldset>

      <fieldset>
        <legend>Loan Details</legend>
        <label for="customer-status">Is this a Top-Up or New Loan? *</label>
        <select id="customer-status" name="customer_status" required>
          <option value="Yes" {{ old('customer_status', $application->customer_status ?? '') == 'Yes' ? 'selected' : '' }}>
            Yes, customer has a running loan that should close
          </option>
          <option value="No" {{ old('customer_status', $application->customer_status ?? '') == 'No' ? 'selected' : '' }}>
            No, it's a brand new loan
          </option>
        </select>

        <label for="tenor">Tenor *</label>
        <input type="number" id="tenor" name="tenor" placeholder="Number of months (max 24)" value="{{ old('tenor', $application->tenor ?? '') }}" required>
        @error('tenor') <span style="color: red; font-size: 0.85em;">{{ $message }}</span> @enderror

        <div id="new-loan" style="display: none;">
          <label for="loan_amount_new">Loan Amount Requested (NGN) *</label>
          <input type="text" class="numeral" id="loan_amount_new" name="loan_amount_new" value="{{ old('loan_amount_new', $application->loan_amount ?? '') }}">

          <label for="purpose">Purpose of the Loan</label>
          <select id="purpose" name="purpose">
            <option value="Education" {{ old('purpose', $application->purpose ?? '') == 'Education' ? 'selected' : '' }}>Education</option>
            <option value="Feeding" {{ old('purpose', $application->purpose ?? '') == 'Feeding' ? 'selected' : '' }}>Feeding, Family</option>
            <option value="Healthcare" {{ old('purpose', $application->purpose ?? '') == 'Healthcare' ? 'selected' : '' }}>Healthcare</option>
            <option value="Housing" {{ old('purpose', $application->purpose ?? '') == 'Housing' ? 'selected' : '' }}>Housing/Accommodation</option>
            <option value="Other" {{ old('purpose', $application->purpose ?? '') == 'Other' ? 'selected' : '' }}>Other</option>
          </select>
        </div>


        <div id="top-up" style="display: none;">
          <label for="loan_amount_topup">New Loan Amount (NGN) *</label>
          <input type="text" class="numeral" id="loan_amount_topup" name="loan_amount_topup" value="{{ old('loan_amount_topup', $application->loan_amount ?? '') }}">

          @if(auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name == 'Credit Manager' || auth()->user() && auth()->user()->staff && auth()->user()->staff->role && auth()->user()->staff->role->role_name =='Credit Department')
          <label for="pay_off">Payoff Balance (NGN) (To be provided by Credit Officer)</label>
          <input type="text" class="numeral" id="pay_off" name="pay_off" value="">
          @else
          <label for="pay_off">Payoff Balance (NGN) (To be provided by Credit Officer)</label>
          <input type="text" class="numeral" id="pay_off" readonly value="{{ old('pay_off', $application->pay_off ?? '') }}">
          @endif

          <label for="withdrawal">Withdrawal Amount (NGN) *</label>
          <input type="text" class="numeral" id="withdrawal" name="withdrawal" value="">
        </div>
      </fieldset>

      <script>
        document.addEventListener('DOMContentLoaded', function() {
          const statusSelect = document.getElementById('customer-status');
          const newLoanDiv = document.getElementById('new-loan');
          const topUpDiv = document.getElementById('top-up');

          const loanAmountNew = document.getElementById('loan_amount_new');
          const loanAmountTopup = document.getElementById('loan_amount_topup');
          const payOffInput = document.getElementById('pay_off');
          const withdrawalInput = document.getElementById('withdrawal');

          function toggleSections() {
            if (statusSelect.value === 'Yes') {
              topUpDiv.style.display = 'block';
              newLoanDiv.style.display = 'none';

              loanAmountNew.required = false;
              loanAmountTopup.required = true;
              payOffInput.required = true;
              withdrawalInput.required = true;
            } else {
              topUpDiv.style.display = 'none';
              newLoanDiv.style.display = 'block';

              loanAmountNew.required = true;
              loanAmountTopup.required = false;
              payOffInput.required = false;
              withdrawalInput.required = false;
            }
          }

          function parseCurrency(value) {
            return parseFloat(value.replace(/,/g, '').trim()) || 0;
          }

          function updateWithdrawal() {
            const loanAmount = parseCurrency(loanAmountTopup.value);
            const payOff = parseCurrency(payOffInput.value);
            const withdrawal = loanAmount - payOff;

            if (!isNaN(withdrawal)) {
              withdrawalInput.value = withdrawal.toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
              });
            }
          }

          // Initial setup
          toggleSections();
          updateWithdrawal();

          // Event listeners
          statusSelect.addEventListener('change', toggleSections);
          loanAmountTopup.addEventListener('input', updateWithdrawal);
          payOffInput.addEventListener('input', updateWithdrawal);
        });
      </script>



      <fieldset>
        <legend>Attachments</legend>
        <label for="photo">Passport Photograph *
          @if($application && $application->photo)
          <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($application->photo) }}" target="_blank">View Existing Photo</a>
          @endif
        </label>
        <input type="file" id="photo" name="photo" accept="image/*,.pdf" {{ isset($application) ? '' : 'required' }}>


        <label for="id_card">Official Identification Card *
          @if( $application && $application->id_card)
          <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($application->id_card) }}" target="_blank">View Existing ID</a>
          @endif
        </label>
        <input type="file" id="id_card" name="id_card" accept="image/*,.pdf" {{ isset($application) ? '' : 'required' }}>

        <label for="payslip">Last Month Payslip
          @if($application && $application->payslip)
          <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($application->payslip) }}" target="_blank">View Existing Payslip</a>
          @endif
        </label>
        <input type="file" id="payslip" name="payslip" accept="image/*,.pdf">

        <label for="bank_statement">Bank Statement / Other Documents
          @if($application && $application->bank_statement)
          <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($application->bank_statement) }}" target="_blank">View Existing Bank statement</a>
          @endif
        </label>
        <input type="file" id="bank_statement" name="bank_statement" accept="image/*,.pdf">

        <label for="loan_form">Customer Loan Form *
          @if($application && $application->loan_form)
          <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($application->loan_form) }}" target="_blank">View Existing loan form</a>
          @endif
        </label>
        <input type="file" id="loan_form" name="loan_form" accept="image/*,.pdf" {{ isset($application) ? '' : 'required' }}>

        <label for="other_files">Other Files

          @if($application && $application->other_files)
          @php
          $otherFiles = json_decode($application->other_files, true); // Decode JSON string to array
          @endphp

          @if(is_array($otherFiles) && count($otherFiles) > 0)
          <ul>
            @foreach($otherFiles as $file)
            <li>
              <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($file) }}" target="_blank">View File {{ $loop->iteration }}</a>
            </li>
            @endforeach
          </ul>
          @else
          <a href="{{ app(\App\Services\FileUploadService::class)->displayUrl($application->other_files) }}" target="_blank">View Existing other_files</a>
          @endif
          @endif
        </label>
        <input type="file" id="other_files" name="other_files[]" multiple accept="image/*,.pdf">
      </fieldset>

      <fieldset>
        <legend>Other Information</legend>

        <!-- /  <label for="account-officer-code">Loan Officer*</label> -->
        <!-- <select id="account-officer-code" name="account_officer_code" required>
            @if(count($loan_officers) > 0)
            @foreach($loan_officers as $loan_officer)
              <option value="{{$loan_officer->first_name.' '.$loan_officer->last_name}}" {{ old('account_officer_code') == $loan_officer['id'] ? 'selected' : '' }}>{{ $loan_officer['displayName'] }}</option>
            @endforeach
            @endif
        </select>
     -->

        <label for="loan-product">Loan Product</label>

        <select id="account-officer-code" name="loan_product" required>
          @if(count($loan_products) > 0)
          @foreach($loan_products as $loan_product)
          <option value="{{$loan_product->id}}" {{ old('loan_product') == $loan_product->id ? 'selected' : '' }}>{{ $loan_product->loan_product_name}}</option>
          @endforeach
          @endif
        </select>

        <label for="feedback">Loan Officer's Comment</label>
        <textarea id="feedback" name="feedback">{{ old('feedback') }}</textarea>

        <!-- <label for="agreement">Loan Agreement *</label> -->
        <!-- <div id="agreement">

          <p>LOAN AGREEMENT</p>

          <p>1.1. Rex Microfinance Bank agrees to make available to the Borrower the loan amount shown overleaf on the terms and conditions set out in this agreement</p>

          <p>1.2 The details of the loan areas shown on the schedule over leaf. </p>
          <p>1.3 TheLoanamount shall be made available by direct payment into borrower's account with Rex Microfinance Bank.</p>

          <p>Interest: Rex Microfinance Bank will charge interest on the loan amountat the rate of 4% monthly for the period of the loan. If the borrower fails to pay any amount which he/she owes, Rex Microfinance Bank in terms of this agreement on the due of such repayment, entitled to charge interest on the amount the borrower has not paid at the same rate as soldin this clause.</p>



          <p>Payment:</p>

          <p>3.1 The Borrower must repay the loan as shown over leaf.</p>

          <p>3.2 The Borrower agrees that Rex Microfinance Bank shall have the rights to deduct the monthly installments in full as set out inthe overleaf directly from the Borrowers salary asa deduction from his or her employers payroll.</p>

          <p>3.3 Monthly repayment is deemed to have been paid upon Rex Microfinance Bank receipt of remittance from borrower or the borrowers employer.</p>

          <p>3.4 In the event that the borrower or borrower's employer fails to remit monthly repayment, borrower shall be expected to pay monthly installment directly to Rex Microfinance Bank.</p>

          <p>3.5 The Borrower hereby gives Rex Microfinance the right to deduct monies owing to it from any unpaid wages or any other remuneration credits payable to the Borrower if the Borrower leaves the service of his/her employer for any reason before the total amount repayable under this agreement has been paid.</p>

          <p>3.6 Rex Microfinance Bank can use the money paid by the Borrower to pay first legal and other costs, the interest and then the actual loan amount.</p>

          <p>3.7. Penalty charge may be applied on pre-liquidated loan at 5% Plus the accrued interest for the period irrespective of the loan tenor.</p>

          <p>3.8 In the event of the Borrower's death or permanent disability, the Borrower will be liable for the repayment of any outstanding amount/tenor. his/her terminal benefit/ gratuity or any other disclosed or undisclosed entitlement from his employer.</p>

          <p>Costs and Charge: The Borrower agree that, if Rex Microfinance Bank has to use lawyers, Debt Recovery Agents and/or other consultants because the borrower has not carried out any part of this agreement, the Borrower will pay to Rex Microfinance Bank all the cost incurred by Rex Microfinance Bank.</p>

          <p>Breach:</p>

          <p>5.1. In the event of any failure by the Borrower to pay any amount which he/she is owing of this agreement in full and on the date he orshe has to, or anyother breach by the Borrower of the terms of this agreement; then the full balance due under this agreement, together with any penalty interest and-all other charges and expenses owing to Rex Microfinance Bank by the Borrower shall become immediately dueand payable to Rex Micfofinance Bank who shall be entitled to terminate this agreement and claim and /or recover from the Borrower any damages /loses, it may have suffered as a consequence.</p>

          <p>5.2 Penalty interest charged shall not exceed the maximum allowable rate in terms of the notice on overdue amount in case of default by the Borrower or his/her employer.</p>

          <p>5.3. Theamountowed by the Borrower to Rex Microfinance Bank at any time may be shown by a certificate in which Rex Microfinance Bank officer has worked out and stated that amount owed. An officer of Rex Microfinance Bank must sign the certificate. The Certificate will be proof of the amount owed to Rex Microfinance Bank by the Borrower and will be used in any legal proceedings and will be accepted by the Court on its own as correct unless the Borrower proves that it is wrong.</p>

          <p>Other Obligation: I hereby declare that I do not have any pending loan obligation to any other financial institution; and undertake that, under no condition shall I obtain any payroll deductible loan without the written consent of Rex Microfinance Bank for the duration of this loan.</p>

          <p>General:</p>

          <p>7.1 This agreement is the whole agreement between Rex Microfinance Bank and the Borrower. It cannot be changed unless the changeis put into writting and signed by both Rex Microfinance Bank and Borrower</p>

          <p>7.2 The Borrower agrees that for the period of this agreement, he or she will not close his or her specified bank account.</p>

          <p>7.3. Rex Microfinance Bank will give to any Borrower requesting a statement setting out all deductions from his/her salary, the outstanding balance and any amount payable in arrears.</p>

          <p>7.4 The Borrower authorizes Rex Microfinance Bank to access any information available to his or her application, and also gives Rex Microfinance Bank permission to register details of the conduct of the Borrower's account with any credit bureau, and the Borrower walves any claims he or she may have against Rex Microfinance Bank in respect of such disclosure.</p>

          <p>7.5 Disbursementis subject to the availability of fund as well as CBN Regulations.</p>

          <p>I confirm that I have read, understood and agreed to the above terms and conditions. I also authorize my employer to deduct monthly installment as per the agreement shown over leaf from any salary until the loan has been fully paid and to recover any outstanding installment against my terminal dues in the event of termination of employment before the loan is fully recovered.</p>

        </div> -->

      </fieldset>


      <!-- <fieldset>
        <legend>Attestation</legend>
        <p>I confirm that the information given in this form is true, complete and accurate.</p>
        <p>I confirm that I have read and understood Rex Microfinance Bank Limited ("the Bank” or “Rex ”) Terms and Conditions Governing the Operations of Loan Account and agree to abide and be bound by these terms and conditions.</p>
        <p>I agree that Rex may vary, alter and amend any terms and conditions in its sole discretion. Copies of all terms and conditions mentioned above are available at our office or at <a href="https://rexmfbank.com" target="_blank">https://rexmfbank.com</a>.</p>
        <p>I understand that my submission of this application and acceptance of this application by Rex Microfinance Bank Limited shall in no way be construed as approval of my application and that the Bank reserves the right not to approve this application without giving any reasons whatsoever.</p>
        <p>I also consent to the use of my email for official communications and marketing from the bank.</p>
        <p><strong>THIS APPLICATION FORM IS FOR A BANK LOAN AND NOT FOR A COVID-19 RELIEF FUND!!!</strong></p>

        <label for="signature">Signature *</label>
        <input type="text" id="signature" name="agreement" placeholder="Type your fullname as signature" required>
      </fieldset> -->


      <button type="submit">Submit Application</button>
    </form>

  </main>

  <script>
    document.addEventListener("DOMContentLoaded", function() {
      const form = document.getElementById('loan-application-form'); // Assuming the form has an id
      const bvnInput = document.getElementById('bvn');
      const ninInput = document.getElementById('nin');
      const phoneInput = document.getElementById('phone_number');
      const accountInput = document.getElementById('bank_account_number');

      // Validate BVN (9-11 digits, only numbers)
      bvnInput.addEventListener('input', function() {
        let value = bvnInput.value.replace(/\D/g, ''); // Remove non-digit characters
        if (value.length <= 11) {
          bvnInput.setCustomValidity('');
        } else {
          bvnInput.setCustomValidity(''); // Remove previous error messages
          toastr.error('BVN must be a number between 9 and 11 digits.');
        }
        bvnInput.value = value;
      });

      // Validate NIN (9-11 digits, only numbers)
      ninInput.addEventListener('input', function() {
        let value = ninInput.value.replace(/\D/g, ''); // Remove non-digit characters
        if (value.length <= 11) {
          ninInput.setCustomValidity('');
        } else {
          ninInput.setCustomValidity(''); // Remove previous error messages
          toastr.error('NIN must be a number between 9 and 11 digits.');
        }
        ninInput.value = value;
      });

      // Validate Phone Number (Only numbers and specific length)
      phoneInput.addEventListener('input', function() {
        let value = phoneInput.value.replace(/\D/g, ''); // Remove non-digit characters
        // Phone number should be 10-15 digits (adjustable to your country's format)
        if (value.length <= 15) {
          phoneInput.setCustomValidity('');
        } else {
          phoneInput.setCustomValidity(''); // Remove previous error messages
          toastr.error('Phone number must be between 10 and 15 digits.');
        }
        phoneInput.value = value;
      });

      // Validate Bank Account Number (Only numbers)
      accountInput.addEventListener('input', function() {
        let value = accountInput.value.replace(/\D/g, ''); // Remove non-digit characters
        if (value.length <= 10) { // Adjust if needed based on your bank's requirement
          accountInput.setCustomValidity('');
        } else {
          accountInput.setCustomValidity(''); // Remove previous error messages
          toastr.error('Bank account number must only contain numbers.');
        }
        accountInput.value = value;
      });

      // Prevent form submission if invalid
      form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
          event.preventDefault(); // Prevent form submission if validation fails
          toastr.error('Please fill out the form correctly.');
        }
      });
    });
  </script>


  <script src="http://code.jquery.com/jquery-1.9.1.min.js"></script>

  <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.0.1/css/toastr.css" rel="stylesheet" />

  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.0.1/js/toastr.js"></script>

  <script>
    toastr.options = {
      "closeButton": false,
      "debug": false,
      "newestOnTop": false,
      "progressBar": false,
      "positionClass": "toast-bottom-right",
    }
  </script>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/cleave.js/1.6.0/cleave.min.js"></script>
  <script>
    $('.numeral').toArray().forEach(function(field) {
      new Cleave(field, {
        numeral: true,
        numeralDecimalMark: '.',
        delimiter: ','
      })
    });
  </script>

  <style>
    #loader {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      background: rgba(0, 0, 0, 0.7);
      padding: 20px;
      border-radius: 5px;
      color: white;
      font-size: 16px;
      text-align: center;
    }

    .spinner {
      width: 40px;
      height: 40px;
      border: 5px solid rgba(255, 255, 255, 0.3);
      border-top: 5px solid #ffffff;
      border-radius: 50%;
      animation: spin 1s linear infinite;
      margin-bottom: 10px;
    }

    @keyframes spin {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }
  </style>

  <div id="loader" style="display: none;">
    <div class="spinner"></div>
    <p>Processing...</p>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", function() {
      const forms = document.querySelectorAll("form"); // Select all forms
      const loader = document.getElementById("loader");

      forms.forEach(form => {
        form.addEventListener("submit", function(event) {
          const submitBtn = form.querySelector("button[type='submit']");
          if (submitBtn) {
            submitBtn.disabled = true; // Disable the submit button
          }
          loader.style.display = "flex"; // Show loader
        });
      });
    });
  </script>

</body>

</html>
