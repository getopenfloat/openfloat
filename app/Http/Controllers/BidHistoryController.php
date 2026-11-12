<?php

namespace App\Http\Controllers;

use App\Enums\ListingKind;
use App\Enums\ListingState;
use App\Models\Listing;
use Illuminate\View\View;

class BidHistoryController extends Controller
{
    public function __invoke(Listing $listing): View
    {
        abort_if(
            $listing->kind !== ListingKind::Auction || $listing->state === ListingState::Draft || $listing->deleted_at !== null,
            404,
        );

        $bids = $listing->bids()
            ->with('bidder')
            ->orderByDesc('amount')
            ->orderByDesc('id')
            ->get();

        return view('partials.bid-history', compact('bids'));
    }
}
