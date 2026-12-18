@use('App\Enums\ListingState')
@use('Illuminate\Support\Str')

@extends('layouts.app')

@section('title', 'My bids | OpenFloat')

@section('content')
    @include('partials.trades-tabs')

    <div class="mb-4 flex gap-1" aria-label="Bid views" role="group">
        @foreach (['Open' => false, 'Ended' => true] as $text => $isEnded)
            <a @class(['btn btn-sm', 'btn-ghost' => $ended !== $isEnded]) href="{{ route('account.bids', $isEnded ? ['view' => 'ended'] : []) }}"
                @if ($ended === $isEnded) aria-current="page" @endif>{{ $text }}</a>
        @endforeach
    </div>

    @php
        $me = auth()->id();
    @endphp

    @if ($listings->isEmpty())
        <x-empty-state :title="$ended ? 'No ended auctions' : 'No open bids'" image="empty-trades">
            <x-slot:actions><a class="btn btn-primary" href="{{ route('market', ['kind' => 'auction']) }}">Browse
                    auctions</a></x-slot:actions>
        </x-empty-state>
    @else
        <x-item-rows>
            @foreach ($listings as $listing)
                @php
                    // Where do I stand on this auction?
                    [$status, $badgeClass] = match (true) {
                        $listing->state === ListingState::Active && $listing->leadingBid?->bidder_id === $me => [
                            'Leading',
                            'badge-primary',
                        ],
                        $listing->state === ListingState::Active => ['Outbid', 'badge-warning'],
                        $listing->purchase?->buyer_id === $me => ['Won', 'badge-primary'],
                        $listing->state === ListingState::Stopped => ['Stopped', ''],
                        default => ['Lost', 'badge-destructive'],
                    };
                @endphp
                <x-item-row :variant="$listing->snapshot->instance->variant" :name="$listing->snapshot->observed_name" :href="route('listings.show', $listing)">
                    <p class="truncate">
                        You bid <x-credit class="text-foreground font-medium" :amount="$listing->my_top_bid" />
                        · {{ $listing->bids_count }} {{ Str::plural('bid', $listing->bids_count) }}
                        @if ($listing->isOpen() && $listing->deadline?->isFuture())
                            · ends in <x-auction-countdown :listing="$listing" data-passive />
                        @endif
                    </p>
                    @if ($listing->isOpen() && $listing->my_bid_limit)
                        <p class="truncate">Auto bid up to <x-credit class="text-foreground font-medium" :amount="$listing->my_bid_limit" />
                        </p>
                    @endif
                    <x-slot:aside>
                        <x-credit class="text-base font-semibold" :amount="$listing->leadingBid?->amount ?? $listing->my_top_bid" />
                        <span class="badge {{ $badgeClass }}">{{ $status }}</span>
                    </x-slot:aside>
                </x-item-row>
            @endforeach
        </x-item-rows>
    @endif

    <div class="mt-6">{{ $listings->links() }}</div>
@endsection
