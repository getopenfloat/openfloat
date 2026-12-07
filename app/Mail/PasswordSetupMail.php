<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordSetupMail extends Mailable
{
    public function __construct(
        public readonly string $displayName,
        public readonly string $setupUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Set up your OpenFloat account');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password-setup');
    }
}
