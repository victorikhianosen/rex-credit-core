<?php

namespace App\Jobs;

use App\Models\Borrower;
use App\Services\Pos\PosWebhookService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessPosInvoiceNotificationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function handle(): void
    {
        $companyId = (int) ($this->data['company_id'] ?? 0);
        $serialNo = (string) ($this->data['serial_no'] ?? '');
        $webhookPayload = is_array($this->data['webhook_payload'] ?? null) ? $this->data['webhook_payload'] : [];
        $borrowerId = $this->data['borrower_id'] ?? null;

        if ($serialNo !== '' && !empty($webhookPayload)) {
            try {
                \Log::warning('POS webhook sent', [
                    'serial_no' => $serialNo,
                    'company_id' => $companyId,
                    'payload'=> $webhookPayload
                ]);
                app(PosWebhookService::class)->notifyTransactionSuccess($serialNo, $webhookPayload, $companyId);
            } catch (\Throwable $e) {
                \Log::warning('POS webhook notification job failed.', [
                    'serial_no' => $serialNo,
                    'company_id' => $companyId,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        if (empty($borrowerId)) {
            return;
        }

        try {
            $borrower = Borrower::find($borrowerId);
            if (!$borrower || empty($borrower->email)) {
                return;
            }

            $borrowerName = trim(($borrower->first_name ?? '') . ' ' . ($borrower->last_name ?? ''));
            $borrowerName = $borrowerName !== '' ? $borrowerName : 'Customer';

            $amountFormatted = number_format((float) ($webhookPayload['amount'] ?? 0), 2);
            $invoiceId = $webhookPayload['invoiceId'] ?? 'N/A';
            $rrn = $webhookPayload['rrn'] ?? 'N/A';
            $accountNo = $webhookPayload['savingsAccountNo'] ?? 'N/A';
            $timestamp = $webhookPayload['timestamp'] ?? now()->toDateTimeString();

            $mailBody = '<p>Hi ' . e($borrowerName) . ',</p>'
                . '<p>A POS invoice payment has been received successfully.</p>'
                . '<p><strong>Invoice ID:</strong> ' . e((string) $invoiceId) . '<br>'
                . '<strong>Amount:</strong> NGN ' . e($amountFormatted) . '<br>'
                . '<strong>RRN:</strong> ' . e((string) $rrn) . '<br>'
                . '<strong>Savings Account:</strong> ' . e((string) $accountNo) . '<br>'
                . '<strong>Date:</strong> ' . e((string) $timestamp) . '</p>';

            tribearcSendMail('POS Invoice Payment Received', $mailBody, $borrower->email);
        } catch (\Throwable $e) {
            \Log::warning('POS invoice email notification job failed.', [
                'borrower_id' => $borrowerId,
                'company_id' => $companyId,
                'message' => $e->getMessage(),
            ]);
        }
    }
}

