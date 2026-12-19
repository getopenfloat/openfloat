@use('App\Enums\ListingState')

@extends('layouts.app')

@section('title', (['draft' => 'My drafts', 'active' => 'My listings on sale', 'ended' => 'My ended listings'][$status]
    ?? 'My listings') . ' | OpenFloat')

@section('content')
    @include('partials.inventory-tabs', ['current' => $status])

    @if ($listings->isEmpty())
        @php
            [$heading, $text] = match ($status) {
                'draft' => ['No drafts', 'Create one from any item.'],
                'active' => ['Nothing on sale', 'Publish a draft to list it.'],
                default => ['No ended listings', ''],
            };
        @endphp
        @if ($search !== '')
            <x-empty-state :title='"No listings match \"$search\""' image="empty-listings">
                <x-slot:actions><a class="btn" href="{{ route('listings.index', ['status' => $status]) }}">Clear
                        search</a></x-slot:actions>
            </x-empty-state>
        @else
            <x-empty-state :title="$heading" image="empty-listings">
                {{ $text }}
                <x-slot:actions><a class="btn" href="{{ route('inventory') }}">Show items</a></x-slot:actions>
            </x-empty-state>
        @endif
    @else
        <x-item-rows>
            @foreach ($listings as $listing)
                @php
                    $isDraft = $listing->state === ListingState::Draft;
                    $canEdit = $isDraft && auth()->user()->can('updateDraft', $listing);
                    $url = match (true) {
                        $canEdit => route('listing-drafts.edit', $listing),
                        $isDraft => null,
                        default => route('listings.show', $listing),
                    };
                    [$badge, $badgeClass] = match (true) {
                        $isDraft => ['Draft', ''],
                        $listing->state === ListingState::Active => ['On sale', 'badge-primary'],
                        $listing->state === ListingState::Stopped => ['Stopped', 'badge-destructive'],
                        $listing->leadingBid !== null || !$listing->isAuction() => ['Sold', ''],
                        default => ['No bids', ''],
                    };
                @endphp
                <x-item-row :variant="$listing->snapshot->instance->variant" :name="$listing->snapshot->observed_name" :href="$url">
                    <p class="truncate">
                        {{ $listing->kind->label() }}
                        @if ($listing->isAuction() && !$isDraft)
                            · {{ $listing->bids_count }} {{ Str::plural('bid', $listing->bids_count) }}
                        @endif
                        @if ($listing->isOpen() && $listing->deadline?->isFuture())
                            · ends in <x-auction-countdown :listing="$listing" data-passive />
                        @elseif ($listing->ended_at)
                            · ended {{ $listing->ended_at->diffForHumans() }}
                        @endif
                    </p>
                    <x-slot:aside>
                        @if ($listing->currentPrice() !== null)
                            <x-credit class="text-base font-semibold" :amount="$listing->currentPrice()" />
                        @endif
                        @if ($canEdit)
                            <span class="text-primary font-semibold">Continue draft</span>
                        @else
                            <span class="badge {{ $badgeClass }}">{{ $badge }}</span>
                        @endif
                    </x-slot:aside>
                </x-item-row>
            @endforeach
        </x-item-rows>
    @endif

    <div class="mt-6">{{ $listings->links() }}</div>
@endsection
