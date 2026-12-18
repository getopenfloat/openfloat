<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Purchase;
use App\Models\SellerRating;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// Read-only personal pages under /me: my area, my bids, my trades (purchases or sales) and my statistics.
class AccountActivityController extends Controller
{
    public function overview(Request $request): View
    {
        $user = $request->user();
        $listings = fn (string $state) => $user->listings()->whereNull('listing.deleted_at')->where('listing.state', $state);
        // Open auctions I bid on.
        $bidding = fn () => Listing::query()->where('listing.state', 'active')->where('deadline', '>', now())
            ->whereHas('bids', fn ($query) => $query->where('bidder_id', $user->id));

        $counts = [
            'items' => $user->inventory()->count(),
            'active' => $listings('active')->count(),
            'bidding' => $bidding()->count(),
            'purchases' => $this->tradesOf($user->id, 'purchases')->count(),
            'sales' => $this->tradesOf($user->id, 'sales')->count(),
            'following' => $user->followedAuctions()->count(),
            'alerts' => $user->priceAlerts()->count(),
        ];

        $todo = [
            'drafts' => $listings('draft')->count(),
            // Someone else now leads.
            'outbid' => $bidding()->whereDoesntHave('leadingBid', fn ($query) => $query->where('bidder_id', $user->id))->count(),
            'ending' => $user->endingSoon()->count(),
            // Only recent-ish unrated purchases though
            'unrated' => $this->tradesOf($user->id, 'purchases')->whereDoesntHave('rating')
                ->where('created_at', '>', now()->subDays(30))->count(),
        ];

        return view('pages.my-area', ['counts' => $counts, 'todo' => $todo]);
    }

    // One row per auction I bid on, not per bid. ?view=ended shows the finished ones.
    public function bids(Request $request): View
    {
        $userId = $request->user()->id;
        $mine = fn ($query) => $query->where('bidder_id', $userId);
        $ended = $request->query('view') === 'ended';

        $listings = Listing::query()
            ->whereHas('bids', $mine)
            ->where('listing.state', $ended ? '!=' : '=', 'active')
            ->with(['leadingBid', 'purchase', ...Listing::ITEM_RELATIONS])
            ->withCount('bids')
            ->withMax(['bids as my_top_bid' => $mine], 'amount')
            ->withMax(['bids as my_last_bid_at' => $mine], 'placed_at')
            ->addSelect(['my_bid_limit' => DB::table('automatic_bid_limit')->select('maximum_amount')
                ->whereColumn('listing_id', 'listing.id')->where('bidder_id', $userId)])
            ->when($ended,
                fn ($query) => $query->orderByDesc('my_last_bid_at'),
                fn ($query) => $query->orderBy('deadline'))
            ->orderByDesc('listing.id')
            ->paginate(12)->withQueryString();

        abort_if($listings->currentPage() > $listings->lastPage(), 404);

        return view('pages.account-bids', compact('listings', 'ended'));
    }

    // Every purchase I was part of. $side is 'purchases' (I was the buyer) or 'sales' (I was the seller);
    // the route only accepts those two. Both tabs read the same purchase table with a different filter.
    public function trades(Request $request, string $side): View
    {
        $trades = $this->tradesOf($request->user()->id, $side)
            ->with(['buyer', 'rating', 'listing' => ['seller', ...Listing::ITEM_RELATIONS]])
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(12);

        abort_if($trades->currentPage() > $trades->lastPage(), 404);

        return view('pages.account-trades', compact('trades', 'side'));
    }

    // Seller numbers on one half of the page, buyer numbers on the other.
    public function stats(Request $request): View
    {
        $user = $request->user();
        $ratings = SellerRating::query()->whereRelation('purchase.listing.seller', 'user_account.id', $user->id);

        $seller = [
            'sold' => $this->tradesOf($user->id, 'sales')->count(),
            'earned' => $this->tradesOf($user->id, 'sales')->sum('amount'),
            'rating' => $ratings->avg('score'),
            'ratings' => $ratings->count(),
            'active_listings' => $user->listings()->whereNull('listing.deleted_at')->where('listing.state', 'active')->count(),
        ];

        $buyer = [
            'bought' => $this->tradesOf($user->id, 'purchases')->count(),
            'spent' => $this->tradesOf($user->id, 'purchases')->sum('amount'),
            'auctions_won' => $this->tradesOf($user->id, 'purchases')->whereNotNull('winning_bid_id')->count(),
            'bids' => $user->bids()->count(),
            'auctions_joined' => $user->bids()->distinct()->count('listing_id'),
        ];

        return view('pages.account-stats', compact('seller', 'buyer'));
    }

    private function tradesOf(int $userId, string $side): Builder
    {
        return $side === 'purchases'
            ? Purchase::query()->where('buyer_id', $userId)
            : Purchase::query()->whereRelation('listing.seller', 'user_account.id', $userId);
    }
}
