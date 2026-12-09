@extends('layouts.web-user')

@section('content')
<div class="main" id="main11">
  <header>
    <h3>
      <span><i class="fa-solid fa-arrow-left"></i></span> &nbsp;Back
    </h3>
    <h3>Step <span>1/3</span></h3>
  </header>
  <section class="replacemain">
    <aside class="sectionLeft">
      <h4>Personal Details</h4>
    </aside>

    <section class="sectionRight">
      <!-- form element -->
      <form class="firstPage" action="">
        <!-- first article -->
        <article class="articleCommon">

          <section class="commonSect firstPageTwenty">
            <h5>BVN Number</h5>
            <div class="inputHolder commonInputL">
              <input type="number" placeholder="Enter Bvn..." />
            </div>
          </section>

          <section class="commonSect firstPageFirst">
            <h5>Title</h5>
            <div class="inputHolder commonInputL">
              <select name="nameTitle" id="nameTitle">
                <option class="option" value="sampleSelect">
                  Select...
                </option>
                <option value="mr">Mr.</option>
                <option value="mrs">Mrs.</option>
                <option value="ms">Ms.</option>
                <option value="miss">Miss</option>
                <option value="others">Others</option>
              </select>
            </div>
          </section>

          <section class="firstPageSecond">
            <div class="divWithin">
              <h5>
                Surname<sup><i class="fa-solid fa-asterisk"></i></sup>
              </h5>
              <div class="commonInputSS">
                <input type="text" placeholder="Surname..." required name="" />
              </div>
            </div>

            <div class="divWithin">
              <h5>
                First Name<sup><i class="fa-solid fa-asterisk"></i></sup>
              </h5>
              <div class="commonInputSS">
                <input type="text" placeholder="First name..." required name="" />
              </div>
            </div>
          </section>

          <section class="commonSect firstPageThird">
            <h5>Middle Name</h5>
            <div class="inputHolder commonInputS">
              <input type="text" placeholder="Middle name..." />
            </div>
          </section>

          <section class="commonSect firstPageFourth">
            <h5>Home Address</h5>
            <div class="inputHolder commonInputL">
              <input type="text" placeholder="Address..." />
            </div>
          </section>

          <section class="commonSect firstPageFifth">
            <h5>Phone Number</h5>
            <div class="inputHolder commonInputL">
              <figure>
                <img class="imgblock" src="assets/icons8-nigeria-flag-48.png" alt="Logo" width="48" height="16" />
              </figure>
              <span><i id="flagIcon" class="fa-solid fa-angle-down"></i></span>
              <label id="Lleftborder" for="inputTel">+234</label>
              <input id="inputTel" type="tel" placeholder="8026276487" />
            </div>
          </section>

          <section class="commonSect firstPageSixth">
            <h5>Email Address</h5>
            <div class="inputHolder commonInputL">
              <input type="email" placeholder="Email..." />
            </div>
          </section>

          <section class="firstPageSeventh">
            <div class="divWithin">
              <h5>State of Origin</h5>
              <div class="commonInputSS">
                <select name="stateOfOrigin" id="stateOfOrigin">
                  <option value="sampleSelect">Select...</option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                </select>
              </div>
            </div>

            <div class="divWithin">
              <h5>LGA</h5>
              <div class="inputHolder commonInputSS">
                <select name="nameTitle" id="nameTitle">
                  <option class="option" value="sampleSelect">
                    Select...
                  </option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                  <option value=""></option>
                </select>
              </div>
            </div>
          </section>

          <section class="commonSect firstPageEight">
            <h5>Date of Birth</h5>
            <div class="dob commonInputL">
              <input type="date" placeholder="Enter DoB..." />
            </div>
          </section>

          <section class="firstPageNine">
            <div class="divWithin">
              <h5>Marital Status</h5>
              <div class="commonInputSS">
                <select name="mStatus" id="mStatus">
                  <option value="sampleSelect">Select...</option>
                  <option value="single">Single</option>
                  <option value="engaged">Engaged</option>
                  <option value="married">Married</option>
                  <option value="divorced">Divorced</option>
                  <option value="widow">Widow</option>
                  <option value="widower">Widower</option>
                  <option value="others">Others</option>
                </select>
              </div>
            </div>

            <div class="divWithin">
              <h5>Number of Children {Conditional}</h5>
              <div class="commonInputSS">
                <select name="noOfChildren" id="noOfChildren">
                  <option value="sampleSelect">Select...</option>
                  <option value="one">One</option>
                  <option value="two">Two</option>
                  <option value="three">Three</option>
                  <option value="four">Four</option>
                  <option value="five">Five</option>
                  <option value="bet6and10">Six ~ Ten</option>
                  <option value="elevenAbove">Eleven and above</option>
                </select>
              </div>
            </div>
          </section>

          <section class="firstPageTen">
            <div class="divWithin">
              <h5>
                Date of Employment<sup><i class="fa-solid fa-asterisk"></i></sup>
              </h5>
              <div class="commonInputSS">
                <input type="date" placeholder="Enter date..." required name="" />
              </div>
            </div>

            <div class="divWithin">
              <h5>
                Grade Level<sup><i class="fa-solid fa-asterisk"></i></sup>
              </h5>
              <div class="commonInputSS">
                <input type="text" placeholder="Enter level..." required name="" />
              </div>
            </div>
          </section>

          <section class="commonSect firstPageELeven">
            <h5>
              Monthly Net Pay<sup><i class="fa-solid fa-asterisk"></i></sup>
            </h5>
            <div class="inputHolder commonInputL">
              <figure>
                <img class="imgblock" src="assets/icons8-nigeria-flag-48.png" alt="Logo" width="48" height="16" />
              </figure>
              <label id="Lleftborder" for="netPay">NGN</label>
              <input id="netPay" type="number" placeholder="0.00" />
            </div>
          </section>
        </article>

        <article class="articleIdDoc">
          <h4>Identification Document</h4>
        </article>

        <article class="articleCommon">
          <section class="commonSect firstPageTwelve">
            <h5>ID Type</h5>
            <div class="inputHolder commonInputL">
              <select name="idType" id="idType">
                <option class="option" value="sampleSelect">
                  Select...
                </option>
                <option value="intPass">International Passport</option>
                <option value="driverS">Drivers License</option>
                <option value="ninCard">NIN Slip/Card</option>
                <option value="voterS">Voters Card</option>
                <option value="others">Others</option>
              </select>
            </div>
          </section>

          <section class="commonSect firstPageThirteen">
            <h5>ID Number</h5>
            <div class="inputHolder commonInputL">
              <input type="text" placeholder="Enter ID number" />
            </div>
          </section>

          <section class="firstPageFourteen">
            <div class="divWithin">
              <h5>Issue Date</h5>
              <div class="commonInputSS">
                <input type="date" placeholder="Enter date..." required name="" />
              </div>
            </div>
            <div class="divWithin">
              <h5>Expiring Date</h5>
              <div class="commonInputSS">
                <input type="date" placeholder="Enter date..." required name="" />
              </div>
            </div>
          </section>

          <section class="commonSect firstPageFifteen">
            <h5>Upload a Valid ID</h5>
            <div class="dragNdrop commonInputL" id="idUploads" onclick="idUpload()">
              <p>click here or drag file to upload ID</p>
            </div>
          </section>
        </article>

        <article class="articlePhoneNo">
          <h4>Phone Number</h4>
        </article>

        <!-- Next of Kin most esp -->

        <article class="articleCommon">
          <section class="firstPageSixteen">
            <div class="divWithin">
              <h5>
                Surname<sup><i class="fa-solid fa-asterisk"></i></sup>
              </h5>
              <div class="commonInputSS">
                <input type="text" placeholder="Surname..." required name="" />
              </div>
            </div>

            <div class="divWithin">
              <h5>
                First Name<sup><i class="fa-solid fa-asterisk"></i></sup>
              </h5>
              <div class="commonInputSS">
                <input type="text" placeholder="First name..." required name="" />
              </div>
            </div>
          </section>

          <section class="commonSect firstPageSeventeen">
            <h5>Middle Name</h5>
            <div class="inputHolder commonInputS">
              <input type="text" placeholder="Middle name..." />
            </div>
          </section>

          <section class="commonSect firstPageEighteen">
            <h5>Relationship to Next of Kin</h5>
            <div class="inputHolder commonInputL">
              <input type="text" placeholder="State relationship" />
            </div>
          </section>

          <section class="commonSect firstPageNineteen">
            <h5>Phone Number</h5>
            <div class="inputHolder commonInputL">
              <figure>
                <img class="imgblock" src="assets/icons8-nigeria-flag-48.png" alt="Logo" width="48" height="16" />
              </figure>
              <span><i id="flagIcon" class="fa-solid fa-angle-down"></i></span>
              <label id="Lleftborder" for="inputTel">+234</label>
              <input id="inputTel" type="tel" placeholder="8026276487" />
            </div>
          </section>



          <!-- <section class="commonSect firstPageTwent1">
            <h5>IPPIS Number</h5>
            <div title="Integrated Personnel and Payroll Information System Number" class="inputHolder commonInputL">
              <input type="number" placeholder="Enter IPPS number..." />
            </div>
          </section> -->
        </article>

        <article class="submitbutt">
          <button class="submet" type="submit" onclick="nextPage()">
            Continue
          </button>
        </article>
      </form>
    </section>
  </section>
