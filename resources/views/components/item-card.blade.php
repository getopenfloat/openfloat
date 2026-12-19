@props(['listing', 'linked' => true])

@php
    $snapshot = $listing->snapshot;
    $url = $linked ? route('listings.show', $listing) : null;
    $endingSoon = $listing->deadline?->isBefore(now()->addHour());
    $price = $listing->currentPrice();
    $linkContext = $listing->kind->label() . ($listing->isOpen() && $price !== null ? ', ' . $price . ' credits' : '');
@endphp

<x-item-display :instance="$snapshot->instance" :snapshot="$snapshot" :href="$url" :description="$listing->description" :link-context="$linkContext"
    {{ $attributes }}>
    @if ($listing->isOpen() && $listing->isAuction())
        <x-slot:badge>
            <span @class([
                'inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold shadow-sm',
                'bg-card text-foreground' => !$endingSoon,
                'bg-amber-500 text-black' => $endingSoon,
            ])>
                <x-icons.clock @class(['size-3.5', 'text-primary' => !$endingSoon]) />
                <x-auction-countdown :listing="$listing" />
            </span>
        </x-slot:badge>
    @endif
    <x-slot:controls>
        <x-listing.follow :listing="$listing" />
    </x-slot:controls>
    <x-slot:actions>
        @if ($listing->isOpen())
            <x-listing.price :listing="$listing" />
        @else
            <x-listing.status :listing="$listing" role="status" />
        @endif
    </x-slot:actions>
</x-item-display>
