<?php

namespace App\Services;

use App\Enums\AccountState;
use App\Mail\EmailSender;
use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SendPasswordReset
{
    public function __construct(private readonly EmailSender $emailSender) {}

    public function send(string $email): void
    {
        $token = Str::random(64);
        $tokenHash = hash('sha256', $token);
        $expirySeconds = config('auth.password_setup_expiry_seconds');

        // Keep the previous link usable if sending its replacement fails.
        DB::transaction(function () use ($email, $token, $tokenHash, $expirySeconds): void {
            $account = User::where('email', $email)
                ->where('state', AccountState::Active)
                ->lockForUpdate()
                ->first();

            if ($account === null) {
                return;
            }

            $account->forceFill([
                'reset_token_hash' => $tokenHash,
                'reset_expires_at' => now()->addSeconds($expirySeconds),
            ])->save();

            $resetUrl = rtrim(config('app.url'), '/').route('password.setup', ['token' => $token], absolute: false);
            $this->emailSender->send($email, new PasswordResetMail($account->display_name, $resetUrl));
        });
    }
}
