
BANKONE PROCESS 
Find the loan product by name 
if product name is not found skip
Get the loan details, approval status from teh excel
Find teh loan account number
If loan account number is already existing, skip
Get the savings account by savings account number for the customer
If savings account number does not exist, skip
Get the loan officer or create one 
Assign loan officer to loan
Create the loan application 
then check loan approval status, if yes, approve the loan 
Then disburse the loan, then compute interest and repayment schedule


Compute the interest (amount * duration )
Flat Rate = Principal * Rate * duration 

100000 * ((4/100) * 12)




TELLER POSTING - Bulk transaction upload

//the validation code
validate amount is not empty
Add up all debits and credits 
confirm the date is current business date
confirm account no is NUBAN or GL Code and set acctype is GL or Savings
If GL, find the GL exist in chart of account
if NUBAN, find the savings account exist
amount is greater than zero
Get the GL account if its a GL or savings Account if Savings account exist or GL exist
check if savings account has account balance 
if its debit and available balance is lower, its insufficient balance
if GL not found, throw an an error
setup the post payload to post the transaction 


//The actual upload code
Use the filename of the uploaded file of the batch to identity a batch, upload the file to public folder
Use a cron job to loop over the records in the background and post the transactions
check for the same batchref and reject duplicate
check if amount is not empty for the row, and compute total credits, and total debits
check totalcredit == totaldebit, if totalcredit != totaldebit, don't post, update batch status to "incomplete records"
format the transaction date to what database accepts
if the account is 10 in length, then its customer account NUBAN, set accountType is A
if the account is 8 or less, then its a GL, set accountType is G
then find the customer savings account on savings table using account_number field, if exist
if savings account is not null, get the asset GL for savings accounts from chart_of_accounts by code 10010001
if AssetGL is not null, and totaldebit == totalcredit

Check if the current row is a Credit or Debit leg and also check is accountType is A or G 
check the accountype is A - customer account, check if customer has sufficient balance for debit
if insufficient balance, check if allow Overdraft for the account is enabled
if amount < balance and no allow overdraft,  return insufficent balance
make sure the following too:
check if a certian amount is not on hold in the custoemr balance
check if account is locked
check if to apply withdrawal fee or any charges
Log the savings transaction property
else debit the account

Check if the current row is a Credit or Debit leg and also check is accountType is A or G 
check the accountype is G - get the control savings GL
check the accountype is G - GL, find the GL using the code

Do exactly the same process for the Credit leg

then start posting transactions

Construct the Narration  trans_Code+ transaction type (credit or debit) + k + narrataion_substribg + transaction_date + account_number + amount_posted + batchNo

 
Ensure Confirm post does not exist, no duplicate post


if withdrawal or debit on savings account
check balance doesnt go into negative








//NEW LOANS
Read every row in excel
Get the loan Product by name
Get other details like disbursed date, savings account number, approved status, disbursed status, externalID, 
InternalAccountNumber on bankOne is used as Loan Account number on Mifos
Find loan by loanAccountNumber using externalID
if exist, don't reupload the loan again
if not exist, find the savings account numbers, 
if savings account number does not exist, error
if savings account no exist and loan prodiuct exist,
  check if the loan officer exist, if not create the staff
  find the customers using the savings account
  if loan has no loan officer, attach that staff created

  Create the loan application 



  //Loan Status 
  Loan status is based on due date of repayment, 
  Past due days = current date - past due date(last repayment date)
  Until customer default and repayment date is past, past due days = 0

  Performing - o past due days - 1% * Principal balance is the provision
  Pass and watch - 1-30 days - 5% * Prinicpal balance is the provision 
  Substandard - 31-60 days - 20% * Principal balance 
  Doubtful - 61 - 90 days - 50% * Principal balance
  Lost -  > 90 days - 100% * Prinicpal 

  Provisioning is needed after 90days

Accounts impoacted - Provision expense, Provision Liability 



SAVINGS ACCOUNTS



PRODUCT GL MAPPING



BULK LOAN CLOSURE



BULK REVERSAL TRANSACTION


