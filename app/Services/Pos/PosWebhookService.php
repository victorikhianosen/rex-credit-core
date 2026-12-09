<?php

namespace App\Services\Pos;

use App\Models\Terminal;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PosWebhookService
{
    public function notifyTransactionSuccess(string $serialNo, array $payload, ?int $companyId = null): bool
    {
        $terminalQuery = Terminal::query()->where('serial_no', $serialNo);
        if ($companyId !== null) {
            $terminalQuery->where('company_id', $companyId);
        }
        $terminal = $terminalQuery->first();

        if (!$terminal || empty($terminal->webhook_url)) {
            Log::warning('POS webhook skipped: terminal webhook_url missing', [
                'serial_no' => $serialNo,
                'company_id' => $companyId,
            ]);
            return false;
        }

        try {
            // $response = Http::timeout(10)->post($terminal->webhook_url, $payload);

            $curl = curl_init();
            
            curl_setopt_array($curl, array(
              CURLOPT_URL => $terminal->webhook_url,
              CURLOPT_RETURNTRANSFER => true,
              CURLOPT_ENCODING => '',
              CURLOPT_MAXREDIRS => 10,
              CURLOPT_TIMEOUT => 0,
              CURLOPT_FOLLOWLOCATION => true,
              CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
              CURLOPT_CUSTOMREQUEST => 'POST',
              CURLOPT_POSTFIELDS => json_encode($payload),
              CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
              ),
            ));
            
            $response = curl_exec($curl);
            
            curl_close($curl);
           
                Log::warning('POS webhook response', [
                    'serial_no' => $serialNo,
                    'company_id' => $companyId,
                    'status' => $response,
                ]);

                return false;
            
        } catch (\Throwable $e) {
            Log::warning('POS webhook exception', [
                'serial_no' => $serialNo,
                'company_id' => $companyId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }

        return true;
    }
}
