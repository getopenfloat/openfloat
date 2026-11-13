@use('App\Enums\ListingKind')

@props(['listing', 'linked' => true])

@php
    $snapshot = $listing->snapshot;
    $instance = $snapshot->instance;
    $isOwner = (string) auth()->id() === (string) $instance->user_id;
    $isAuction = $listing->kind === ListingKind::Auction;
    $url = $linked ? route('listings.show', $listing) : null;
    $actionLabel = $isAuction ? 'Place bid' : 'Buy now';
@endphp

<x-item-display :instance="$instance" :snapshot="$snapshot" :href="$url" :description="$listing->description" {{ $attributes }}>
    <x-slot:imageActions>
        @if ($isAuction)
            <button class="btn btn-ghost btn-xs absolute right-0 top-0 gap-1" type="button" aria-label="Follow auction">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path
                        d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z" />
                </svg>
                <span class="tabular-nums">{{ $listing->followers_count }}</span>
            </button>
        @endif
    </x-slot:imageActions>

    <x-slot:actions>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xl font-bold tabular-nums">{{ $listing->currentPrice() }} <span
                    class="text-sm font-normal">USD</span></p>
            @if (!$isOwner && $url)
                <a class="btn btn-xs" href="{{ $url }}">
                    {{ $actionLabel }}
                </a>
            @elseif (!$isOwner)
                <button class="btn btn-xs" type="button" disabled>{{ $actionLabel }}</button>
            @endif
        </div>
    </x-slot:actions>

    @if ($isAuction)
        <div class="flex flex-wrap items-center justify-between gap-2">
            <x-remote-popover :url="route('listings.bids', $listing)" :id="'bids-' . $listing->id" label="Bid history">
                <x-slot:trigger>
                    {{ $listing->bids_count }} {{ $listing->bids_count === 1 ? 'bid' : 'bids' }}
                </x-slot:trigger>
            </x-remote-popover>
            <x-auction-countdown :listing="$listing"></x-auction-countdown>
        </div>
    @endif
</x-item-display>
