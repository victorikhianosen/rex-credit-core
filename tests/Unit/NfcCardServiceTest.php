<?php

namespace Tests\Unit;

use App\Models\NfcCard;
use App\Services\Nfc\NfcCardService;
use Tests\Concerns\RefreshesTestDatabase;
use Tests\TestCase;

class NfcCardServiceTest extends TestCase
{
    use RefreshesTestDatabase;

    public function test_issue_card_generates_unique_card_id(): void
    {
        $service = new NfcCardService();

        $first = $service->issueCard(1, '1234');
        $second = $service->issueCard(1, '1234');

        $this->assertNotSame($first['card_id'], $second['card_id']);
        $this->assertCount(2, NfcCard::all());
    }

    public function test_rotate_card_revokes_old_and_creates_new(): void
    {
        $service = new NfcCardService();

        $issued = $service->issueCard(1, '1234');
        $oldCard = NfcCard::where('card_id', $issued['card_id'])->firstOrFail();

        $rotated = $service->rotateCard($issued['card_id']);
        $newCard = NfcCard::where('card_id', $rotated['card_id'])->firstOrFail();

        $this->assertSame('revoked', $oldCard->refresh()->status);
        $this->assertSame('active', $newCard->status);
        $this->assertSame($oldCard->customer_id, $newCard->customer_id);
    }
}
