<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Purchase;
use App\Models\SellerRating;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Read-only personal pages under /me: my bids and my trades (as buyer or seller).
class AccountActivityController extends Controller
{
    // One card per auction I bid on (not one per bid), latest activity first.
    public function bids(Request $request): View
    {
        $user = $request->user();
        $mine = fn ($query) => $query->where('bidder_id', $user->id);

        $listings = Listing::query()
            ->whereHas('bids', $mine)
            ->with(['leadingBid', 'purchase', ...Listing::ITEM_RELATIONS])
            ->withCount('bids')
            ->withMax(['bids as my_top_bid' => $mine], 'amount')
            ->withMax(['bids as my_last_bid_at' => $mine], 'placed_at')
            ->orderByDesc('my_last_bid_at')->orderByDesc('listing.id')
            ->paginate(12);

        abort_if($listings->currentPage() > $listings->lastPage(), 404);

        $stats = [
            'bids' => $user->bids()->count(),
            'joined' => $user->bids()->distinct()->count('listing_id'),
            'won' => $this->tradesOf($user->id, 'bought')->whereNotNull('winning_bid_id')->count(),
        ];

        return view('pages.account-bids', compact('listings', 'stats'));
    }

    // Every purchase I was part of. $side is 'bought' (I was the buyer) or 'sold' (I was the seller);
    // the route only accepts those two. Both tabs read the same purchase table with a different filter.
    public function trades(Request $request, string $side): View
    {
        $user = $request->user();

        $trades = $this->tradesOf($user->id, $side)
            ->with(['buyer', 'rating', 'listing' => ['seller', ...Listing::ITEM_RELATIONS]])
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(12);

        abort_if($trades->currentPage() > $trades->lastPage(), 404);

        if ($side === 'bought') {
            $stats = [
                'count' => $this->tradesOf($user->id, $side)->count(),
                'total' => $this->tradesOf($user->id, $side)->sum('amount'),
                'auctions_won' => $this->tradesOf($user->id, $side)->whereNotNull('winning_bid_id')->count(),
            ];
        } else {
            $ratings = SellerRating::query()->whereRelation('purchase.listing.seller', 'user_account.id', $user->id);
            $stats = [
                'count' => $this->tradesOf($user->id, $side)->count(),
                'total' => $this->tradesOf($user->id, $side)->sum('amount'),
                'rating' => $ratings->avg('score'),
                'ratings' => $ratings->count(),
                'active_listings' => $user->listings()->whereNull('listing.deleted_at')->where('listing.state', 'active')->count(),
            ];
        }

        return view('pages.account-trades', compact('trades', 'side', 'stats'));
    }

    // A fresh query each call, so counting one does not change the others.
    private function tradesOf(int $userId, string $side): Builder
    {
        return $side === 'bought'
            ? Purchase::query()->where('buyer_id', $userId)
            : Purchase::query()->whereRelation('listing.seller', 'user_account.id', $userId);
    }
}
