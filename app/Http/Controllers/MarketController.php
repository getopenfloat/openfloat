<?php

namespace App\Http\Controllers;

use App\Enums\SpecialVariant;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Listing;
use App\Models\Rarity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MarketController extends Controller
{
    // Sort option => [column, direction, label]. Relevance only applies to full-text searches, otherwise its newest.
    public const SORTS = [
        'relevance' => ['relevance', 'desc', 'Best match'],
        'newest' => ['published_at', 'desc', 'Newest'],
        'price_asc' => ['current_price', 'asc', 'Price: low to high'],
        'price_desc' => ['current_price', 'desc', 'Price: high to low'],
        'deadline' => ['deadline', 'asc', 'Ending soon'],
    ];

    public function __invoke(Request $request): View|JsonResponse
    {
        $filters = $request->validate([
            'query' => ['nullable', 'string', 'max:100'],
            'fulltext' => ['nullable', 'boolean'],
            'kind' => ['nullable', Rule::in(['auction', 'fixed_price'])],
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
        ]);
        $query = trim($filters['query'] ?? '');
        $fulltext = $query !== '' && ($filters['fulltext'] ?? true);
        $exact = $query !== '' && ! $fulltext;
        $sort = $filters['sort'] ?? 'relevance';
        if ($sort === 'relevance' && ! $fulltext) {
            $sort = 'newest';
        }
        [$sortColumn, $sortDirection] = self::SORTS[$sort];

        $listings = $this->filteredListings($filters, $query, $fulltext, $exact)
            ->with([
                'leadingBid',
                ...Listing::ITEM_RELATIONS,
            ])
            ->withCount(['bids', 'followers'])
            ->orderByRaw("$sortColumn $sortDirection NULLS LAST")
            ->orderByDesc('id')
            ->paginate(16)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('partials.market-listings', compact('listings'))->render(),
                'next_page_url' => $listings->nextPageUrl(),
            ]);
        }

        $tree = $this->categoryTree(Category::orderBy('name')->get()->groupBy('parent_id'));
        [$categoryMenus, $categoryChildren] = $this->categoryMenus($tree, $filters['category'] ?? '');

        return view('pages.market', [
            'listings' => $listings,
            'filters' => $filters,
            'query' => $query,
            'sorts' => self::SORTS,
            'categoryMenus' => $categoryMenus,
            'categoryChildren' => $categoryChildren,
            'collections' => Collection::orderBy('name')->pluck('name'),
            // Some rarity names repeat across item types, with the same colour.
            'rarities' => Rarity::orderBy('name')->get()->unique('name'),
            'facetCounts' => $this->facetCounts($filters, $query, $fulltext, $exact),
        ]);
    }

    private function filteredListings(array $filters, string $query, bool $fulltext, bool $exact, ?string $except = null): Builder
    {
        // $except skips one facet, so its counts aren't zeroed by its own selection.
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
                ->whereHas('snapshot', fn (Builder $snapshot) => $snapshot->whereRaw('lower(observed_name) = lower(?)', [$query])))
            ->when($except !== 'kind' ? ($filters['kind'] ?? null) : null, fn (Builder $builder, string $kind) => $builder->where('kind', $kind))
            ->when($filters['min_price'] ?? null, fn (Builder $builder, $price) => $builder->where('current_price', '>=', $price))
            ->when($filters['max_price'] ?? null, fn (Builder $builder, $price) => $builder->where('current_price', '<=', $price))
            ->whereHas('snapshot.instance', fn (Builder $instance) => $instance
                ->when($filters['min_float'] ?? null, fn (Builder $builder, $float) => $builder->where('float_value', '>=', $float))
                ->when($filters['max_float'] ?? null, fn (Builder $builder, $float) => $builder->where('float_value', '<=', $float))
                ->when(isset($filters['pattern_seed']), fn (Builder $builder) => $builder->where('pattern_seed', $filters['pattern_seed']))
                ->when($except !== 'edition' ? ($filters['edition'] ?? null) : null, fn (Builder $builder, array $editions) => $builder
                    ->whereHas('variant', fn (Builder $variant) => $variant->whereIn('edition', $editions)))
                ->whereHas('variant.item', fn (Builder $item) => $item
                    ->when($except !== 'rarity' ? ($filters['rarity'] ?? null) : null, fn (Builder $builder, string $rarity) => $builder
                        ->whereHas('rarity', fn (Builder $query) => $query->where('name', $rarity)))
                    ->when($except !== 'collection' ? ($filters['collection'] ?? null) : null, fn (Builder $builder, string $collection) => $builder
                        ->whereHas('collection', fn (Builder $builder) => $builder->where('name', $collection)))
                    // weapon/rifles/ak47 means we're searching for ak47
                    ->when($except !== 'category' ? ($filters['category'] ?? null) : null, fn (Builder $builder, string $path) => $builder
                        ->whereRaw('EXISTS (SELECT 1 FROM get_category_ancestors(item.category_id) a WHERE a.code = ?)', [Str::afterLast($path, '/')]))));
    }

    // Each facet counted without its own filter.
    private function facetCounts(array $filters, string $query, bool $fulltext, bool $exact): array
    {
        $joined = fn (?string $except) => $this->filteredListings($filters, $query, $fulltext, $exact, $except)
            ->join('item_snapshot as snap', 'snap.id', '=', 'listing.snapshot_id')
            ->join('item_instance as inst', 'inst.id', '=', 'snap.instance_id')
            ->join('item_variant as var', 'var.id', '=', 'inst.variant_id')
            ->join('item', 'item.id', '=', 'var.item_id');

        return [
            'kind' => $this->filteredListings($filters, $query, $fulltext, $exact, 'kind')
                ->select(['kind as facet'])->selectRaw('count(*) as aggregate')
                ->groupBy('kind')->pluck('aggregate', 'facet'),
            'categoryTotal' => $this->filteredListings($filters, $query, $fulltext, $exact, 'category')->count(),
            'edition' => $joined('edition')
                ->select(['var.edition as facet'])->selectRaw('count(*) as aggregate')
                ->groupBy('var.edition')->pluck('aggregate', 'facet'),
            'rarity' => $joined('rarity')
                ->join('rarity', 'rarity.id', '=', 'item.rarity_id')
                ->select(['rarity.name as facet'])->selectRaw('count(*) as aggregate')
                ->groupBy('rarity.name')->pluck('aggregate', 'facet'),
            'collection' => $joined('collection')
                ->join('collection', 'collection.id', '=', 'item.collection_id')
                ->select(['collection.name as facet'])->selectRaw('count(*) as aggregate')
                ->groupBy('collection.name')->pluck('aggregate', 'facet'),
            // Ancestor codes give subtree counts for every category menu level at once.
            'category' => $joined('category')
                ->joinLateral('SELECT * FROM get_category_ancestors(item.category_id)', 'anc')
                ->select(['anc.code as facet'])->selectRaw('count(*) as aggregate')
                ->groupBy('anc.code')->pluck('aggregate', 'facet'),
        ];
    }

    /** Category tree into [path => node] nodes, e.g. weapon/rifles, with their children. */
    private function categoryTree($childrenByParentId, ?int $parentId = null, string $parentPath = ''): array
    {
        $tree = [];
        foreach ($childrenByParentId->get($parentId ?? '', []) as $category) {
            $path = ltrim($parentPath.'/'.$category->code, '/');
            $tree[$path] = [
                'name' => $category->name,
                'children' => $this->categoryTree($childrenByParentId, $category->id, $path),
            ];
        }

        return $tree;
    }

    /**
     * Builds the category menus above the results. For the chosen category weapon/rifles the bar reads
     * "Weapons > Rifles > [+]", which comes back as:
     *
     * - menus:
     *     [label 'Weapons', path 'weapon',         options: weapon => Weapons, agent => Agents, ...]
     *     [label 'Rifles',  path 'weapon/rifles',  options: weapon/pistols => Pistols, weapon/rifles => Rifles, ...]
     * - children (the [+] button):
     *     [weapon/rifles/ak47 => 'AK-47', weapon/rifles/awp => 'AWP', ...]
     *
     * With nothing chosen, or a path that does not exist, it returns the first menu with "All categories" and no children
     */
    private function categoryMenus(array $tree, string $selected): array
    {
        $topFallback = ['label' => 'All categories', 'path' => '', 'options' => $this->categoryNames($tree)];
        $menus = [];
        $level = $tree;
        $path = '';
        foreach (explode('/', $selected) as $code) {
            // Add to the path our current code; remove trailing /
            $path = ltrim($path.'/'.$code, '/');
            if (! isset($level[$path])) {
                // Nothing chosen or an outdated path!
                return [[$topFallback], []];
            }
            $menus[] = ['label' => $level[$path]['name'], 'path' => $path, 'options' => $this->categoryNames($level)];
            $level = $level[$path]['children'];
        }

        return [$menus, $this->categoryNames($level)];
    }

    /** Level of the category tree to [path => name] (for the categoryMenus children) */
    private function categoryNames(array $level): array
    {
        $names = [];
        foreach ($level as $path => $node) {
            $names[$path] = $node['name'];
        }

        return $names;
    }
}
