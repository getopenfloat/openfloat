@use('App\Enums\Exterior')
@use('App\Enums\SpecialVariant')

@extends('layouts.app')

@section('title', 'Market | OpenFloat')

@php
    $minFloat = $filters['min_float'] ?? null;
    $maxFloat = $filters['max_float'] ?? null;
    $editions = $filters['edition'] ?? [];
    $selectedRarity = $filters['rarity'] ?? null;
    $editionColors = [
        SpecialVariant::StatTrak->value => 'text-orange-700 dark:text-orange-400',
        SpecialVariant::Souvenir->value => 'text-yellow-600 dark:text-yellow-400',
        SpecialVariant::Genuine->value => 'text-emerald-700 dark:text-emerald-400',
    ];
    // Is this preset currently selected?
    $isPreset = function (Exterior $exterior) use ($minFloat, $maxFloat) {
        $min = (float) ($minFloat ?? 0);
        $max = (float) ($maxFloat ?? 1);
        return $min === $exterior->minFloat() && $max === $exterior->maxFloat();
    };
    // Category counts are keyed by the last path segment (the category code).
    $categoryCount = fn(string $path) => (int) ($facetCounts['category'][
        str_contains($path, '/') ? substr(strrchr($path, '/'), 1) : $path
    ] ?? 0);
@endphp

