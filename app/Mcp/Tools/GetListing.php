<?php

namespace App\Mcp\Tools;

use App\Models\Listing;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('get_listing')]
#[Description('Retrieve a public OpenFloat listing by ID, including item condition, attachments, seller rating and auction details.')]
class GetListing extends PublicListingTool
{
    protected function details(Listing $listing): array
    {
        $listing->load([...Listing::ITEM_RELATIONS, 'seller', 'leadingBid']);
        $rating = $listing->seller->sellerRating();
        $snapshot = $listing->snapshot;
        $instance = $snapshot->instance;
        $item = $instance->variant->item;

        // Use the attachments recorded for this listing, even if the item has since changed.
        $attachments = $snapshot->attachments
            ->sortBy('attachment_index')
            ->map(fn ($attachment) => [
                'name' => $attachment->variant->item->name,
                'type' => $attachment->variant->item->category->attachment_kind->value,
                'wear' => $attachment->wear,
                'slot' => $attachment->slot,
            ])->values()->all();

        return [
            'id' => $listing->id,
            'title' => $listing->title,
            'description' => $listing->description,
            'kind' => $listing->kind->value,
            'price' => $listing->price,
            'state' => $listing->state->value,
            'deadline' => $listing->deadline?->toIso8601String(),
            'url' => route('listings.show', $listing),
            'item' => [
                'name' => $snapshot->observed_name,
                'category' => $item->category->name,
                'rarity' => $item->rarity?->name,
                'float' => $instance->float_value,
                'pattern_seed' => $instance->pattern_seed,
                'exterior' => $instance->exterior()?->label(),
                'attachments' => $attachments,
            ],
            'seller_rating' => [
                'average' => $rating->total ? round($rating->average, 1) : null,
                'count' => (int) $rating->total,
            ],
            'auction' => $listing->isAuction() ? [
                'starting_price' => $listing->price,
                'highest_bid' => $listing->leadingBid?->amount,
                'bid_count' => $listing->bids()->count(),
            ] : null,
        ];
    }
}
