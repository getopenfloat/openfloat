<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

// Change password while signed in (needs the current one). The form is the "Change password" section of Edit profile.
class PasswordController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('update', $user);
        $section = route('profile.edit').'#change-password';

        try {
            $data = $request->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', 'min:8', 'confirmed', function (string $attribute, mixed $value, Closure $fail) use ($user) {
                    // Covers the current password too. Bcrypt hashes are salted, so we compare with Hash::check, not in SQL.
                    if ($user->hasUsedPassword($value)) {
                        $fail("You've used this password before. Please choose a new one.");
                    }
                }],
            ]);
        } catch (ValidationException $e) {
            // Same redirect as back(), but scrolled down to the password section so the errors are visible.
            throw $e->redirectTo($section);
        }

        // Clear any reset link issued since the authenticated user was loaded.
        $user->newQuery()->whereKey($user->getKey())->update([
            'password_hash' => Hash::make($data['password']),
            'remember_token' => null,
            'reset_token_hash' => null,
            'reset_expires_at' => null,
        ]);

        $request->session()->regenerate();

        // No #fragment here: the layout shows the success message at the top of the page.
        return redirect()->route('profile.edit')->withSuccess('Your password has been changed.');
    }
}
