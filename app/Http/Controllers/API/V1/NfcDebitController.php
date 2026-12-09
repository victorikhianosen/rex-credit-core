<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\NfcDebitRequest;
use App\Models\NfcCard;
use App\Models\PosTransaction;
use App\Services\Nfc\DebitService;
use App\Services\Nfc\NfcAuthService;
use App\Services\Nfc\NfcPayloadParser;
use App\Services\Nfc\NfcReplayGuard;
use App\Services\Nfc\TimeParser;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class NfcDebitController extends Controller
{
    public function debit(
        NfcDebitRequest $request,
        NfcPayloadParser $parser,
        NfcAuthService $auth,
        NfcReplayGuard $replayGuard,
        DebitService $debitService,
        TimeParser $timeParser
    ) {
        
        Log::info('NFCDebitContrller called here: ',json_encode($request->all()));

        $correlationId = (string) Str::uuid();
        $payload = $request->validated();
        $payload['correlation_id'] = $correlationId;
        unset($payload['pin']);
        

        Log::info('NFC debit request received', [
            'correlation_id' => $correlationId,
            'terminal_id' => $request->input('terminal_id'),
            'rrn' => $request->input('rrn'),
            'stan' => $request->input('stan'),
        ]);

       
        $rateKey = sprintf('nfc:%s:%s', $request->input('terminal_id'), hash('sha256', $request->input('card_payload')));
        if (RateLimiter::tooManyAttempts($rateKey, (int) config('nfc.rate_limit_max', 10))) {
            return $this->response('98', 'Rate limited', $request);
        }
        RateLimiter::hit($rateKey, (int) config('nfc.rate_limit_decay', 10));
        
        //remove this line
        return $this->response('000', 'Success', $request, "2222", "22000"); 

        try {
            
            $timeParser->parse($request->input('datetime'));
            dd($request->input('datetime'));
            $parsed = $parser->parse($request->input('card_payload'));
            dd($parsed['card_id']);
            $card = NfcCard::where('card_id', $parsed['card_id'])->first();
            if (!$card) {
                return $this->response('96', 'Card not found', $request);
            }

            $auth->assertCardActive($card);
            $auth->verifyPin($card, $request->input('pin'), (int) $request->input('amount'));

            $existing = PosTransaction::where('terminal_id', $request->input('terminal_id'))
                ->where('rrn', $request->input('rrn'))
                ->where('stan', $request->input('stan'))
                ->first();

            if ($existing) {
                return response()->json($existing->response_payload ?? $this->responsePayload($existing, $request));
            }

            try {
                $posTransaction = PosTransaction::create([
                    'terminal_id' => $request->input('terminal_id'),
                    'rrn' => $request->input('rrn'),
                    'stan' => $request->input('stan'),
                    'customer_id' => $card->customer_id,
                    'card_id' => $card->card_id,
                    'amount' => (int) $request->input('amount'),
                    'status_code' => 'PENDING',
                    'message' => 'Processing',
                    'correlation_id' => $correlationId,
                    'request_payload' => $payload,
                ]);
            } catch (QueryException $exception) {
                $existing = PosTransaction::where('terminal_id', $request->input('terminal_id'))
                    ->where('rrn', $request->input('rrn'))
                    ->where('stan', $request->input('stan'))
                    ->first();

                if ($existing) {
                    return response()->json($existing->response_payload ?? $this->responsePayload($existing, $request));
                }

                throw $exception;
            }

            return $this->processWithReplayGuard(
                $request,
                $replayGuard,
                $debitService,
                $card,
                $correlationId,
                $posTransaction
            );
        } catch (ValidationException $exception) {
            return $this->response('96', 'Validation failed', $request, null, $exception->errors());
        } catch (\RuntimeException $exception) {
            $code = $exception->getMessage() === 'Invalid PIN' || $exception->getMessage() === 'PIN required'
                ? '55'
                : ($exception->getMessage() === 'Insufficient balance' ? '51' : '96');

            return $this->response($code, $exception->getMessage(), $request);
        } catch (\Throwable $exception) {
            Log::error('NFC debit error', [
                'correlation_id' => $correlationId,
                'error' => $exception->getMessage(),
            ]);

            return $this->response('96', 'System error', $request);
        }
    }

    private function processWithReplayGuard(
        NfcDebitRequest $request,
        NfcReplayGuard $replayGuard,
        DebitService $debitService,
        NfcCard $card,
        string $correlationId,
        PosTransaction $posTransaction
    ) {
        return \DB::transaction(function () use ($request, $replayGuard, $debitService, $card, $correlationId, $posTransaction) {
            $state = $replayGuard->lockForCard($card->card_id);

            try {
                $replayGuard->assertNotReplay($state, $request->input('rrn'), $request->input('stan'));
            } catch (\RuntimeException $exception) {
                $response = $this->response('98', 'Replay detected', $request);
                $this->updatePosTransaction($posTransaction, $response);
                return $response;
            }

            try {
                $result = $debitService->debit(
                    $card->customer_id,
                    (int) $request->input('amount'),
                    $request->input('rrn')
                );
            } catch (\RuntimeException $exception) {
                $code = $exception->getMessage() === 'Insufficient balance' ? '51' : '96';
                $response = $this->response($code, $exception->getMessage(), $request);
                $this->updatePosTransaction($posTransaction, $response);
                return $response;
            }

            $replayGuard->updateState($state, $request->input('rrn'), $request->input('stan'));

            $response = $this->response('00', 'Success', $request, $posTransaction->id, $result['balance']);
            $this->updatePosTransaction($posTransaction, $response, $result['ledger_transaction_id']);

            return $response;
        });
    }

    private function updatePosTransaction(PosTransaction $posTransaction, $response, ?int $ledgerTransactionId = null): void
    {
        $data = $response->getData(true);
        $posTransaction->status_code = $data['statusCode'] ?? '96';
        $posTransaction->message = $data['message'] ?? 'Error';
        $posTransaction->balance = $data['balance'] ?? null;
        $posTransaction->ledger_transaction_id = $ledgerTransactionId;
        $posTransaction->response_payload = $data;
        $posTransaction->save();
    }

    private function response(string $code, string $message, NfcDebitRequest $request, ?int $txnId = null, $balance = null, $errors = null)
    {
        $body = [
            'statusCode' => $code,
            'message' => $message,
            'rrn' => $request->input('rrn'),
            'stan' => $request->input('stan'),
            'txnId' => $txnId,
        ];

        if ($balance !== null) {
            $body['balance'] = $balance;
        }

        if ($errors) {
            $body['errors'] = $errors;
        }

        return response()->json($body);
    }

    private function responsePayload(PosTransaction $transaction, NfcDebitRequest $request): array
    {
        $payload = [
            'statusCode' => $transaction->status_code,
            'message' => $transaction->message,
            'rrn' => $transaction->rrn,
            'stan' => $transaction->stan,
            'txnId' => $transaction->id,
        ];

        if ($transaction->balance !== null) {
            $payload['balance'] = $transaction->balance;
        }

        return $payload;
    }
}
