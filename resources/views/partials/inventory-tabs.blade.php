@php
    $tabs = [['Items', route('inventory', ['search' => $search ?: null]), $current === 'items']];
    foreach (['draft' => 'Drafts', 'active' => 'On sale', 'ended' => 'Ended'] as $value => $text) {
        $tabs[] = [
            $text,
            route('listings.index', ['status' => $value, 'search' => $search ?: null]),
            $current === $value,
        ];
    }
@endphp

<x-page-header class="mb-6" title="My inventory" :back="route('account.overview')">
    @can('activeAccount', \App\Models\User::class)
        <a class="btn btn-primary" href="{{ route('inventory.new') }}">New item</a>
    @endcan
</x-page-header>

<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <x-tabs :tabs="$tabs" label="Inventory and listings" />
    <form class="relative w-full sm:w-64" method="GET"
        action="{{ $current === 'items' ? route('inventory') : route('listings.index') }}" role="search">
        @if ($current !== 'items')
            <input type="hidden" name="status" value="{{ $current }}">
        @endif
        <label class="sr-only" for="inventory-search">Search your items</label>
        <input class="input w-full pl-9" id="inventory-search" name="search" type="search" value="{{ $search }}"
            maxlength="100" placeholder="Search by item name">
        <button
            class="text-foreground-muted hover:text-foreground absolute inset-y-0 left-0 grid w-9 place-items-center"
            type="submit" aria-label="Search">
            <x-icons.search class="size-4" />
        </button>
    </form>
</div>
