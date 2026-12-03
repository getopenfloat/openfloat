<?php

namespace App\Http\Middleware;

use App\Enums\AccountState;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// A closed account (deleted by its owner or by an admin) may still have a session open on another device.
// Sign it out on its next request, so it can't keep browsing as "Deleted user".
class SignOutClosedAccounts
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->user()?->state === AccountState::Closed) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
