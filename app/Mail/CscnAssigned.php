<?php

namespace App\Mail;

use App\Models\Borrower;
use App\Models\OfferSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CscnAssigned extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public OfferSubscription $subscription,
        public Borrower $borrower,
        public string $cscn
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your CSCS Number (CSCN) Has Been Assigned',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cscn_assigned',
        );
    }
}
