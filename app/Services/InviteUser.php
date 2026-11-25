<?php

namespace App\Services;

use App\Models\Administrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InviteUser
{
    /** @return array{userId: int, setupUrl: string} */
    public function create(Administrator $administrator, string $email, string $displayName): array
    {
        $token = Str::random(64);
        $account = DB::selectOne('select invite_account(?, ?, ?, ?, ?) as id', [
            $administrator->id, $email, $displayName, Hash::make(Str::random(64)), hash('sha256', $token),
        ]);

        $setupUrl = rtrim(config('app.url'), '/').route('password.setup', ['token' => $token], absolute: false);

        return ['userId' => $account->id, 'setupUrl' => $setupUrl];
    }
}
