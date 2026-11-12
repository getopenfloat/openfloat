<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\View\View;

class MarketController extends Controller
{
    public function __invoke(): View
    {
        $listings = Listing::activeForMarket()
            ->with([
                'leadingBid',
                'snapshot.instance.variant.item.rarity',
                'snapshot.instance.variant.item.category.parent',
                'snapshot.attachments.variant.item.category',
            ])
            ->withCount(['bids', 'followers'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        // TODO: Add pagination /or infinite scrolling
        return view('pages.market', compact('listings'));
    }
}
