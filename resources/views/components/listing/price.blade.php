@use('App\Enums\ListingKind')

@props(['listing', 'detailed' => false, 'href' => null])

<div class="flex items-center justify-between gap-3">
    <div>
        @if ($detailed)
            <p class="text-foreground-muted text-xs">
                {{ $listing->kind === ListingKind::Auction ? ($listing->leadingBid ? 'Current bid' : 'Starting price') : 'Price' }}
            </p>
        @endif
        <p @class([
            'font-bold',
            'text-3xl' => $detailed,
            'text-xl' => !$detailed,
        ])><x-credit :amount="$listing->currentPrice()" /></p>
    </div>
    @unless ($detailed)
        <x-listing.card-action :listing="$listing" :href="$href" />
    @endunless
</div>

@unless ($detailed)
    <x-listing.pending :listing="$listing" />
@endunless
