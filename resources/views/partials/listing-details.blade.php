<div class="flex flex-col gap-5" data-live-card data-listing-id="{{ $listing->id }}">
    <div
        class="grid items-start gap-5 [grid-template-areas:'card'_'side'_'info'] lg:grid-cols-[16rem_minmax(0,1fr)_18rem] lg:grid-cols-[17rem_minmax(0,1fr)_20rem] lg:[grid-template-areas:'info_card_side']">
        <div class="flex min-w-0 flex-col gap-5 [grid-area:card]">
            <x-item-card :listing="$listing" detailed />
            @include('partials.listing-sales')
        </div>
        <div class="flex min-w-0 flex-col gap-5 [grid-area:side]">
            @include('partials.listing-sidebar')
            @if ($listing->isAuction())
                @include('partials.listing-bids')
            @endif
            @include('partials.listing-item-history')
        </div>
        <div class="flex min-w-0 flex-col gap-5 [grid-area:info]">
            @include('partials.listing-info')
        </div>
    </div>

    @include('partials.listing-related')
</div>
