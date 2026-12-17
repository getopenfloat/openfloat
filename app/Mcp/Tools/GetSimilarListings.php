<?php

namespace App\Mcp\Tools;

use App\Mcp\ListingSummary;
use App\Models\Listing;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('get_similar_listings')]
#[Description('Find up to five other active listings for the same item variant across wear conditions, cheapest first by current price including leading bids.')]
class GetSimilarListings extends PublicListingTool
{
    protected function details(Listing $listing): array
    {
        return [
            'listing_id' => $listing->id,
            'listings' => $listing->similar()->map(ListingSummary::fromListing(...))->all(),
        ];
    }
}
