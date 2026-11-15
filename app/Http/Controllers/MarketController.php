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
                ...Listing::ITEM_RELATIONS,
            ])
            ->withCount(['bids', 'followers'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12);

        abort_if($listings->currentPage() > $listings->lastPage(), 404);

        return view('pages.market', compact('listings'));
    }
}
