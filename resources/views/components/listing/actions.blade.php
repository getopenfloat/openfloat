@props(['listing', 'detailed' => false])

@if ($detailed)
    <x-listing.auction-details :listing="$listing" />
    <x-listing.trade :listing="$listing" />
    @if ($listing->isOwnedBy(auth()->id()))
        <p class="bg-primary/10 text-primary rounded-lg px-3 py-2 text-sm font-semibold">Your listing</p>
    @endif
@elseif ($listing->isAuction())
    <div class="flex items-center justify-between gap-2">
        <x-remote-popover :url="route('listings.bids', $listing)" :id="'bids-' . $listing->id" label="Bid history">
            <x-slot:trigger>
                {{ $listing->bids_count }} {{ $listing->bids_count === 1 ? 'bid' : 'bids' }}
            </x-slot:trigger>
        </x-remote-popover>
        <x-auction-countdown :listing="$listing" />
    </div>
@endif
