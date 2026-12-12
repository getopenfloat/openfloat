<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountState;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Show the login form.
     *
     * If the user is already authenticated, redirect them
     * to their public profile instead of showing the form.
     */
    public function showLoginForm(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('profile.show', Auth::user());
        }

        // Coming from "Sign in to bid"? Go back to that listing after signing in.
        $previous = $request->session()->previousUrl();
        if ($previous && str_starts_with($previous, url('/listings/'))) {
            redirect()->setIntendedUrl($previous);
        }

        return view('auth.login');
    }

    /**
     * Process an authentication attempt.
     *
     * Validates the incoming request, checks the provided
     * credentials, and logs the user in if successful.
     * The session is regenerated to protect against session fixation.
     */
    public function authenticate(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('profile.show', Auth::user());
        }

        if (is_string($request->email)) {
            $request->merge(['email' => strtolower(trim($request->email))]);
        }

        // Validate the request data.
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Attempt to authenticate and log in the user.
        if (Auth::attemptWhen($credentials, fn (User $user) => $user->state !== AccountState::Invited, $request->boolean('remember'))) {
            // Regenerate the session ID to prevent session fixation attacks.
            $request->session()->regenerate();

            return redirect()->intended(route('profile.show', Auth::user()));
        }

        // Authentication failed: return back with an error message.
        return back()
            ->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])
            ->onlyInput('email');
    }
}
