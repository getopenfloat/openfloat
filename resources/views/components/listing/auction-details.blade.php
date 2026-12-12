@use('App\Support\Format')

@props(['listing'])

@php
    $minimumBid = Format::credit($listing->leadingBid ? $listing->leadingBid->amount + 1 : $listing->price);
@endphp

@if ($listing->isAuction() && $listing->isOpen())
    <div class="bg-background flex flex-col gap-3 rounded-lg p-3">
        <dl class="grid grid-cols-2 gap-3">
            <div>
                <dt class="text-foreground-muted">Minimum bid</dt>
                <dd class="text-base font-semibold"><x-credit :amount="$minimumBid" /></dd>
            </div>
            <div class="text-right">
                <dt class="text-foreground-muted">Ends in</dt>
                <dd class="text-base font-semibold"><x-auction-countdown :listing="$listing" /></dd>
            </div>
        </dl>
        <p class="text-foreground-muted flex items-start gap-1.5 text-xs">
            <x-icons.clock class="mt-px size-3.5 shrink-0" />
            A bid in the last 15 minutes adds 30 minutes to the clock.
        </p>
    </div>
    <x-listing.pending :listing="$listing" />
@endif
