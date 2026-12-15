@props(['listing', 'availableCredit' => null, 'bidLimit' => null])

<x-listing.auction-details :listing="$listing" />
<x-listing.trade :listing="$listing" :available-credit="$availableCredit" :bid-limit="$bidLimit" />
@if ($listing->isOwnedBy(auth()->id()))
    <p class="bg-primary/10 text-primary rounded-lg px-3 py-2 font-semibold">This is your listing</p>
@endif
