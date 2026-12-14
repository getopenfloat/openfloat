<?php

namespace App\Services;

use App\Mail\EmailSender;
use App\Mail\RegistrationLinkMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;

class RegistrationLinks
{
    public function __construct(private readonly EmailSender $emailSender) {}

    private function cooldownKey(string $email): string
    {
        return 'registration-cooldown:'.hash('sha256', $email);
    }

    public function remainingSeconds(string $email): int
    {
        return max(0, Cache::get($this->cooldownKey($email), 0) - now()->timestamp);
    }

    public function pending(?string $token): ?array
    {
        return $token ? Cache::get("registration:$token") : null;
    }

    public function consume(string $token): ?array
    {
        // Serialize concurrent confirmations because Cache::pull reads and deletes separately.
        return Cache::lock("registration-lock:$token", 10)->block(3, fn () => Cache::pull("registration:$token"));
    }

    public function send(array $registration, ?string $previousToken): ?string
    {
        $email = $registration['email'];
        $displayName = $registration['display_name'];
        $token = Str::random(64);
        $expirySeconds = config('auth.registration_link.expiry_seconds');
        $cooldownKey = $this->cooldownKey($email);
        $cooldownSeconds = config('auth.registration_link.resend_cooldown_seconds');

        if (! Cache::add($cooldownKey, now()->timestamp + $cooldownSeconds, $cooldownSeconds)) {
            return null;
        }

        // Keep the previous link usable until its replacement has been sent.
        try {
            // Retain the details for resends after the signed URL expires.
            Cache::put("registration:$token", $registration, now()->addMinutes(config('session.lifetime')));

            $verificationUrl = rtrim(config('app.url'), '/').URL::temporarySignedRoute(
                'verification.verify',
                now()->addSeconds($expirySeconds),
                ['token' => $token],
                absolute: false,
            );
            $this->emailSender->send($email, new RegistrationLinkMail($displayName, $verificationUrl));
        } catch (Throwable $exception) {
            Cache::forget("registration:$token");
            Cache::forget($cooldownKey);
            throw $exception;
        }

        if ($previousToken) {
            Cache::forget("registration:$previousToken");
        }

        return $token;
    }
}
