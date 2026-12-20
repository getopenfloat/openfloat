<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Support\Format;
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
            $leader = DB::transaction(function () use ($request, $listing, $data) {
                DB::select('SELECT place_bid(?, ?, ?)', [$request->user()->id, $listing->id, $data['amount']]);

                return $listing->leadingBid()->first();
            });
        } catch (QueryException $e) {
            return redirect()->route('listings.show', $listing)->withErrors(['trade' => $this->databaseRule($e)]);
        }

        $amount = Format::credit($data['amount']);

        if ($leader && (int) $leader->bidder_id !== $request->user()->id) {
            return redirect()->route('listings.show', $listing)
                ->with('warning', "Your bid of {$amount} was placed, but you were outbid right away by an automatic bid.");
        }

        return redirect()->route('listings.show', $listing)
            ->with('success', "Bid placed. {$amount} of your credit is held until you are outbid or the auction ends.");
    }

    public function automaticBid(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('bid', $listing);
        $limit = $request->boolean('disable')
            ? null
            : $request->validate(['maximum_amount' => $this->money()])['maximum_amount'];

        try {
            DB::transaction(fn () => DB::select('SELECT set_automatic_bid_limit(?, ?, ?)', [$request->user()->id, $listing->id, $limit]));
        } catch (QueryException $e) {
            return redirect()->route('listings.show', $listing)
                ->withErrors(['maximum_amount' => $this->databaseRule($e)])
                ->withInput($request->only('maximum_amount'));
        }

        return redirect()->route('listings.show', $listing)
            ->with('success', $limit === null ? 'Automatic bidding turned off.' : 'Automatic bid limit saved.');
    }

    public function buy(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('buy', $listing);
        $data = $request->validate(['price' => $this->money()]);

        try {
            DB::transaction(fn () => DB::select('SELECT buy_listing(?, ?, ?)', [$request->user()->id, $listing->id, $data['price']]));
        } catch (QueryException $e) {
            return redirect()->route('listings.show', $listing)->withErrors(['trade' => $this->databaseRule($e)]);
        }

        return redirect()->route('listings.show', $listing)
            ->with('success', 'Purchase complete. '.Format::credit($data['price']).' was taken from your credit and the item is now in your inventory.');
    }

    private function money(): array
    {
        return ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'];
    }
}
