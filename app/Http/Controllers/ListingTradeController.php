<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ListingTradeController extends Controller
{
    public function bid(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('bid', $listing);
        $data = $request->validate(['amount' => $this->money()]);

        try {
            DB::transaction(fn () => DB::select('SELECT place_bid(?, ?, ?)', [$request->user()->id, $listing->id, $data['amount']]));
        } catch (QueryException $e) {
            return $this->rejected($listing, $e);
        }

        return redirect()->route('listings.show', $listing)
            ->with('success', "Bid placed. {$data['amount']} of your credit is held until you are outbid or the auction ends.");
    }

    public function buy(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('buy', $listing);
        $data = $request->validate(['price' => $this->money()]);

        try {
            DB::transaction(fn () => DB::select('SELECT buy_listing(?, ?, ?)', [$request->user()->id, $listing->id, $data['price']]));
        } catch (QueryException $e) {
            return $this->rejected($listing, $e);
        }

        return redirect()->route('listings.show', $listing)
            ->with('success', "Purchase complete. {$data['price']} was taken from your credit and the item is now in your inventory.");
    }

    private function money(): array
    {
        return ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'];
    }

    // P0001 is a rule the database raised on purpose btw
    private function rejected(Listing $listing, QueryException $e): RedirectResponse
    {
        if (($e->errorInfo[0] ?? null) !== 'P0001') {
            throw $e;
        }

        $message = str($e->errorInfo[2])->before("\n")->after('ERROR:')->trim()->toString();

        return redirect()->route('listings.show', $listing)->withErrors(['trade' => $message]);
    }
}
