<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(): View
    {
        $featuredListing = Listing::activeForMarket()
            ->with([
                'leadingBid',
                ...Listing::ITEM_RELATIONS,
            ])
            ->withCount(['bids', 'followers'])
            ->inRandomOrder()
            ->firstOrFail();

        return view('pages.landing', compact('featuredListing'));
    }
}
