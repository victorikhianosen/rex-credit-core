<?php

namespace App\Services\Pos;

use App\Jobs\SendSocketJob;

class PosSocketService
{
    public function notifyInwardTransfer(array $transferData, string $accountNo, float $amount, string $senderName): void
    {
        SendSocketJob::dispatch(
            config('pos.socket_event_inward', 'inward-notification'),
            [
                'transaction' => [
                    'message'   => $this->formatTransferMessage($amount, $senderName),
                    'accountNo' => $accountNo,
                    'amount'    => $this->formatAmount($amount),
                ],
                'transferData' => $transferData,
            ],
            config('pos.socket_channel', 'rexmfb-channel'),
        );
    }

    public function pushInvoice(array $payload): mixed
    {
        $data = [
            'amount'               => (string) $payload['Amount'],
            'terminalSerialNo'     => $payload['TerminalSerialNo'],
            'invoiceId'            => $payload['InvoiceID'],
            'rrn'                  => $payload['RRN'],
            'stan'                 => $payload['STAN'] ?? null,
            'reservedAccountNo'    => $payload['ReservedAccountNo'] ?? null,
            'reservedAccountName'  => $payload['ReservedAccountName'] ?? 'POS Transfer',
            'reservationExpiresAt' => $payload['ReservationExpiresAt'] ?? null,
            'expectedAmount'       => $payload['ExpectedAmount'] ?? null,
        ];

        SendSocketJob::dispatch(
            config('pos.socket_event_invoice', 'invoice-notification'),
            $data,
            config('pos.socket_channel', 'rexmfb-channel'),
        );

        return true;
    }

    private function formatTransferMessage(float $amount, string $senderName): string
    {
        $formatted = number_format($amount, 2, '.', ',');
        return "Payment received via transfer. NGN {$formatted} from {$senderName}";
    }

    private function formatAmount(float $amount): string
    {
        return number_format($amount, 6, '.', '');
    }
}