</div>

<div class="main2" id="main22">
  <header>
    <h3 onclick="goBack()" style="cursor: pointer">
      <span><i class="fa-solid fa-arrow-left"></i></span> &nbsp; Back
    </h3>
    <h3>Step <span>2/3</span></h3>
  </header>
  <section class="replacemain">
    <aside class="sectionLeft">
      <h4>Loan Details</h4>
    </aside>

    <section class="sectionRight">
      <!-- form element -->
      <form class="firstPage" action="">
        <!-- first article -->
        <article class="articleCommon">
          <section class="radiobutt">
            <h5>Loan Type</h5>
            <article class="displayShortOne">
              <div class="shortOne">
                <input type="radio" name="loantype" id="loantype" />
                <p><span class="white-space">Top Up</span></p>
              </div>

              <div class="shortOne">
                <input type="radio" name="loantype" id="loantype2" />
                <p><span class="white-space">New</span></p>
              </div>
            </article>
          </section>

          <section class="commonSect firstPageFirst">
            <h5>
              Purpose of Loan<sup><i class="fa-solid fa-asterisk"></i></sup>
            </h5>
            <div class="inputHolder commonInputL">
              <input type="text" placeholder="Answer..." required />
            </div>
          </section>

          <section class="commonSect firstPageELeven">
            <h5>
              Loan Amount<sup><i class="fa-solid fa-asterisk"></i></sup>
            </h5>
            <div class="inputHolder commonInputL">
              <figure>
                <img class="imgblock" src="assets/icons8-nigeria-flag-48.png" alt="Logo" width="48" height="20" />
              </figure>
              <label for="loanAmount">NGN</label>
              <input class="Lleftborder" id="loanAmount" type="number" placeholder="0.00" />
            </div>
          </section>

          <section class="commonSect firstPageFourth">
            <h5>
              Amount in Words<sup><i class="fa-solid fa-asterisk"></i></sup>
            </h5>
            <div class="inputHolder commonInputL">
              <input type="text" placeholder="Answer..." required />
            </div>
          </section>

          <section class="commonSect firstPageFourth">
            <h5>
              Loan Tenure{Length of time before loan is due}<sup><i class="fa-solid fa-asterisk"></i></sup>
            </h5>
            <div class="inputHolder commonInputL">
              <input type="text" placeholder="Answer..." required />
            </div>
          </section>

          <!-- <section class="checkboxesRepayment">
                <h5>
                  Repayment Source<sup
                    ><i class="fa-solid fa-asterisk"></i
                  ></sup>
                </h5>

                <div class="flexCheckBoxes">
                  <div class="eachCheck">
                    <div>
                      <input id="repayCheck" type="checkbox" />
                    </div>
                    <p><span class="white-space">Salary Source</span></p>
                  </div>

                  <div class="eachCheck">
                    <div>
                      <input id="repayCheck" type="checkbox" />
                    </div>
                    <p>Transfer</p>
                  </div>

                  <div class="eachCheck">
                    <div>
                      <input id="repayCheck" type="checkbox" />
                    </div>
                    <p><span class="white-space">Cash Deposit</span></p>
                  </div>
                </div>
              </section> -->

          <section class="commonSect firstPageELeven">
            <h5>
              Monthly Installment<sup><i class="fa-solid fa-asterisk"></i></sup>
            </h5>
            <div class="inputHolder commonInputL">
              <figure>
                <img class="imgblock" src="assets/icons8-nigeria-flag-48.png" alt="Logo" width="48" height="20" />
              </figure>
              <label for="loanAmount">NGN</label>
              <input class="Lleftborder" id="loanAmount" type="number" placeholder="0.00" />
            </div>
          </section>

          <!-- <section class="commonSect firstPageSixth">
                <h5>Date of Commencement</h5>
                <div class="inputHolder commonInputL">
                  <input type="Date" placeholder="Answer..." />
                </div>
              </section> -->

          <section class="commonSect firstPageTwenty">
            <h5>Salary Account Number</h5>
            <div class="inputHolder commonInputL">
              <input type="number" placeholder="Answer..." />
            </div>
          </section>

          <section class="commonSect firstPageSixth">
            <h5>Bank</h5>
            <div class="inputHolder commonInputL">
              <input type="text" placeholder="Bank name..." />
            </div>
          </section>

          <!-- <section class="commonSect firstPageSixth">
                <h5>Branch</h5>
                <div class="inputHolder commonInputL">
                  <input type="text" placeholder="Answer..." />
                </div>
              </section> -->

          <section class="commonSect firstPageTwenty">
            <h5>Account to be Credited</h5>
            <div class="inputHolder commonInputL">
              <input type="number" placeholder="Answer..." />
            </div>
          </section>

          <section class="commonSect firstPageSixth">
            <h5>Bank</h5>
            <div class="inputHolder commonInputL">
              <input type="text" placeholder="Bank name..." />
            </div>
          </section>

          <!-- <section class="commonSect firstPageSixth">
                <h5>Branch</h5>
                <div class="inputHolder commonInputL">
                  <input type="text" placeholder="Answer..." />
                </div>
              </section> -->
        </article>

        <article class="articleCommon">
          <section class="firstPageThirteen">
            <input type="checkbox" />
            <p>
              I agree to make a transfer or cash deposit to REX MFB Account
              incase there is a missed deduction from my salary source.
            </p>
          </section>

          <!-- <section class="firstPageFifteen">
                <p>
                  Account No: <span><b>0785340607</b></span>
                </p>
                <p>
                  Bank: <span><b>Acess Bank</b></span>
                </p>
                <p>
                  Account Name: <span><b>REX MICRO-FINANCE BANK</b></span>
                </p>
              </section> -->

          <section class="firstPageTwent1">
            <h5 style="padding-bottom: 4px">Loan Agreement</h5>
            <div title="Please upload a signed copy of Loan Agreement" class="inputHolder commonInputL">
              <input type="file" placeholder="Sign here..." />
            </div>
          </section>

          <section class="firstPageTwent1">
            <h5 style="padding-bottom: 4px">Passport Photograph</h5>
            <div title="Please upload passport photograph" class="inputHolder commonInputL">
              <input type="file" placeholder="Sign here..." />
            </div>
          </section>

          <section class="pageTwoTwent1">
            <h5 style="padding-bottom: 4px">Signature</h5>
            <div title="Please upload a picture of your signature" class="inputHolder commonInputL">
              <input type="file" placeholder="Sign here..." />
            </div>
          </section>
        </article>

        <article class="submitbutt">
          <button class="submeet" type="submit" onclick="nextPage()">
            Continue
          </button>
        </article>
      </form>
    </section>
  </section>
