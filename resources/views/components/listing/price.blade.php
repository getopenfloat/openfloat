@props(['listing', 'detailed' => false])

@php
    $label = $listing->isAuction() ? ($listing->leadingBid ? 'Current bid' : 'Starting bid') : 'Buy now';
@endphp

<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <div class="text-foreground-muted flex items-center gap-2">
            {{ $label }}
            @if (!$detailed && $listing->isAuction())
                <x-remote-popover :url="route('listings.bids', $listing)" :id="'bids-' . $listing->id" label="Bid history">
                    <x-slot:trigger>
                        {{ $listing->bids_count }} {{ Str::plural('bid', $listing->bids_count) }}
                    </x-slot:trigger>
                </x-remote-popover>
            @endif
        </div>
        <p @class([
            'font-bold',
            'text-4xl' => $detailed,
            'text-2xl' => !$detailed,
        ])><x-credit :amount="$listing->currentPrice()" /></p>
    </div>
    @unless ($detailed)
        <x-listing.card-action :listing="$listing" />
    @endunless
</div>

@unless ($detailed)
    <x-listing.pending :listing="$listing" />
@endunless
