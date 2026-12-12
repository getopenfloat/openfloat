<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SendPasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class PasswordRecoverController extends Controller
{
    public function showRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request, SendPasswordReset $sendResetLink): RedirectResponse
    {
        if (is_string($request->email)) {
            $request->merge(['email' => strtolower(trim($request->email))]);
        }

        $data = $request->validate(['email' => ['required', 'email', 'max:250']]);

        // Send the public response before looking up the account or contacting the mail server.
        defer(fn () => $sendResetLink->send($data['email']));

        return to_route('password.request')
            ->withSuccess('If an eligible account exists for that email, we’ll send you a reset link.');
    }
}
