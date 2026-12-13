@props(['listing'])

@php
    $isWinning =
        $listing->isAuction() &&
        auth()->check() &&
        $listing->leadingBid !== null &&
        (string) $listing->leadingBid->bidder_id === (string) auth()->id();
@endphp

@unless ($listing->deadline?->isPast())
    @if ($listing->isOwnedBy(auth()->id()))
        <span class="bg-secondary rounded-md px-2 py-1 text-xs font-semibold">Your listing</span>
    @elseif ($isWinning)
        <span class="bg-primary/15 text-primary rounded-md px-2 py-1 text-xs font-semibold">You're winning</span>
    @endif
@endunless
