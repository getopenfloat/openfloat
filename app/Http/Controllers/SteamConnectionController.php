<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

// Link a Steam account to THe signed in user for inventory imports.
class SteamConnectionController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('steam')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $steamId = Socialite::driver('steam')->user()->getId();

        $request->user()->steamConnection()->updateOrCreate([], ['steam_identity' => $steamId]);

        return redirect()->route('inventory')->with('success', 'Steam account connected. Your inventory will likely sync within the next hour.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->steamConnection()->delete();

        return redirect()->route('inventory')->with('success', 'Steam account disconnected.');
    }
}
