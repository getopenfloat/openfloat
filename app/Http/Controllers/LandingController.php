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
                'snapshot.instance.variant.item.rarity',
                'snapshot.instance.variant.item.category.parent',
                'snapshot.attachments.variant.item.category',
            ])
            ->withCount(['bids', 'followers'])
            ->inRandomOrder()
            ->firstOrFail();

        return view('pages.landing', compact('featuredListing'));
    }
}
