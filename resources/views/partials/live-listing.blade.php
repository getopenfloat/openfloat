<div class="min-w-0" data-live-card data-listing-id="{{ $listing->id }}">
    <x-item-card :listing="$listing" :linked="$linked" class="h-full" />
    @if (!$linked)
        <div class="mt-4 flex flex-col gap-3 px-1">
            <x-listing.trade :listing="$listing" />
        </div>
    @endif
</div>
