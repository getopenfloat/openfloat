<p>
    @if ($minimumBuyNowPrice !== null)
        <x-credit :amount="$minimumBuyNowPrice . '+'" />
    @else
        No instant buy listings
    @endif
    ({{ $listingCount }} active {{ Str::plural('listing', $listingCount) }})
</p>
