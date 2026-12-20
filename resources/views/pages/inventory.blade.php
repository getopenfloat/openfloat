@use('App\Enums\ListingState')
@use('App\Support\Format')
@use('Illuminate\Support\Str')

@extends('layouts.app')

@section('title', 'My inventory | OpenFloat')

@section('content')
    @include('partials.inventory-tabs', ['current' => 'items'])

    @error('steam')
        <x-alert type="error" class="mb-6">{{ $message }}</x-alert>
    @enderror

    <section class="card mb-6 flex flex-wrap items-center justify-between gap-3 p-4">
        <div>
            <h2 class="font-semibold">Steam</h2>
            @if ($steam)
                <p class="text-foreground-muted text-sm">
                    @if ($steam->last_synced_at)
                        Last synced {{ $steam->last_synced_at->diffForHumans() }}: {{ $steam->sync_detail }}
                    @else
                        Connected. The first sync runs within the hour.
                    @endif
                </p>
            @else
                <p class="text-foreground-muted text-sm">Import your CS2 items automatically.</p>
            @endif
        </div>
        @can('activeAccount', \App\Models\User::class)
            @if ($steam)
                <form method="POST" action="{{ route('steam.destroy') }}"
                    data-confirm="Disconnect Steam? Your items and listings stay in OpenFloat.">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm" type="submit">Disconnect</button>
                </form>
            @else
                <a class="btn btn-sm" href="{{ route('steam.redirect') }}">Connect Steam</a>
            @endif
        @endcan
    </section>

    @if ($instances->isEmpty())
        @if ($search !== '')
            <x-empty-state title="No items match “{{ $search }}”" image="empty-inventory">
                <x-slot:actions><a class="btn" href="{{ route('inventory') }}">Clear search</a></x-slot:actions>
            </x-empty-state>
        @else
            <x-empty-state title="Your inventory is empty" image="empty-inventory">
                <x-slot:actions>
                    @can('activeAccount', \App\Models\User::class)
                        <a class="btn btn-primary" href="{{ route('inventory.new') }}">New item</a>
                    @endcan
                    <a class="btn" href="{{ route('market') }}">Browse market</a>
                </x-slot:actions>
            </x-empty-state>
        @endif
    @else
        <x-item-rows>
            @foreach ($instances as $instance)
                @php
                    $snapshot = $instance->currentSnapshot;
                    $listing = $instance->inventoryListing;
                    $price = $listing?->currentPrice();
                    [$url, $action] = match ($listing?->state) {
                        ListingState::Active => [route('listings.show', $listing), null],
                        ListingState::Draft => auth()->user()->can('updateDraft', $listing)
                            ? [route('listing-drafts.edit', $listing), 'Continue draft']
                            : [null, null],
                        default => auth()->user()->can('createDraft', $instance)
                            ? [route('listing-drafts.create', $instance), 'Create draft']
                            : [null, null],
                    };
                    $details = array_filter(
                        [
                            $instance->exterior()?->label() ?? $instance->variant->item->rarity?->name,
                            $instance->float_value !== null ? Format::float($instance->float_value) : null,
                            $instance->pattern_seed !== null ? '#' . $instance->pattern_seed : null,
                            $snapshot?->custom_name ? '“' . $snapshot->custom_name . '”' : null,
                            $snapshot?->counter !== null
                                ? $snapshot->counter . ' StatTrak™ ' . Str::plural('kill', $snapshot->counter)
                                : null,
                        ],
                        fn($detail) => $detail !== null,
                    );
                @endphp
                <x-item-row :variant="$instance->variant" :name="$snapshot?->observed_name ?? $instance->variant->item->name" :href="$url">
                    <p class="truncate">{{ implode(' · ', $details) }}</p>
                    @if ($bought = $instance->acquiredPurchase)
                        <p class="truncate">Bought from {{ $bought->listing->seller->display_name }} for
                            {{ $bought->amount }} credits ·
                            <a class="relative hover:underline" href="{{ route('listings.show', $bought->listing) }}">item
                                history</a>
                        </p>
                    @endif
                    <x-slot:aside>
                        @if ($listing?->state === ListingState::Active)
                            @if ($price !== null)
                                <x-credit class="text-base font-semibold" :amount="$price" />
                            @endif
                            <span class="badge badge-primary">{{ $listing->kind->label() }}</span>
                        @elseif ($action)
                            <span class="text-primary font-semibold">{{ $action }}</span>
                        @endif
                    </x-slot:aside>
                </x-item-row>
            @endforeach
        </x-item-rows>
    @endif

    <div class="mt-6">{{ $instances->links() }}</div>
@endsection
