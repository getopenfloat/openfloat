<?php

namespace App\Http\Controllers;

use App\Enums\AccountState;
use App\Enums\ListingKind;
use App\Enums\ListingState;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FollowController extends Controller
{
    public function index(Request $request): View
    {
        $listings = $request->user()->followedAuctions()
            ->whereNull('listing.deleted_at')
            ->with([
                'leadingBid',
                'snapshot.instance.variant.item.rarity',
                'snapshot.instance.variant.item.category.parent',
                'snapshot.attachments.variant.item.category',
            ])
            ->withCount(['bids', 'followers'])
            ->orderBy('listing.deadline')
            ->paginate(12);

        return view('pages.following', compact('listings'));
    }

    public function toggle(Request $request, Listing $listing): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->state === AccountState::Active, 403);
        abort_unless($listing->kind === ListingKind::Auction
            && $listing->state !== ListingState::Draft
            && $listing->deleted_at === null, 404);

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
