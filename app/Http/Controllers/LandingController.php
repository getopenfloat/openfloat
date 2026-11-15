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
            ->whereHas('snapshot.instance.variant.item.category.parent.parent', function ($query) {
                $query->where('code', 'weapon'); // Only weapons!
            })
            ->withCount(['bids', 'followers'])
            // Auctions first; random order within each kind.
            ->orderBy('kind')
            ->inRandomOrder()
            ->first();

        return view('pages.landing', compact('featuredListing'));
    }
}
