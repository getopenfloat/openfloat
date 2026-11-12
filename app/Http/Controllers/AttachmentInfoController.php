<?php

namespace App\Http\Controllers;

use App\Enums\ListingKind;
use App\Models\ItemVariant;
use App\Models\Listing;
use Illuminate\View\View;

class AttachmentInfoController extends Controller
{
    public function __invoke(ItemVariant $variant): View
    {
        $listings = Listing::activeForMarket()
            ->whereRelation('snapshot.instance', 'variant_id', $variant->id);

        $listingCount = $listings->count();
        $minimumBuyNowPrice = $listings
            ->where('kind', ListingKind::FixedPrice)
            ->min('price');

        return view('partials.variant-market', compact('listingCount', 'minimumBuyNowPrice'));
    }
}
