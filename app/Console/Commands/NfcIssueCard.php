<?php

namespace App\Console\Commands;

use App\Services\Nfc\NfcCardService;
use Illuminate\Console\Command;

class NfcIssueCard extends Command
{
    protected $signature = 'nfc:issue-card {customerId} {pin} {--pin-threshold=2000}';
    protected $description = 'Issue an NFC card for a customer and output the payload to write';

    public function handle(NfcCardService $service): int
    {
        $customerId = (int) $this->argument('customerId');
        $pin = (string) $this->argument('pin');
        $pinThreshold = (int) $this->option('pin-threshold');

        $result = $service->issueCard($customerId, $pin, $pinThreshold);

        $this->info('Card issued successfully.');
        $this->line('Card ID: ' . $result['card_id']);
        $this->line('NDEF payload: ' . $result['payload_text']);
        $this->line('Write the payload to the NFC card as a Text NDEF record.');

        return self::SUCCESS;
    }
}