</div>

<div class="main3" id="main33">
  <header>
    <h3 onclick="goBack()" style="cursor: pointer">
      <span><i class="fa-solid fa-arrow-left"></i></span> &nbsp; Back
    </h3>
    <h3>Step <span>3/3</span></h3>
  </header>
  <section class="replacemain">
    <aside class="sectionLeft">
      <h4>Employer's Details</h4>
    </aside>

    <section class="sectionRight">
      <!-- form element -->
      <form class="firstPage" action="">
        <!-- first article -->
        <article class="articleCommon">
          <!-- <section class="declareWorkP">
                <p>
                  ---------------------------- FIXME 
                  We hereby confirm that <span>Mr/Mrs/Dr/Miss</span> whose
                  particulars appear on this form is a permanent and confirmed
                  staff of:
                </p>
              </section> -->

          <section class="commonSect firstPageFirst">
            <h5>Name of Employer</h5>
            <div class="inputHolder commonInputL">
              <input type="text" placeholder="Answer..." required name="" />
            </div>
          </section>

          <section class="commonSect firstPageFirst">
            <h5>Address of Employer</h5>
            <div class="inputHolder commonInputL">
              <input type="text" placeholder="Answer..." required name="" />
            </div>
          </section>

          <!-- <section class="commonSect firstPageFirst">
                <h5>Name of Signatory</h5>
                <div class="inputHolder commonInputL">
                  <input type="text" placeholder="Answer..." required name="" />
                </div>
              </section>

              <section class="commonSect firstPageFirst">
                <h5>Designation</h5>
                <div class="inputHolder commonInputL">
                  <input type="text" placeholder="Answer..." required name="" />
                </div>
              </section> -->

          <!-- <section class="firstPageTwent1">
                <h5 style="padding-bottom: 4px">Signature</h5>
                <div class="inputHolder commonInputL">
                  <input type="number" placeholder="Sign here..." />
                </div>
              </section>

              <section class="firstPageThirteen">
                <input type="checkbox" />
                <p>
                  I hereby declare that I do not have any pending loan
                  obligation to any other financial institution and undertake
                  that under no condition shall obtain any payroll deductible
                  loan without the written consent of REX MICROFINANCE BANK LTD
                  for the duration of this loan.
                </p>
              </section> -->
        </article>

        <article class="articleCommon pBlue">
          <p>
            Please Do Not Pay Any Cash to Any Staff of REX Microfinance Bank
            Limited.
          </p>
        </article>

        <article class="submitbutt">
          <button class="submeeet" onclick="nextPage()" type="submit"></button>
        </article>
      </form>
    </section>
  </section>
</div>
@endsection