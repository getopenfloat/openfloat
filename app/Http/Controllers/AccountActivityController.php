<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Read-only pages of the account hub: my bids and my sales.
class AccountActivityController extends Controller
{
    // One card per auction I bid on (not one per bid), latest activity first.
    public function bids(Request $request): View
    {
        $userId = $request->user()->id;
        $mine = fn ($query) => $query->where('bidder_id', $userId);

        $listings = Listing::query()
            ->whereHas('bids', $mine)
            ->with(['leadingBid', 'purchase', ...Listing::ITEM_RELATIONS])
            ->withCount('bids')
            ->withMax(['bids as my_top_bid' => $mine], 'amount')
            ->withMax(['bids as my_last_bid_at' => $mine], 'placed_at')
            ->orderByDesc('my_last_bid_at')->orderByDesc('listing.id')
            ->paginate(12);

        abort_if($listings->currentPage() > $listings->lastPage(), 404);

        return view('pages.account-bids', compact('listings'));
    }

    // Purchases where I was the seller.
    public function sales(Request $request): View
    {
        $sales = $this->salesOf($request->user()->id)
            ->with(['buyer', 'rating', 'listing' => Listing::ITEM_RELATIONS])
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(12);

        abort_if($sales->currentPage() > $sales->lastPage(), 404);

        return view('pages.account-sales', compact('sales'));
    }

    private function salesOf(int $userId)
    {
        return Purchase::query()->whereRelation('listing.seller', 'user_account.id', $userId);
    }
}
