<?php

namespace App\Mcp\Tools;

use App\Enums\Exterior;
use App\Enums\ListingKind;
use App\Enums\SpecialVariant;
use App\Models\Listing;
use App\Services\MarketSearch;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('search_listings')]
#[Description('Search active OpenFloat listings by name and filters. Prices are in credits and include leading bids. Pass a result id to get_listing for attachments and seller details.')]
class SearchListings extends Tool
{
    private const PAGE_SIZE = 10;

    private const MAX_PAGE_SIZE = 25;

    public function handle(Request $request): ResponseFactory
    {
        $filters = $request->validate([
            ...MarketSearch::rules(),
            'exterior' => [Rule::enum(Exterior::class)],
            'page' => ['integer', 'between:1,1000000'],
            'per_page' => ['integer', 'between:1,'.self::MAX_PAGE_SIZE],
        ]);

        $results = (new MarketSearch($filters))->listings()
            ->with('snapshot.instance')
            ->paginate(perPage: $filters['per_page'] ?? self::PAGE_SIZE, page: $filters['page'] ?? 1);

        return Response::structured([
            'total' => $results->total(),
            'page' => $results->currentPage(),
            'next_page' => $results->hasMorePages() ? $results->currentPage() + 1 : null,
            'listings' => $results->getCollection()->map(fn (Listing $listing) => [
                'id' => $listing->id,
                'name' => $listing->snapshot->observed_name,
                'kind' => $listing->kind->value,
                'price' => $listing->current_price,
                'float' => $listing->snapshot->instance->float_value,
                'exterior' => $listing->snapshot->instance->exterior()?->label(),
                'deadline' => $listing->deadline?->toIso8601String(),
                'url' => route('listings.show', $listing),
            ])->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(100)->description('Search terms, e.g. AK-47 Redline. Omit to browse.'),
            'fulltext' => $schema->boolean()->description('Defaults to true. Set false for an exact item name.'),
            'kind' => $schema->string()->enum(ListingKind::class),
            'category' => $schema->string()->max(200)->description('Category code or path, e.g. weapon/rifles/ak47.'),
            'collection' => $schema->string()->max(200)->description('Exact collection name.'),
            'rarity' => $schema->string()->max(100)->description('Exact rarity name.'),
            'edition' => $schema->array()->items($schema->string()->enum(SpecialVariant::class)),
            'exterior' => $schema->string()->enum(Exterior::class),
            'min_price' => $schema->number()->min(0),
            'max_price' => $schema->number()->min(0),
            'min_float' => $schema->number()->min(0)->max(1),
            'max_float' => $schema->number()->min(0)->max(1),
            'pattern_seed' => $schema->integer()->min(0)->max(1000),
            'sort' => $schema->string()->enum(array_keys(MarketSearch::SORTS))->description('Defaults to relevance for text searches, newest otherwise.'),
            'page' => $schema->integer()->min(1)->max(1000000),
            'per_page' => $schema->integer()->min(1)->max(self::MAX_PAGE_SIZE)->default(self::PAGE_SIZE),
        ];
    }
}
