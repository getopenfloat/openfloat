<?php

namespace App\Http\Controllers;

use App\Enums\ListingState;
use App\Models\Listing;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function __invoke(Listing $listing): View
    {
        abort_if($listing->state === ListingState::Draft || $listing->deleted_at !== null, 404);

        $listing->load([
            'seller',
            'leadingBid',
            'snapshot.instance.variant.item.rarity',
            'snapshot.instance.variant.item.category.parent',
            'snapshot.attachments.variant.item.category',
        ])->loadCount(['bids', 'followers']);

        return view('pages.listing', compact('listing'));
    }
}
