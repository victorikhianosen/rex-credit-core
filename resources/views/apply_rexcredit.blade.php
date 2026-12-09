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

    .field-error {
      color: #dc3545;
      font-size: 0.85em;
      margin-top: 4px;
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
    <h1>Rex Credit Loan Application Form</h1>
  </header>
  <main>

    @if(isset($application) && $application)

    <div class="thank-you-card">
      <h1>✔</h1>
      <h2>Thank You {{$borrower->first_name}}!</h2>
      <p>Your submission has been received successfully. A credit officer will reach out to you via email.</p>
      <a href="/" class="btn btn-success btn-lg">Go to Home</a>
    </div>

    @else
    <form method="POST" action="/loan-applications-business" enctype="multipart/form-data">
      @csrf

      <!-- Personal Information -->
      <div class="card mb-3">
        <div class="card-header bg-primary text-white">Personal Information</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="title" class="form-label">Title (Optional)</label>
              <select class="form-select" id="title" name="title">
                <option value="">Select a Title</option>
                <option value="Mr" {{ old('title')=='Mr' ? 'selected' : '' }}>Mr</option>
                <option value="Mrs" {{ old('title')=='Mrs' ? 'selected' : '' }}>Mrs</option>
                <option value="Miss" {{ old('title')=='Miss' ? 'selected' : '' }}>Miss</option>
                <option value="Dr" {{ old('title')=='Dr' ? 'selected' : '' }}>Dr</option>
                <option value="Prof" {{ old('title')=='Prof' ? 'selected' : '' }}>Prof</option>
                <option value="Chief" {{ old('title')=='Chief' ? 'selected' : '' }}>Chief</option>
              </select>
            </div>
            <div class="col-md-6">
              <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
              <select class="form-select" id="gender" name="gender" required>
                <option value="">Select Gender</option>
                <option value="Male" {{ old('gender')=='Male' ? 'selected' : '' }}>Male</option>
                <option value="Female" {{ old('gender')=='Female' ? 'selected' : '' }}>Female</option>
              </select>
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-4">
              <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="first_name" name="first_name"
                value="{{ old('first_name') }}" placeholder="First Name" required>
            </div>
            <div class="col-md-4">
              <label for="middle_name" class="form-label">Middle Name (Optional)</label>
              <input type="text" class="form-control" id="middle_name" name="middle_name"
                value="{{ old('middle_name') }}" placeholder="Middle Name">
            </div>
            <div class="col-md-4">
              <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="last_name" name="last_name"
                value="{{ old('last_name') }}" placeholder="Last Name" required>
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-4">
              <label class="form-label">Date of Birth</label>
              <div class="d-flex gap-2">
                <input type="number" class="form-control" id="dob_day" name="dob_day"
                  value="{{ old('dob_day') }}" placeholder="Day" min="1" max="31" required>
                <input type="number" class="form-control" id="dob_month" name="dob_month"
                  value="{{ old('dob_month') }}" placeholder="Month" min="1" max="12" required>
                <input type="number" class="form-control" id="dob_year" name="dob_year"
                  value="{{ old('dob_year') }}" placeholder="Year" min="1900" max="2030" required>
              </div>
            </div>
            <div class="col-md-4">
              <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
              <input type="email" class="form-control" id="email" name="email"
                value="{{ old('email') }}" placeholder="Please enter a valid email address" required>
            </div>
            <div class="col-md-4">
              <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="phone" name="phone"
                value="{{ old('phone') }}" placeholder="E.g. 8123456789" required>
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-12">
              <label for="address" class="form-label">Address</label>
              <input type="text" class="form-control" id="address" name="address"
                value="{{ old('address') }}" placeholder="Include Street Name">
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-4">
              <label for="landmark" class="form-label">Landmark</label>
              <input type="text" class="form-control" id="landmark" name="landmark"
                value="{{ old('landmark') }}" placeholder="Landmark">
            </div>
            <div class="col-md-4">
              <label for="city" class="form-label">City <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="city" name="city"
                value="{{ old('city') }}" placeholder="City/Town" required>
            </div>
            <div class="col-md-4">
              <label for="state" class="form-label">State <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="state" name="state"
                value="{{ old('state') }}" placeholder="State" required>
            </div>
          </div>
        </div>
      </div>

      <!-- Next of Kin -->
      <div class="card mb-3">
        <div class="card-header bg-primary text-white">Next of Kin</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="nok_title" class="form-label">Title (Optional)</label>
              <select class="form-select" id="nok_title" name="nok_title">
                <option value="">Select a Title</option>
                <option value="Mr" {{ old('nok_title')=='Mr' ? 'selected' : '' }}>Mr</option>
                <option value="Mrs" {{ old('nok_title')=='Mrs' ? 'selected' : '' }}>Mrs</option>
                <option value="Miss" {{ old('nok_title')=='Miss' ? 'selected' : '' }}>Miss</option>
                <option value="Dr" {{ old('nok_title')=='Dr' ? 'selected' : '' }}>Dr</option>
                <option value="Prof" {{ old('nok_title')=='Prof' ? 'selected' : '' }}>Prof</option>
                <option value="Chief" {{ old('nok_title')=='Chief' ? 'selected' : '' }}>Chief</option>
              </select>
            </div>
            <div class="col-md-6">
              <label for="nok_first_name" class="form-label">First Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="nok_first_name" name="nok_first_name"
                value="{{ old('nok_first_name') }}" placeholder="First Name" required>
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-4">
              <label for="nok_middle_name" class="form-label">Middle Name (Optional)</label>
              <input type="text" class="form-control" id="nok_middle_name" name="nok_middle_name"
                value="{{ old('nok_middle_name') }}" placeholder="Middle Name">
            </div>
            <div class="col-md-4">
              <label for="nok_last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="nok_last_name" name="nok_last_name"
                value="{{ old('nok_last_name') }}" placeholder="Last Name/Surname" required>
            </div>
            <div class="col-md-4">
              <label for="nok_relationship" class="form-label">Relationship <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="nok_relationship" name="nok_relationship"
                value="{{ old('nok_relationship') }}" placeholder="Example: Brother, Wife, Parent" required>
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-4">
              <label for="nok_gender" class="form-label">Gender <span class="text-danger">*</span></label>
              <select class="form-select" id="nok_gender" name="nok_gender" required>
                <option value="">Select Gender</option>
                <option value="Male" {{ old('nok_gender')=='Male' ? 'selected' : '' }}>Male</option>
                <option value="Female" {{ old('nok_gender')=='Female' ? 'selected' : '' }}>Female</option>
              </select>
            </div>
            <div class="col-md-4">
              <label for="nok_phone" class="form-label">Phone Number</label>
              <input type="text" class="form-control" id="nok_phone" name="nok_phone"
                value="{{ old('nok_phone') }}" placeholder="E.g. 8123456789">
            </div>
            <div class="col-md-4">
              <label for="nok_email" class="form-label">Email</label>
              <input type="email" class="form-control" id="nok_email" name="nok_email"
                value="{{ old('nok_email') }}" placeholder="Please enter a valid email address">
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-4">
              <label for="nok_address" class="form-label">Address</label>
              <input type="text" class="form-control" id="nok_address" name="nok_address"
                value="{{ old('nok_address') }}" placeholder="Include Street Name">
            </div>
            <div class="col-md-4">
              <label for="nok_city" class="form-label">City</label>
              <input type="text" class="form-control" id="nok_city" name="nok_city"
                value="{{ old('nok_city') }}" placeholder="City/Town">
            </div>
            <div class="col-md-4">
              <label for="nok_state" class="form-label">State</label>
              <input type="text" class="form-control" id="nok_state" name="nok_state"
                value="{{ old('nok_state') }}" placeholder="State">
            </div>
          </div>
        </div>
      </div>

      <!-- Loan Information -->
      <div class="card mb-3">
        <div class="card-header bg-primary text-white">Loan Information</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="business_name" class="form-label">Business Name</label>
              <input type="text" class="form-control" id="business_name" name="business_name"
                value="{{ old('business_name') }}" placeholder="Company's Name">
            </div>
            <div class="col-md-6">
              <label for="rc_number" class="form-label">RC Number</label>
              <input type="text" class="form-control" id="rc_number" name="rc_number"
                value="{{ old('rc_number') }}" placeholder="RC1000000">
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-4">
              <label for="industry" class="form-label">Industry</label>
              <select class="form-select" id="industry" name="industry">
                <option value="">Select an Industry</option>
                <option value="Agriculture" {{ old('industry')=='Agriculture' ? 'selected' : '' }}>Agriculture</option>
                <option value="Trade" {{ old('industry')=='Trade' ? 'selected' : '' }}>Trade</option>
                <option value="Transport & Logistics" {{ old('industry')=='Transport & Logistics' ? 'selected' : '' }}>Transport & Logistics</option>
                <option value="Medical & Pharmaceutical" {{ old('industry')=='Medical & Pharmaceutical' ? 'selected' : '' }}>Medical & Pharmaceutical</option>
                <option value="Education & Academic" {{ old('industry')=='Education & Academic' ? 'selected' : '' }}>Education & Academic</option>
                <option value="Construction" {{ old('industry')=='Construction' ? 'selected' : '' }}>Construction</option>
                <option value="Export" {{ old('industry')=='Export' ? 'selected' : '' }}>Export</option>
                <option value="Real Estate" {{ old('industry')=='Real Estate' ? 'selected' : '' }}>Real Estate</option>
                <option value="Science & Technology" {{ old('industry')=='Science & Technology' ? 'selected' : '' }}>Science & Technology</option>
                <option value="Textile & Fashion" {{ old('industry')=='Textile & Fashion' ? 'selected' : '' }}>Textile & Fashion</option>
                <option value="Hospitality & Leisure" {{ old('industry')=='Hospitality & Leisure' ? 'selected' : '' }}>Hospitality & Leisure</option>
              </select>
            </div>
            <div class="col-md-4">
              <label for="position" class="form-label">Organization Position</label>
              <input type="text" class="form-control" id="position" name="position"
                value="{{ old('position') }}" placeholder="Example: CEO, MD, Supervisor">
            </div>
            <div class="col-md-4">
              <label for="loan_amount" class="form-label">Amount Requested</label>
              <input type="number" class="form-control" id="loan_amount" name="loan_amount"
                value="{{ old('loan_amount') }}" placeholder="Example: 30000000">
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-4">
              <label for="loan_amount_words" class="form-label">Amount in Words</label>
              <input type="text" class="form-control" id="loan_amount_words" name="loan_amount_words"
                value="{{ old('loan_amount_words') }}" placeholder="Example: Thirty Million Naira">
            </div>
            <div class="col-md-4">
              <label for="loan_duration" class="form-label">Duration of Loan (Months)</label>
              <input type="number" class="form-control" id="loan_duration" name="loan_duration"
                value="{{ old('loan_duration') }}" placeholder="Tenor (Months)">
            </div>
            <div class="col-md-4">
              <label for="loan_purpose" class="form-label">Loan Purpose</label>
              <input type="text" class="form-control" id="loan_purpose" name="loan_purpose"
                value="{{ old('loan_purpose') }}" placeholder="Why do you need this loan?">
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-6">
              <label for="referred_by" class="form-label">Referred By</label>
              <input type="text" class="form-control" id="referred_by" name="referred_by"
                value="{{ old('referred_by') }}" placeholder="E.g. John Doe or 'Online'">
            </div>
            <div class="col-md-6">
              <label for="referrer_phone" class="form-label">Referrer Phone Number</label>
              <input type="text" class="form-control" id="referrer_phone" name="referrer_phone"
                value="{{ old('referrer_phone') }}" placeholder="Example: 8012345678">
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-12">
              <label for="loan_address" class="form-label">Address</label>
              <input type="text" class="form-control" id="loan_address" name="loan_address"
                value="{{ old('loan_address') }}" placeholder="Include Street Name">
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-6">
              <label for="loan_city" class="form-label">City</label>
              <input type="text" class="form-control" id="loan_city" name="loan_city"
                value="{{ old('loan_city') }}" placeholder="City/Town">
            </div>
            <div class="col-md-6">
              <label for="loan_state" class="form-label">State</label>
              <input type="text" class="form-control" id="loan_state" name="loan_state"
                value="{{ old('loan_state') }}" placeholder="State">
            </div>
          </div>
        </div>
      </div>

      <!-- Bank Information -->
      <div class="card mb-3">
        <div class="card-header bg-primary text-white">Bank Information</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="account_name" class="form-label">Account Name</label>
              <input type="text" class="form-control" id="account_name" name="account_name"
                value="{{ old('account_name') }}" placeholder="E.g. John Doe">
            </div>
            <div class="col-md-6">
              <label for="bvn" class="form-label">BVN</label>
              <input type="text" class="form-control" id="bvn" name="bvn"
                value="{{ old('bvn') }}" placeholder="Bank Verification Number">
            </div>
          </div>

          <div class="row g-3 mt-2">
            <div class="col-md-6">
              <label for="bank_name" class="form-label">Bank Name</label>
              <input type="text" class="form-control" id="bank_name" name="bank_name"
                value="{{ old('bank_name') }}" placeholder="E.g. Citi Bank">
            </div>
            <div class="col-md-6">
              <label for="account_number" class="form-label">Bank Account Number</label>
              <input type="text" class="form-control" id="account_number" name="account_number"
                value="{{ old('account_number') }}" placeholder="Enter Bank Account Number">
            </div>
          </div>
        </div>
      </div>

      <!-- Document Uploads -->
      <div class="card mb-3">
        <div class="card-header bg-primary text-white">Document Uploads</div>
        <div class="card-body">
          <div class="mb-3">
            <label for="id_type" class="form-label">Select Valid ID Type</label>
            <select class="form-control" name="id_type">
              <option value="">Select</option>
              <option value="drivers_license" {{ old('id_type')=='drivers_license' ? 'selected' : '' }}>Drivers License</option>
              <option value="passport" {{ old('id_type')=='passport' ? 'selected' : '' }}>Passport</option>
              <option value="voter_card" {{ old('id_type')=='voter_card' ? 'selected' : '' }}>Voters Card</option>
              <option value="nin_slip" {{ old('id_type')=='nin_slip' ? 'selected' : '' }}>NIN Slip</option>
            </select>
            <small class="text-muted">Upload a Valid ID Card (Int'l Passport, Driver's Licence, etc)</small>
          </div>

          <div class="mb-3">
            <label for="upload_id" class="form-label">Upload Valid ID</label>
            <input class="form-control" type="file" id="upload_id" name="upload_id" accept=".jpg,.png,.pdf,.jpeg">
          </div>

          <div class="mb-3">
            <label for="upload_passport" class="form-label">Upload Passport Photo</label>
            <input class="form-control" type="file" id="upload_passport" name="upload_passport" accept=".jpg,.png,.jpeg">
          </div>

          <div class="mb-3">
            <label for="upload_bank_statement" class="form-label">Upload Bank Statement</label>
            <input class="form-control" type="file" id="upload_bank_statement" name="upload_bank_statement" accept=".pdf,.jpg,.png,.jpeg">
          </div>

          <div class="mb-3">
            <label for="upload_utility_bill" class="form-label">Upload Utility Bill</label>
            <input class="form-control" type="file" id="upload_utility_bill" name="upload_utility_bill" accept=".pdf,.jpg,.png,.jpeg">
          </div>

          <div class="mb-3">
            <label for="upload_cac" class="form-label">Upload CAC Certificate</label>
            <input class="form-control" type="file" id="upload_cac" name="upload_cac" accept=".pdf,.jpg,.png,.jpeg">
          </div>

          <div class="mb-3">
            <label class="form-label">Upload Other Relevant Documents</label>
            <div id="other-documents">
              <div class="row g-2 align-items-end other-doc-row">
                <div class="col-md-6">
                  <label class="form-label">Document Name</label>
                  <input class="form-control" type="text" name="upload_others_name[]" placeholder="e.g. Contract agreement">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Document File</label>
                  <input class="form-control" type="file" name="upload_others_file[]" accept=".pdf,.jpg,.png,.jpeg">
                </div>
              </div>
            </div>
            <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="add-other-document">+ Add another document</button>
            <small class="text-muted d-block mt-1">Contract agreement, invoices etc</small>
          </div>
        </div>
      </div>

      <!-- Submit Button -->
      <div class="d-grid mt-3">
        <button type="submit" class="btn btn-success btn-lg">Submit Application</button>
      </div>
    </form>

    @endif
  </main>

  <script>
    document.addEventListener("DOMContentLoaded", function() {
      const form = document.getElementById('loan-application-form'); // Assuming the form has an id
      const bvnInput = document.getElementById('bvn');
      const ninInput = document.getElementById('nin');
      const phoneInput = document.getElementById('phone_number');
      const accountInput = document.getElementById('bank_account_number');
      const addOtherDocBtn = document.getElementById('add-other-document');
      const otherDocuments = document.getElementById('other-documents');

      if (addOtherDocBtn && otherDocuments) {
        addOtherDocBtn.addEventListener('click', function() {
          const row = document.createElement('div');
          row.className = 'row g-2 align-items-end other-doc-row mt-2';
          row.innerHTML = `
            <div class="col-md-6">
              <label class="form-label">Document Name</label>
              <input class="form-control" type="text" name="upload_others_name[]" placeholder="e.g. Contract agreement">
            </div>
            <div class="col-md-6">
              <label class="form-label">Document File</label>
              <input class="form-control" type="file" name="upload_others_file[]" accept=".pdf,.jpg,.png,.jpeg">
            </div>
          `;
          otherDocuments.appendChild(row);
        });
      }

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
