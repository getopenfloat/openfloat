@use('App\Enums\Exterior')
@use('Illuminate\Support\Str')
@use('App\Enums\SpecialVariant')

@extends('layouts.app')

@section('title', 'Market | OpenFloat')

@php
    $minFloat = $filters['min_float'] ?? null;
    $maxFloat = $filters['max_float'] ?? null;
    // The slider defaults; the number inputs above stay empty when unset.
    $floatMin = $minFloat ?? 0;
    $floatMax = $maxFloat ?? 1;
    $editions = $filters['edition'] ?? [];
    $selectedCollection = $filters['collection'] ?? null;
    $selectedKind = $filters['kind'] ?? '';
    $selectedRarity = $filters['rarity'] ?? null;
    // Is this preset currently selected?
    $isPreset = fn(Exterior $exterior) => (float) $floatMin === $exterior->minFloat() &&
        (float) $floatMax === $exterior->maxFloat();
    // Category counts are keyed by the last path segment (the category code).
    $categoryCount = fn(string $path) => (int) ($facetCounts['category'][Str::afterLast($path, '/')] ?? 0);
    $listingsTotal = $listings->total();
    $nextPageUrl = $listings->nextPageUrl();
@endphp

@section('content')
    <h1 class="sr-only">Market</h1>
    <div class="grid items-start gap-6 lg:grid-cols-[min(17rem,33%)_minmax(0,1fr)]">
        {{-- On desktop the sidebar stays in view and scrolls on its own. --}}
        <form class="card p-4 lg:sticky lg:top-6 lg:max-h-[calc(100vh-3rem)] lg:overflow-y-auto lg:overscroll-contain"
            id="market-filters" method="GET" action="{{ route('market') }}" role="search" data-market-filters>
            {{-- It's the category menus in the toolbar that set this! --}}
            <input type="hidden" name="category" value="{{ $filters['category'] ?? '' }}">
            {{-- Collapsed on small screens by market-filters.js --}}
            <details class="group" open data-filters-panel>
                <summary class="flex cursor-pointer list-none items-center justify-between font-bold lg:hidden">
                    Filters
                    <x-icons.chevron class="h-4 w-4 transition-transform group-open:rotate-180" />
                </summary>

                <div class="divide-border flex flex-col divide-y max-lg:mt-4">
                    <div class="flex items-center justify-between pb-2">
                        <h2 class="hidden font-bold lg:block">Filters</h2>
                        <a class="btn btn-ghost btn-xs ml-auto" href="{{ route('market') }}">Reset all</a>
                    </div>

                    {{-- Price section (empty means no limit) --}}
                    <div class="filter-section">
                        <fieldset>
                            <legend class="filter-heading">Price</legend>
                            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,6rem),1fr))] gap-2">
                                @foreach (['min_price' => 'From', 'max_price' => 'To'] as $name => $label)
                                    <div class="relative">
                                        <label class="sr-only" for="{{ $name }}">{{ $label }}, in
                                            credits</label>
                                        <input class="input w-full pr-8" id="{{ $name }}" name="{{ $name }}"
                                            type="number" min="0" step="0.01" inputmode="decimal"
                                            placeholder="{{ $label }}" value="{{ $filters[$name] ?? '' }}">
                                        <x-credit amount=""
                                            class="text-foreground-muted pointer-events-none absolute right-3 top-1/2 -translate-y-1/2" />
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>

                    {{-- Edition checkboxes section --}}
                    <div class="filter-section">
                        <fieldset>
                            {{-- The legend aria-label keeps the help tip out of this heading's accessible name --}}
                            <legend class="filter-heading" aria-label="Edition"><x-help-tip
                                    text="StatTrak™ items count kills. Souvenir items come from Major tournaments. Each edition is priced separately.">Edition</x-help-tip>
                            </legend>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach (SpecialVariant::cases() as $edition)
                                    @php($editionCount = $facetCounts['edition'][$edition->value] ?? 0)
                                    <label @class([
                                        'filter-option',
                                        'opacity-50' =>
                                            (int) $editionCount === 0 && !in_array($edition->value, $editions),
                                    ])>
                                        <input name="edition[]" type="checkbox" value="{{ $edition->value }}"
                                            @checked(in_array($edition->value, $editions))>
                                        <span class="{{ $edition->color() }}">{{ $edition->label() }}
                                            <span class="text-foreground-muted"
                                                data-facet-count="edition:{{ $edition->value }}">({{ $editionCount }})</span></span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>

                    {{-- Wear selection section --}}
                    <div class="filter-section relative" data-wear-section>
                        <fieldset>
                            {{-- The legend aria-label keeps the help tip out of this heading's accessible name --}}
                            <legend class="filter-heading" aria-label="Wear"><x-help-tip
                                    text="Float measures wear from 0 to 1. Lower values look cleaner.">Wear</x-help-tip>
                            </legend>
                            <button class="btn btn-ghost btn-xs absolute right-0 top-3" type="button"
                                data-wear-reset>Reset</button>
                            {{-- Two dimmed bars (one from the left and one from the right) --}}
                            <div class="wear-slider" data-wear-slider
                                style="--min: {{ $floatMin }}; --max: {{ $floatMax }}">
                                <x-wear-bar class="absolute inset-x-0 top-1/2 -translate-y-1/2" />
                                <div class="wear-dim left-0" style="width: calc(var(--min) * 100%)"></div>
                                <div class="wear-dim right-0" style="width: calc((1 - var(--max)) * 100%)"></div>
                                <label class="sr-only" for="min-float-range">Minimum float</label>
                                <input class="wear-range" id="min-float-range" type="range" min="0" max="1"
                                    step="0.01" value="{{ $floatMin }}" data-wear-range="min">
                                <label class="sr-only" for="max-float-range">Maximum float</label>
                                <input class="wear-range" id="max-float-range" type="range" min="0" max="1"
                                    step="0.01" value="{{ $floatMax }}" data-wear-range="max">
                            </div>
                            {{-- The actual float inputs (what really gets submitted - the rest just follows) --}}
                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <label class="text-foreground-muted text-xs">Minimum
                                    <input class="input mt-1 w-full text-base" id="min_float" name="min_float"
                                        data-wear-input="min" type="number" min="0" max="1" step="0.01"
                                        inputmode="decimal" placeholder="0.00" value="{{ $minFloat }}">
                                </label>
                                <label class="text-foreground-muted text-xs">Maximum
                                    <input class="input mt-1 w-full text-base" id="max_float" name="max_float"
                                        data-wear-input="max" type="number" min="0" max="1" step="0.01"
                                        inputmode="decimal" placeholder="1.00" value="{{ $maxFloat }}">
                                </label>
                            </div>
                            {{-- Exterior buttons --}}
                            <div class="mt-3 grid grid-cols-5 gap-1">
                                @foreach (Exterior::cases() as $exterior)
                                    <button class="btn btn-xs" type="button" data-wear-preset
                                        data-min="{{ $exterior->minFloat() }}" data-max="{{ $exterior->maxFloat() }}"
                                        title="{{ $exterior->label() }}, {{ $exterior->floatRange() }}"
                                        aria-pressed="{{ $isPreset($exterior) ? 'true' : 'false' }}">{{ $exterior->shortLabel() }}<span
                                            class="sr-only">, {{ $exterior->label() }}</span></button>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>

                    {{-- Paint seed section --}}
                    <div class="filter-section">
                        <x-help-tip class="filter-heading"
                            text="Sets where the paint pattern sits on the item. It matters for patterns like Case Hardened and Fade."><label
                                for="pattern_seed">Paint seed</label></x-help-tip>
                        <input class="input w-full" id="pattern_seed" name="pattern_seed" type="number" min="0"
                            max="1000" step="1" placeholder="0 to 1000"
                            value="{{ $filters['pattern_seed'] ?? '' }}">
                    </div>

                    {{-- Collection + rarity section --}}
                    <div class="filter-section grid grid-cols-2 gap-2">
                        <div class="min-w-0">
                            <label class="filter-heading" for="collection">Collection</label>
                            <select class="input select-truncate w-full" id="collection" name="collection">
                                <option value="">Any</option>
                                @foreach ($collections as $collection)
                                    @php($collectionCount = $facetCounts['collection'][$collection] ?? 0)
                                    <option value="{{ $collection }}"
                                        data-facet-count="collection:{{ $collection }}" @selected($selectedCollection === $collection)
                                        @disabled((int) $collectionCount === 0 && $selectedCollection !== $collection)>
                                        {{ $collection }} ({{ $collectionCount }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="min-w-0">
                            <label class="filter-heading" for="rarity">Rarity</label>
                            <select class="input select-truncate w-full" id="rarity" name="rarity">
                                <option value="">Any</option>
                                @foreach ($rarities as $rarity)
                                    @php($rarityCount = $facetCounts['rarity'][$rarity->name] ?? 0)
                                    <option value="{{ $rarity->name }}" data-facet-count="rarity:{{ $rarity->name }}"
                                        @selected($rarity->name === $selectedRarity) @disabled((int) $rarityCount === 0 && $rarity->name !== $selectedRarity)>
                                        {{ $rarity->name }} ({{ $rarityCount }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="pt-4">
                        <button class="btn btn-sm w-full" type="submit">Apply filters</button>
                    </div>
                </div>
            </details>
        </form>

        <div class="min-w-0" data-market-scroll>
            <div class="mb-3 flex flex-wrap items-center gap-3">
                {{-- Menus per current categories, and the [+] "drills" into the next ones --}}
                <nav class="flex flex-wrap items-center gap-1" aria-label="Category">
                    @foreach ($categoryMenus as $menu)
                        @if (!$loop->first)
                            <x-icons.chevron direction="right" class="text-foreground-muted size-3.5" />
                        @endif
                        <div class="relative" data-dropdown>
                            <button class="btn btn-ghost btn-sm" type="button" data-dropdown-trigger
                                aria-expanded="false">
                                {{ $menu['label'] }}
                                <x-icons.chevron direction="down" class="size-3" />
                            </button>
                            <div class="absolute left-0 top-full z-50 w-48 pt-1" data-dropdown-panel hidden>
                                <div class="border-border bg-card rounded-lg border p-1 shadow-lg">
                                    @if ($loop->first && $menu['path'] !== '')
                                        <a class="btn btn-ghost btn-sm w-full justify-start" data-category-link
                                            data-category="" {{-- market-filters.js deletes the category param for this empty value --}}
                                            href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}">All
                                            categories
                                            <span class="text-foreground-muted"
                                                data-facet-count="category:">({{ $facetCounts['categoryTotal'] }})</span></a>
                                    @endif
                                    @foreach ($menu['options'] as $path => $name)
                                        @php($pathCount = $categoryCount($path))
                                        <a @class([
                                            'btn btn-ghost btn-sm w-full justify-start',
                                            'opacity-50' => $pathCount === 0,
                                        ]) data-category-link
                                            data-category="{{ $path }}"
                                            href="{{ request()->fullUrlWithQuery(['category' => $path, 'page' => null]) }}"
                                            @if ($path === $menu['path']) aria-current="page" @endif>{{ $name }}
                                            <span class="text-foreground-muted"
                                                data-facet-count="category:{{ $path }}">({{ $pathCount }})</span></a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    @if ($categoryChildren !== [])
                        <x-icons.chevron direction="right" class="text-foreground-muted size-3.5" />
                        <div class="relative" data-dropdown>
                            <button class="btn btn-sm btn-square" type="button" data-dropdown-trigger
                                aria-expanded="false" aria-label="Filter by subcategory" title="Filter by subcategory">
                                <x-icons.plus class="size-4" />
                            </button>
                            <div class="absolute left-0 top-full z-50 w-48 pt-1" data-dropdown-panel hidden>
                                <div class="border-border bg-card rounded-lg border p-1 shadow-lg">
                                    @foreach ($categoryChildren as $path => $name)
                                        @php($pathCount = $categoryCount($path))
                                        <a @class([
                                            'btn btn-ghost btn-sm w-full justify-start',
                                            'opacity-50' => $pathCount === 0,
                                        ]) data-category-link
                                            data-category="{{ $path }}"
                                            href="{{ request()->fullUrlWithQuery(['category' => $path, 'page' => null]) }}">{{ $name }}
                                            <span class="text-foreground-muted"
                                                data-facet-count="category:{{ $path }}">({{ $pathCount }})</span></a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </nav>

                <div class="ml-auto flex flex-wrap items-center justify-end gap-2">
                    <label class="sr-only" for="kind">Listing type</label>
                    <select class="input" id="kind" name="kind" form="market-filters">
                        @foreach (['' => 'All listings', 'fixed_price' => 'Buy now', 'auction' => 'Auctions'] as $value => $label)
                            @php($kindCount = $value === '' ? (int) ($facetCounts['kind']['auction'] ?? 0) + (int) ($facetCounts['kind']['fixed_price'] ?? 0) : (int) ($facetCounts['kind'][$value] ?? 0))
                            <option value="{{ $value }}" data-facet-count="kind:{{ $value }}"
                                @selected($selectedKind === $value) @disabled($kindCount === 0 && $selectedKind !== $value)>
                                {{ $label }} ({{ $kindCount }})</option>
                        @endforeach
                    </select>
                    <label class="sr-only" for="sort">Sort by</label>
                    <select class="input" id="sort" name="sort" form="market-filters">
                        @foreach ($sorts as $value => [$_, $__, $label])
                            <option value="{{ $value === 'relevance' ? '' : $value }}" @selected(($filters['sort'] ?? 'relevance') === $value)>
                                {{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Above the results, but still part of the filters form (form="market-filters") --}}
            <div class="mb-4 flex flex-wrap gap-2">
                <div class="relative min-w-40 grow basis-full sm:basis-0">
                    <x-icons.search
                        class="text-foreground-muted pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2"
                        stroke-width="2" />
                    <label class="sr-only" for="query">Search listings</label>
                    <input class="input w-full pl-9" id="query" name="query" type="search" form="market-filters"
                        value="{{ $query }}" maxlength="100" placeholder="Search skins, stickers, cases...">
                </div>
                <fieldset class="segmented border-border whitespace-nowrap border">
                    <legend class="sr-only">Search mode</legend>
                    <label><input name="fulltext" type="radio" value="" form="market-filters"
                            @checked($filters['fulltext'] ?? true)>Full text</label>
                    <label><input name="fulltext" type="radio" value="0" form="market-filters"
                            @checked(!($filters['fulltext'] ?? true))>Exact name</label>
                </fieldset>
            </div>

            <p class="sr-only" role="status" data-market-status data-total="{{ $listingsTotal }}">
                @if ($listingsTotal === 0)
                    No listings match your search and filters.
                @else
                    {{ $listingsTotal }} {{ Str::plural('listing', $listingsTotal) }} found.
                @endif
            </p>

            <div class="alert alert-error mb-4 flex-wrap" data-market-error hidden>
                <x-icons.x-circle class="h-6 w-6 shrink-0" />
                <span class="flex-1">Could not update the listings. The results shown are from your previous
                    search.</span>
                <button class="btn btn-sm" type="button" data-market-retry>Retry</button>
            </div>

            {{-- The listings! market-filters.js swaps these when a filter changes --}}
            <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,16rem),1fr))] gap-4" data-market-items
                data-live-listings data-context="market" data-events-url="{{ route('listings.live.events') }}">
                @include('partials.market-listings', ['listings' => $listings])
                @if ($listings->isEmpty())
                    <p class="card text-foreground-muted col-span-full p-6" data-live-empty>
                        No listings match your search and filters.
                    </p>
                @endif
            </div>

            {{-- Load-more button; market-scroll.js also loads the next page automatically (via IntersectionObserver) as it nears the viewport --}}
            <div class="mt-6 flex flex-col items-center gap-2" data-market-more>
                @if ($nextPageUrl)
                    <p class="text-destructive text-sm" data-market-more-error hidden>Could not load more listings.
                        Select Load more listings to try again.</p>
                    <a class="btn" href="{{ $nextPageUrl }}" data-market-more-link>Load more listings</a>
                @endif
            </div>
        </div>
    </div>
@endsection
