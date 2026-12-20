<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FollowController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $endingSoon = $request->query('view') === 'ending-soon';

        $query = $endingSoon ? $user->endingSoon() : $user->followedAuctions();

        $listings = $query
            ->with(['leadingBid', ...Listing::ITEM_RELATIONS])
            ->withCount(['bids', 'followers'])
            // Live auctions first, ended ones after them.
            ->orderByRaw("listing.state <> 'active'")
            ->orderBy('listing.deadline')
            ->orderBy('listing.id')
            ->paginate(12)
            ->withQueryString();

        abort_if($listings->currentPage() > $listings->lastPage(), 404);

        return view('pages.following', compact('listings', 'endingSoon'));
    }

    public function toggle(Request $request, Listing $listing): RedirectResponse|JsonResponse
    {
        Gate::authorize('follow', $listing);

        $userId = $request->user()->id;

        $deleted = DB::table('auction_follow')
            ->where('user_id', $userId)
            ->where('listing_id', $listing->id)
            ->delete();

        if ($deleted > 0) {
            $following = false;
        } else {
            DB::table('auction_follow')->insertOrIgnore([
                'user_id' => $userId,
                'listing_id' => $listing->id,
            ]);
            $following = true;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'following' => $following,
                'followers' => $listing->followers()->count(),
            ]);
        }

        return back();
    }
}
