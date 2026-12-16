<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetListing;
use App\Mcp\Tools\SearchListings;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Open Float Server')]
#[Version('0.0.1')]
#[Instructions('OpenFloat is a marketplace for Counter-Strike 2 items. Use this server to retrieve public marketplace listings and their details.')]
class OpenFloatServer extends Server
{
    protected array $tools = [
        GetListing::class,
        SearchListings::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
