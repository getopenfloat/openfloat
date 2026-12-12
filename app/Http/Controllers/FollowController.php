<?php

namespace App\Http\Controllers;

use App\Enums\ListingKind;
use App\Enums\ListingState;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FollowController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $endingSoon = $request->query('view') === 'ending-soon';

        if ($endingSoon) {
            $now = now();
            $query = Listing::query()
                ->where('kind', ListingKind::Auction)
                ->where('state', ListingState::Active)
                ->where('deadline', '>', $now)
                ->where('deadline', '<=', $now->copy()->addHours(24))
                ->where(fn (Builder $query) => $query
                    ->whereRelation('seller', 'user_account.id', $user->id)
                    ->orWhereRelation('bids', 'bidder_id', $user->id));
        } else {
            $query = $user->followedAuctions();
        }

        $listings = $query
            ->whereNull('listing.deleted_at')
            ->with(['leadingBid', ...Listing::ITEM_RELATIONS])
            ->withCount(['bids', 'followers'])
            // Live auctions first, ended ones after them.
            ->orderByRaw("listing.state <> 'active'")
            ->orderBy('listing.deadline')
            ->orderBy('listing.id')
            ->paginate(12)
            ->withQueryString();

        return view('pages.following', compact('listings', 'endingSoon'));
    }

    public function toggle(Request $request, Listing $listing): RedirectResponse|JsonResponse
    {
        Gate::authorize('follow', $listing);

        $changes = $request->user()->followedAuctions()->toggle($listing->id);

        if ($request->expectsJson()) {
            return response()->json([
                'following' => $changes['attached'] !== [],
                'followers' => $listing->followers()->count(),
            ]);
        }

        return back();
    }
}
