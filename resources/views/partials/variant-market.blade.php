<p>
    @if ($minimumBuyNowPrice !== null)
        <x-credit :amount="$minimumBuyNowPrice . '+'" />
    @else
        No instant buy listings
    @endif
    ({{ $listingCount }} active {{ $listingCount === 1 ? 'listing' : 'listings' }})
</p>
