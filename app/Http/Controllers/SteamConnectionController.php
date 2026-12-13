<?php

namespace App\Http\Controllers;

use App\Models\SteamConnection;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

use function Illuminate\Support\defer;

// Link a Steam account to the signed-in user for inventory imports.
class SteamConnectionController extends Controller
{
    public function redirect(): RedirectResponse
    {
        Gate::authorize('activeAccount', User::class);

        return Socialite::driver('steam')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        Gate::authorize('activeAccount', User::class);

        try {
            $steamId = Socialite::driver('steam')->user()->getId();
        } catch (Throwable) {
            return redirect()->route('inventory')->withErrors([
                'steam' => 'Could not verify your Steam account. Please try again.',
            ]);
        }

        $taken = SteamConnection::where('steam_identity', $steamId)
            ->where('user_id', '!=', $request->user()->id)
            ->exists();

        if ($taken) {
            return redirect()->route('inventory')->withErrors([
                'steam' => 'That Steam account is already connected to another OpenFloat account.',
            ]);
        }

        $connection = $request->user()->steamConnection;

        if ($connection) {
            SteamConnection::whereKey($connection->id)->update([
                'steam_identity' => $steamId,
                'connected_at' => DB::raw('clock_timestamp()'),
                'last_synced_at' => null,
                'sync_result' => null,
                'sync_detail' => null,
            ]);
        } else {
            $request->user()->steamConnection()->create(['steam_identity' => $steamId]);
        }

        $userId = $request->user()->id;
        defer(fn () => Artisan::call('steam:sync', ['user' => $userId]));

        return redirect()->route('inventory')->with('success', 'Steam account connected. Your items should show up in a minute or two.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Gate::authorize('activeAccount', User::class);

        $request->user()->steamConnection()->delete();

        return redirect()->route('inventory')->with('success', 'Steam account disconnected.');
    }
}
