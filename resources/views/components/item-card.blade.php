@use('App\Enums\ListingKind')
@use('App\Enums\ListingState')

@props(['listing', 'linked' => true])

@php
    $snapshot = $listing->snapshot;
    $instance = $snapshot->instance;
    $isOwner = (string) auth()->id() === (string) $instance->user_id;
    $isAuction = $listing->kind === ListingKind::Auction;
    $available = $listing->state === ListingState::Active && $listing->deleted_at === null;
    $pending = $available && $listing->deadline?->isPast();
    $url = $linked ? route('listings.show', $listing) : null;
    $actionLabel = $isAuction ? 'Place bid' : 'Buy now';
@endphp

@if (!$available)
    <article
        {{ $attributes->class(['rounded-xl', 'min-w-0', 'bg-card', 'shadow', 'min-h-80', 'flex', 'items-center', 'justify-center', 'px-4', 'py-5', 'text-center', 'text-sm']) }}>
        <p class="text-foreground-muted break-words" role="status">
            @if ($listing->deleted_at !== null)
                This listing has been deleted.
            @elseif ($listing->state === ListingState::Ended && $listing->purchase)
                {{ $isAuction ? 'Auction won by' : 'Sold to' }} <a class="font-semibold hover:underline"
                    href="{{ route('profile.show', $listing->purchase->buyer) }}">{{ $listing->purchase->buyer->display_name }}</a>.
            @elseif ($listing->state === ListingState::Stopped)
                This listing has been stopped.
            @else
                Auction ended without bids.
            @endif
        </p>
    </article>
@else
    <x-item-display :instance="$instance" :snapshot="$snapshot" :href="$url" :description="$listing->description" {{ $attributes }}>
        <x-slot:imageActions>
            @if ($isAuction && !$pending)
                <button class="btn btn-ghost btn-xs absolute right-0 top-0 gap-1" type="button" data-listing-action
                    aria-label="Follow auction">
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
                <p class="text-xl font-bold"><x-credit :amount="$listing->currentPrice()" /></p>
                @if (!$pending && !$isOwner && $url)
                    <a class="btn btn-xs" data-listing-action href="{{ $url }}">
                        {{ $actionLabel }}
                    </a>
                @elseif (!$pending && !$isOwner)
                    <button class="btn btn-xs" data-listing-action type="button" disabled>{{ $actionLabel }}</button>
                @endif
            </div>
            <p class="text-foreground-muted break-words" role="status" data-listing-status
                @if (!$pending) hidden @endif>
                Auction ended. Confirming the result…
            </p>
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
@endif
