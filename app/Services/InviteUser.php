<?php

namespace App\Services;

use App\Enums\AccountState;
use App\Mail\PasswordSetupMail;
use App\Models\Administrator;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;

class InviteUser
{
    public function invite(Administrator $administrator, User $user): ?int
    {
        $token = Str::random(64);
        $tokenHash = hash('sha256', $token);
        $expirySeconds = config('auth.password_setup_expiry_seconds');

        // Roll back account and token changes if sending fails so the administrator can retry.
        return DB::transaction(function () use ($administrator, $user, $token, $tokenHash, $expirySeconds): ?int {
            if ($user->exists) {
                // Check state and expiry in the update so concurrent requests cannot both re-invite.
                $account = DB::selectOne(<<<'SQL'
                    UPDATE user_account
                    SET reset_token_hash = ?, reset_expires_at = clock_timestamp() + make_interval(secs => ?)
                    WHERE id = ? AND state = ? AND reset_expires_at <= clock_timestamp()
                    RETURNING email, display_name
                    SQL, [$tokenHash, $expirySeconds, $user->id, AccountState::Invited->value]);

                if ($account === null) {
                    return null;
                }

                $userId = $user->id;
                $email = $account->email;
                $displayName = $account->display_name;
            } else {
                $email = $user->email;
                $displayName = $user->display_name;
                $account = DB::selectOne('select invite_account(?, ?, ?, ?, ?, ?) as id', [
                    $administrator->id, $email, $displayName, Hash::make(Str::random(64)), $tokenHash, $expirySeconds,
                ]);
                $userId = $account->id;
            }

            $this->sendSetupEmail($email, $displayName, $token);

            return $userId;
        });
    }

    private function sendSetupEmail(string $email, string $displayName, string $token): void
    {
        $transport = config('mail.mailers.'.config('mail.default').'.transport');
        if ($transport === 'log' || ($transport === 'array' && ! app()->environment('testing'))) {
            throw new TransportException('Password setup requires a mail delivery transport.');
        }

        $setupUrl = rtrim(config('app.url'), '/').route('password.setup', ['token' => $token], absolute: false);
        Mail::to($email)->send(new PasswordSetupMail($displayName, $setupUrl));
    }
}
