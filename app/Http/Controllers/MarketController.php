<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Listing;
use App\Models\Rarity;
use App\Services\MarketSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketController extends Controller
{
    public function __invoke(Request $request): View|JsonResponse
    {
        // Accept "true"/"false" query strings as documented in A7 (R201) alongside "1"/"0".
        if (is_string($request->query('fulltext'))) {
            $normalized = match (strtolower($request->query('fulltext'))) {
                'true' => '1',
                'false' => '0',
                default => $request->query('fulltext'),
            };
            $request->merge(['fulltext' => $normalized]);
        }

        // Validate the rules, then create a MarketSearch instance with the filters. Get the listings, paginate them, and return either JSON or a view.
        $filters = $request->validate(MarketSearch::rules());
        $query = trim($filters['query'] ?? '');
        $search = new MarketSearch($filters);

        $listings = $search->listings()
            ->with([
                'leadingBid',
                ...Listing::ITEM_RELATIONS,
            ])
            ->withCount(['bids', 'followers'])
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
            'sorts' => MarketSearch::SORTS,
            'categoryMenus' => $categoryMenus,
            'categoryChildren' => $categoryChildren,
            'collections' => Collection::orderBy('name')->pluck('name'),
            // Some rarity names repeat across item types, with the same colour.
            'rarities' => Rarity::orderBy('name')->get()->unique('name'),
            'facetCounts' => $search->facetCounts(),
        ]);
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
