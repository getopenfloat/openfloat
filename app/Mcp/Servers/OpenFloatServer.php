<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetAttachmentPrices;
use App\Mcp\Tools\GetListing;
use App\Mcp\Tools\GetMarketFilters;
use App\Mcp\Tools\GetPriceHistory;
use App\Mcp\Tools\GetSimilarListings;
use App\Mcp\Tools\SearchListings;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Open Float Server')]
#[Version('0.0.1')]
#[Instructions('OpenFloat is a marketplace for Counter-Strike 2 items. Use get_market_filters to discover search values, then search_listings to find public listing IDs. Prices are in OpenFloat credits.')]
class OpenFloatServer extends Server
{
    protected array $tools = [
        GetListing::class,
        GetAttachmentPrices::class,
        GetMarketFilters::class,
        GetPriceHistory::class,
        GetSimilarListings::class,
        SearchListings::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
