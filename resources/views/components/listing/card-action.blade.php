@props(['listing', 'href' => null])

@php
    $isWinning =
        $listing->isAuction() &&
        auth()->check() &&
        $listing->leadingBid !== null &&
        (string) $listing->leadingBid->bidder_id === (string) auth()->id();
    $label = $listing->isAuction() ? 'Place bid' : 'Buy now';
@endphp

@unless ($listing->deadline?->isPast())
    @if ($listing->isOwnedBy(auth()->id()))
        <span class="text-foreground-muted text-xs font-semibold">Your listing</span>
    @elseif ($isWinning)
        <span class="text-primary text-xs font-semibold">You're winning</span>
    @elseif ($href)
        <a class="btn btn-xs" data-listing-action href="{{ $href }}">{{ $label }}</a>
    @else
        <button class="btn btn-xs" data-listing-action type="button" disabled>{{ $label }}</button>
    @endif
@endunless
