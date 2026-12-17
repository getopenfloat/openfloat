<?php

namespace App\Mcp;

use App\Models\Listing;

class ListingSummary
{
    public static function fromListing(Listing $listing): array
    {
        return [
            'id' => $listing->id,
            'name' => $listing->snapshot->observed_name,
            'kind' => $listing->kind->value,
            'price' => $listing->current_price,
            'float' => $listing->snapshot->instance->float_value,
            'exterior' => $listing->snapshot->instance->exterior()?->label(),
            'deadline' => $listing->deadline?->toIso8601String(),
            'url' => route('listings.show', $listing),
        ];
    }
}
