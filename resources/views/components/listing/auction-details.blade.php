@use('App\Support\Format')

@props(['listing'])

@php
    $minimumBid = Format::credit($listing->leadingBid ? $listing->leadingBid->amount + 1 : $listing->price);
@endphp

@if ($listing->isAuction() && $listing->isOpen())
    <div class="bg-background flex flex-wrap justify-between gap-2 rounded-lg p-3 text-sm">
        <span><span class="text-foreground-muted">Minimum bid</span> <x-credit :amount="$minimumBid" /></span>
        <span><span class="text-foreground-muted">Ends in</span> <x-auction-countdown :listing="$listing" /></span>
    </div>
    <x-listing.pending :listing="$listing" />
@endif
