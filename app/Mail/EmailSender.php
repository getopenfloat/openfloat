<?php

namespace App\Mail;

use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

class EmailSender
{
    public function send(string $recipient, Mailable $message): void
    {
        $transport = config('mail.mailers.'.config('mail.default').'.transport');
        if ($transport === 'log' || ($transport === 'array' && ! app()->environment('testing'))) {
            throw new TransportException('Email delivery requires a mail transport that sends messages.');
        }

        Mail::to($recipient)->send($message);
    }
}
