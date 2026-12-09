<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountState;
use App\Http\Controllers\Controller;
use App\Models\User;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PasswordSetupController extends Controller
{
    public function show(string $token): Response
    {
        return $this->account($token) === null
            ? $this->invalidLink()
            : response()->view('auth.password-setup', ['token' => $token]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $user = $this->account($token);
        if ($user === null) {
            return to_route('password.setup', $token);
        }

        $validator = Validator::make($request->isJson() ? $request->json()->all() : $request->post(), [
            'password' => ['required', 'string', 'min:8', 'confirmed', function (string $attribute, mixed $value, Closure $fail) use ($user) {
                if ($user->hasUsedPassword($value)) {
                    $fail("You've used this password before. Please choose a new one.");
                }
            }],
        ]);
        if ($validator->fails()) {
            return to_route('password.setup', $token)->withErrors($validator);
        }

        try {
            DB::select('select set_password(?, ?, ?)', [$user->id, hash('sha256', $token), Hash::make($validator->validated()['password'])]);
        } catch (QueryException $exception) {
            // A second submission can consume the token between lookup and update.
            if (($exception->errorInfo[0] ?? null) !== 'P0001' || ! str_contains($exception->getPrevious()?->getMessage() ?? '', 'Invalid or expired password token')) {
                throw $exception;
            }

            return to_route('password.setup', $token);
        }

        return to_route('login')->withSuccess('Your password is set. You can now sign in.');
    }

    private function account(string $token): ?User
    {
        return User::where('reset_token_hash', hash('sha256', $token))
            ->where('state', '!=', AccountState::Closed)
            ->whereRaw('reset_expires_at > clock_timestamp()')
            ->first();
    }

    private function invalidLink(): Response
    {
        return response()->view('auth.password-setup', ['invalid' => true], 400);
    }
}
