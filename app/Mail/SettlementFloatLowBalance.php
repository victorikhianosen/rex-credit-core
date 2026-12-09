<?php

namespace App\Mail;

use App\Models\SettlementFloat;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SettlementFloatLowBalance extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SettlementFloat $float,
        public string $level,
        public ?float $hoursRemaining
    ) {}

    public function envelope(): Envelope
    {
        $prefix = $this->level === 'critical' ? 'CRITICAL' : 'Low balance';

        return new Envelope(
            subject: "{$prefix}: " . strtoupper($this->float->provider) . ' float at ₦' . number_format($this->float->balance, 2),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.settlement_float_low_balance',
        );
    }
}
