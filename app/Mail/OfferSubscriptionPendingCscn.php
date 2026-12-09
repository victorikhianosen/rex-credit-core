<?php

namespace App\Mail;

use App\Models\Borrower;
use App\Models\OfferSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OfferSubscriptionPendingCscn extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public OfferSubscription $subscription,
        public Borrower $borrower
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Offer Subscription is Received — CSCN Coming Soon',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.offer_subscription_pending_cscn',
        );
    }
}
