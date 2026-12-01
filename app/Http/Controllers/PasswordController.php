<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

// Change password while signed in (needs the current one).
class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        Gate::authorize('update', $request->user());

        return view('pages.account-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('update', $user);

        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', function (string $attribute, mixed $value, Closure $fail) use ($user) {
                // Covers the current password too. Bcrypt hashes are salted, so we compare with Hash::check, not in SQL.
                if ($user->hasUsedPassword($value)) {
                    $fail("You've used this password before. Please choose a new one.");
                }
            }],
        ]);

        // password_hash is not mass assignable, so forceFill. Clearing remember_token signs out "remember me" on other devices.
        $user->forceFill([
            'password_hash' => Hash::make($data['password']),
            'remember_token' => null,
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('account.password')->withSuccess('Your password has been changed.');
    }
}
