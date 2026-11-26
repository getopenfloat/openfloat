<?php

namespace App\Http\Controllers;

use App\Models\Category;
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
            ->whereHas('snapshot.instance.variant.item.category.parent.parent', function ($query) {
                $query->where('code', 'weapon'); // Only weapons!
            })
            ->withCount(['bids', 'followers'])
            // Auctions first; random order within each kind.
            ->orderBy('kind')
            ->inRandomOrder()
            ->first();

        $categories = Category::whereNull('parent_id')->orderBy('name')->get();

        return view('pages.landing', compact('featuredListing', 'categories'));
    }
}
