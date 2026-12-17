<?php

namespace App\Mcp\Tools;

use App\Enums\Exterior;
use App\Enums\ListingKind;
use App\Enums\SpecialVariant;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Rarity;
use App\Services\MarketSearch;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('get_market_filters')]
#[Description('Discover accepted search_listings filters. Use category codes and exact collection and rarity names. Options may have no active listings.')]
class GetMarketFilters extends Tool
{
    public function handle(): ResponseFactory
    {
        return Response::structured([
            'category' => Category::orderBy('name')->get(['code', 'name'])->toArray(),
            'collection' => Collection::orderBy('name')->pluck('name')->all(),
            'rarity' => Rarity::distinct()->orderBy('name')->pluck('name')->all(),
            'edition' => array_column(SpecialVariant::cases(), 'value'),
            'exterior' => array_column(Exterior::cases(), 'value'),
            'kind' => array_column(ListingKind::cases(), 'value'),
            'sort' => array_keys(MarketSearch::SORTS),
        ]);
    }
}
