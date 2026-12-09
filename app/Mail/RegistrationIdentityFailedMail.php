<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationIdentityFailedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $applicantName,
        public string $applicantEmail,
        public string $idType,
        public string $maskedIdValue,
        public string $failureReason,
        public string $attemptedAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Registration Rejected — Identity Verification Failed',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration_identity_failed',
        );
    }
}
