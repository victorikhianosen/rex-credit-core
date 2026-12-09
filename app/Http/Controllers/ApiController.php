<?php

namespace App\Http\Controllers;

use App\Models\Borrower;
use App\Models\CustomFieldValue;
use App\Models\SavingsProduct;
use App\Models\Savings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Services\PaystackService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class ApiController extends Controller
{





    public function runQueueOnce()
    {
        try {
            // Run Laravel queue worker once
            Artisan::call('queue:work', [
                '--once' => true,
                '--stop-when-empty' => true,
                '--timeout' => 300,
                '--tries' => 5,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Queue worker executed successfully',
                'output' => Artisan::output(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }



    //create customer function to receive borrowers data and insert and call paystack to create a customer
    public function customer(Request $request)
    {


        if ($request->isMethod('post')) {

            $curl = curl_init();

            curl_setopt_array($curl, array(
                CURLOPT_URL => 'https://api.paystack.co/transfer',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
            "source": "balance",
            "reason": "My food",
            "amount":5000,
            "recipient": "RCP_ncms7csv0phdive"
            }',
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . config('services.paystack.secret_key'),
                ),
            ));

            $response = curl_exec($curl);

            curl_close($curl);
            return $response;
            // dd($response);




            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'phone' => 'required|regex:/^0\d{10}$/',
                'unique_number' => 'nullable|string|max:15',
            ], [
                'phone.regex' => 'Must be exactly 11 digits and start with 0.',
            ]);
            // If validation fails, return a JSON response with errors
            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            DB::beginTransaction();

            // $existingBorrower = Borrower::when($request->unique_number, function ($query) use ($request) {
            //     $query->where('unique_number', $request->unique_number);
            // }, function ($query) use ($request) {
            //     $query->where('first_name', $request->first_name)
            //         ->where('last_name', $request->last_name)
            //         ->where('email', $request->email);
            // })->first();
            // dd($existingBorrower);

            // if ($existingBorrower) {
            //     //json resonse with error message
            //     DB::rollBack();
            //     return response()->json([
            //         'status' => 'error',
            //         'message' => 'A borrower with the same details already exists.',
            //     ], 409);

            // }

            dd(auth()->user());


            $post = new Borrower();
            $post->first_name = $request->first_name ?? '';
            $post->last_name = $request->last_name ?? '';
            $post->business_name = $request->business_name ?? '';
            $post->unique_number = $request->unique_number;
            $post->gender = $request->gender ?? null;
            $post->title = $request->title ?? '';
            $post->phone = $request->phone ?? '';
            $post->email =  $request->email ?? '';
            $post->dob = ($request->borrower_dob) ?? '';
            $post->address = $request->borrower_address ?? '';
            $post->city = $request->borrower_city ?? '';
            $post->state = $request->borrower_province ?? '';
            $post->zipcode = $request->borrower_zipcode ?? '';
            $post->working_status = $request->borrower_working_status ?? '';
            $post->credit_score = $request->borrower_credit_score ?? '';
            $post->description = $request->borrower_description ?? '';
            $post->photo = $request->borrower_photo ?? '';
            $post->loan_officer_id = $request->loan_officer;

            //Get the current  user and active branch

            $post->branch_id = auth()->user->branch_id;
            $post->company_id = auth()->user->company_id;

            $post->save();

            //update or save borrower custom fields
            if ($request->has('custom_fields')) {
                foreach ($request->custom_fields as $fieldId => $value) {
                    CustomFieldValue::updateOrInsert(
                        ['borrower_id' => $post->id, 'custom_fields_id' => $fieldId],
                        ['value' => $value]
                    );
                }
            }

            //call paystack API to create a customer
            // Assuming you have a PaystackService to handle Paystack API calls
            $paystackService = new PaystackService();
            $paystackCustomer = $paystackService->createCustomer([
                'email' => $post->email,
                'first_name' => $post->first_name,
                'last_name' => $post->last_name,
                'phone' => $post->phone,
                'metadata' => [
                    'borrower_id' => $post->id,
                    'company_id' => $post->company_id,
                    'branch_id' => $post->branch_id,
                ],
            ]);
            Log::info('Paystack customer created successfully', ['data' => $paystackCustomer]);
            // Save $paystackCustomer['customer_code'] or other details as needed
            $post->unique_number = $paystackCustomer['customer_code'] ?? null;
            $post->save();

            //retur
            DB::commit();
            return response()->json([
                'status' => 'success',
                'message' => 'Customer created successfully',
                'data' => $post,
            ], 201);

            // if ($post) {

            //     $savingsProduct = SavingsProduct::find($request->savings_product_id);
            //     if ($savingsProduct) {
            //         //create a savings account automatically
            //         $savings = new Savings();
            //         $savings->borrower_id = $post->id;
            //         $savings->savings_product_id = $request->savings_product_id ?? 1;


            //         $paystackService = new PaystackService();

            //         try {
            //             $dva = $paystackService->createDedicatedVirtualAccount([
            //                 'customer' => $post->unique_number,
            //                 'preferred_bank' => 'wema-bank'
            //             ]);

            //             Log::info('DVA created successfully', ['data' => $dva]);

            //         } catch (\Exception $e) {
            //             // return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
            //         }

            //         $account_number = $dva['account_number'] ?? $post->phone; // Fallback if account number is not returned
            //         $savings->account_name = $dva['account_name'] ?? $post->first_name . ' ' . $post->last_name;
            //         $savings->account_number = $account_number;
            //         $savings->bank_name = "wema-bank";

            //         $savings->branch_id = auth()->user()->branch_id;
            //         $savings->company_id = auth()->user()->company_id;
            //         $savings->savings_description = 'Automatically created savings account for ' . $post->first_name . ' ' . $post->last_name;
            //         $savings->minimum_balance_for_interest = $savingsProduct->minimum_balance_for_interest_rate;
            //         $savings->interest_rate_per_annum = $savingsProduct->interest_rate_per_annum;
            //         $savings->minimum_balance_for_withdrawal = $savingsProduct->minimum_balance_for_withdrawal;
            //         $savings->interest_posting_frequency = $savingsProduct->interest_posting_frequency;
            //         $savings->save();
            //     }

            //     //commit
            //     DB::commit();

            //    // Return a success response
            //     return response()->json([
            //         'status' => 'success',
            //         'message' => 'Borrower created successfully',
            //         'data' => $post,
            //     ], 201);
            // } else {
            //     // Rollback the transaction if saving the borrower fails
            //     DB::rollBack();
            //     return response()->json(['status' => 'error', 'message' => 'Failed to create borrower'], 500);
            // }
        }


        // If the request is GET, return a form or some other response
        return response()->json(['status' => 'error', 'message' => 'Invalid request method'], 405);
    }
}
