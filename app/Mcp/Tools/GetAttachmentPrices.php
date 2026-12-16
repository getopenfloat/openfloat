<?php

namespace App\Mcp\Tools;

use App\Enums\ListingKind;
use App\Models\Listing;
use Illuminate\Support\Collection;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('get_attachment_prices')]
#[Description('Look up standalone market prices in credits for stickers, charms and patches on a listing. The minimum buy-now price is null when no fixed-price listing exists. These prices do not measure added resale value.')]
class GetAttachmentPrices extends PublicListingTool
{
    protected function details(Listing $listing): array
    {
        $listing->load('snapshot.attachments.variant.item.category');
        $groups = $listing->snapshot->attachments->sortBy('attachment_index')->groupBy('variant_id');

        if ($groups->isEmpty()) {
            return ['listing_id' => $listing->id, 'attachments' => []];
        }

        // Count auctions too, but only fixed-price listings can be bought immediately.
        $prices = Listing::activeForMarket()
            ->join('item_snapshot as snap', 'snap.id', '=', 'listing.snapshot_id')
            ->join('item_instance as inst', 'inst.id', '=', 'snap.instance_id')
            ->whereIn('inst.variant_id', $groups->keys())
            ->select('inst.variant_id')
            ->selectRaw('count(*) as listing_count, min(listing.price) filter (where listing.kind = ?) as minimum_price', [ListingKind::FixedPrice->value])
            ->groupBy('inst.variant_id')
            ->toBase()->get()->keyBy('variant_id');

        return [
            'listing_id' => $listing->id,
            'attachments' => $groups->map(function (Collection $copies, int $variantId) use ($prices) {
                $item = $copies->first()->variant->item;
                $market = $prices->get($variantId);

                return [
                    'name' => $item->name,
                    'type' => $item->category->attachment_kind->value,
                    'quantity' => $copies->count(),
                    'active_listings' => $market?->listing_count ?? 0,
                    'minimum_buy_now_price' => $market?->minimum_price,
                ];
            })->values()->all(),
        ];
    }
}
