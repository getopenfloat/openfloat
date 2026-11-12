<p>
    @if ($minimumBuyNowPrice !== null)
        {{ $minimumBuyNowPrice }}+ USD
    @else
        No instant buy listings
    @endif
    ({{ $listingCount }} active {{ $listingCount === 1 ? 'listing' : 'listings' }})
</p>
