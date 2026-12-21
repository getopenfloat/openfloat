<?php

namespace App\Services;

use App\Enums\ListingKind;
use App\Enums\SpecialVariant;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MarketSearch
{
    // Sort option => [column, direction, label]. Relevance only applies to full-text searches, otherwise use newest.
    public const SORTS = [
        'relevance' => ['relevance', 'desc', 'Best match'],
        'newest' => ['published_at', 'desc', 'Newest'],
        'price_asc' => ['current_price', 'asc', 'Price: low to high'],
        'price_desc' => ['current_price', 'desc', 'Price: high to low'],
        'deadline' => ['deadline', 'asc', 'Ending soon'],
    ];

    public function __construct(private readonly array $filters) {}

    public static function rules(): array
    {
        return [
            'query' => ['nullable', 'string', 'max:100'],
            'fulltext' => ['nullable', 'boolean'],
            'kind' => ['nullable', Rule::enum(ListingKind::class)],
            'category' => ['nullable', 'string', 'max:200'],
            'collection' => ['nullable', 'string', 'max:200'],
            'rarity' => ['nullable', 'string', 'max:100'],
            'edition' => ['nullable', 'array'],
            'edition.*' => [Rule::enum(SpecialVariant::class)],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_float' => ['nullable', 'numeric', 'between:0,1'],
            'max_float' => ['nullable', 'numeric', 'between:0,1'],
            'pattern_seed' => ['nullable', 'integer', 'between:0,1000'],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ];
    }

    public function listings(): Builder
    {
        $sort = $this->filters['sort'] ?? 'relevance';
        if ($sort === 'relevance' && ! $this->fulltext()) {
            $sort = 'newest';
        }
        [$column, $direction] = self::SORTS[$sort];

        return $this->filteredListings()
            ->orderByRaw("$column $direction NULLS LAST")
            ->orderByDesc('id');
    }

    private function fulltext(): bool
    {
        return trim($this->filters['query'] ?? '') !== ''
            && filter_var($this->filters['fulltext'] ?? true, FILTER_VALIDATE_BOOLEAN);
    }

    private function filteredListings(?string $skipFacet = null): Builder
    {
        $filters = $this->filters;
        $query = trim($filters['query'] ?? '');
        $fulltext = $this->fulltext();
        $exact = $query !== '' && ! $fulltext;

        // $skipFacet skips one facet, so its counts aren't zeroed by its own selection.
        // Search rank into a plain column, so we can sort by it
        $market = Listing::activeForMarket()
            ->when($fulltext, fn (Builder $builder) => $builder->selectRaw(
                "(SELECT ts_rank(search_document, websearch_to_tsquery('simple', ?)) FROM listing_search WHERE listing_id = listing.id) AS relevance",
                [$query]
            ));

        return Listing::query()->fromSub($market, 'listing')->select('listing.*')
            ->when($fulltext, fn (Builder $builder) => $builder
                ->whereHas('search', fn (Builder $search) => $search->whereRaw("search_document @@ websearch_to_tsquery('simple', ?)", [$query])))
            ->when($exact, fn (Builder $builder) => $builder
                ->whereHas('snapshot', fn (Builder $snapshot) => $snapshot
                    ->whereRaw('lower(observed_name) = lower(?)', [$query])
                    ->orWhereHas('instance.variant.item', fn (Builder $item) => $item->whereRaw('lower(item.name) = lower(?)', [$query]))))
            ->when($skipFacet !== 'kind' ? ($filters['kind'] ?? null) : null, fn (Builder $builder, string $kind) => $builder->where('kind', $kind))
            ->when(isset($filters['min_price']), fn (Builder $builder) => $builder->where('current_price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn (Builder $builder) => $builder->where('current_price', '<=', $filters['max_price']))
            ->whereHas('snapshot.instance', fn (Builder $instance) => $instance
                ->when(isset($filters['min_float']), fn (Builder $builder) => $builder->where('float_value', '>=', $filters['min_float']))
                ->when(isset($filters['max_float']), fn (Builder $builder) => $builder->where('float_value', '<=', $filters['max_float']))
                ->when(isset($filters['exterior']), fn (Builder $builder) => $builder->whereRaw('get_exterior_from_float(float_value) = ?', [$filters['exterior']]))
                ->when(isset($filters['pattern_seed']), fn (Builder $builder) => $builder->where('pattern_seed', $filters['pattern_seed']))
                ->when($skipFacet !== 'edition' ? ($filters['edition'] ?? null) : null, fn (Builder $builder, array $editions) => $builder
                    ->whereHas('variant', fn (Builder $variant) => $variant->whereIn('edition', $editions)))
                ->whereHas('variant.item', fn (Builder $item) => $item
                    ->when($skipFacet !== 'rarity' ? ($filters['rarity'] ?? null) : null, fn (Builder $builder, string $rarity) => $builder
                        ->whereHas('rarity', fn (Builder $query) => $query->where('name', $rarity)))
                    ->when($skipFacet !== 'collection' ? ($filters['collection'] ?? null) : null, fn (Builder $builder, string $collection) => $builder
                        ->whereHas('collection', fn (Builder $builder) => $builder->where('name', $collection)))
                    // weapon/rifles/ak47 means we're searching for ak47
                    ->when($skipFacet !== 'category' ? ($filters['category'] ?? null) : null, fn (Builder $builder, string $path) => $builder
                        ->whereRaw('EXISTS (SELECT 1 FROM get_category_ancestors(item.category_id) a WHERE a.code = ?)', [Str::afterLast($path, '/')]))));
    }

    // Each facet counted without its own filter.
    public function facetCounts(): array
    {
        $joined = fn (?string $skipFacet) => $this->filteredListings($skipFacet)
            ->join('item_snapshot as snap', 'snap.id', '=', 'listing.snapshot_id')
            ->join('item_instance as inst', 'inst.id', '=', 'snap.instance_id')
            ->join('item_variant as var', 'var.id', '=', 'inst.variant_id')
            ->join('item', 'item.id', '=', 'var.item_id');

        $countBy = fn (Builder $query, string $column) => $query
            ->select(["$column as facet"])->selectRaw('count(*) as aggregate')
            ->groupBy($column)->pluck('aggregate', 'facet');

        return [
            'kind' => $countBy($this->filteredListings(skipFacet: 'kind'), 'kind'),
            'categoryTotal' => $this->filteredListings(skipFacet: 'category')->count(),
            'edition' => $countBy($joined('edition'), 'var.edition'),
            'rarity' => $countBy($joined('rarity')->join('rarity', 'rarity.id', '=', 'item.rarity_id'), 'rarity.name'),
            'collection' => $countBy($joined('collection')->join('collection', 'collection.id', '=', 'item.collection_id'), 'collection.name'),
            'category' => $countBy($joined('category')->joinLateral('SELECT * FROM get_category_ancestors(item.category_id)', 'anc'), 'anc.code'),
        ];
    }
}
