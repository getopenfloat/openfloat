<?php

namespace App\Mcp\Tools;

use App\Models\Listing;
use App\Models\Purchase;
use App\Support\Format;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('get_price_history')]
#[Description('Get up to 30 recent public sales of the same item variant, newest first, across all wear conditions. Prices are in credits.')]
class GetPriceHistory extends PublicListingTool
{
    protected function details(Listing $listing): array
    {
        $sales = $listing->recentSales()
            ->filter(fn (Purchase $sale) => Gate::allows('view', $sale->listing))
            ->values();

        return [
            'listing_id' => $listing->id,
            'count' => $sales->count(),
            'min_price' => $sales->min('amount'),
            'max_price' => $sales->max('amount'),
            'average_price' => $sales->isEmpty() ? null : Format::credit($sales->avg('amount')),
            'sales' => $sales->map(fn (Purchase $sale) => [
                'listing_id' => $sale->listing_id,
                'sold_at' => $sale->created_at->toIso8601String(),
                'price' => $sale->amount,
                'float' => $sale->listing->snapshot->instance->float_value,
                'exterior' => $sale->listing->snapshot->instance->exterior()?->label(),
            ])->all(),
        ];
    }
}
