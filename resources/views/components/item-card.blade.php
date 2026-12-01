@props(['listing', 'linked' => true, 'detailed' => false])

@php
    $snapshot = $listing->snapshot;
    $available = $listing->isOpen();
    $url = $linked && !$detailed ? route('listings.show', $listing) : null;
@endphp

@if (!$available && !$detailed)
    <article
        {{ $attributes->class('bg-card flex min-h-80 items-center justify-center rounded-xl p-4 text-center text-sm') }}>
        <x-listing.status :listing="$listing" role="status" />
    </article>
@else
    <x-item-display :instance="$snapshot->instance" :snapshot="$snapshot" :href="$url" :description="$listing->description" :detailed="$detailed"
        :title="$detailed ? $listing->title : null" {{ $attributes }}>
        <x-slot:controls>
            <x-listing.follow :listing="$listing" :detailed="$detailed" />
        </x-slot:controls>
        <x-slot:actions>
            @if ($available)
                <x-listing.price :listing="$listing" :detailed="$detailed" :href="$url" />
            @else
                <x-listing.status :listing="$listing" detailed />
            @endif
        </x-slot:actions>
        <x-listing.actions :listing="$listing" :detailed="$detailed" />
    </x-item-display>
@endif
