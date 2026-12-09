<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\CardMandate;
use App\Models\DirectDebitMandate;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DirectDebitController extends Controller
{
    use ApiResponse;
    /**
     * Step 1: Initialize Direct Debit Mandate
     */
    public function initiateMandate(Request $request)
    {
        $request->validate([
            'account_number' => 'required|string',
            'bank_code'     => 'required|string',
            'callback_url'  => 'nullable|url'
        ]);

        $borrower = auth()->guard('borrower')->user();
        if (!$borrower) {
            return $this->error('Customer account not found!');
        } 

        //check for email
        // dd($borrower->phone);

        $payload = [
            "channel" => "direct_debit",
            "email"   => $borrower->email ?? 'test@gmail.com',
            "phone" => $borrower->phone,
            "callback_url" => $request->callback_url ?? url('/direct-debit/callback'),
            "account" => [
                "number"    => $request->account_number,
                "bank_code" => $request->bank_code,
            ],
            // optional - you can make these dynamic
            "address" => [
                "state"  => $borrower->state ?? 'Lagos',
                "city"   => $borrower->city ?? "Akoka",
                "street" => $borrower->address ?? "17 Beckley Avenue"
            ]
        ];

        $response = Http::withToken(config('services.paystack.secret_key'))
            ->post("https://api.paystack.co/customer/authorization/initialize", $payload);

        if ($response->failed()) {
            return $this->error($response->json('message') ?? 'Unable to initialize mandate', 400);
        }

        $data = $response->json('data');

        // Save mandate
        DirectDebitMandate::create([
            'borrower_id'    => $borrower->id,
            'email'          => $borrower->email,
            'account_number' => $request->account_number,
            'bank_code'      => $request->bank_code,
            'reference'      => $data['reference'],
            'status'         => 'pending',
            'payload'        => $data,
        ]);

        return $this->success([
                "authorization_url" => $response->json('data.redirect_url'),
                "reference"         => $response->json('data.reference')
        ], 200);
    }

    /**
     * Step 2: Handle Paystack Webhooks
     */
    public function handleWebhook(Request $request)
    {
        $payload = $request->all();
     
        Log::info('Direct Debit Webhook received:', $payload);

        $event = $payload['event'] ?? null;
        $reference = $payload['data']['reference'] ?? null;

        if ($reference) {
            $mandate = DirectDebitMandate::where('reference', $reference)->first();
            if ($mandate) {
                if ($event === 'direct_debit.authorization.created') {
                    $mandate->update([
                        'status'  => 'created',
                        'payload' => $payload['data']
                    ]);
                    return $this->success(['status' => 'created'], 200);
                }

                if ($event === 'direct_debit.authorization.active') {
                    $mandate->update([
                        'status'  => 'active',
                        'payload' => $payload['data']
                    ]);
                    return $this->success(['status' => 'active'], 200);
                }
            }
        }

        return $this->success(['status' => 'unknown'], 200);
    }


    /**
     * Step 3: Verify Mandate Status manually
     */
    public function verifyMandate($reference)
    {
        $url = "https://api.paystack.co/customer/authorization/verify/{$reference}";
        $response = Http::withToken(config('services.paystack.secret_key'))->get($url);

        if ($response->failed()) {
            return $this->error($response->json('message') ?? 'Unable to verify mandate', 400);
        }

        $data = $response->json('data');

        // update mandate record
        DirectDebitMandate::where('reference', $reference)->update([
            'status'  => $data['status'] ?? 'unknown',
            'payload' => $data,
        ]);

        return response()->json([
            "status" => "success",
            "data"   => $data
        ], 200);
    }




    public function initiateCardMandate(Request $request)
    {
       
        $borrower = auth()->guard('borrower')->user();

        if (!$borrower) {
            return $this->error('Customer account not found!');
        }

        $payload = [
            "email" => $borrower->email,
            "amount" => 50 * 100, // e.g. ₦100 or token amount for verification
            "callback_url" => $request->callback_url ?? url('/card/callback'),
            "channels" => ["card"],
        ];

        $response = Http::withToken(config('services.paystack.secret_key'))
            ->post("https://api.paystack.co/transaction/initialize", $payload);

        if ($response->failed()) {
            return $this->error($response->json('message') ?? 'Unable to initialize card linking'
            , 400);
        }

        $data = $response->json('data');

        // Save initial record
        CardMandate::create([
            'borrower_id' => $borrower->id,
            'email' => $borrower->email,
            'reference' => $data['reference'],
            'status' => 'pending',
            'payload' => $data,
        ]);

        return $this->success([
                "authorization_url" => $data['authorization_url'],
                "reference"         => $data['reference']
            ]
        );
    }


    public function verifyCardMandate(Request $request, $reference=null)
    {

        $reference = $reference ?? $request->query('reference');

        if (!$reference) {
            return $this->error("No transaction reference supplied"
            , 400);
        }


        $url = "https://api.paystack.co/transaction/verify/{$reference}";

        $response = Http::withToken(config('services.paystack.secret_key'))->get($url);

        if ($response->failed()) {
            return $this->error($response->json('message') ?? 'Unable to verify card mandate'
            , 400);
        }

        $data = $response->json('data');

        if (isset($data['status']) && $data['status'] === 'success') {
            $authorization = $data['authorization'];

            // update card record
            CardMandate::where('reference', $reference)->update([
                'authorization_code' => $authorization['authorization_code'],
                'card_type' => $authorization['card_type'],
                'last4' => $authorization['last4'],
                'bank' => $authorization['bank'],
                'status' => 'active',
                'payload' => $data,
            ]);
        }

        return $this->success($data, 200);
    }


    public function chargeCard(Request $request)
    {
        $request->validate([
            'authorization_code' => 'required|string',
            'amount' => 'required|integer', // in kobo
        ]);

        $borrower = auth()->guard('borrower')->user();

        if (!$borrower) {
            return $this->error('Customer account not found!');
        }

        $payload = [
            "authorization_code" => $request->authorization_code,
            "email" => $borrower->email,
            "amount" => $request->amount * 100,
        ];

        $response = Http::withToken(config('services.paystack.secret_key'))
            ->post("https://api.paystack.co/transaction/charge_authorization", $payload);

        if ($response->failed()) {
            return response()->json([
                "status" => "error",
                "message" => $response->json('message') ?? 'Unable to charge card'
            ], 400);
        }

        return response()->json([
            "status" => "success",
            "data"   => $response->json('data')
        ]);
    }


    public function callback(){
        return response()->json([
            "status" => "success",
            "message"   =>  "redirection from Paystack"
        ]);
    }



    public function getAccessCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'amount' => 'required|numeric|min:1', // amount in Naira
            'channel' => 'required|string|in:bank,card', // must be 'bank' or 'card'
        ]);

        //

        $payload = [
            'email' => $request->email,
            'amount' => $request->amount * 100, // Convert to kobo
            'channels' => [$request->channel], // pass as array
            'callback_url' => url('/direct-debit/callback'),
        ];

        $response = \Illuminate\Support\Facades\Http::withToken(config('services.paystack.secret_key'))
            ->post('https://api.paystack.co/transaction/initialize', $payload);

        if ($response->failed()) {
            return $this->error($response->json('message') ?? 'Unable to initialize transaction', 400);
        }

        $data = $response->json('data');

        return $this->success([
            'access_code' => $data['access_code'] ?? null,
            'reference' => $data['reference'] ?? null,
            'authorization_url' => $data['authorization_url'] ?? null,
        ]);
    }




}
