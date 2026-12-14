<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RegistrationLinkMail extends Mailable
{
    public function __construct(
        public readonly string $displayName,
        public readonly string $verificationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Verify your OpenFloat email');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.registration-link');
    }
}