@section('content')
    <div class="grid items-start gap-6 lg:grid-cols-[17rem_1fr]">
        {{-- On desktop the sidebar stays in view and scrolls on its own. --}}
        <form
            class="border-border bg-card rounded-xl border p-4 lg:sticky lg:top-6 lg:max-h-[calc(100vh-3rem)] lg:overflow-y-auto lg:overscroll-contain"
            id="market-filters" method="GET" action="{{ route('market') }}" role="search" data-market-filters>
            {{-- It's the category menus in the toolbar that set this! --}}
            <input type="hidden" name="category" value="{{ $filters['category'] ?? '' }}">
            {{-- Collapsed on small screens by market-filters.js --}}
            <details class="group" open data-filters-panel>
                <summary class="flex cursor-pointer list-none items-center justify-between font-bold lg:hidden">
                    Search and filters
                    <x-icons.chevron class="h-4 w-4 transition-transform group-open:rotate-180" />
                </summary>

                <div class="divide-border flex flex-col divide-y max-lg:mt-4">
                    {{-- Search + FTS toggle section --}}
                    <div class="flex flex-col gap-2 pb-4">
                        <div class="flex items-center justify-between">
                            <h2 class="hidden font-bold lg:block">Filters</h2>
                            <a class="btn btn-ghost btn-xs ml-auto" href="{{ route('market') }}">Reset all</a>
                        </div>
                        <div class="relative">
                            <x-icons.search
                                class="text-foreground-muted pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2"
                                stroke-width="2" />
                            <label class="sr-only" for="query">Search listings</label>
                            <input class="input w-full pl-9" id="query" name="query" type="search"
                                value="{{ $query }}" maxlength="100" placeholder="Search items">
                        </div>
                        <fieldset class="segmented">
                            <legend class="sr-only">Search mode</legend>
                            <label><input name="fulltext" type="radio" value="" @checked($filters['fulltext'] ?? true)>Full
                                text</label>
                            <label><input name="fulltext" type="radio" value="0" @checked(!($filters['fulltext'] ?? true))>Exact
                                name</label>
                        </fieldset>
                    </div>

                    {{-- Price section (empty means no limit) --}}
                    <section class="filter-section" role="group">
                        <h2 class="filter-heading" id="price-heading">Price</h2>
                        <div class="grid grid-cols-2 gap-2">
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
                    </section>

                    {{-- Edition checkboxes section --}}
                    <section class="filter-section" role="group">
                        <h2 class="filter-heading" id="edition-heading">Edition</h2>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (SpecialVariant::cases() as $edition)
                                <label @class([
                                    'filter-option',
                                    'opacity-50' =>
                                        ((int) ($facetCounts['edition'][$edition->value] ?? 0)) === 0 &&
                                        !in_array($edition->value, $editions),
                                ])>
                                    <input name="edition[]" type="checkbox" value="{{ $edition->value }}"
                                        @checked(in_array($edition->value, $editions))>
                                    <span class="{{ $editionColors[$edition->value] ?? '' }}">{{ $edition->label() }}
                                        <span class="text-foreground-muted"
                                            data-facet-count="edition:{{ $edition->value }}">({{ $facetCounts['edition'][$edition->value] ?? 0 }})</span></span>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    {{-- Wear selection section --}}
                    <section class="filter-section" role="group">
                        <div class="mb-3 flex items-center justify-between">
                            <h2 class="text-sm font-semibold" id="wear-heading">Wear</h2>
                            <button class="btn btn-ghost btn-xs" type="button" data-wear-reset>Reset</button>
                        </div>
                        {{-- Two dimmed bars (one from the left and one from the right) --}}
                        <div class="wear-slider" data-wear-slider
                            style="--min: {{ $minFloat ?? 0 }}; --max: {{ $maxFloat ?? 1 }}">
                            <x-wear-bar class="absolute inset-x-0 top-1/2 -translate-y-1/2" />
                            <div class="wear-dim left-0" style="width: calc(var(--min) * 100%)"></div>
                            <div class="wear-dim right-0" style="width: calc((1 - var(--max)) * 100%)"></div>
                            <input class="wear-range" type="range" min="0" max="1" step="0.01"
                                value="{{ $minFloat ?? 0 }}" aria-label="Minimum float" data-wear-range="min">
                            <input class="wear-range" type="range" min="0" max="1" step="0.01"
                                value="{{ $maxFloat ?? 1 }}" aria-label="Maximum float" data-wear-range="max">
                        </div>
                        {{-- The actual float inputs (what really gets submitted - the rest just follows) --}}
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <label class="text-foreground-muted text-xs">Minimum
                                <input class="input mt-1 w-full text-base" id="min_float" name="min_float"
                                    type="number" min="0" max="1" step="0.01" inputmode="decimal"
                                    placeholder="0.00" value="{{ $minFloat }}">
                            </label>
                            <label class="text-foreground-muted text-xs">Maximum
                                <input class="input mt-1 w-full text-base" id="max_float" name="max_float"
                                    type="number" min="0" max="1" step="0.01" inputmode="decimal"
                                    placeholder="1.00" value="{{ $maxFloat }}">
                            </label>
                        </div>
                        {{-- Exterior buttons --}}
                        <div class="mt-3 grid grid-cols-5 gap-1">
                            @foreach (Exterior::cases() as $exterior)
                                <button class="btn btn-secondary btn-xs" type="button" data-wear-preset
                                    data-min="{{ $exterior->minFloat() }}" data-max="{{ $exterior->maxFloat() }}"
                                    {{-- Accessible! --}}
                                    title="{{ $exterior->label() }}, {{ $exterior->floatRange() }}"
                                    aria-label="{{ $exterior->label() }}"
                                    aria-pressed="{{ $isPreset($exterior) ? 'true' : 'false' }}">{{ $exterior->shortLabel() }}</button>
                            @endforeach
                        </div>
                    </section>

                    {{-- Paint seed section --}}
                    <section class="filter-section">
                        <label class="filter-heading" for="pattern_seed">Paint seed</label>
                        <input class="input w-full" id="pattern_seed" name="pattern_seed" type="number" min="0"
                            max="1000" step="1" placeholder="0 to 1000"
                            value="{{ $filters['pattern_seed'] ?? '' }}">
                    </section>

                    {{-- Collection + rarity section --}}
                    <section class="filter-section grid grid-cols-2 gap-2">
                        <div>
                            <label class="filter-heading" for="collection">Collection</label>
                            <select class="input w-full" id="collection" name="collection">
                                <option value="">Any</option>
                                @foreach ($collections as $collection)
                                    <option value="{{ $collection }}"
                                        data-facet-count="collection:{{ $collection }}" @selected(($filters['collection'] ?? null) === $collection)
                                        @disabled(((int) ($facetCounts['collection'][$collection] ?? 0)) === 0 && ($filters['collection'] ?? null) !== $collection)>
                                        {{ $collection }} ({{ $facetCounts['collection'][$collection] ?? 0 }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="filter-heading" for="rarity">Rarity</label>
                            <select class="input w-full" id="rarity" name="rarity">
                                <option value="">Any</option>
                                @foreach ($rarities as $rarity)
                                    <option value="{{ $rarity->name }}" data-facet-count="rarity:{{ $rarity->name }}"
                                        @selected($rarity->name === $selectedRarity) @disabled(((int) ($facetCounts['rarity'][$rarity->name] ?? 0)) === 0 && $rarity->name !== $selectedRarity)>
                                        {{ $rarity->name }} ({{ $facetCounts['rarity'][$rarity->name] ?? 0 }})</option>
                                @endforeach
                            </select>
                        </div>
                    </section>
                </div>
            </details>
        </form>

        <div class="min-w-0" data-market-scroll>
            <div class="mb-4 flex flex-wrap items-center gap-3">
                {{-- Menus per current categories, and the [+] "drills" into the next ones --}}
                <nav class="flex flex-wrap items-center gap-1" aria-label="Category">
                    @foreach ($categoryMenus as $menu)
                        {{-- OMG this is genuinely so useful I love Laravel I'm starting to use this everywhere --}}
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
                                            data-category="" {{-- Unfortunately this alone isn't enough to ensure the link will be updated though, we could dynamically update it with JS but we found a simpler way, see the market-filters.js file --}}
                                            href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}">All
                                            categories
                                            <span class="text-foreground-muted"
                                                data-facet-count="category:">({{ $facetCounts['categoryTotal'] }})</span></a>
                                    @endif
                                    @foreach ($menu['options'] as $path => $name)
                                        <a @class([
                                            'btn btn-ghost btn-sm w-full justify-start',
                                            'opacity-50' => $categoryCount($path) === 0,
                                        ]) data-category-link
                                            data-category="{{ $path }}"
                                            href="{{ request()->fullUrlWithQuery(['category' => $path, 'page' => null]) }}"
                                            @if ($path === $menu['path']) aria-current="page" @endif>{{ $name }}
                                            <span class="text-foreground-muted"
                                                data-facet-count="category:{{ $path }}">({{ $categoryCount($path) }})</span></a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach

                    @if ($categoryChildren !== [])
                        <x-icons.chevron direction="right" class="text-foreground-muted size-3.5" />
                        <div class="relative" data-dropdown>
                            <button class="btn btn-secondary btn-sm btn-square" type="button" data-dropdown-trigger
                                aria-expanded="false" aria-label="Filter by subcategory" title="Filter by subcategory">
                                <x-icons.plus class="size-4" />
                            </button>
                            <div class="absolute left-0 top-full z-50 w-48 pt-1" data-dropdown-panel hidden>
                                <div class="border-border bg-card rounded-lg border p-1 shadow-lg">
                                    @foreach ($categoryChildren as $path => $name)
                                        <a @class([
                                            'btn btn-ghost btn-sm w-full justify-start',
                                            'opacity-50' => $categoryCount($path) === 0,
                                        ]) data-category-link
                                            data-category="{{ $path }}"
                                            href="{{ request()->fullUrlWithQuery(['category' => $path, 'page' => null]) }}">{{ $name }}
                                            <span class="text-foreground-muted"
                                                data-facet-count="category:{{ $path }}">({{ $categoryCount($path) }})</span></a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </nav>

                {{-- form="market-filters" ties these to the form --}}
                <div class="ml-auto flex flex-wrap items-center justify-end gap-2">
                    <label class="sr-only" for="kind">Listing type</label>
                    <select class="input" id="kind" name="kind" form="market-filters">
                        @foreach (['' => 'All', 'fixed_price' => 'Buy now', 'auction' => 'Auction'] as $value => $label)
                            @php($kindCount = $value === '' ? (int) ($facetCounts['kind']['auction'] ?? 0) + (int) ($facetCounts['kind']['fixed_price'] ?? 0) : (int) ($facetCounts['kind'][$value] ?? 0))
                            <option value="{{ $value }}" data-facet-count="kind:{{ $value }}"
                                @selected(($filters['kind'] ?? '') === $value) @disabled($kindCount === 0 && ($filters['kind'] ?? '') !== $value)>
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

            {{-- The listings! market-filters.js swaps these when a eventually filter changes --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-market-items data-live-listings
                data-context="market" data-events-url="{{ route('listings.live.events') }}">
                @include('partials.market-listings', ['listings' => $listings])
                @if ($listings->isEmpty())
                    <p class="border-border bg-card text-foreground-muted col-span-full rounded-xl border p-6"
                        data-live-empty>
                        No listings match your search and filters.
                    </p>
                @endif
            </div>

            {{-- This is what makes the user load the next page of results when he gets close to this --}}
            <div class="h-1" data-market-scroll-trigger data-next-url="{{ $listings->nextPageUrl() }}"
                aria-hidden="true"></div>
        </div>
    </div>
@endsection
