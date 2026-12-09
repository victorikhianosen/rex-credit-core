<?php

namespace App\Mail;

use App\Models\Borrower;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DebitCardMail extends Mailable
{
    use Queueable, SerializesModels;

    private static array $subjects = [
        'requested'  => 'Your Rex Card Request Has Been Received',
        'approved'   => 'Your Rex Card Has Been Approved',
        'dispatched' => 'Your Rex Card Is On Its Way',
        'delivered'  => 'Your Rex Card Has Been Delivered — Activate Now',
        'rejected'   => 'Your Rex Card Request Has Been Declined',
        'activated'  => 'Your Rex Card Is Now Active',
        'frozen'     => 'Your Rex Card Has Been Frozen',
        'unfrozen'   => 'Your Rex Card Has Been Unfrozen',
        'blocked'    => 'Your Rex Card Has Been Blocked',
        'pin_otp'    => 'Your Rex Card PIN Change OTP',
    ];

    public function __construct(
        public Borrower $borrower,
        public string   $event,
        public array    $data = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: self::$subjects[$this->event] ?? 'Rex Card Update',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.debit_card');
    }
}
