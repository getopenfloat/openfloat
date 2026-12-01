@use('App\Enums\ListingKind')
@use('App\Enums\ListingState')

@props(['listing', 'detailed' => false])

<p {{ $attributes->class($detailed ? 'text-lg font-semibold' : 'text-foreground-muted break-words') }}>
    @if ($listing->deleted_at !== null)
        This listing has been deleted.
    @elseif ($listing->state === ListingState::Ended && $listing->purchase)
        {{ $listing->kind === ListingKind::Auction ? 'Auction won by' : 'Sold to' }}
        <a class="font-semibold hover:underline"
            href="{{ route('profile.show', $listing->purchase->buyer) }}">{{ $listing->purchase->buyer->display_name }}</a>{{ $detailed ? '' : '.' }}
        @if ($detailed)
            for <x-credit :amount="$listing->purchase->amount" />.
        @endif
    @elseif ($listing->state === ListingState::Stopped)
        This listing has been stopped.
        @if ($detailed && $listing->stop_reason)
            <span class="text-foreground-muted block text-sm font-normal">{{ $listing->stop_reason }}</span>
        @endif
    @elseif ($detailed && $listing->leadingBid)
        Auction ended. Confirming the result…
    @else
        Auction ended without bids.
    @endif
</p>
